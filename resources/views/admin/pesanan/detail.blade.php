@extends('layouts.admin')

@section('title', 'Pesanan ' . $pesanan->no_pesanan)
@section('page-title', 'Detail Pesanan')

@section('content')
    @livewire('admin.pesanan-detail', ['pesananId' => $pesanan->id_pesanan])
@endsection
