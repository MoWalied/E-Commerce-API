<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AdminController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'secret_code' => 'required|string' 
        ]);

        if ($data['secret_code'] !== env('ADMIN_REGISTER_CODE')) {
            return response()->json(['mg' => 'Unauthorized to register as admin'], 403);
        }

        $data['password'] = Hash::make($data['password']);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => 'admin'
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'mg' => 'Admin registered successfully',
            'user' => $user,
            'token' => $token
        ]);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email|max:255',
            'password' => 'required|string|min:8'
        ]);

        $user = User::where('email', $data['email'])->first();

        if (!$user || !Hash::check($data['password'], $user->password)) {
            return response()->json(['mg' => 'Invalid']);
        }

        if ($user->role !== 'admin') {
            return response()->json(['mg' => 'Unauthorized - not admin'], 403);
        }

        $token = $user->createToken('auth_token')->plainTextToken;
        return response()->json([
            'mg' => 'Admin logged in successfully',
            'user' => $user,
            'token' => $token
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['mg' => 'Admin logged out successfully']);
    }
}
