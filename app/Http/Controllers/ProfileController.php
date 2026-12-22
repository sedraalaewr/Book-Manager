<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
      public function show()
    {
        return response()->json(Auth::user());
    }

    public function update(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        if ($request->has('phone')) {
            $request->merge([
                'phone' => preg_replace('/[\s\-]/', '', (string) $request->phone),
            ]);
        }

        $data = $request->validate([
            'name'    => ['sometimes', 'required', 'string', 'max:100'],
            'phone'   => ['sometimes', 'required', 'regex:/^[0-9]{8,15}$/',
                          Rule::unique('users')->ignore($user->id)],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        $user->update($data);

        return response()->json($user);
    }

    public function changePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'max:30', 'confirmed'],
        ]);

        /** @var User $user */
        $user = Auth::user();

        $user->update(['password' => $data['password']]);

        $user->tokens()
            ->where('id', '!=', $user->currentAccessToken()->id)
            ->delete();

        return response()->json(['message' => 'Password changed successfully.']);
    }
}
 