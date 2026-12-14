@extends('layouts.admin')

@section('title', 'Tambah Akun')

@section('content')
    <div class="mb-6">
        <a href="{{ route('admin.users.index') }}" class="text-sm font-bold text-blue-900 hover:text-emerald-700"><i class="fa-solid fa-arrow-left mr-1"></i>Kembali ke Kelola Akun</a>
        <h1 class="mt-3 text-3xl font-extrabold text-blue-950">Tambah Akun Petugas</h1>
        <p class="mt-2 text-sm text-slate-600">Akun baru tanpa peran pilihan akan dibuat sebagai Petugas.</p>
    </div>
    @include('admin.users.form', ['action' => route('admin.users.store'), 'method' => 'POST', 'user' => null])
@endsection
