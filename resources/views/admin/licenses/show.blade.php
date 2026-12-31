@extends('layouts.admin')

@section('title', 'Detail Lisensi')

@section('content')

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1">Detail Lisensi</h4>
        <p class="text-muted mb-0">Informasi dan riwayat lisensi pembeli.</p>
    </div>

    <a href="{{ route('admin.licenses.index') }}"
       class="btn btn-secondary">
        <i class="fa fa-arrow-left me-1"></i> Kembali
    </a>
</div>

@if(session('success'))
    <div class="alert alert-success">
        {{ session('success') }}
    </div>
@endif

@if(session('error'))
    <div class="alert alert-danger">
        {{ session('error') }}
    </div>
@endif

<div class="row g-4">

    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <strong>Informasi Lisensi</strong>
            </div>

            <div class="card-body">
                <table class="table table-borderless">
                    <tr>
                        <th width="40%">ID Lisensi</th>
                        <td>#{{ $license->id }}</td>
                    </tr>
                    <tr>
                        <th>Produk</th>
                        <td>{{ $license->product->name }}</td>
                    </tr>
                    <tr>
                        <th>Nama Pembeli</th>
                        <td>{{ $license->buyer_name }}</td>
                    </tr>
                    <tr>
                        <th>Email Pembeli</th>
                        <td>{{ $license->buyer_email ?: '-' }}</td>
                    </tr>
                    <tr>
                        <th>Status</th>
                        <td>
                            @if($license->status === 'active')
                                <span class="badge bg-success">Active</span>
                            @elseif($license->status === 'suspended')
                                <span class="badge bg-warning text-dark">Suspended</span>
                            @else
                                <span class="badge bg-danger">Revoked</span>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th>Dibuat</th>
                        <td>{{ $license->created_at->format('d/m/Y H:i') }}</td>
                    </tr>
                    <tr>
                        <th>Aktivasi</th>
                        <td>
                            {{ $license->activated_at?->format('d/m/Y H:i') ?? 'Belum diaktivasi' }}
                        </td>
                    </tr>
                    <tr>
                        <th>Kedaluwarsa</th>
                        <td>
                            {{ $license->expires_at?->format('d/m/Y') ?? 'Lifetime' }}
                        </td>
                    </tr>
                    <tr>
                        <th>Catatan</th>
                        <td>{{ $license->notes ?: '-' }}</td>
                    </tr>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <strong>Informasi Aktivasi Google</strong>
            </div>

            <div class="card-body">
                @if($license->activation)
                    <table class="table table-borderless">
                        <tr>
                            <th width="40%">Email Google</th>
                            <td>{{ $license->activation->google_email }}</td>
                        </tr>
                        <tr>
                            <th>Google Sub</th>
                            <td>
                                <small>{{ $license->activation->google_sub }}</small>
                            </td>
                        </tr>
                        <tr>
                            <th>Status Aktivasi</th>
                            <td>
                                {{ ucfirst($license->activation->status) }}
                            </td>
                        </tr>
                        <tr>
                            <th>Tanggal Aktivasi</th>
                            <td>
                                {{ $license->activation->activated_at?->format('d/m/Y H:i') ?? '-' }}
                            </td>
                        </tr>
                        <tr>
                            <th>Terakhir Digunakan</th>
                            <td>
                                {{ $license->activation->last_seen_at?->format('d/m/Y H:i') ?? '-' }}
                            </td>
                        </tr>
                    </table>
                @else
                    <div class="text-center text-muted py-4">
                        <i class="fa fa-user-lock fa-3x mb-3"></i>
                        <p class="mb-0">Lisensi belum diaktivasi oleh akun Google.</p>
                    </div>
                @endif
            </div>
        </div>

        @if($license->product?->code === 'POS_KUE')
            <div class="card mt-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <strong>
                        <i class="fa fa-mobile-alt me-1"></i>
                        Perangkat POS Kue
                    </strong>

                    @if($license->status === 'active' &&
                        $license->posKueDevices->contains('status', 'active'))

                        <form method="POST"
                            action="{{ route('admin.licenses.reset-device', $license) }}"
                            onsubmit="return confirm('Reset perangkat aktif? Pembeli harus mengaktifkan kembali lisensi pada perangkat baru.')">
                            @csrf
                            @method('PATCH')

                            <button type="submit" class="btn btn-warning btn-sm">
                                <i class="fa fa-sync me-1"></i>
                                Reset Perangkat
                            </button>
                        </form>
                    @endif
                </div>

                <div class="card-body">
                    @forelse($license->posKueDevices as $device)
                        <div class="border rounded p-3 mb-3">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h6 class="fw-bold mb-1">
                                        {{ $device->device_name ?: 'Perangkat Android' }}
                                    </h6>

                                    <small class="text-muted">
                                        UUID: {{ $device->device_uuid }}
                                    </small>
                                </div>

                                @if($device->status === 'active')
                                    <span class="badge bg-success">Active</span>
                                @elseif($device->status === 'replaced')
                                    <span class="badge bg-secondary">Replaced</span>
                                @elseif($device->status === 'released')
                                    <span class="badge bg-info text-dark">Released</span>
                                @else
                                    <span class="badge bg-danger">Revoked</span>
                                @endif
                            </div>

                            <hr>

                            <div class="row">
                                <div class="col-md-6 mb-2">
                                    <small class="text-muted d-block">
                                        Tanggal Aktivasi
                                    </small>
                                    {{ $device->activated_at?->format('d/m/Y H:i') ?? '-' }}
                                </div>

                                <div class="col-md-6 mb-2">
                                    <small class="text-muted d-block">
                                        Validasi Terakhir
                                    </small>
                                    {{ $device->last_validated_at?->format('d/m/Y H:i') ?? '-' }}
                                </div>

                                <div class="col-md-6 mb-2">
                                    <small class="text-muted d-block">
                                        Offline Berlaku Sampai
                                    </small>
                                    {{ $device->offline_valid_until?->format('d/m/Y H:i') ?? '-' }}
                                </div>

                                <div class="col-md-6 mb-2">
                                    <small class="text-muted d-block">
                                        Versi Aplikasi
                                    </small>
                                    {{ $device->app_version ?: '-' }}
                                </div>
                            </div>

                            @if($device->status === 'replaced')
                                <hr>
                                <form
                                    method="POST"
                                    action="{{ route('admin.licenses.release-device', [
                                        'license' => $license->id,
                                        'device' => $device->id,
                                    ]) }}"
                                    onsubmit="return confirm('Lepaskan perangkat ini? Setelah dilepaskan, perangkat dapat diaktifkan pada lisensi lain.');"
                                >
                                    @csrf
                                    @method('PATCH')

                                    <button type="submit" class="btn btn-outline-warning btn-sm">
                                        <i class="fa fa-unlock me-1"></i>
                                        Release Device
                                    </button>
                                </form>
                            @elseif($device->status === 'released')
                                <hr>
                                <small class="text-info">
                                    <i class="fa fa-info-circle me-1"></i>
                                    Perangkat sudah dilepaskan dan dapat digunakan pada lisensi lain.
                                </small>
                            @endif
                        </div>
                    @empty
                        <div class="text-center text-muted py-4">
                            <i class="fa fa-mobile-alt fa-3x mb-3"></i>
                            <p class="mb-0">
                                Belum ada perangkat POS Kue yang terdaftar.
                            </p>
                        </div>
                    @endforelse
                </div>
            </div>
        @endif


        <div class="card mt-4">
            <div class="card-header">
                <strong>Pengelolaan Lisensi</strong>
            </div>

            <div class="card-body">
                @if($license->status === 'active')
                    <form method="POST"
                          action="{{ route('admin.licenses.suspend', $license) }}"
                          class="mb-2"
                          onsubmit="return confirm('Yakin ingin menangguhkan lisensi ini?')">
                        @csrf
                        @method('PATCH')

                        <button class="btn btn-warning w-100">
                            <i class="fa fa-pause me-1"></i>
                            Suspend Lisensi
                        </button>
                    </form>

                @elseif($license->status === 'suspended')
                    <form method="POST"
                          action="{{ route('admin.licenses.reactivate', $license) }}"
                          class="mb-2"
                          onsubmit="return confirm('Aktifkan kembali lisensi ini?')">
                        @csrf
                        @method('PATCH')

                        <button class="btn btn-success w-100">
                            <i class="fa fa-check me-1"></i>
                            Aktifkan Kembali
                        </button>
                    </form>
                @endif

                @if($license->status !== 'revoked')
                    <form method="POST"
                          action="{{ route('admin.licenses.revoke', $license) }}"
                          onsubmit="return confirm('Lisensi akan dicabut permanen dan tidak dapat diaktifkan kembali. Lanjutkan?')">
                        @csrf
                        @method('PATCH')

                        <button class="btn btn-danger w-100">
                            <i class="fa fa-ban me-1"></i>
                            Revoke Lisensi
                        </button>
                    </form>
                @else
                    <div class="alert alert-danger mb-0">
                        Lisensi ini sudah dicabut secara permanen.
                    </div>
                @endif

                <small class="text-muted d-block mt-3">
                    Revoke bersifat permanen. Lisensi tidak dapat diaktifkan kembali melalui panel ini.
                </small>
            </div>
        </div>
    </div>



