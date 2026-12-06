<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\User;
use App\Services\GuardianLinker;
use App\Support\EgyptianNationalId;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');

        if (!array_key_exists($status, Student::STATUSES)) {
            $status = '';
        }

        $students = Student::with('user')
            ->withCount('guardians')
            ->when($search !== '', function ($query) use ($search) {
                $like = '%' . addcslashes($search, '%_\\') . '%';

                $query->where(function ($q) use ($like) {
                    $q->where('student_code', 'like', $like)
                      ->orWhere('national_id', 'like', $like)
                      ->orWhere('phone', 'like', $like)
                      ->orWhereHas('user', function ($u) use ($like) {
                          $u->where('name', 'like', $like)
                            ->orWhere('first_name', 'like', $like)
                            ->orWhere('second_name', 'like', $like)
                            ->orWhere('third_name', 'like', $like)
                            ->orWhere('fourth_name', 'like', $like)
                            ->orWhere('email', 'like', $like);
                      });
                });
            })
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('student.index', compact('students', 'search', 'status'));
    }

    public function create()
    {
        if (!str_contains(url()->previous(), '/students/create')) {
            session(['students.back' => url()->previous()]);
        }

        return view('student.create');
    }

    public function store(Request $request, GuardianLinker $linker)
    {
        $valid = $request->validate([
            // بيانات الحساب
            'first_name'  => ['required', 'string', 'max:50'],
            'second_name' => ['required', 'string', 'max:50'],
            'third_name'  => ['required', 'string', 'max:50'],
            'fourth_name' => ['required', 'string', 'max:50'],
            'name'        => ['nullable', 'string', 'max:50'],
            'email'       => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password'    => ['required', 'confirmed', Password::defaults()],

            // بيانات الطالب
            'national_id'     => ['nullable', 'digits:14', 'unique:students,national_id', $this->nationalIdRule()],
            'birth_date'      => ['nullable', 'date', 'before:today'],
            'gender'          => ['nullable', Rule::in(['male', 'female'])],
            'phone'           => ['nullable', 'string', 'max:20'],
            'enrollment_date' => ['nullable', 'date'],
            'address'         => ['nullable', 'string', 'max:500'],
            'notes'           => ['nullable', 'string', 'max:2000'],

            // أولياء الأمور (اختياري، 2 كحد أقصى)
            'guardian_ids'        => ['nullable', 'array', 'max:' . Student::MAX_GUARDIANS],
            'guardian_ids.*'      => ['integer', 'distinct', 'exists:parents,id'],
            'primary_guardian_id' => ['nullable', 'integer'],
            'relationships'       => ['nullable', 'array'],
            'relationships.*'     => ['nullable', Rule::in(GuardianLinkController::RELATIONSHIPS)],
        ]);

        $derived = $this->derive($valid);

        $student = DB::transaction(function () use ($valid, $derived, $linker) {
            $user = User::create([
                'name'        => ($valid['name'] ?? null) ?: $valid['first_name'],
                'first_name'  => $valid['first_name'],
                'second_name' => $valid['second_name'],
                'third_name'  => $valid['third_name'],
                'fourth_name' => $valid['fourth_name'],
                'birth_date'  => $derived['birth_date'],
                'email'       => $valid['email'],
                'password'    => $valid['password'], // الكاست 'hashed' بيشفرها
                'role'        => 'student',          // من السيرفر مش من الفورم
                'is_active'   => true,
            ]);

            $student = $user->student()->create([
                'national_id'       => $valid['national_id'] ?? null,
                'birth_governorate' => $derived['governorate'],
                'gender'            => $derived['gender'],
                'phone'             => $valid['phone'] ?? null,
                'enrollment_date'   => $valid['enrollment_date'] ?? null,
                'address'           => $valid['address'] ?? null,
                'notes'             => $valid['notes'] ?? null,
            ]);

            $linker->linkMany(
                $student,
                $valid['guardian_ids'] ?? [],
                isset($valid['primary_guardian_id']) ? (int) $valid['primary_guardian_id'] : null,
                $valid['relationships'] ?? []
            );

            return $student;
        });

        session()->forget('students.back');

        return redirect()->route('students.index')
            ->with('success', "Student added successfully. Student code: {$student->student_code}");
    }

    public function show(Student $student)
    {
        // زرار Back يرجع للصفحة اللي جينا منها
        $prev = url()->previous();
        $isIndex = parse_url($prev, PHP_URL_PATH) === '/students';
        if ($isIndex || !str_starts_with($prev, url('/students'))) {
            session(['students.show.back' => $prev]);
        }
        $back = session('students.show.back', route('students.index'));

        $student->load(['user', 'guardians.user']);

        return view('student.show', compact('student', 'back'));
    }

    public function edit(Student $student)
    {
        $prev = url()->previous();
        if (!str_starts_with($prev, route('students.edit', $student))) {
            session(['students.edit.back' => $prev]);
        }
        $back = session('students.edit.back', route('students.show', $student));

        $student->load(['user', 'guardians.user']);

        return view('student.edit', compact('student', 'back'));
    }

    public function update(Request $request, Student $student)
    {
        $user = $student->user;

        $valid = $request->validate([
            // بيانات الحساب
            'first_name'  => ['required', 'string', 'max:50'],
            'second_name' => ['required', 'string', 'max:50'],
            'third_name'  => ['required', 'string', 'max:50'],
            'fourth_name' => ['required', 'string', 'max:50'],
            'name'        => ['nullable', 'string', 'max:50'],
            'email'       => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password'    => ['nullable', 'confirmed', Password::defaults()], // فاضي = نسيب القديم

            // بيانات الطالب
            'national_id'     => ['nullable', 'digits:14', Rule::unique('students', 'national_id')->ignore($student->id), $this->nationalIdRule()],
            'birth_date'      => ['nullable', 'date', 'before:today'],
            'gender'          => ['nullable', Rule::in(['male', 'female'])],
            'phone'           => ['nullable', 'string', 'max:20'],
            'status'          => ['required', Rule::in(array_keys(Student::STATUSES))],
            'enrollment_date' => ['nullable', 'date'],
            'address'         => ['nullable', 'string', 'max:500'],
            'notes'           => ['nullable', 'string', 'max:2000'],

            // باسورد الأدمن لتأكيد التعديل
            'admin_password'  => ['required', 'current_password'],
        ]);

        $derived = $this->derive($valid);

        DB::transaction(function () use ($valid, $derived, $student, $user) {
            $userData = [
                'name'        => ($valid['name'] ?? null) ?: $valid['first_name'],
                'first_name'  => $valid['first_name'],
                'second_name' => $valid['second_name'],
                'third_name'  => $valid['third_name'],
                'fourth_name' => $valid['fourth_name'],
                'birth_date'  => $derived['birth_date'],
                'email'       => $valid['email'],
                // موجود أو مفصول لمدة = الحساب شغال، مفصول نهائي أو منقول = متقفل
                'is_active'   => in_array($valid['status'], Student::LOGIN_STATUSES, true),
            ];

            if (!empty($valid['password'])) {
                $userData['password'] = $valid['password'];
            }

            $user->update($userData);

            $student->update([
                'national_id'       => $valid['national_id'] ?? null,
                'birth_governorate' => $derived['governorate'],
                'gender'            => $derived['gender'],
                'phone'             => $valid['phone'] ?? null,
                'status'            => $valid['status'],
                'enrollment_date'   => $valid['enrollment_date'] ?? null,
                'address'           => $valid['address'] ?? null,
                'notes'             => $valid['notes'] ?? null,
            ]);

            // حسابات أولياء الأمور بتتبع حالة أبنائهم
            foreach ($student->guardians()->with('user')->get() as $guardian) {
                $guardian->syncAccountStatus();
            }
        });

        session()->forget('students.edit.back');

        return redirect()->route('students.show', $student)
            ->with('success', 'Student updated successfully.');
    }

    public function destroy(Request $request, Student $student)
    {
        $request->validate([
            'admin_password' => ['required', 'current_password'],
        ]);

        // مسح الحساب بيمسح صف الطالب وروابطه مع أولياء الأمور تلقائيًا (cascade)
        $student->user->delete();

        return redirect()->route('students.index')
            ->with('success', 'Student deleted successfully.');
    }

    // ---------- helpers ----------

    // لو الرقم القومي موجود، التاريخ والنوع والمحافظة بيتحسبوا منه (السيرفر مش الفورم)
    private function derive(array $valid): array
    {
        $parsed = EgyptianNationalId::parse($valid['national_id'] ?? null);

        return [
            'birth_date'  => $parsed['birth_date'] ?? ($valid['birth_date'] ?? null),
            'gender'      => $parsed['gender'] ?? ($valid['gender'] ?? null),
            'governorate' => $parsed['governorate_code'] ?? null,
        ];
    }

    private function nationalIdRule(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) {
            if (EgyptianNationalId::parse((string) $value) === null) {
                $fail('The national ID is not valid.');
            }
        };
    }
}
