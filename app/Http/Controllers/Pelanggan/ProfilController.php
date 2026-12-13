<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class ProfilController extends Controller
{
    public function index()
    {
        $pelanggan = Auth::guard('pelanggan')->user();
        return view('pelanggan.profil', compact('pelanggan'));
    }

    public function update(Request $request)
    {
        $pelanggan = Auth::guard('pelanggan')->user();

        $input = $request->all();
        if (isset($input['telepon'])) {
            $cleanPhone = preg_replace('/[^0-9]/', '', $input['telepon']);
            if (str_starts_with($cleanPhone, '62')) {
                $cleanPhone = '0' . substr($cleanPhone, 2);
            } elseif (str_starts_with($cleanPhone, '8')) {
                $cleanPhone = '0' . $cleanPhone;
            }
            $input['telepon'] = $cleanPhone;
        }
        if (isset($input['nama'])) {
            $input['nama'] = trim(preg_replace('/\s+/', ' ', $input['nama']));
        }
        $request->merge($input);

        $request->validate([
            'nama'     => 'required|string|min:3|max:100',
            'telepon'  => 'required|string|min:10|max:15|regex:/^[0-9]+$/|unique:pelanggan,telepon,' . $pelanggan->id_pelanggan . ',id_pelanggan',
            'password' => 'nullable|confirmed|min:8|max:64|regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).+$/',
        ], [
            'nama.min'       => 'Nama lengkap minimal 3 karakter.',
            'telepon.min'    => 'Nomor WhatsApp minimal 10 digit angka.',
            'telepon.max'    => 'Nomor WhatsApp maksimal 15 digit angka.',
            'telepon.regex'  => 'Nomor WhatsApp hanya boleh berisi angka.',
            'telepon.unique' => 'Nomor WhatsApp sudah digunakan oleh akun lain.',
            'password.min'   => 'Kata sandi minimal 8 karakter.',
            'password.max'   => 'Kata sandi maksimal 64 karakter.',
            'password.regex' => 'Password harus mengandung huruf besar, huruf kecil, dan angka.',
        ]);

        $pelanggan->nama = ucwords(strtolower($request->nama));
        $pelanggan->telepon = $request->telepon;

        if ($request->filled('password')) {
            $pelanggan->password = $request->password;
        }

        $pelanggan->save();

        return back()->with('success', 'Profil berhasil diperbarui!');
    }
}
