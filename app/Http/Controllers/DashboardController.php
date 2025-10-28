<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $users = User::orderBy('first_name')->get();
        
        return Inertia::render('Dashboard', [
            'user' => $request->user(),
            'users' => $users
        ]);
    }
}
