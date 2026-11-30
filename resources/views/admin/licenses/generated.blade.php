@extends('layouts.admin')

@section('title', 'License Key Berhasil Dibuat')
@section('page-title', 'License Key Berhasil Dibuat')

@section('content')

<div class="row justify-content-center">
    <div class="col-lg-8">

        <div class="card border-0 shadow-sm">

            <div class="card-body p-4 text-center">

                <div class="mb-3">
                    <i class="fa fa-circle-check text-success"
                       style="font-size: 60px;"></i>
                </div>

                <h4 class="fw-bold">License Key Berhasil Dibuat</h4>

                <p class="text-muted">
                    Berikan License Key berikut kepada pembeli.
                </p>

                <div class="alert alert-warning text-start">
                    <i class="fa fa-exclamation-triangle me-1"></i>
                    Simpan License Key ini sekarang. Sistem hanya
                    menampilkannya satu kali dan tidak menyimpan
                    teks aslinya di database.
                </div>

                <div class="bg-light rounded p-4 my-4">

                    <div class="text-muted small mb-2">
                        LICENSE KEY
                    </div>

                    <h3 class="fw-bold text-primary"
                        id="licenseKey">
                        {{ $plainKey }}
                    </h3>

                    <button type="button"
                            class="btn btn-outline-primary mt-3"
                            onclick="copyLicenseKey()">
                        <i class="fa fa-copy me-1"></i>
                        Salin License Key
                    </button>

                </div>

                <div class="text-start mb-4">
                    <table class="table table-sm">
                        <tr>
                            <th width="35%">Nama Pembeli</th>
                            <td>{{ $license->buyer_name }}</td>
                        </tr>
                        <tr>
                            <th>Email</th>
                            <td>{{ $license->buyer_email ?? '-' }}</td>
                        </tr>
                        <tr>
                            <th>Produk</th>
                            <td>{{ $license->product->name }}</td>
                        </tr>
                        <tr>
                            <th>Jenis Lisensi</th>
                            <td>
                                <span class="badge bg-success">Lifetime</span>
                            </td>
                        </tr>
                    </table>
                </div>

                <a href="{{ route('admin.licenses.index') }}"
                   class="btn btn-primary">
                    Kembali ke Daftar Lisensi
                </a>

            </div>
        </div>

    </div>
</div>

@endsection

@push('scripts')
<script>
    function copyLicenseKey() {
        const key = document.getElementById('licenseKey').innerText.trim();

        navigator.clipboard.writeText(key)
            .then(() => {
                alert('License Key berhasil disalin.');
            })
            .catch(() => {
                alert('Gagal menyalin. Silakan salin secara manual.');
            });
    }
</script>
@endpush
