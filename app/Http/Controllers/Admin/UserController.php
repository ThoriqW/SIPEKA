<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pegawai;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * Daftar semua user.
     */
    public function index(Request $request)
    {
        $query = User::query()->with('pegawai');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nip', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%")
                  ->orWhereHas('pegawai', fn($pq) => $pq->where('nama', 'like', "%{$search}%"));
            });
        }

        $userList = $query->orderBy('name')->paginate(15)->withQueryString();

        return view('admin.user.index', compact('userList'));
    }

    /**
     * Form tambah user.
     */
    public function create()
    {
        // Ambil pegawai yang belum punya akun user
        $usedNips = User::whereNotNull('nip')->pluck('nip')->toArray();
        $pegawaiList = Pegawai::whereNotIn('nip', $usedNips)
            ->orderBy('nama')
            ->get();

        return view('admin.user.create', compact('pegawaiList'));
    }

    /**
     * Simpan user baru.
     */
    public function store(Request $request)
    {
        $rules = [
            'password' => 'required|string|min:6|confirmed',
            'role' => 'required|in:admin,user',
        ];

        if ($request->role === 'user') {
            // User biasa: NIP harus dari pegawai existing
            $rules['nip'] = [
                'required', 'string', 'size:18',
                Rule::unique('users', 'nip')->whereNotNull('nip'),
                'exists:pegawai,nip',
            ];
            $rules['username'] = 'nullable';
        } else {
            // Admin: bisa dengan username custom
            $rules['username'] = $this->usernameRules();
            $rules['nip'] = 'nullable';
        }

        $validated = $request->validate($rules);

        if ($validated['role'] === 'user') {
            $pegawai = Pegawai::where('nip', $validated['nip'])->first();
            $name = $pegawai->nama;
            $nip = $validated['nip'];
        } else {
            $name = 'Admin ' . $validated['username'];
            $nip = $validated['username'];
        }

        User::create([
            'name' => $name,
            'nip' => $nip,
            'email' => null,
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'is_active' => true,
        ]);

        return redirect()->route('admin.user.index')
            ->with('success', 'User berhasil ditambahkan.');
    }

    /**
     * Form edit user.
     */
    public function edit(User $user)
    {
        $pegawai = $user->pegawai;
        return view('admin.user.edit', compact('user', 'pegawai'));
    }

    /**
     * Update user.
     */
    public function update(Request $request, User $user)
    {
        $isSelf = $user->id === auth()->id();

        // Username hanya diproses untuk akun admin yang tetap admin. User biasa
        // memakai NIP pegawai, sehingga NIP/username-nya tidak boleh berubah.
        $resultingRole = $isSelf ? $user->role : $request->input('role');
        $canEditUsername = $user->role === User::ROLE_ADMIN
            && $resultingRole === User::ROLE_ADMIN;

        $rules = [
            'password' => 'nullable|string|min:6|confirmed',
            // Role tidak dikirim form self-edit (readonly), jadi tidak wajib
            // untuk akun sendiri. Untuk user lain, role tetap wajib.
            'role' => $isSelf ? 'nullable' : 'required|in:admin,user',
            'is_active' => 'boolean',
        ];

        if ($canEditUsername) {
            $rules['username'] = $this->usernameRules($user);
        }

        $validated = $request->validate($rules);

        $data = [];

        // Proteksi: admin tidak bisa mengubah role/status dirinya sendiri
        if (!$isSelf) {
            $data['role'] = $validated['role'];
            $data['is_active'] = $request->boolean('is_active');
        }

        // Username admin tersimpan di kolom nip — kolom yang dipakai login.
        if ($canEditUsername) {
            $data['nip'] = $validated['username'];
        }

        // Hanya update password jika diisi
        if (!empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        $message = 'User berhasil diperbarui.';
        if ($isSelf) {
            $message = 'Profil berhasil diperbarui.';
        }

        return redirect()->route('admin.user.index')
            ->with('success', $message);
    }

    /**
     * Hapus user.
     */
    public function destroy(User $user)
    {
        // Cegah admin menghapus dirinya sendiri
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }

        $user->delete();

        return redirect()->route('admin.user.index')
            ->with('success', 'User berhasil dihapus.');
    }

    /**
     * Aturan username admin.
     *
     * Username admin disimpan di kolom `nip`, karena login memakai kolom itu.
     * Username baru tidak boleh berbentuk NIP 18 digit maupun sama dengan NIP
     * pegawai, agar tidak bertabrakan dengan akun user biasa / relasi pegawai.
     * Nilai lama yang tidak diubah dibiarkan agar akun lama tidak terkunci.
     */
    private function usernameRules(?User $ignore = null): array
    {
        $unique = Rule::unique('users', 'nip');

        if ($ignore) {
            $unique->ignore($ignore->id);
        }

        return [
            'bail',
            'required',
            'string',
            'max:255',
            $unique,
            function ($attribute, $value, $fail) use ($ignore) {
                if (!is_string($value)) {
                    return;
                }

                if ($ignore && $value === $ignore->nip) {
                    return;
                }

                if (preg_match('/^\d{18}$/', $value)) {
                    $fail('Username tidak boleh berupa 18 digit (format NIP).');
                    return;
                }

                if (Pegawai::where('nip', $value)->exists()) {
                    $fail('Username tidak boleh sama dengan NIP pegawai.');
                }
            },
        ];
    }
}
