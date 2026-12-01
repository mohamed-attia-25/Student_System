<?php

namespace App\Http\Controllers;

use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function adminDashboard()
    {
        $admins = User::where("role", "admin")->get();
        $subjects = Subject::all();
        $teachers = Teacher::all();
        return view("admin.dashboard", [
            "admins" => $admins,
            "subjects" => $subjects,
            "teachers" => $teachers,
        ]);
    }

    public function teacherDashboard()
    {
        return view("teacher.dashboard");
    }

    public function studentDashboard()
    {
        return view("student.dashboard");
    }

    public function parentDashboard()
    {
        return view("parent.dashboard");
    }
}
