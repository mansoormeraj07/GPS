<?php

namespace App\Http\Controllers\Client;

use App\Actions\SaveCompanyUser;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\CompanyUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Company Admin: manage the users of THEIR OWN company.
 * Every lookup is limited to the admin's company_id, and every action is checked by UserPolicy.
 */
class UserController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $users = User::inCompany($request->user()->company_id)->orderBy('name')->paginate(20);

        return view('client.users.index', ['area' => 'client', 'users' => $users, 'company' => $request->user()->company]);
    }

    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('client.users.form', ['area' => 'client', 'user' => new User, 'roles' => Role::companyRoles()]);
    }

    public function store(CompanyUserRequest $request, SaveCompanyUser $save): RedirectResponse
    {
        Gate::authorize('create', User::class);

        $user = $save->create($request->user()->company, $request->validated());

        return redirect()->route('client.users.index')->with('success', "{$user->name} can now log in.");
    }

    public function edit(Request $request, string $user): View
    {
        $target = $this->findInMyCompany($request, $user);
        Gate::authorize('update', $target);

        return view('client.users.form', ['area' => 'client', 'user' => $target, 'roles' => Role::companyRoles()]);
    }

    public function update(CompanyUserRequest $request, SaveCompanyUser $save, string $user): RedirectResponse
    {
        $target = $this->findInMyCompany($request, $user);
        Gate::authorize('update', $target);

        $save->update($request->user(), $target, $request->validated());

        return redirect()->route('client.users.index')->with('success', 'User saved.');
    }

    /** "Delete" = deactivate. The user can no longer log in; their history stays. */
    public function destroy(Request $request, SaveCompanyUser $save, string $user): RedirectResponse
    {
        $target = $this->findInMyCompany($request, $user);
        Gate::authorize('delete', $target);

        $save->update($request->user(), $target, ['is_active' => false]);

        return redirect()->route('client.users.index')->with('success', "{$target->name} has been deactivated.");
    }

    /** 404 if the user does not exist OR belongs to another company. */
    private function findInMyCompany(Request $request, string $uid): User
    {
        return User::inCompany($request->user()->company_id)->where('uid', $uid)->firstOrFail();
    }
}
