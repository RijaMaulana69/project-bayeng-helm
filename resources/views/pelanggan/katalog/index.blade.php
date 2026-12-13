@extends('layouts.pelanggan')
@section('title', 'Katalog Helm Resmi - Bayeng Putra Kuningan')

@section('content')
<div class="bg-[#f6f7f9] min-h-screen">
    {{-- Livewire Reactive Katalog Filter (E-Commerce Sidebar & Quick View) --}}
    <livewire:katalog-filter />
</div>
@endsection
