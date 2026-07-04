<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $request->validate([
            'user.username' => 'required|string|unique:users,username',
            'user.email' => 'required|email|unique:users,email',
            'user.password' => 'required|min:6',
        ]);

        $user = User::create([
            'username' => $request->input('user.username'),
            'email' => $request->input('user.email'),
            'password' => Hash::make($request->input('user.password')),
        ]);

        $token = $user->createToken('api')->plainTextToken;
        return response()->json($this->format($user, $token));
    }

    public function login(Request $request)
    {
        $request->validate([
            'user.email' => 'required|email',
            'user.password' => 'required',
        ]);

        $user = User::where('email', $request->input('user.email'))->first();

        if (!$user || !Hash::check($request->input('user.password'), $user->password)) {
            return response()->json(['errors' => ['email or password' => ['is invalid']]], 422);
        }

        $token = $user->createToken('api')->plainTextToken;
        return response()->json($this->format($user, $token));
    }

    public function me(Request $request)
    {
        return response()->json($this->format($request->user()));
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $data = $request->input('user', []);

        if (isset($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        }

        $user->update(array_filter($data, fn($v) => $v !== null));
        return response()->json($this->format($user));
    }

    private function format(User $user, $token = null)
    {
        return ['user' => [
            'username' => $user->username,
            'email' => $user->email,
            'bio' => $user->bio,
            'image' => $user->image,
            'token' => $token,
        ]];
    }
}