<div class="card mb-4">
    <div class="card-header">
        <strong>
            <i class="fa fa-key me-1"></i>
            License Key
        </strong>
    </div>

    <div class="card-body">

        @if($license->license_key_encrypted)

            <label class="form-label">License Key Pembeli</label>

            <div class="input-group">
                <input
                    type="password"
                    class="form-control"
                    id="licenseKey"
                    value="{{ $license->license_key_encrypted }}"
                    readonly
                >

                <button
                    type="button"
                    class="btn btn-outline-secondary"
                    onclick="toggleLicenseKey()"
                    title="Tampilkan atau sembunyikan"
                >
                    <i class="fa fa-eye" id="toggleIcon"></i>
                </button>

                <button
                    type="button"
                    class="btn btn-outline-primary"
                    onclick="copyLicenseKey()"
                >
                    <i class="fa fa-copy me-1"></i>
                    Salin
                </button>
            </div>

            <small class="text-muted mt-2 d-block">
                Simpan License Key ini dengan aman dan berikan kepada pembeli.
            </small>

        @else

            <div class="alert alert-warning mb-0">
                <i class="fa fa-exclamation-triangle me-1"></i>
                License Key ini dibuat sebelum fitur penyimpanan terenkripsi
                tersedia. Key asli tidak dapat dipulihkan dari hash.
            </div>

        @endif

    </div>
