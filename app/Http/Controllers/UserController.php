<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

class UserController extends Controller
{
   public function register(RegisterRequest $request)
   {
       $user = DB::transaction(function () use ($request) 
       {
        $user = User::create($request->validated());
        $user->wallet()->create(['balance' => 0]);
        return $user;
       });
       
       $token=$user->createToken('auth_token')->plainTextToken;

     return response()->json([
        'message'=>'User Register Successfully ',
        'user'=>$user,
        'token'=> $token
     ],201 );
   }

   public function login(LoginRequest $request)
   {
       $validatedData= $request->validated(); 

        $user = User::where('phone', $validatedData['phone'])->first();
        
        if (! $user || ! Hash::check($validatedData['password'], $user->password))
        {
        return response()->json([
            'message' => 'Invalid phone or password.',
        ], 401);
        }

        $token=$user->createToken('auth_token')->plainTextToken;
    
        return response()->json([
        'message'=>' login Successfully' ,
        'user'=>$user,
        'token'=> $token],200);
    }

    public function dashboardLogin(LoginRequest $request)
    {
        $validatedData= $request->validated();

        $user = User::where('phone', $validatedData['phone'])->first();
        
        if (! $user || ! Hash::check($validatedData['password'], $user->password)) {
        return response()->json([
            'message' => 'Invalid phone or password.',
        ], 401);
    }
      
      if ($user->role !== 'admin') {
        return response()->json([
            'message' => 'Access denied. Dashboard is for admins only.',
        ], 403);
    }

    $token=$user->createToken('dashboard_token')->plainTextToken;

        return response()->json([
        'message'=>' login Successfully' ,
        'user'=>$user,
        'token'=> $token],200);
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
