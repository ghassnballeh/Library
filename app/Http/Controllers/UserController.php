<?php

namespace App\Http\Controllers;

use App\Models\User;
use GrahamCampbell\ResultType\Success;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
        // عرض جميع المستخدمين (للمالك)
    public function index()
    {
        return response()->json([
            'success' => true,
            'data' => User::latest()->get(),
        ]);
    }
    public function register(Request $request)
    {
        $data = $request->validate(
        [
      'name'=>'required|string|max:50',
      'phone'=> ['required','regex:/^09[0-9]{8}$/','unique:users,phone'],
      'password'=>'required|string|min:6',
        ]

        ,[
           'phone.regex' => 'Phone must start with 09 and be 10 digits',
           'phone.unique' => 'Phone already registered',
         ]);
         $user = User::create($data);

          return response()->json([
             'success'=>true,
             'message'=>'Registered successfully',
             'data'=> $user,
                                 ],201);
    }

    
    public function login(Request $request)
    {
        $data=$request->validate([
         'phone' =>['required','regex:/^09[0-9]{8}$/'],
         'password' =>'required|string',
         ]);
      $user =User::where('phone',$data['phone'])->first(); 
         
       if(!$user || !Hash::check($data['password'],$user->password))
        {
            return response()->json([
            'success'=>false,
            'message'=> 'Invalid phone or password',
                                    ],401);
        }
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Logged in successfully',
            'data' => ['user' => $user, 'token' => $token],
        ]);
    }
    public function profile(Request $request)
    {
        return response()->json([
            'success' => true,
            'data' => $request->user(),
        ]);
    }
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully',
        ]);
    }

}