</div>

<script>
function toggleLicenseKey() {
    const input = document.getElementById('licenseKey');
    const icon = document.getElementById('toggleIcon');

    if (!input) return;

    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

function copyLicenseKey() {
    const input = document.getElementById('licenseKey');

    if (!input) return;

    navigator.clipboard.writeText(input.value)
        .then(() => {
            alert('License Key berhasil disalin.');
        })
        .catch(() => {
            input.type = 'text';
            input.select();
            document.execCommand('copy');
            input.type = 'password';

            alert('License Key berhasil disalin.');
        });
}
</script>


    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <strong>Riwayat Aktivitas</strong>
            </div>

            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped align-middle">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Aktivitas</th>
                                <th>Email Google</th>
                                <th>Deskripsi</th>
                                <th>IP Address</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse($logs as $log)
                                <tr>
                                    <td>
                                        {{ $log->created_at->format('d/m/Y H:i') }}
                                    </td>

                                    <td>
                                        {{ ucfirst($log->event) }}
                                    </td>

                                    <td>
                                        {{ $log->google_email ?: '-' }}
                                    </td>

                                    <td>
                                        {{ $log->description ?: '-' }}
                                    </td>

                                    <td>
                                        {{ $log->ip_address ?: '-' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted">
                                        Belum ada riwayat aktivitas.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Informasi pagination --}}
                @if($logs->total() > 0)
                    <div class="d-flex flex-column flex-md-row
                                justify-content-between align-items-center mt-3">

                        <div class="text-muted small mb-2 mb-md-0">
                            Menampilkan {{ $logs->firstItem() }}
                            sampai {{ $logs->lastItem() }}
                            dari {{ $logs->total() }} aktivitas
                        </div>

                        <div>
                            {{ $logs->links() }}
                        </div>

                    </div>
                @endif
            </div>
        </div>
    </div>

    @if($license->product?->code === 'POS_KUE')
        <div class="card mt-4">
            <div class="card-header">
                <strong>
                    <i class="fa fa-history me-1"></i>
                    Riwayat Aktivitas POS Kue
                </strong>
            </div>

            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped align-middle">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Perangkat</th>
                                <th>Aktivitas</th>
                                <th>Deskripsi</th>
                                <th>IP Address</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse($license->posKueEvents as $event)
                                <tr>
                                    <td>
                                        {{ $event->created_at?->format('d/m/Y H:i') ?? '-' }}
                                    </td>

                                    <td>
                                        {{ $event->device?->device_name ?? '-' }}
                                    </td>

                                    <td>
                                        <span class="badge bg-info text-dark">
                                            {{ ucfirst($event->event) }}
                                        </span>
                                    </td>

                                    <td>
                                        {{ $event->description ?: '-' }}
                                    </td>

                                    <td>
                                        {{ $event->ip_address ?: '-' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5"
                                        class="text-center text-muted">
                                        Belum ada riwayat aktivitas POS Kue.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif


</div>

@endsection