<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $users = User::with('company')
            ->when($request->search, fn($q) =>
                $q->where(fn($w) => $w->where('name', 'like', "%{$request->search}%")
                    ->orWhere('last_name', 'like', "%{$request->search}%")
                    ->orWhere('phone', 'like', "%{$request->search}%")
                    ->orWhere('email', 'like', "%{$request->search}%"))
            )
            ->when($request->role, fn($q) =>
                $q->where('role', $request->role)
            )
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function create(): View
    {
        $companies = Company::where('status', 'approved')->orderBy('name')->get();
        return view('admin.users.form', compact('companies'));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name'       => 'required|string|max:255',
            'last_name'  => 'nullable|string|max:255',
            'phone'      => ['nullable', new \App\Rules\UzPhone],
            'email'      => 'required|email|unique:users,email',
            'role'       => 'required|in:admin,producer,owner,user,client',
            'lang'       => 'required|in:uz,ru,en',
            // An operator works for a company; without one every page is closed to them.
            'company_id' => ['nullable', 'required_if:role,user', 'exists:companies,id'],
            'password'   => ['required', Password::min(8)],
        ]);

        $companyId = $this->resolveCompanyId($request->role, $request->company_id);

        User::create([
            'name'       => $request->name,
            'last_name'  => $request->last_name,
            'phone'      => $request->phone,
            'email'      => $request->email,
            'role'       => $request->role,
            'lang'       => $request->lang,
            'company_id' => $companyId,
            'password'   => $request->password,
        ]);

        return redirect()->route('admin.users.index')
            ->with('success', "«{$request->name}» qo'shildi");
    }

    public function edit(User $user): View
    {
        // Their own company is listed whatever its status: otherwise saving would unlink them.
        $companies = Company::where('status', 'approved')->when($user->company_id, fn ($q, $id) => $q->orWhere('id', $id))->orderBy('name')->get();
        return view('admin.users.form', compact('user', 'companies'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $request->validate([
            'name'       => 'required|string|max:255',
            'last_name'  => 'nullable|string|max:255',
            'phone'      => ['nullable', new \App\Rules\UzPhone],
            'email'      => "required|email|unique:users,email,{$user->id}",
            'role'       => 'required|in:admin,producer,owner,user,client',
            'lang'       => 'required|in:uz,ru,en',
            // An operator works for a company; without one every page is closed to them.
            'company_id' => ['nullable', 'required_if:role,user', 'exists:companies,id'],
            'password'   => ['nullable', Password::min(8)],
        ]);

        $data = [
            'name'       => $request->name,
            'last_name'  => $request->last_name,
            'phone'      => $request->phone,
            'email'      => $request->email,
            'role'       => $request->role,
            'lang'       => $request->lang,
            'company_id' => $this->resolveCompanyId($request->role, $request->company_id),
        ];

        if ($request->filled('password')) {
            $data['password'] = $request->password;
        }

        if ($user->is($request->user()) && $data['role'] !== 'admin') {
            return back()->withInput()->withErrors(['role' => "O'z rolingizni o'zgartira olmaysiz."]);
        }
        if ($error = $this->leavesCompanyWithoutOwner($user, $data['role'], $data['company_id'])) {
            return back()->withInput()->withErrors(['role' => $error]);
        }

        $user->update($data);

        // A new password or role must not leave old sessions open.
        if ($user->wasChanged(['password', 'role', 'company_id'])) {
            $user->signOutEverywhere($user->is($request->user()) ? $request->session()->getId() : null);
        }

        return redirect()->route('admin.users.index')
            ->with('success', "«{$request->name}» yangilandi");
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return redirect()->back()->with('error', "O'z hisobingizni o'chira olmaysiz");
        }

        if ($error = $this->leavesCompanyWithoutOwner($user)) {
            return back()->with('error', $error);
        }

        $name = $user->name;
        DB::transaction(function () use ($user) {
            // Leads and repairs stay with the company's owner; anything else goes to this admin.
            $user->handOverTo($user->company?->users()->where('role', 'owner')->whereKeyNot($user->id)->first() ?? auth()->user());
            $user->delete();
        });

        return redirect()->route('admin.users.index')
            ->with('success', "«{$name}» o'chirildi");
    }

    /** Nobody else could manage the company, pay for it or hear about its requests. */
    private function leavesCompanyWithoutOwner(User $user, ?string $role = null, ?string $companyId = null): ?string
    {
        if ($user->role !== 'owner' || !$user->company || ($role === 'owner' && $companyId === $user->company_id)) {
            return null;
        }

        return $user->company->users()->where('role', 'owner')->whereKeyNot($user->id)->exists()
            ? null
            : "«{$user->company->displayName()}» egasiz qoladi. Avval kompaniyaga boshqa egani biriktiring.";
    }

    /**
     * admin and producer must never be linked to a company.
     * owner and user may be linked to one company.
     */
    private function resolveCompanyId(string $role, ?string $companyId): ?string
    {
        if (in_array($role, ['admin', 'producer'], true)) {
            return null;
        }

        return $companyId ?: null;
    }
}
