<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\{Rule, ValidationException};

class UserController extends Controller
{
    public function index() { return view('admin.users', ['users' => User::orderBy('name')->get()]); }

    public function store(Request $request)
    {
        $user = User::create($request->validate($this->rules() + ['password' => ['required', 'string', 'min:10', 'max:200']]));

        return back()->with('status', "{$user->name} can now sign in.");
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate($this->rules($user) + ['password' => ['nullable', 'string', 'min:10', 'max:200']]);
        $data['active'] = $request->boolean('active');
        if ($user->is($request->user()) && ($data['role'] !== 'admin' || ! $data['active'])) {
            throw ValidationException::withMessages(['role' => 'You can\'t remove your own admin access. Ask another admin to do it.']);
        }
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $user->update($data);

        return back()->with('status', 'Saved.');
    }

    /** Anyone: change my own password */
    public function password(Request $request)
    {
        $data = $request->validate(['current_password' => ['required', 'current_password'], 'password' => ['required', 'string', 'min:10', 'max:200', 'confirmed']]);
        Auth::logoutOtherDevices($data['current_password']);
        $request->user()->update(['password' => $data['password']]);

        return back()->with('status', 'Your password was changed.');
    }

    private function rules(?User $user = null): array
    {
        return ['name' => ['required', 'string', 'max:120'], 'email' => ['required', 'email', 'max:160', Rule::unique('users')->ignore($user)], 'role' => ['required', Rule::in(array_keys(User::ROLES))]];
    }
}
