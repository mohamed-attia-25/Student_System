<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AdminController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));

        $admins = User::where('role', 'admin')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('first_name', 'like', "%{$search}%")
                      ->orWhere('second_name', 'like', "%{$search}%")
                      ->orWhere('third_name', 'like', "%{$search}%")
                      ->orWhere('fourth_name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderByRaw('email = ? desc', [config('app.super_admin_email')])
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.index', compact('admins', 'search'));
    }

    public function show(User $admin)
    {
        $this->ensureAdmin($admin);

        return view('admin.show', compact('admin'));
    }

    public function create()
    {
        return view('admin.create');
    }

    public function store(Request $request)
    {
        $valid = $request->validate([
            'first_name'     => ['required', 'string', 'max:50'],
            'second_name'    => ['required', 'string', 'max:50'],
            'third_name'     => ['required', 'string', 'max:50'],
            'fourth_name'    => ['required', 'string', 'max:50'],
            'name'           => ['nullable', 'string', 'max:50'],
            'birth_date'     => ['nullable', 'date', 'before:today'],
            'email'          => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password'       => ['required', 'confirmed', Password::defaults()],
            'admin_password' => ['required', 'current_password'], // باسورد السوبر أدمن
        ]);

        $user = new User([
            'name'        => ($valid['name'] ?? null) ?: $valid['first_name'],
            'first_name'  => $valid['first_name'],
            'second_name' => $valid['second_name'],
            'third_name'  => $valid['third_name'],
            'fourth_name' => $valid['fourth_name'],
            'birth_date'  => $valid['birth_date'] ?? null,
            'email'       => $valid['email'],
            'password'    => $valid['password'], // الكاست 'hashed' بيشفرها
        ]);
        // من السيرفر مش من الفورم
        $user->role = 'admin';
        $user->is_active = true;
        $user->save();

        return redirect()->route('admins.index')->with('success', 'Admin added successfully.');
    }

    public function edit(User $admin)
    {
        $this->ensureAdmin($admin);

        return view('admin.edit', compact('admin'));
    }

    public function update(Request $request, User $admin)
    {
        $this->ensureAdmin($admin);

        $valid = $request->validate([
            'first_name'     => ['required', 'string', 'max:50'],
            'second_name'    => ['required', 'string', 'max:50'],
            'third_name'     => ['required', 'string', 'max:50'],
            'fourth_name'    => ['required', 'string', 'max:50'],
            'name'           => ['nullable', 'string', 'max:50'],
            'birth_date'     => ['nullable', 'date', 'before:today'],
            'email'          => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($admin->id)],
            'password'       => ['nullable', 'confirmed', Password::defaults()],
            'is_active'      => ['nullable', 'boolean'],
            'admin_password' => ['required', 'current_password'],
        ]);

        // إيميل السوبر أدمن ثابت، وإلا هيفقد الصلاحية
        if ($admin->isSuperAdmin() && strtolower($valid['email']) !== strtolower($admin->email)) {
            return back()->withInput()->withErrors(['email' => 'The main admin email cannot be changed.']);
        }

        $admin->fill([
            'name'        => ($valid['name'] ?? null) ?: $valid['first_name'],
            'first_name'  => $valid['first_name'],
            'second_name' => $valid['second_name'],
            'third_name'  => $valid['third_name'],
            'fourth_name' => $valid['fourth_name'],
            'birth_date'  => $valid['birth_date'] ?? null,
            'email'       => $valid['email'],
        ]);

        if (!empty($valid['password'])) {
            $admin->password = $valid['password'];
        }

        // السوبر أدمن ما ينفعش يتقفل حسابه
        if (!$admin->isSuperAdmin()) {
            $admin->is_active = $request->boolean('is_active');
        }

        $admin->save();

        return redirect()->route('admins.show', $admin)->with('success', 'Admin updated successfully.');
    }

    public function destroy(Request $request, User $admin)
    {
        $this->ensureAdmin($admin);

        $request->validate([
            'admin_password' => ['required', 'current_password'],
        ]);

        if ($admin->isSuperAdmin() || $admin->id === $request->user()->id) {
            return back()->withErrors(['delete' => 'The main admin account cannot be deleted.']);
        }

        $admin->delete();

        return redirect()->route('admins.index')->with('success', 'Admin deleted successfully.');
    }

    // الراوت ده للأدمنز بس، مش لأي يوزر (مدرس مثلاً)
    private function ensureAdmin(User $user): void
    {
        abort_unless($user->role === 'admin', 404);
    }
}
