<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index()
    {
        $users = User::with('role')
            ->whereHas('role', function ($query) {
                $query->where('nama_role', '!=', 'owner');
            })
            ->orderBy('nama_lengkap', 'asc')
            ->get();

        $roles = Role::where('nama_role', '!=', 'owner')->get();

        return view('admin.user.index', compact('users', 'roles'));
    }

    public function create()
    {
        $roles = Role::where('nama_role', '!=', 'owner')->get();

        return view('admin.user.create', compact('roles'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_lengkap' => 'required|string|max:255',
            'username'     => ['required', 'string', 'max:255', 'regex:/^[a-zA-Z0-9._-]+$/'],
            'password'     => 'required|confirmed|string|min:8',
            'id_role'      => 'required|exists:' . Role::class . ',id_role',
        ], [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'username.required'     => 'Username wajib diisi.',
            'username.regex'        => 'Username hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.',
            'password.required'     => 'Kata sandi wajib diisi.',
            'password.min'          => 'Kata sandi minimal 8 karakter.',
            'password.confirmed'    => 'Konfirmasi kata sandi tidak cocok.',
            'id_role.required'      => 'Peran wajib dipilih.',
        ]);

        $targetRole = Role::find($validated['id_role']);
        if (! $targetRole || strtolower($targetRole->nama_role) === 'owner') {
            abort(403, 'Peran akses tidak diizinkan.');
        }

        $username = trim($validated['username']);
        $exists = User::whereRaw('LOWER(username) = ?', [strtolower($username)])->exists();

        if ($exists) {
            return redirect()->route('admin.user.create')
                ->withInput()
                ->with('error', 'Username sudah digunakan.');
        }

        $user = User::create([
            'nama_lengkap' => trim($validated['nama_lengkap']),
            'username'     => $username,
            'password'     => Hash::make($validated['password']),
            'id_role'      => $validated['id_role'],
        ]);

        $authUser = Auth::guard('web')->user();
        ActivityLog::log('create_user', 'Menambahkan karyawan: ' . $user->nama_lengkap . ' (' . $user->username . ')', 'user', $authUser->id_user, $authUser->username);

        return redirect()->route('admin.user.index')
            ->with('success', 'Karyawan berhasil ditambahkan.');
    }

    public function edit($id)
    {
        $user = User::with('role')->findOrFail($id);
        if ($user->isOwner()) {
            abort(403, 'Akun pemilik tidak dapat diubah melalui menu karyawan.');
        }

        $roles = Role::where('nama_role', '!=', 'owner')->get();

        return view('admin.user.edit', compact('user', 'roles'));
    }

    public function update(Request $request, $id)
    {
        $user = User::with('role')->findOrFail($id);
        if ($user->isOwner()) {
            abort(403, 'Akun pemilik tidak dapat diubah melalui menu karyawan.');
        }

        $validated = $request->validate([
            'nama_lengkap' => 'required|string|max:255',
            'id_role'      => 'required|exists:' . Role::class . ',id_role',
            'password'     => 'nullable|confirmed|string|min:8',
        ], [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'id_role.required'      => 'Peran wajib dipilih.',
            'password.min'          => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed'    => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $targetRole = Role::find($validated['id_role']);
        if (! $targetRole || strtolower($targetRole->nama_role) === 'owner') {
            abort(403, 'Peran akses tidak diizinkan.');
        }

        $data = [
            'nama_lengkap' => trim($validated['nama_lengkap']),
            'id_role'      => $validated['id_role'],
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        $authUser = Auth::guard('web')->user();
        ActivityLog::log('update_user', 'Mengubah data karyawan: ' . $user->nama_lengkap . ' (' . $user->username . ')', 'user', $authUser->id_user, $authUser->username);

        return redirect()->route('admin.user.index')
            ->with('success', 'Data karyawan berhasil disimpan.');
    }

    public function destroy($id)
    {
        $authUser = Auth::guard('web')->user();

        if ($authUser->id_user == $id) {
            return redirect()->route('admin.user.index')
                ->with('error', 'Tidak dapat menghapus akun sendiri.');
        }

        $user = User::with('role')->findOrFail($id);
        if ($user->isOwner()) {
            abort(403, 'Akun pemilik tidak dapat dihapus.');
        }

        try {
            $nama = $user->nama_lengkap;
            $username = $user->username;
            $user->delete();

            ActivityLog::log('delete_user', 'Menghapus karyawan: ' . $nama . ' (' . $username . ')', 'user', $authUser->id_user, $authUser->username);

            return redirect()->route('admin.user.index')
                ->with('success', 'Karyawan berhasil dihapus.');
        } catch (\Illuminate\Database\QueryException $e) {
            return redirect()->route('admin.user.index')
                ->with('error', 'Karyawan tidak dapat dihapus karena masih terkait dengan data transaksi atau stok.');
        }
    }
}
