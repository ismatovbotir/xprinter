<?php

namespace App\Http\Controllers\Marketplace;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\UzPhone;
use App\Services\Leads;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class TeamController extends Controller
{
    private function ownerCompany()
    {
        return auth()->user()->company;
    }

    public function index()
    {
        $company = $this->ownerCompany();
        $operators = $company->users()
            ->where('role', 'user')
            ->latest()
            ->get();

        return view('marketplace.team.index', compact('company', 'operators'));
    }

    public function create()
    {
        $company = $this->ownerCompany();
        return view('marketplace.team.create', compact('company'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        User::create([
            'role'        => 'user',
            'company_id'  => $this->ownerCompany()->id,
            'permissions' => array_values($data['permissions'] ?? []),
        ] + $data);

        return redirect()->route('marketplace.team.index')
            ->with('success', __('cabinet.operator_added'));
    }

    public function edit(User $user)
    {
        $this->authorizeOperator($user);

        return view('marketplace.team.edit', ['company' => $this->ownerCompany(), 'operator' => $user]);
    }

    public function update(Request $request, User $user)
    {
        $this->authorizeOperator($user);
        $data = $this->validated($request, $user);

        // Permissions the form doesn't offer (not in use, or not for this company) stay as they were.
        $hidden = array_diff($user->permissions ?? array_keys(User::PERMISSIONS), $this->ownerCompany()->grantablePermissions());
        $data['permissions'] = array_values(array_unique([...($data['permissions'] ?? []), ...$hidden]));

        $newPassword = filled($data['password'] ?? null);
        if (! $newPassword) {
            unset($data['password']);
        }
        $user->update($data);

        if ($newPassword) {
            $user->signOutEverywhere();
        }

        return redirect()->route('marketplace.team.index')->with('success', __('staff.updated'));
    }

    private function validated(Request $request, ?User $user = null): array
    {
        $data = $request->validate([
            'name'          => ['required', 'string', 'max:255'],
            'last_name'     => ['nullable', 'string', 'max:255'],
            'phone'         => ['nullable', new UzPhone],
            'email'         => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'password'      => [$user ? 'nullable' : 'required', Password::defaults(), 'confirmed'],
            'lang'          => ['required', 'in:uz,ru,en'],
            'permissions'   => ['nullable', 'array'],
            'permissions.*' => [Rule::in($this->ownerCompany()->grantablePermissions())],
        ]);
        $data['phone'] = filled($data['phone'] ?? null) ? Leads::normalizePhone($data['phone']) : null;

        return $data;
    }

    /** Only an operator of the owner's own company. */
    private function authorizeOperator(User $user): void
    {
        abort_unless($user->role === 'user' && $user->company_id === $this->ownerCompany()->id, 403);
    }

    public function destroy(User $user)
    {
        $owner   = auth()->user();
        $this->authorizeOperator($user);

        DB::transaction(function () use ($user, $owner) {
            // Transfer all user_id references to the owner
            DB::table('addresses')->where('user_id', $user->id)->update(['user_id' => $owner->id]);
            DB::table('contacts')->where('user_id', $user->id)->update(['user_id' => $owner->id]);
            DB::table('rates')->where('user_id', $user->id)->update(['user_id' => $owner->id]);
            DB::table('leads')->where('assigned_user_id', $user->id)->update(['assigned_user_id' => $owner->id]);
            DB::table('service_requests')->where('assigned_user_id', $user->id)->update(['assigned_user_id' => $owner->id]);

            $user->delete();
        });

        return redirect()->route('marketplace.team.index')
            ->with('success', __('cabinet.operator_deleted'));
    }
}
