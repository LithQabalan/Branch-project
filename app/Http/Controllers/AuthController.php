<?php

namespace App\Http\Controllers;




use App\Jobs\Registerjop;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation Error',
                'errors' => $validator->errors()
            ], 422);
        }

        $data = $validator->validated();
        $otp = rand(100000, 999999);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        Registerjop::dispatch([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'otp' => $otp
        ]);
     


        return response()->json([
            'message' => 'User registered successfully. A verification code has been sent to your email.',
            'user_id' => $user->id
        ], 201);
    }
}

