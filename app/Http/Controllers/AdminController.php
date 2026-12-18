<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\Plot;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;

class AdminController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('manage-users');

        $farm = $request->user()->farm;

        return view('admin.index', [
            'farm' => $farm,
            'users' => User::where('farm_id', $farm->id)->orderBy('name')->paginate(15, ['*'], 'users_page'),
            'plots' => Plot::orderBy('code')->paginate(15, ['*'], 'plots_page'),
        ]);
    }

    public function storeUser(StoreUserRequest $request)
    {
        Gate::authorize('manage-users');

        $data = $request->validated();

        User::forceCreate([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
            'farm_id' => $request->user()->farm_id,
            'email_verified_at' => now(),
        ]);

        return redirect()->route('admin.index')->with('status', 'Utilisateur créé dans votre exploitation.');
    }

    public function updateUser(UpdateUserRequest $request, User $user)
    {
        Gate::authorize('manage-users');

        if ($user->farm_id !== $request->user()->farm_id) {
            abort(404);
        }

        if ($user->id === $request->user()->id) {
            abort(403, 'Vous ne pouvez pas modifier votre propre rôle.');
        }

        $user->update(['role' => $request->validated('role')]);

        return redirect()->route('admin.index')->with('status', 'Rôle utilisateur mis à jour.');
    }

    public function updateFarm(Request $request)
    {
        Gate::authorize('manage-farm');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'location' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', 'max:80'],
            'area' => ['required', 'numeric', 'min:0.01'],
            'manager_name' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:active,inactive'],
        ]);

        $request->user()->farm->update($data);

        return redirect()->route('admin.index')->with('status', 'Informations de l’exploitation mises à jour.');
    }
}
