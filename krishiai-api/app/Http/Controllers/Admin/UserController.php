<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\UserRole;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * List platform users for the admin panel.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'search' => ['sometimes', 'string', 'max:100'],
            'role' => ['sometimes', Rule::enum(UserRole::class)],
            'verified' => ['sometimes', 'boolean'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $users = User::query()
            ->with(['division', 'district', 'upazila', 'union'])
            ->when(
                filled($validated['search'] ?? null),
                fn ($query) => $query->where(function ($query) use ($validated): void {
                    $like = '%'.$validated['search'].'%';

                    $query->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhere('phone', 'like', $like)
                        ->orWhere('village', 'like', $like);
                }),
            )
            ->when(
                filled($validated['role'] ?? null),
                fn ($query) => $query->where('role', $validated['role']),
            )
            ->when(
                isset($validated['verified']),
                fn ($query) => $query->where('is_verified_seller', (bool) $validated['verified']),
            )
            ->latest()
            ->paginate($validated['per_page'] ?? 20)
            ->withQueryString();

        return UserResource::collection($users);
    }

    /**
     * Toggle the verified seller badge for a user.
     */
    public function verifySeller(User $user): UserResource
    {
        $user->update(['is_verified_seller' => ! $user->is_verified_seller]);

        return new UserResource($user->refresh()->loadLocation());
    }
}
