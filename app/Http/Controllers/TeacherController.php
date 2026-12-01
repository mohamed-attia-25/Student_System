<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class TeacherController extends Controller
{
    private const LOGIN_STATUSES = ['active', 'on_leave'];

    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');

        if (!array_key_exists($status, Teacher::STATUSES)) {
            $status = '';
        }

        $teachers = Teacher::with(['user', 'department', 'specialization'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('teacher_code', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%")
                      ->orWhereHas('department', fn ($d) => $d->where('name', 'like', "%{$search}%"))
                      ->orWhereHas('specialization', fn ($s) => $s->where('name', 'like', "%{$search}%"))
                      ->orWhereHas('user', function ($u) use ($search) {
                          $u->where('name', 'like', "%{$search}%")
                            ->orWhere('first_name', 'like', "%{$search}%")
                            ->orWhere('second_name', 'like', "%{$search}%")
                            ->orWhere('third_name', 'like', "%{$search}%")
                            ->orWhere('fourth_name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                      });
                });
            })
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('teacher.index', compact('teachers', 'search', 'status'));
    }

    public function create()
    {
        if (!str_contains(url()->previous(), '/teachers/create')) {
            session(['teachers.back' => url()->previous()]);
        }

        $departments = Department::with('specializations')->orderBy('name')->get();

        return view('teacher.create', compact('departments'));
    }

    public function store(Request $request)
    {
        $valid = $request->validate([
            // بيانات الحساب
            'first_name'  => ['required', 'string', 'max:50'],
            'second_name' => ['required', 'string', 'max:50'],
            'third_name'  => ['required', 'string', 'max:50'],
            'fourth_name' => ['required', 'string', 'max:50'],
            'name'        => ['nullable', 'string', 'max:50'],
            'birth_date'  => ['nullable', 'date', 'before:today'],
            'email'       => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password'    => ['required', 'confirmed', Password::defaults()],

            // بيانات المدرس
            'phone'             => ['nullable', 'string', 'max:20'],
            'gender'            => ['nullable', Rule::in(['male', 'female'])],

            // التخصص لازم يكون تابع للقسم المختار
            'department_id'     => ['nullable', 'exists:departments,id'],
            'specialization_id' => [
                'nullable',
                Rule::exists('specializations', 'id')->where('department_id', $request->input('department_id')),
            ],
            'qualification'     => ['nullable', Rule::in(Teacher::QUALIFICATIONS)],

            'hire_date'         => ['nullable', 'date'],
            'address'           => ['nullable', 'string', 'max:500'],
            'emergency_contact' => ['nullable', 'string', 'max:20'],
            'notes'             => ['nullable', 'string', 'max:2000'],
        ]);

        // الاتنين يتعملوا مع بعض، ولو واحد فشل الاتنين يتلغوا
        $teacher = DB::transaction(function () use ($valid) {
            $user = User::create([
                'name'        => ($valid['name'] ?? null) ?: $valid['first_name'],
                'first_name'  => $valid['first_name'],
                'second_name' => $valid['second_name'],
                'third_name'  => $valid['third_name'],
                'fourth_name' => $valid['fourth_name'],
                'birth_date'  => $valid['birth_date'] ?? null,
                'email'       => $valid['email'],
                'password'    => $valid['password'], // الكاست 'hashed' في موديل User بيشفرها
                'role'        => 'teacher',  // من السيرفر مش من الفورم
                'is_active'   => true,
            ]);

            // الحالة بتاخد 'active' من الـ default في الداتابيز
            return $user->teacher()->create(Arr::only($valid, [
                'phone', 'gender', 'department_id', 'specialization_id', 'qualification',
                'hire_date', 'address', 'emergency_contact', 'notes',
            ]));
        });

        session()->forget('teachers.back');

        return redirect()->route('teachers.index')
            ->with('success', "Teacher added successfully. Teacher code: {$teacher->teacher_code}");
    }

    public function show(Teacher $teacher)
    {
        // زرار Back يرجع للصفحة اللي جينا منها (الاندكس بنفس البحث مثلاً)
        $prev = url()->previous();
        $isIndex = parse_url($prev, PHP_URL_PATH) === '/teachers';
        if ($isIndex || !str_starts_with($prev, url('/teachers'))) {
            session(['teachers.show.back' => $prev]);
        }
        $back = session('teachers.show.back', route('teachers.index'));

        $teacher->load(['user', 'department', 'specialization']);

        return view('teacher.show', compact('teacher', 'back'));
    }

    public function edit(Teacher $teacher)
    {
        // Cancel يرجع للصفحة اللي جينا منها (مش صفحة التعديل نفسها)
        $prev = url()->previous();
        if (!str_starts_with($prev, route('teachers.edit', $teacher))) {
            session(['teachers.edit.back' => $prev]);
        }
        $back = session('teachers.edit.back', route('teachers.show', $teacher));

        $teacher->load(['user', 'department', 'specialization']);
        $departments = Department::with('specializations')->orderBy('name')->get();

        return view('teacher.edit', compact('teacher', 'departments', 'back'));
    }


    public function update(Request $request, Teacher $teacher)
    {
        $user = $teacher->user;

        $valid = $request->validate([
            // بيانات الحساب
            'first_name'  => ['required', 'string', 'max:50'],
            'second_name' => ['required', 'string', 'max:50'],
            'third_name'  => ['required', 'string', 'max:50'],
            'fourth_name' => ['required', 'string', 'max:50'],
            'name'        => ['nullable', 'string', 'max:50'],
            'birth_date'  => ['nullable', 'date', 'before:today'],
            'email'       => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password'    => ['nullable', 'confirmed', Password::defaults()], // اختياري: فاضي = نسيب القديم

            // بيانات المدرس
            'phone'             => ['nullable', 'string', 'max:20'],
            'gender'            => ['nullable', Rule::in(['male', 'female'])],
            'department_id'     => ['nullable', 'exists:departments,id'],
            'specialization_id' => [
                'nullable',
                Rule::exists('specializations', 'id')->where('department_id', $request->input('department_id')),
            ],
            'qualification'     => ['nullable', Rule::in(Teacher::QUALIFICATIONS)],
            'status'            => ['required', Rule::in(array_keys(Teacher::STATUSES))],
            'hire_date'         => ['nullable', 'date'],
            'address'           => ['nullable', 'string', 'max:500'],
            'emergency_contact' => ['nullable', 'string', 'max:20'],
            'notes'             => ['nullable', 'string', 'max:2000'],

            // باسورد الأدمن لتأكيد التعديل
            'admin_password'    => ['required', 'current_password'],
        ]);

        DB::transaction(function () use ($valid, $teacher, $user) {
            $userData = [
                'name'        => ($valid['name'] ?? null) ?: $valid['first_name'],
                'first_name'  => $valid['first_name'],
                'second_name' => $valid['second_name'],
                'third_name'  => $valid['third_name'],
                'fourth_name' => $valid['fourth_name'],
                'birth_date'  => $valid['birth_date'] ?? null,
                'email'       => $valid['email'],
                // نشط وفي إجازة = الحساب شغال، غير كده = متقفل
                'is_active'   => in_array($valid['status'], self::LOGIN_STATUSES, true),
            ];

            if (!empty($valid['password'])) {
                $userData['password'] = $valid['password']; // الكاست 'hashed' بيشفرها
            }

            $user->update($userData);

            $teacher->fill(Arr::only($valid, [
                'phone', 'gender', 'department_id', 'specialization_id', 'qualification',
                'hire_date', 'address', 'emergency_contact', 'notes',
            ]));
            $teacher->status = $valid['status'];
            $teacher->save();
        });

        session()->forget('teachers.edit.back');

        return redirect()->route('teachers.show', $teacher)
            ->with('success', 'Teacher updated successfully.');
    }


    public function destroy(Request $request, Teacher $teacher)
    {
        $request->validate([
            'admin_password' => ['required', 'current_password'], // باسورد قبل الحذف
        ]);

        // مسح الحساب بيمسح صف المدرس معاه تلقائياً (cascade في الداتابيز)
        $teacher->user->delete();

        return redirect()->route('teachers.index')
            ->with('success', 'Teacher deleted successfully.');
    }

}
