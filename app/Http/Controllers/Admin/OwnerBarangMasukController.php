<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class OwnerBarangMasukController extends Controller
{
    public function index(Request $request)
    {
        return redirect()->route('admin.produk.index', array_merge(
            $request->query(),
            ['tab' => 'barang-masuk']
        ));
    }
}
