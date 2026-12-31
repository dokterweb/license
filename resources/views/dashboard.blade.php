@extends('layouts.admin')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('content')

    <div class="mb-4">
        <h4 class="fw-bold mb-1">Dashboard</h4>
        <p class="text-muted mb-0">
            Selamat datang di HPP License Server.
            Berikut ringkasan pengelolaan lisensi.
        </p>
    </div>

    {{-- Statistik Lisensi --}}
    <div class="row g-3">

        <div class="col-md-6 col-xl-3">
            <div class="card stat-card shadow-sm border-0 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-2">Total Lisensi</p>
                            <h3 class="fw-bold mb-0">
                                {{ number_format($totalLicenses) }}
                            </h3>
                        </div>
                        <div class="text-primary fs-1">
                            <i class="fa fa-key"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-xl-3">
            <div class="card stat-card shadow-sm border-0 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-2">Lisensi Aktif</p>
                            <h3 class="fw-bold text-success mb-0">
                                {{ number_format($activeLicenses) }}
                            </h3>
                        </div>
                        <div class="text-success fs-1">
                            <i class="fa fa-check-circle"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-xl-3">
            <div class="card stat-card shadow-sm border-0 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-2">Sudah Diaktivasi</p>
                            <h3 class="fw-bold text-primary mb-0">
                                {{ number_format($activatedLicenses) }}
                            </h3>
                        </div>
                        <div class="text-primary fs-1">
                            <i class="fa fa-mobile-alt"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-xl-3">
            <div class="card stat-card shadow-sm border-0 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-2">Lisensi Dicabut</p>
                            <h3 class="fw-bold text-danger mb-0">
                                {{ number_format($revokedLicenses) }}
                            </h3>
                        </div>
                        <div class="text-danger fs-1">
                            <i class="fa fa-ban"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    {{-- Lisensi Terbaru --}}
    <div class="card border-0 shadow-sm mt-4">

        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <strong>Lisensi Terbaru</strong>

            <a href="{{ route('admin.licenses.index') }}"
               class="btn btn-sm btn-outline-primary">
                Lihat Semua
                <i class="fa fa-arrow-right ms-1"></i>
            </a>
        </div>

        <div class="card-body">

            <div class="table-responsive">
                <table class="table table-hover align-middle">

                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Pembeli</th>
                            <th>Produk</th>
                            <th>Email</th>
                            <th>Status</th>
                            <th>Aktivasi</th>
                            <th>Tanggal Dibuat</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($latestLicenses as $license)
                            <tr>
                                <td>
                                    #{{ $license->id }}
                                </td>

                                <td>
                                    {{ $license->buyer_name ?: '-' }}
                                </td>

                                <td>
                                    {{ $license->product?->name ?: '-' }}
                                </td>

                                <td>
                                    {{ $license->buyer_email ?: '-' }}
                                </td>

                                <td>
                                    @if($license->status === 'active')
                                        <span class="badge bg-success">
                                            Active
                                        </span>
                                    @elseif($license->status === 'suspended')
                                        <span class="badge bg-warning text-dark">
                                            Suspended
                                        </span>
                                    @elseif($license->status === 'revoked')
                                        <span class="badge bg-danger">
                                            Revoked
                                        </span>
                                    @else
                                        <span class="badge bg-secondary">
                                            {{ ucfirst($license->status) }}
                                        </span>
                                    @endif
                                </td>

                                <td>
                                    @if($license->activated_at)
                                        <span class="text-success">
                                            <i class="fa fa-check-circle me-1"></i>
                                            Sudah
                                        </span>
                                    @else
                                        <span class="text-muted">
                                            Belum
                                        </span>
                                    @endif
                                </td>

                                <td>
                                    {{ $license->created_at?->format('d/m/Y H:i') ?? '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7"
                                    class="text-center text-muted py-4">
                                    Belum ada lisensi yang terdaftar.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                </table>
            </div>

        </div>
    </div>

    {{-- Informasi Sistem --}}
    <div class="card border-0 shadow-sm mt-4">
        <div class="card-body">
            <div class="d-flex align-items-center gap-3">
                <div class="text-primary fs-2">
                    <i class="fa fa-server"></i>
                </div>

                <div>
                    <h5 class="fw-bold mb-1">HPP License Server</h5>
                    <p class="text-muted mb-0">
                        Sistem pengelolaan dan validasi lisensi aplikasi.
                    </p>
                </div>
            </div>
        </div>
    </div>

@endsection
