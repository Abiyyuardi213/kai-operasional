@extends('layouts.app')

@section('title', $moduleTitle . ' | PT KAI Operasional')
@section('page_title', $moduleTitle)

@section('content')
    <div class="card">
        <div class="card-header bg-kai-navy">
            <h3 class="card-title"><i class="fas fa-tools mr-2"></i>{{ $moduleTitle }}</h3>
        </div>
        <div class="card-body">
            <p class="mb-3 text-muted">
                Halaman ini disiapkan sebagai bagian dari kerangka navigasi AdminLTE PT KAI Operasional dan akan diimplementasikan pada tahap pengembangan modul berikutnya.
            </p>
            <a href="{{ route('dashboard') }}" class="btn btn-kai-primary btn-sm">
                <i class="fas fa-arrow-left mr-1"></i> Kembali ke Dashboard
            </a>
        </div>
    </div>
@endsection
