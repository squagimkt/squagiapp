<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        
        // Redirecionar collaborators/designers para /colab/services (dashboard deles)
        if ($user && in_array($user->role, ['colab', 'collaborator', 'designer'])) {
            return redirect('/colab/services');
        }
        
        $users = User::orderBy('first_name')->get();
        
        return Inertia::render('Dashboard', [
            'user' => $user,
            'users' => $users
        ]);
    }
}
