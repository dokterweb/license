@extends('layouts.admin')

@section('title', 'Manajemen Lisensi')
@section('page-title', 'Manajemen Lisensi')

@section('content')

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Manajemen Lisensi</h4>
        <p class="text-muted mb-0">
            Kelola License Key pelanggan.
        </p>
    </div>

    <a href="{{ route('admin.licenses.create') }}"
       class="btn btn-primary">
        <i class="fa fa-plus me-1"></i>
        Tambah Lisensi
    </a>
</div>

@if(session('error'))
    <div class="alert alert-danger">
        {{ session('error') }}
    </div>
@endif

<div class="card border-0 shadow-sm">
    <div class="card-body">

        <div class="table-responsive">
            <table class="table table-hover align-middle">

                <thead class="table-light">
                    <tr>
                        <th>No</th>
                        <th>Pembeli</th>
                        <th>Produk</th>
                        <th>Email Google</th>
                        <th>Status</th>
                        <th>Aktivasi</th>
                        <th>Tanggal</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($licenses as $license)

                        @php
                            $isPosKue = $license->product?->code === 'POS_KUE';

                            $isActivated = $isPosKue
                                ? $license->posKueDevices->isNotEmpty()
                                : $license->activation !== null;

                            $activeDevice = $isPosKue
                                ? $license->posKueDevices->first()
                                : null;
                        @endphp

                        <tr>
                            <td>
                                {{ $licenses->firstItem() + $loop->index }}
                            </td>

                            <td>
                                <a href="{{ route('admin.licenses.show', $license) }}"
                                   class="text-decoration-none fw-bold">
                                    {{ $license->buyer_name }}
                                </a>

                                <small class="text-muted d-block">
                                    {{ $license->buyer_email ?? '-' }}
                                </small>
                            </td>

                            <td>
                                {{ $license->product?->name ?? '-' }}
                            </td>

                            <td>
                                @if($isPosKue)
                                    -
                                @else
                                    {{ $license->activation?->google_email ?? '-' }}
                                @endif
                            </td>

                            <td>
                                @if($license->status === 'active')
                                    <span class="badge bg-success">
                                        Aktif
                                    </span>
                                @elseif($license->status === 'suspended')
                                    <span class="badge bg-warning text-dark">
                                        Ditangguhkan
                                    </span>
                                @else
                                    <span class="badge bg-danger">
                                        Dicabut
                                    </span>
                                @endif
                            </td>

                            <td>
                                @if($isActivated)
                                    <span class="badge bg-primary">
                                        Sudah Aktivasi
                                    </span>

                                    @if($isPosKue && $activeDevice)
                                        <small class="text-muted d-block mt-1">
                                            {{ $activeDevice->device_name ?? $activeDevice->device_uuid }}
                                        </small>
                                    @endif
                                @else
                                    <span class="badge bg-secondary">
                                        Belum Aktivasi
                                    </span>
                                @endif
                            </td>

                            <td>
                                {{ $license->created_at->format('d/m/Y') }}
                            </td>
                        </tr>

                    @empty
                        <tr>
                            <td colspan="7"
                                class="text-center py-4 text-muted">
                                Belum ada lisensi.
                            </td>
                        </tr>
                    @endforelse
                </tbody>

            </table>
        </div>

        <div class="mt-3">
            {{ $licenses->links() }}
        </div>

    </div>
</div>

@endsection
