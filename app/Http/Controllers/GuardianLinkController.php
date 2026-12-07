<?php

namespace App\Http\Controllers;

use App\Models\Guardian;
use App\Models\Student;
use App\Services\GuardianLinker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GuardianLinkController extends Controller
{
    public const RELATIONSHIPS = ['father', 'mother', 'guardian'];

    // ---------- البحث (بيرجع JSON للـ dropdown) ----------

    public function searchGuardians(Request $request): JsonResponse
    {
        $request->validate(['q' => ['required', 'string', 'min:2', 'max:100']]);
        $like = $this->like(trim($request->query('q')));

        $guardians = Guardian::with('user')
            ->withCount('students')
            ->where(function ($q) use ($like) {
                $q->whereHas('user', $this->userMatches($like))
                  ->orWhere('phone', 'like', $like);
            })
            // استبعد اللي مربوطين فعلًا بالطالب ده
            ->when($request->integer('exclude_student'), fn ($q, $id) =>
                $q->whereDoesntHave('students', fn ($s) => $s->whereKey($id)))
            ->latest()->limit(10)->get();

        return response()->json(['data' => $guardians->map(fn (Guardian $g) => [
            'id'              => $g->id,
            'name'            => $g->user->full_name,
            'gender'          => $g->gender,
            'subtitle'        => collect([$g->user->email, $g->phone])->filter()->implode(' · '),
            'meta'            => $g->students_count . ' students',
            'disabled'        => false,
            'disabled_reason' => null,
        ])->values()]);
    }

    public function searchStudents(Request $request): JsonResponse
    {
        $request->validate(['q' => ['required', 'string', 'min:2', 'max:100']]);
        $like = $this->like(trim($request->query('q')));

        $students = Student::with('user')
            ->withCount('guardians')
            ->where(function ($q) use ($like) {
                $q->whereHas('user', $this->userMatches($like))
                  ->orWhere('student_code', 'like', $like)
                  ->orWhere('national_id', 'like', $like)
                  ->orWhere('phone', 'like', $like);
            })
            // استبعد الطلاب المربوطين فعلًا بولي الأمر ده
            ->when($request->integer('exclude_guardian'), fn ($q, $id) =>
                $q->whereDoesntHave('guardians', fn ($g) => $g->whereKey($id)))
            ->latest()->limit(10)->get();

        return response()->json(['data' => $students->map(function (Student $s) {
            $full = $s->guardians_count >= Student::MAX_GUARDIANS;

            return [
                'id'              => $s->id,
                'name'            => $s->user->full_name,
                'subtitle'        => $s->student_code . ' · ' . $s->user->email,
                'meta'            => $s->guardians_count . '/' . Student::MAX_GUARDIANS . ' parents',
                'disabled'        => $full,
                'disabled_reason' => $full ? 'Full' : null,
            ];
        })->values()]);
    }

    // ---------- الربط وفك الربط ----------

    public function linkGuardians(Request $request, Student $student, GuardianLinker $linker): RedirectResponse
    {
        $data = $request->validate([
            'guardian_ids'        => ['required', 'array', 'min:1', 'max:' . Student::MAX_GUARDIANS],
            'guardian_ids.*'      => ['integer', 'distinct', 'exists:parents,id'],
            'primary_guardian_id' => ['nullable', 'integer'],
            'relationships'       => ['nullable', 'array'],
            'relationships.*'     => ['nullable', Rule::in(self::RELATIONSHIPS)],
        ],
        [
            'guardian_ids.required' => 'Search for a parent and select them from the list first.',
        ]);

        $linker->linkMany(
            $student,
            $data['guardian_ids'],
            isset($data['primary_guardian_id']) ? (int) $data['primary_guardian_id'] : null,
            $data['relationships'] ?? []
        );

        return back()->with('success', 'Parent linked to the student.');
    }

    public function linkStudents(Request $request, Guardian $guardian, GuardianLinker $linker): RedirectResponse
    {
        $data = $request->validate([
            'student_ids'   => ['required', 'array', 'min:1'],
            'student_ids.*' => ['integer', 'distinct', 'exists:students,id'],
        ]);

        $linker->linkStudents($guardian, $data['student_ids']);

        return back()->with('success', 'Students linked to the parent.');
    }

    public function setPrimary(Student $student, Guardian $guardian, GuardianLinker $linker): RedirectResponse
    {
        $linker->setPrimary($student, $guardian);

        return back()->with('success', 'Primary parent updated.');
    }

    public function unlink(Student $student, Guardian $guardian, GuardianLinker $linker): RedirectResponse
    {
        $linker->unlink($student, $guardian);

        return back()->with('success', 'Link removed.');
    }

    // ---------- helpers ----------

    private function like(string $q): string
    {
        return '%' . addcslashes($q, '%_\\') . '%';
    }

    // نفس أعمدة البحث اللي في TeacherController
    private function userMatches(string $like): \Closure
    {
        return function ($u) use ($like) {
            $u->where('name', 'like', $like)
              ->orWhere('first_name', 'like', $like)
              ->orWhere('second_name', 'like', $like)
              ->orWhere('third_name', 'like', $like)
              ->orWhere('fourth_name', 'like', $like)
              ->orWhere('email', 'like', $like);
        };
    }

        // ---------- التوصيات ----------

    /** اقتراح أولياء أمور لطالب: من اسمه (اسم الأب والجد) ومن أولياء أمور إخوته */
    public function suggestGuardians(Request $request): JsonResponse
    {
        $data = $request->validate([
            'second_name'     => ['required', 'string', 'max:50'],
            'third_name'      => ['required', 'string', 'max:50'],
            'fourth_name'     => ['nullable', 'string', 'max:50'],
            'exclude_student' => ['nullable', 'integer'],
        ]);

        $second  = trim($data['second_name']);
        $third   = trim($data['third_name']);
        $fourth  = trim($data['fourth_name'] ?? '');
        $exclude = $data['exclude_student'] ?? null;

        $same = fn ($a, $b) => mb_strtolower(trim((string) $a)) === mb_strtolower(trim((string) $b));
        $found = [];

        // 1) ولي أمر اسمه الأول والتاني = الاسم التاني والتالت للطالب (يعني أبوه)
        $byName = Guardian::with('user')->withCount('students')
            ->whereHas('user', fn ($u) => $u->where('first_name', $second)->where('second_name', $third))
            ->when($exclude, fn ($q, $id) => $q->whereDoesntHave('students', fn ($s) => $s->whereKey($id)))
            ->limit(30)->get();

        foreach ($byName as $g) {
            $full = $fourth !== '' && $same($g->user->third_name, $fourth);
            $found[$g->id] = [
                'guardian'     => $g,
                'score'        => $full ? 4 : 3,
                'reason'       => $full ? "Full name matches the student's father" : "Name matches the student's father",
                'relationship' => 'father',
            ];
        }

        // 2) أولياء أمور إخوته (طلاب بنفس اسم الأب والجد)
        $siblings = fn ($s) => $s->whereHas('user', fn ($u) => $u->where('second_name', $second)->where('third_name', $third));

        $bySiblings = Guardian::with(['user', 'students' => $siblings])->withCount('students')
            ->whereHas('students', $siblings)
            ->when($exclude, fn ($q, $id) => $q->whereDoesntHave('students', fn ($s) => $s->whereKey($id)))
            ->limit(30)->get();

        foreach ($bySiblings as $g) {
            $already = $found[$g->id] ?? null;
            $found[$g->id] = [
                'guardian'     => $g,
                'score'        => ($already['score'] ?? 0) + 5,
                'reason'       => $already ? 'Name match, and linked to a sibling' : 'Linked to a sibling',
                'relationship' => $g->students->first()?->pivot->relationship ?? ($already['relationship'] ?? null),
            ];
        }

        $items = collect($found)->sortByDesc('score')->take(6)
            ->map(fn ($f) => $this->guardianItem($f['guardian'], $f['reason'], $f['relationship']))
            ->values();

        return response()->json(['data' => $items]);
    }

    /** اقتراح طلاب لولي أمر: الطلاب اللي اسم الأب والجد عندهم = اسمه الأول والتاني */
    public function suggestStudents(Request $request): JsonResponse
    {
        $data = $request->validate([
            'first_name'       => ['required', 'string', 'max:50'],
            'second_name'      => ['required', 'string', 'max:50'],
            'third_name'       => ['nullable', 'string', 'max:50'],
            'exclude_guardian' => ['nullable', 'integer'],
        ]);

        $first   = trim($data['first_name']);
        $second  = trim($data['second_name']);
        $third   = trim($data['third_name'] ?? '');
        $exclude = $data['exclude_guardian'] ?? null;

        $same = fn ($a, $b) => mb_strtolower(trim((string) $a)) === mb_strtolower(trim((string) $b));

        $students = Student::with('user')->withCount('guardians')
            ->whereHas('user', fn ($u) => $u->where('second_name', $first)->where('third_name', $second))
            ->when($exclude, fn ($q, $id) => $q->whereDoesntHave('guardians', fn ($g) => $g->whereKey($id)))
            ->limit(30)->get();

        foreach ($students as $s) {
            $s->score = ($third !== '' && $same($s->user->fourth_name, $third)) ? 2 : 1;
        }

        $items = $students
            ->sortBy([['score', 'desc'], ['guardians_count', 'asc']])
            ->take(8)
            ->map(function (Student $s) {
                $full = $s->guardians_count >= Student::MAX_GUARDIANS;

                return [
                    'id'              => $s->id,
                    'name'            => $s->user->full_name,
                    'subtitle'        => $s->student_code . ' · ' . $s->user->email,
                    'meta'            => $s->guardians_count . '/' . Student::MAX_GUARDIANS . ' parents',
                    'disabled'        => $full,
                    'disabled_reason' => $full ? 'Full' : null,
                    'reason'          => $s->score === 2 ? "Full name matches this parent's line" : "Name matches this parent's line",
                ];
            })
            ->values();

        return response()->json(['data' => $items]);
    }

    private function guardianItem(Guardian $g, ?string $reason = null, ?string $relationship = null): array
    {
        return [
            'id'                     => $g->id,
            'name'                   => $g->user->full_name,
            'gender'                 => $g->gender,
            'subtitle'               => collect([$g->user->email, $g->phone])->filter()->implode(' · '),
            'meta'                   => $g->students_count . ' students',
            'disabled'               => false,
            'disabled_reason'        => null,
            'reason'                 => $reason,
            'suggested_relationship' => $relationship,
        ];
    }
}
