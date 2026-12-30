@extends('layouts.app')

@section('title', 'Edit Stasiun | PT KAI Operasional')
@section('page_title', 'Edit Stasiun: ' . $station->name)

@section('content')
    <div class="card">
        <div class="card-header bg-kai-navy">
            <h3 class="card-title mb-0"><i class="fas fa-edit mr-2"></i>Form Edit Stasiun</h3>
        </div>
        <form action="{{ route('master.stasiun.update', $station) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="card-body">
                @include('master.stasiun._form', ['station' => $station])
            </div>
            <div class="card-footer">
                <div class="d-flex justify-content-between align-items-center">
                    <a href="{{ route('master.stasiun') }}" class="btn btn-secondary btn-sm">
                        <i class="fas fa-arrow-left mr-1"></i> Kembali
                    </a>
                    <button type="submit" class="btn btn-kai-orange btn-sm">
                        <i class="fas fa-save mr-1"></i> Perbarui Stasiun
                    </button>
                </div>
            </div>
        </form>
    </div>
@endsection
