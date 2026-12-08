<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(): View
    {
        return view('admin.users.index', [
            'users' => User::query()->orderByDesc('is_admin')->orderBy('name')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.users.form', ['user' => new User(), 'modules' => User::ADMIN_MODULES]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateUser($request, true);
        $permissions = $this->permissions($validated);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'is_admin' => $request->boolean('is_admin'),
        ]);
        $user->admin_permissions = $request->boolean('is_admin') ? $permissions : [];
        $user->save();

        return redirect()->route('admin.users.index')->with('status', 'Akun pengguna ditambahkan.');
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', ['user' => $user, 'modules' => User::ADMIN_MODULES]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $this->validateUser($request, false, $user);
        $isAdmin = $user->is_super_admin || $request->boolean('is_admin');

        if ($user->is(auth()->user()) && ! $isAdmin) {
            return back()->withErrors(['is_admin' => 'Anda tidak dapat menonaktifkan akun yang sedang digunakan.'])->withInput();
        }

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'is_admin' => $isAdmin,
        ];
        if (filled($validated['password'] ?? null)) {
            $data['password'] = $validated['password'];
        }
        $user->fill($data);
        if (! $user->is_super_admin) {
            $user->admin_permissions = $isAdmin ? $this->permissions($validated) : [];
        }
        $user->save();

        return redirect()->route('admin.users.index')->with('status', 'Akun pengguna diperbarui.');
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->is(auth()->user())) {
            return back()->withErrors(['user' => 'Akun yang sedang digunakan tidak dapat dihapus.']);
        }
        if ($user->is_super_admin) {
            abort(403, 'Akun superadmin tidak dapat dihapus dari sini.');
        }

        $user->delete();

        return back()->with('status', 'Akun pengguna dihapus.');
    }

    private function validateUser(Request $request, bool $creating, ?User $user = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user?->id)],
            'password' => [$creating ? 'required' : 'nullable', 'string', 'min:8', 'max:255'],
            'is_admin' => ['nullable', 'boolean'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(array_keys(User::ADMIN_MODULES))],
        ], [
            'required' => ':attribute wajib diisi.',
            'email' => 'Format email tidak valid.',
            'unique' => 'Email sudah digunakan akun lain.',
            'min' => 'Kata sandi minimal :min karakter.',
        ], [
            'name' => 'nama',
            'email' => 'email',
            'password' => 'kata sandi',
        ]);
    }

    private function permissions(array $validated): array
    {
        return array_values(array_unique(array_merge(
            ['dashboard'],
            array_intersect($validated['permissions'] ?? [], array_keys(User::ADMIN_MODULES))
        )));
    }
}
