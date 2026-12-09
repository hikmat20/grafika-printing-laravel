<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\OptimizedImage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    public function edit(): View
    {
        return view('admin.profile', ['user' => auth()->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = auth()->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'avatar_path' => ['nullable', 'string', 'max:255'],
            'avatar_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_avatar' => ['nullable', 'boolean'],
            'current_password' => ['nullable', Rule::requiredIf($request->filled('password')), 'string'],
            'password' => ['nullable', 'string', 'min:8', 'max:255', 'confirmed'],
        ], [
            'required' => ':attribute wajib diisi.',
            'max' => ':attribute maksimal :max karakter.',
            'email' => 'Format email tidak valid.',
            'unique' => 'Email sudah dipakai pengguna lain.',
            'image' => 'Avatar harus berupa gambar.',
            'mimes' => 'Format avatar harus JPG, PNG, atau WEBP.',
            'min' => ':attribute minimal :min karakter.',
            'confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ], [
            'name' => 'Nama',
            'email' => 'Email',
            'avatar_file' => 'Avatar',
            'current_password' => 'Kata sandi saat ini',
            'password' => 'Kata sandi baru',
        ]);

        if (! empty($validated['password'])) {
            if (! Hash::check($validated['current_password'] ?? '', $user->password)) {
                throw ValidationException::withMessages([
                    'current_password' => 'Kata sandi saat ini tidak benar.',
                ]);
            }
        }

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
        ];

        if (! empty($validated['password'])) {
            $data['password'] = $validated['password'];
        }

        if (! empty($validated['remove_avatar'])) {
            $this->deleteAvatarFile($user->avatar);
            $data['avatar'] = null;
        } elseif ($request->hasFile('avatar_file')) {
            $this->deleteAvatarFile($user->avatar);
            $data['avatar'] = 'storage/'.OptimizedImage::store($request->file('avatar_file'), 'avatars', 256);
        }

        $user->update($data);

        return back()->with('status', 'Profil akun diperbarui.');
    }

    private function deleteAvatarFile(?string $path): void
    {
        if ($path && str_starts_with($path, 'storage/')) {
            Storage::disk('public')->delete(Str::after($path, 'storage/'));
        }
    }
}
