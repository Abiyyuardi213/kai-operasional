@extends('layouts.app')

@section('title', 'Edit Pengguna | PT KAI Operasional')
@section('page_title', 'Edit Pengguna: ' . $user->name)

@section('content')
    <div class="card">
        <div class="card-header bg-kai-navy">
            <h3 class="card-title mb-0"><i class="fas fa-user-edit mr-2"></i>Form Edit Pengguna</h3>
        </div>
        <form action="{{ route('admin.users.update', $user) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="card-body">
                @include('user._form', ['user' => $user])
            </div>
            <div class="card-footer">
                <div class="d-flex justify-content-between align-items-center">
                    <a href="{{ route('admin.users.index') }}" class="btn btn-secondary btn-sm">
                        <i class="fas fa-arrow-left mr-1"></i> Kembali
                    </a>
                    <button type="submit" class="btn btn-kai-orange btn-sm">
                        <i class="fas fa-save mr-1"></i> Perbarui Pengguna
                    </button>
                </div>
            </div>
        </form>
    </div>
@endsection
