<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Http\Resources\WalletRechargeRequestResource;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletRechargeRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class WalletController extends Controller
{
   public function showWallet()
   {
    return response()->json(Auth::user()->wallet, 200);
   }

   public function requestRecharge(Request $request)
{
    $validated = $request->validate([
        'amount' => 'required|numeric|min:0.01|max:99999999.99',
    ]);

    $rechargeRequest = $request->user()
        ->walletRechargeRequests()
        ->create([
            'amount' => $validated['amount'],
            'status' => 'pending',
        ]);

    return response()->json([
        'message' => 'Recharge request submitted successfully',
        'recharge_request' => $rechargeRequest,
    ], 201);
}


public function approveRecharge(int $id)
{
    $rechargeRequest = DB::transaction(function () use ($id) {

        $rechargeRequest = WalletRechargeRequest::where('id', $id)
            ->lockForUpdate()
            ->firstOrFail();

        if ($rechargeRequest->status !== 'pending') {
           abort(409, 'This recharge request has already been processed.');
        }

        $wallet = $rechargeRequest->user->wallet()
            ->lockForUpdate()
            ->firstOrFail();

        $balanceBefore = $wallet->balance;

        $wallet->increment('balance', $rechargeRequest->amount);

        $balanceAfter = $wallet->fresh()->balance;

        $wallet->transactions()->create([
            'type' => 'deposit',
            'amount' => $rechargeRequest->amount,
            'balance_before' => $balanceBefore,
            'balance_after' => $balanceAfter,
        ]);

        $rechargeRequest->update([
            'status' => 'approved',
        ]);

        return $rechargeRequest->fresh();
    });

    return response()->json([
        'message' => 'Recharge request approved successfully',
        'recharge_request' => $rechargeRequest,
    ]);
}

public function rejectRecharge(int $id)
{
    $rechargeRequest = DB::transaction(function () use ($id) {

        $rechargeRequest = WalletRechargeRequest::where('id', $id)
            ->lockForUpdate()
            ->firstOrFail();

        if ($rechargeRequest->status !== 'pending') {
           abort(409, 'This recharge request has already been processed.');
        }

        $rechargeRequest->update([
            'status' => 'rejected',
        ]);

        return $rechargeRequest->fresh();
    });

    return response()->json([
        'message' => 'Recharge request rejected successfully',
        'recharge_request' => $rechargeRequest,
    ]);
}

public function rechargeRequestForUser(Request $request)
{
     $user = $request->user();

    $requests = $user->walletRechargeRequests()->latest()->get();


    return response()->json([
        'message' => 'Recharge requests retrieved successfully',
        'requests' => WalletRechargeRequestResource::collection($requests),
    ]);
}

public function allRechargeRequests(Request $request)
{
    $validated = $request->validate([
        'status' => 'required|in:pending,approved,rejected,all',
    ]);
    $status = $validated['status'];

    if($status==='all'){
      $requests = WalletRechargeRequest::with('user')->latest()
        ->get();
    }
    else{
         $requests = WalletRechargeRequest::with('user')
        ->where('status', $status)
        ->latest()
        ->get();
    }
   
    return response()->json([
        'message' => 'Recharge requests retrieved successfully',
        'status' => $validated['status'],
        'requests' =>  WalletRechargeRequestResource::collection($requests),
    ]);
}

public function index(Request $request)
{
    $query = User::with('wallet')
        ->where('role', 'user');

    if ($request->filled('search')) {
        $search = $request->input('search');

        $query->where(function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
              ->orWhere('phone', 'like', "%{$search}%");
        });
    }

    $users = $query->latest()->get();
    return response()->json([
        'message' => 'Users wallets retrieved successfully',
        'users' =>  UserResource::collection($users),
    ]);
    
}

public function cancelRechargeRequest(Request $request, int $id)
{
    $rechargeRequest = DB::transaction(function () use ($request, $id) {

        $rechargeRequest = $request->user()
            ->walletRechargeRequests()
            ->whereKey($id)
            ->lockForUpdate()
            ->firstOrFail();
    
    if ($rechargeRequest->status !== 'pending') {
        abort(409, 'Only pending requests can be cancelled.');
    }

   $rechargeRequest->delete();
        
    });
    
    return response()->json([
        'message' => 'The recharge request has been successfully cancelled',
    ], 200);
}

}