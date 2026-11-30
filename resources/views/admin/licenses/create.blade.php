@extends('layouts.admin')

@section('title', 'Tambah Lisensi')
@section('page-title', 'Tambah Lisensi')

@section('content')

<div class="mb-4">
    <h4 class="fw-bold">Tambah Lisensi</h4>
    <p class="text-muted">
        Buat License Key baru untuk pelanggan.
    </p>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-4">

        <form action="{{ route('admin.licenses.store') }}" method="POST">
            @csrf

            <div class="mb-3">
                <label class="form-label fw-semibold">
                    Produk
                </label>

                <select name="product_id"
                        class="form-select @error('product_id') is-invalid @enderror"
                        required>

                    <option value="">Pilih Produk</option>

                    @foreach($products as $product)
                        <option value="{{ $product->id }}"
                            {{ old('product_id') == $product->id ? 'selected' : '' }}>
                            {{ $product->name }}
                        </option>
                    @endforeach

                </select>

                @error('product_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">
                    Nama Pembeli
                </label>

                <input type="text"
                       name="buyer_name"
                       class="form-control @error('buyer_name') is-invalid @enderror"
                       value="{{ old('buyer_name') }}"
                       placeholder="Contoh: Siti Aminah"
                       required>

                @error('buyer_name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">
                    Email Pembeli
                </label>

                <input type="email"
                       name="buyer_email"
                       class="form-control @error('buyer_email') is-invalid @enderror"
                       value="{{ old('buyer_email') }}"
                       placeholder="Contoh: siti@gmail.com">

                @error('buyer_email')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror

                <small class="text-muted">
                    Email ini untuk catatan penjualan, bukan identitas aktivasi.
                </small>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">
                    Catatan
                </label>

                <textarea name="notes"
                          class="form-control"
                          rows="3"
                          placeholder="Catatan tambahan (opsional)">{{ old('notes') }}</textarea>
            </div>

            <div class="alert alert-info">
                <i class="fa fa-info-circle me-1"></i>
                Lisensi berlaku seumur hidup dan hanya dapat diikat
                ke satu akun Google.
            </div>

            <div class="d-flex justify-content-between">
                <a href="{{ route('admin.licenses.index') }}"
                   class="btn btn-light border">
                    Kembali
                </a>

                <button type="submit" class="btn btn-primary">
                    <i class="fa fa-key me-1"></i>
                    Generate License Key
                </button>
            </div>

        </form>

    </div>
</div>

@endsection
