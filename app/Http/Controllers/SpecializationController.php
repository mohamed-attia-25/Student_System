<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Specialization;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SpecializationController extends Controller
{
    // الرجوع لنفس الصفحة اللي اتبعت منها الطلب (show أو edit)

    public function store(Request $request, Department $department)
    {
        $valid = $request->validate([
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique('specializations', 'name')->where('department_id', $department->id),
            ],
            'password' => ['required', 'current_password'], // باسورد قبل الإضافة
        ]);

        $department->specializations()->create(['name' => $valid['name']]);

        return back()->with('success', 'Specialization added successfully.');
    }

public function update(Request $request, Specialization $specialization)
{
    $valid = $request->validate([
        'name' => [
            'required', 'string', 'max:100',
            Rule::unique('specializations', 'name')
                ->where('department_id', $specialization->department_id)
                ->ignore($specialization->id),
        ],
        'password' => ['required', 'current_password'],
    ]);

    $specialization->update(['name' => $valid['name']]);

    return back()->with('success', 'Specialization updated successfully.');
}

    public function destroy(Request $request, Specialization $specialization)
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $specialization->delete();

        return back()->with('success', 'Specialization deleted successfully.');
    }
}
