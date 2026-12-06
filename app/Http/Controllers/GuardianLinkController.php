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
}
