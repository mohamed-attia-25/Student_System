<?php

namespace App\Http\Controllers;

use App\Models\Guardian;
use App\Models\User;
use App\Services\GuardianLinker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use App\Support\EgyptianNationalId;
use Illuminate\Validation\ValidationException;

class ParentController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));

        $parents = Guardian::with('user')
            ->withCount('students')
            ->when($search !== '', function ($query) use ($search) {
                $like = '%' . addcslashes($search, '%_\\') . '%';

                $query->where(function ($q) use ($like) {
                    $q->where('phone', 'like', $like)
                      ->orWhere('occupation', 'like', $like)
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
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('parent.index', compact('parents', 'search'));
    }

    public function create()
    {
        if (!str_contains(url()->previous(), '/parents/create')) {
            session(['parents.back' => url()->previous()]);
        }

        return view('parent.create');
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

            // بيانات ولي الأمر (الأربعة إجباريين)
            'national_id' => ['required', 'digits:14', 'unique:parents,national_id', $this->nationalIdRule(), $this->adultRule()],
            'birth_date'  => ['required', 'date', 'before_or_equal:' . now()->subYears(18)->toDateString()],
            'gender'      => ['required', Rule::in(['male', 'female'])],
            'phone'       => ['required', 'string', 'max:20'],
            'occupation'  => ['nullable', 'string', 'max:100'],
            'address'     => ['nullable', 'string', 'max:500'],
            'notes'       => ['nullable', 'string', 'max:2000'],

            // الأبناء (اختياري)
            'student_ids'   => ['nullable', 'array'],
            'student_ids.*' => ['integer', 'distinct', 'exists:students,id'],
        ], [
            'birth_date.before_or_equal' => 'The parent must be at least 18 years old.',
        ]);

        $derived = $this->derive($valid);

        $guardian = DB::transaction(function () use ($valid, $derived, $linker) {
            $user = User::create([
                'name'        => ($valid['name'] ?? null) ?: $valid['first_name'],
                'first_name'  => $valid['first_name'],
                'second_name' => $valid['second_name'],
                'third_name'  => $valid['third_name'],
                'fourth_name' => $valid['fourth_name'],
                'birth_date'  => $derived['birth_date'],
                'email'       => $valid['email'],
                'password'    => $valid['password'], // الكاست 'hashed' بيشفرها
                'role'        => 'parent',           // من السيرفر مش من الفورم
                'is_active'   => true,
            ]);

            $guardian = $user->guardian()->create([
                'national_id'       => $valid['national_id'],
                'birth_governorate' => $derived['governorate'],
                'gender'            => $derived['gender'],
                'phone'             => $valid['phone'],
                'occupation'        => $valid['occupation'] ?? null,
                'address'           => $valid['address'] ?? null,
                'notes'             => $valid['notes'] ?? null,
            ]);

            $linker->linkStudents($guardian, $valid['student_ids'] ?? []);

            return $guardian;
        });

        session()->forget('parents.back');

        return redirect()->route('parents.show', $guardian)
            ->with('success', 'Parent added successfully.');
    }

    public function show(Guardian $parent)
    {
        $prev = url()->previous();
        $isIndex = parse_url($prev, PHP_URL_PATH) === '/parents';
        if ($isIndex || !str_starts_with($prev, url('/parents'))) {
            session(['parents.show.back' => $prev]);
        }
        $back = session('parents.show.back', route('parents.index'));

        $parent->load(['user', 'students.user']);

        return view('parent.show', ['guardian' => $parent, 'back' => $back]);
    }

    public function edit(Guardian $parent)
    {
        $prev = url()->previous();
        if (!str_starts_with($prev, route('parents.edit', $parent))) {
            session(['parents.edit.back' => $prev]);
        }
        $back = session('parents.edit.back', route('parents.show', $parent));

        $parent->load('user');

        return view('parent.edit', ['guardian' => $parent, 'back' => $back]);
    }

    public function update(Request $request, Guardian $parent)
    {
        $user = $parent->user;

        $valid = $request->validate([
            // بيانات الحساب
            'first_name'  => ['required', 'string', 'max:50'],
            'second_name' => ['required', 'string', 'max:50'],
            'third_name'  => ['required', 'string', 'max:50'],
            'fourth_name' => ['required', 'string', 'max:50'],
            'name'        => ['nullable', 'string', 'max:50'],
            'email'       => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password'    => ['nullable', 'confirmed', Password::defaults()], // فاضي = نسيب القديم

            // بيانات ولي الأمر (الأربعة إجباريين)
            'national_id' => ['required', 'digits:14', Rule::unique('parents', 'national_id')->ignore($parent->id), $this->nationalIdRule(), $this->adultRule()],
            'birth_date'  => ['required', 'date', 'before_or_equal:' . now()->subYears(18)->toDateString()],
            'gender'      => ['required', Rule::in(['male', 'female'])],
            'phone'       => ['required', 'string', 'max:20'],
            'occupation'  => ['nullable', 'string', 'max:100'],
            'address'     => ['nullable', 'string', 'max:500'],
            'notes'       => ['nullable', 'string', 'max:2000'],

            // باسورد الأدمن لتأكيد التعديل
            'admin_password' => ['required', 'current_password'],
        ], [
            'birth_date.before_or_equal' => 'The parent must be at least 18 years old.',
        ]);

        $derived = $this->derive($valid);

        // مينفعش النوع الجديد يتعارض مع علاقة موجودة (أب/أم)
        $conflicting = $derived['gender'] === 'male' ? 'mother' : 'father';
        if ($parent->students()->wherePivot('relationship', $conflicting)->exists()) {
            throw ValidationException::withMessages([
                'national_id' => "This parent is linked to a student as a {$conflicting}. Unlink them first to change the gender.",
            ]);
        }

        DB::transaction(function () use ($valid, $derived, $parent, $user) {
            $userData = [
                'name'        => ($valid['name'] ?? null) ?: $valid['first_name'],
                'first_name'  => $valid['first_name'],
                'second_name' => $valid['second_name'],
                'third_name'  => $valid['third_name'],
                'fourth_name' => $valid['fourth_name'],
                'birth_date'  => $derived['birth_date'],
                'email'       => $valid['email'],
            ];

            if (!empty($valid['password'])) {
                $userData['password'] = $valid['password'];
            }

            // ملحوظة: is_active مش بيتعدل من هنا، لأنه بيتحدد من حالة الأبناء
            $user->update($userData);

            $parent->update([
                'national_id'       => $valid['national_id'],
                'birth_governorate' => $derived['governorate'],
                'gender'            => $derived['gender'],
                'phone'             => $valid['phone'],
                'occupation'        => $valid['occupation'] ?? null,
                'address'           => $valid['address'] ?? null,
                'notes'             => $valid['notes'] ?? null,
            ]);
        });

        session()->forget('parents.edit.back');

        return redirect()->route('parents.show', $parent)
            ->with('success', 'Parent updated successfully.');
    }

    public function destroy(Request $request, Guardian $parent)
    {
        $request->validate([
            'admin_password' => ['required', 'current_password'],
        ]);

        // مسح الحساب بيمسح صف ولي الأمر وروابطه مع الأبناء تلقائيًا (cascade)
        $parent->user->delete();

        return redirect()->route('parents.index')
            ->with('success', 'Parent deleted successfully.');
    }

     // ---------- helpers ----------

    // التاريخ والنوع والمحافظة بيتحسبوا من الرقم القومي (السيرفر مش الفورم)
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

        // ولي الأمر لازم يكون 18 سنة أو أكتر (السن بيتحسب من الرقم القومي)
    private function adultRule(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) {
            $parsed = EgyptianNationalId::parse((string) $value);

            // لو الرقم أصلًا غلط، قاعدة nationalIdRule هي اللي بتبلّغ
            if ($parsed === null) {
                return;
            }

            if ($parsed['birth_date']->greaterThan(now()->startOfDay()->subYears(18))) {
                $fail('The parent must be at least 18 years old.');
            }
        };
    }
}

