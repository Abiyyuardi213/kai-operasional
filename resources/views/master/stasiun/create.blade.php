@extends('layouts.app')

@section('title', 'Tambah Stasiun | PT KAI Operasional')
@section('page_title', 'Tambah Stasiun Baru')

@section('content')
    <div class="card">
        <div class="card-header bg-kai-navy">
            <h3 class="card-title mb-0"><i class="fas fa-plus-circle mr-2"></i>Form Tambah Stasiun</h3>
        </div>
        <form action="{{ route('master.stasiun.store') }}" method="POST">
            @csrf
            <div class="card-body">
                @include('master.stasiun._form')
            </div>
            <div class="card-footer">
                <div class="d-flex justify-content-between align-items-center">
                    <a href="{{ route('master.stasiun') }}" class="btn btn-secondary btn-sm">
                        <i class="fas fa-arrow-left mr-1"></i> Kembali
                    </a>
                    <button type="submit" class="btn btn-kai-primary btn-sm">
                        <i class="fas fa-save mr-1"></i> Simpan Stasiun
                    </button>
                </div>
            </div>
        </form>
    </div>
@endsection
