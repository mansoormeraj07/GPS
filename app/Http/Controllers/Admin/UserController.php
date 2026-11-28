<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Super Admin: see every user on the platform and enable/disable accounts. */
class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search'));
        $companyUid = (string) $request->query('company');
        $role = Role::tryFrom((string) $request->query('role'));

        $users = User::query()
            ->with('company:id,uid,name')
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->when($companyUid !== '', fn ($q) => $q->whereHas('company', fn ($c) => $c->where('uid', $companyUid)))
            ->when($role, fn ($q, $r) => $q->where('role', $r->value))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', [
            'area' => 'admin',
            'users' => $users,
            'companies' => Company::orderBy('name')->get(['uid', 'name']),
            'search' => $search,
            'companyUid' => $companyUid,
            'role' => $role,
        ]);
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => 'You cannot disable your own account.']);
        }

        $user->is_active = ! $user->is_active;
        $user->save();

        Audit::log($user->is_active ? 'user.enabled' : 'user.disabled', $user, companyId: $user->company_id);

        return back()->with('success', "{$user->name} is now ".($user->is_active ? 'enabled' : 'disabled').'.');
    }
}
