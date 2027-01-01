<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;

class UserController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $users = User::query()->latest('id');
        if ($request->filled('search')) {
            $users->whereAny(['name', 'email', 'phone', 'role'], 'like', '%'.$request->string('search')->trim().'%');
        }

        return UserResource::collection($users->paginate(max(1, min(100, $request->integer('per_page', 20))))->withQueryString());
    }

    public function store(StoreUserRequest $request): UserResource
    {
        return new UserResource(User::query()->create($request->validated()));
    }

    public function show(User $user): UserResource
    {
        return new UserResource($user);
    }

    public function update(StoreUserRequest $request, User $user): UserResource
    {
        $details = $request->validated();
        if (! $request->filled('password')) {
            unset($details['password']);
        }

        DB::transaction(function () use ($user, $details, $request): void {
            $user->fill($details);
            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }
            if ($user->isDirty(['password', 'role'])) {
                $tokens = $user->tokens();
                $currentToken = $request->user()->currentAccessToken();
                if ($request->user()->is($user) && $currentToken instanceof PersonalAccessToken) {
                    $tokens->whereKeyNot($currentToken->getKey());
                }
                $tokens->delete();
            }
            $user->save();
        });

        return new UserResource($user);
    }

    public function destroy(Request $request, User $user): Response
    {
        abort_if($request->user()->is($user), 403, 'You cannot delete your own account.');

        DB::transaction(function () use ($user): void {
            $user->tokens()->delete();
            $user->delete();
        });

        return response()->noContent();
    }
}
