<?php

namespace App\Http\Controllers;

use App\Jobs\Registerjop;

use Illuminate\Http\Request;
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

      
        dispatch(new Registerjop($request->all()) );

      
        return response()->json([
            'message' => 'User registration is being processed'
        ], 202);
    }
    }

