<?php

namespace App\Http\Controllers\Api;

use App\Actions\SaveCompanyUser;
use App\Http\Controllers\Controller;
use App\Http\Requests\CompanyUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/** /api/v1/users – a Company Admin manages the users of THEIR OWN company. */
class UserController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', User::class);

        return UserResource::collection(
            User::inCompany($request->user()->company_id)->orderBy('name')->paginate(50)
        );
    }

    public function store(CompanyUserRequest $request, SaveCompanyUser $save): JsonResponse
    {
        Gate::authorize('create', User::class);

        $user = $save->create($request->user()->company, $request->validated());

        return (new UserResource($user))->response()->setStatusCode(201);
    }

    public function show(Request $request, string $user): UserResource
    {
        $target = $this->find($request, $user);
        Gate::authorize('view', $target);

        return new UserResource($target);
    }

    public function update(CompanyUserRequest $request, SaveCompanyUser $save, string $user): UserResource
    {
        $target = $this->find($request, $user);
        Gate::authorize('update', $target);

        return new UserResource($save->update($request->user(), $target, $request->validated()));
    }

    /** Deactivates the user (they can no longer log in) and removes their API tokens. */
    public function destroy(Request $request, SaveCompanyUser $save, string $user): JsonResponse
    {
        $target = $this->find($request, $user);
        Gate::authorize('delete', $target);

        $save->update($request->user(), $target, ['is_active' => false]);
        $target->tokens()->delete();

        return response()->json(null, 204);
    }

    /** 404 if the user does not exist OR belongs to another company. */
    private function find(Request $request, string $uid): User
    {
        return User::inCompany($request->user()->company_id)->where('uid', $uid)->firstOrFail();
    }
}
