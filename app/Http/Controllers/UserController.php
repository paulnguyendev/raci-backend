<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;

class UserController extends Controller
{
    /**
     * Get all active users.
     */
    public function index(): JsonResponse
    {
        $users = User::where('is_active', true)
            ->select('id', 'full_name', 'email', 'role', 'avatar_url')
            ->orderBy('full_name')
            ->get();

        return response()->json([
            'data' => $users,
        ]);
    }

    /**
     * Get a specific user.
     */
    public function show(User $user): JsonResponse
    {
        return response()->json([
            'data' => $user->only(['id', 'full_name', 'email', 'role', 'avatar_url']),
        ]);
    }
}

