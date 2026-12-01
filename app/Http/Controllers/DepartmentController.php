<?php

namespace App\Http\Controllers;

use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DepartmentController extends Controller
{
    public function index(Request $request)
    {
        // نحفظ الصفحة اللي جينا منها (غير صفحات الأقسام نفسها) عشان زرار Cancel
        $prev = url()->previous();
        if (!str_starts_with($prev, url('/departments'))) {
            session(['departments.index.back' => $prev]);
        }
        $back = session('departments.index.back', route('dashboard'));

        $search = trim((string) $request->query('search', ''));

        $departments = Department::with(['specializations' => fn ($q) => $q->orderBy('name')])
            ->withCount('specializations')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhereHas('specializations', fn ($s) => $s->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('departments.index', compact('departments', 'search', 'back'));
    }

    public function create()
    {
        return view('departments.create');
    }

    public function store(Request $request)
    {
        $valid = $request->validate([
            'name'     => ['required', 'string', 'max:100', 'unique:departments,name'],
            'password' => ['required', 'current_password'], // لازم باسورد حسابك قبل الإضافة
        ]);

        Department::create(['name' => $valid['name']]);

        return redirect()->route('departments.index')
            ->with('success', 'Department added successfully.');
    }

    public function show(Department $department)
    {
        // نرجع للاندكس (بنفس البحث) أو لأي صفحة برا الأقسام جينا منها
        $prev = url()->previous();
        $isIndex = parse_url($prev, PHP_URL_PATH) === '/departments';
        if ($isIndex || !str_starts_with($prev, url('/departments'))) {
            session(['departments.show.back' => $prev]);
        }
        $back = session('departments.show.back', route('departments.index'));

        $department->load(['specializations' => fn ($q) => $q->orderBy('name')]);

        return view('departments.show', compact('department', 'back'));
    }

    public function edit(Department $department)
    {
        $prev = url()->previous();
        if (!str_starts_with($prev, route('departments.edit', $department))) {
            session(['departments.edit.back' => $prev]);
        }
        $back = session('departments.edit.back', route('departments.show', $department));

        $department->load(['specializations' => fn ($q) => $q->orderBy('name')]);

        return view('departments.edit', compact('department', 'back'));
    }

    public function update(Request $request, Department $department)
    {
        $valid = $request->validate([
            'name'     => ['required', 'string', 'max:100', Rule::unique('departments', 'name')->ignore($department->id)],
            'password' => ['required', 'current_password'], // باسورد قبل الحفظ
        ]);
    
        $department->update(['name' => $valid['name']]);
    
        return redirect()->route('departments.show', $department)
            ->with('success', 'Department updated successfully.');
    }

    public function destroy(Request $request, Department $department)
    {
        $request->validate([
            'password' => ['required', 'current_password'], // لازم باسورد قبل الحذف
        ]);

        // مسح القسم بيمسح تخصصاته معاه
        $department->specializations()->delete();
        $department->delete();

        return redirect()->route('departments.index')
            ->with('success', 'Department deleted successfully.');
    }
}
