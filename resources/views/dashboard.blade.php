@extends('layouts.admin')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('content')

    <div class="mb-4">
        <h4 class="fw-bold">Dashboard</h4>
        <p class="text-muted">
            Selamat datang di HPP License Server.
        </p>
    </div>

    <div class="row g-3">

        <div class="col-md-3">
            <div class="card stat-card shadow-sm">
                <div class="card-body">
                    <p class="text-muted mb-2">Total Lisensi</p>
                    <h3 class="fw-bold">0</h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card stat-card shadow-sm">
                <div class="card-body">
                    <p class="text-muted mb-2">Lisensi Aktif</p>
                    <h3 class="fw-bold text-success">0</h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card stat-card shadow-sm">
                <div class="card-body">
                    <p class="text-muted mb-2">Sudah Diaktivasi</p>
                    <h3 class="fw-bold text-primary">0</h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card stat-card shadow-sm">
                <div class="card-body">
                    <p class="text-muted mb-2">Lisensi Dicabut</p>
                    <h3 class="fw-bold text-danger">0</h3>
                </div>
            </div>
        </div>

    </div>

    <div class="card border-0 shadow-sm mt-4">
        <div class="card-body">
            <h5 class="fw-bold">Informasi Sistem</h5>
            <p class="text-muted mb-0">
                Sistem pengelolaan lisensi aplikasi Kalkulator HPP.
            </p>
        </div>
    </div>

@endsection
