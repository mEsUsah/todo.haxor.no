<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;

class UsersController extends Controller
{
    public static function index()
    {
        Gate::authorize('viewAny', User::class);
        $users = User::all();

        return view('sections.users.index', [
            'users' => $users]
        );
    }

    protected function create(Request $request)
    {
        Gate::authorize('create', User::class);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = new User;
        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->password = Hash::make($validated['password']);
        $user->privilege_id = 0;
        $user->save();

        return redirect('/users');
    }

    public function edit($id)
    {
        $user = User::findOrFail($id);
        Gate::authorize('update', $user);

        return view('sections.users.edit', ['user' => $user]);
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);
        Gate::authorize('update', $user);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,'.$id],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'privilege_id' => ['required', 'integer', 'min:0', 'max:2'],
        ]);

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->privilege_id = $validated['privilege_id'];

        if (! empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        return redirect('/users')->with('status', 'User updated successfully!');
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);
        Gate::authorize('delete', $user);

        $user->delete();

        return redirect('/users')->with('status', 'User deleted successfully!');
    }
}
