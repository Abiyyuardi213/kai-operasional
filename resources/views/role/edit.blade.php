@extends('layouts.app')

@section('title', 'Edit Peran | PT KAI Operasional')
@section('page_title', 'Edit Peran: ' . $role->display_name)

@section('content')
    <div class="card">
        <div class="card-header bg-kai-navy">
            <h3 class="card-title mb-0"><i class="fas fa-edit mr-2"></i>Form Edit Peran</h3>
        </div>
        <form action="{{ route('admin.roles.update', $role) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="card-body">
                @include('role._form', ['role' => $role])
            </div>
            <div class="card-footer">
                <div class="d-flex justify-content-between align-items-center">
                    <a href="{{ route('admin.roles.index') }}" class="btn btn-secondary btn-sm">
                        <i class="fas fa-arrow-left mr-1"></i> Kembali
                    </a>
                    <button type="submit" class="btn btn-kai-orange btn-sm">
                        <i class="fas fa-save mr-1"></i> Perbarui Peran
                    </button>
                </div>
            </div>
        </form>
    </div>
@endsection
