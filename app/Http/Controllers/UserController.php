<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\PersonalAccessToken;

class UserController extends Controller
{
   public function register(RegisterRequest $request)
   {
      
       $user=User::create($request->validated());
        
       $token=$user->createToken('auth_token')->plainTextToken;

     return response()->json([
        'message'=>'User Register Successfully ',
        'user'=>$user,
        'token'=> $token
     ],201 );
   }

   public function login(Request $request)
   {
    $request->validate([
            'phone'    => ['required', 'string', 'regex:/^\+?[0-9]{8,15}$/', 'exists:users,phone'],
            'password' => ['required', 'string', 'min:8', 'max:20', 'confirmed'],
      ]); 

        if(!Auth::attempt($request->only('phone','password'))){
        return response()->json([
        'message'=>'invalid phone or password ' ],401 );
      }
      
    $user =User::where('phone',$request->input('phone'))->firstOrFail();
    $token=$user->createToken('auth_token')->plainTextToken;
        return response()->json([
        'message'=>' login Successfully' ,
        'user'=>$user,
        'token'=> $token],201);
    }

   public function logout(Request $request)
{
    $token = $request->user()->currentAccessToken();

    if ($token instanceof PersonalAccessToken) {
        $token->delete();
    }

    return response()->json(['message' =>'logout Successfully'],200);
}
  
public function logoutAll(Request $request)
{
    $request->user()->tokens()->delete();

    return response()->json(['message' => 'All devices have been successfully logged out']);
}


}
