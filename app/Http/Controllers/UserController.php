<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;

class UserController extends Controller
{
    public function index()
    {
        $this->authorizeManagement();

        $users = User::orderBy('id')->get()->map(function ($user) {
            return [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'role' => $user->role ?? 'cashier',
                'is_active' => (bool) $user->is_active,
            ];
        });

        return Inertia::render('Users/Index', [
            'users' => $users,
            'summary' => [
                'admin' => $users->where('role', 'admin')->count(),
                'cashier' => $users->where('role', 'cashier')->count(),
                'pelanggan' => $users->where('role', 'pelanggan')->count(),
                'inactive' => $users->where('is_active', false)->count(),
            ],
            'currentUserId' => auth()->id(),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizeManagement();
        $validated = $this->validatedUser($request);

        $user = User::create([
            ...$validated,
            'password' => Hash::make($validated['password']),
            'is_active' => true,
        ]);
        $user->email_verified_at = now();
        $user->save();

        return redirect()->route('users.index')->with('success', 'Akun berhasil ditambahkan.');
    }

    public function update(Request $request, User $user)
    {
        $this->authorizeManagement();
        $validated = $this->validatedUser($request, $user);
        $this->protectAdministrator($user, $validated['role'], $validated['is_active']);

        $user->fill(collect($validated)->except('password')->all());
        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }
        $user->save();

        return redirect()->route('users.index')->with('success', 'Akun berhasil diperbarui.');
    }

    public function updateRole(Request $request, User $user)
    {
        $this->authorizeManagement();

        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);
        $this->protectAdministrator($user, $user->role, (bool) $validated['is_active']);

        $user->update([
            'is_active' => $validated['is_active'],
        ]);

        return redirect()->route('users.index')->with('success', 'Status akun berhasil diperbarui.');
    }

    private function validatedUser(Request $request, ?User $user = null): array
    {
        $allowedRoles = $user?->isAdmin()
            ? ['admin', 'cashier', 'pelanggan']
            : ['cashier', 'pelanggan'];

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user?->id),
            ],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in($allowedRoles)],
            'is_active' => $user ? ['required', 'boolean'] : ['sometimes', 'boolean'],
            'password' => [
                $user ? 'nullable' : 'required',
                'string',
                'confirmed',
                Password::defaults(),
            ],
        ]);
    }

    private function protectAdministrator(User $user, string $role, bool $isActive): void
    {
        if ($user->isAdmin() && $user->id === auth()->id() && ($role !== 'admin' || !$isActive)) {
            abort(403, 'Akun admin yang sedang digunakan tidak dapat dinonaktifkan atau diubah rolenya.');
        }

        if (
            $user->isAdmin()
            && $user->is_active
            && ($role !== 'admin' || !$isActive)
            && User::where('role', 'admin')->where('is_active', true)->count() <= 1
        ) {
            abort(403, 'Setidaknya satu akun admin aktif harus dipertahankan.');
        }
    }

    protected function authorizeManagement(): void
    {
        if (!auth()->user()?->isAdmin()) {
            abort(403, 'Hanya admin yang dapat mengelola pengguna.');
        }
    }
}
