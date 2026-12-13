<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Toko;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PengaturanController extends Controller
{
    public function index()
    {
        $toko = Toko::first();

        return view('admin.pengaturan.index', [
            'toko'       => $toko,
            'pengaturan' => $toko,
        ]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'nama_toko' => 'required|string|max:255',
            'alamat'    => 'required|string|max:500',
            'telepon'   => 'required|string|max:20',
            'logo'      => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'nama_toko.required' => 'Nama toko wajib diisi.',
            'alamat.required'    => 'Alamat toko wajib diisi.',
            'telepon.required'   => 'Nomor telepon wajib diisi.',
            'logo.image'         => 'File logo harus berupa gambar.',
            'logo.mimes'         => 'Format logo harus JPG, PNG, atau WebP.',
            'logo.max'           => 'Ukuran logo maksimal 2 MB.',
        ]);

        $toko = Toko::first();

        $data = [
            'nama_toko' => trim($validated['nama_toko']),
            'alamat'    => trim($validated['alamat']),
            'telepon'   => trim($validated['telepon']),
        ];

        if ($request->hasFile('logo')) {
            if ($toko && $toko->logo && str_starts_with($toko->logo, 'uploads/toko/') && is_file(public_path($toko->logo))) {
                @unlink(public_path($toko->logo));
            }

            $logo = $request->file('logo');
            $logoName = 'logo_' . time() . '.' . $logo->getClientOriginalExtension();
            $logo->move(public_path('uploads/toko'), $logoName);
            $data['logo'] = 'uploads/toko/' . $logoName;
        }

        if ($toko) {
            $toko->update($data);
        } else {
            $toko = Toko::create($data);
        }

        $user = Auth::guard('web')->user();
        ActivityLog::log('update_pengaturan', 'Mengubah pengaturan toko: ' . $toko->nama_toko, 'user', $user->id_user, $user->username);

        return redirect()->route('admin.pengaturan')
            ->with('success', 'Pengaturan toko berhasil disimpan.');
    }
}
