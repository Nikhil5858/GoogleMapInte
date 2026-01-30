<?php

namespace App\Http\Controllers;

use App\Models\Users;
use Illuminate\Http\Request;

class UsersController extends Controller
{
    public function index()
    {
        $users = Users::latest()->get();

        return view('user', compact('users'));
    }

    public function create()
    {
        return view('useradd');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'required|string',
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
        ]);

        Users::create($request->only([
            'name', 'address', 'latitude', 'longitude',
        ]));

        return redirect()->route('users.index')->with('success', 'User added');
    }

    public function edit(Users $user)
    {
        return view('useredit', compact('user'));
    }

    public function update(Request $request, Users $user)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'required|string',
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
        ]);

        $user->update($request->only([
            'name', 'address', 'latitude', 'longitude',
        ]));

        return redirect()->route('users.index')->with('success', 'User updated');
    }

    public function destroy(Users $user)
    {
        $user->delete();

        return redirect()
            ->route('users.index')
            ->with('success', 'User deleted successfully');
    }
}
