<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Aktivasi Kalkulator HPP</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <script src="https://accounts.google.com/gsi/client" async defer></script>

    <style>
        body {
            background: #f5f7fb;
            min-height: 100vh;
        }

        .activation-card {
            border: 0;
            border-radius: 16px;
        }

        .brand-icon {
            width: 58px;
            height: 58px;
            border-radius: 15px;
            background: #e8f0fe;
            color: #0d6efd;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 27px;
            margin: 0 auto 16px;
        }

        #message {
            display: none;
        }

        #googleButton {
            display: flex;
            justify-content: center;
            min-height: 42px;
        }
    </style>
</head>

<body>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">

            <div class="card activation-card shadow-sm">
                <div class="card-body p-4 p-md-5">

                    <div class="brand-icon">
                        <i>HPP</i>
                    </div>

                    <h4 class="text-center fw-bold mb-2">
                        Aktivasi Kalkulator HPP
                    </h4>

                    <p class="text-muted text-center mb-4">
                        Aktivasi aplikasi menggunakan License Key
                        dan akun Google milik Anda.
                    </p>

                    <div id="message" class="alert" role="alert"></div>

                    <div class="mb-3">
                        <label for="licenseKey" class="form-label fw-semibold">
                            License Key
                        </label>

                        <input
                            type="text"
                            id="licenseKey"
                            class="form-control form-control-lg"
                            placeholder="HPP-XXXX-XXXX-XXXX"
                            autocomplete="off"
                            maxlength="100"
                        >

                        <small class="text-muted">
                            Masukkan License Key yang diberikan oleh admin.
                        </small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">
                            Verifikasi Akun Google
                        </label>

                        <div id="googleButton"></div>
                    </div>

                    <div id="loading" class="text-center mt-3" style="display:none">
                        <div class="spinner-border spinner-border-sm text-primary"></div>
                        <span class="ms-2 text-muted">
                            Memproses aktivasi...
                        </span>
                    </div>

                    <hr class="my-4">

                    <p class="text-center text-muted small mb-0">
                        Satu lisensi hanya dapat digunakan oleh satu
                        akun Google yang telah terdaftar.
                    </p>

                </div>
            </div>

            <p class="text-center text-muted small mt-4">
                &copy; {{ date('Y') }} Kalkulator HPP
            </p>

        </div>
    </div>
</div>

<script>
    const GOOGLE_CLIENT_ID = '191041023608-ulkqtn51ja4948sivgc3b904902itspc.apps.googleusercontent.com';

    const ACTIVATE_URL = '/api/license/activate';

    const licenseInput = document.getElementById('licenseKey');
    const messageBox = document.getElementById('message');
    const loadingBox = document.getElementById('loading');

    function showMessage(message, type = 'danger') {
        messageBox.className = 'alert alert-' + type;
        messageBox.textContent = message;
        messageBox.style.display = 'block';
    }

    function hideMessage() {
        messageBox.style.display = 'none';
    }

    function setLoading(status) {
        loadingBox.style.display = status ? 'block' : 'none';
    }

    async function handleGoogleLogin(response) {
        hideMessage();

        const licenseKey = licenseInput.value.trim();

        if (!licenseKey) {
            showMessage('Silakan masukkan License Key terlebih dahulu.');
            return;
        }

        if (!response.credential) {
            showMessage('Google tidak memberikan ID Token. Silakan coba lagi.');
            return;
        }

        setLoading(true);

        try {
            const result = await fetch(ACTIVATE_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    license_key: licenseKey,
                    id_token: response.credential
                })
            });

            const data = await result.json();

            const googleEmail =
                data.license?.google_email ||
                data.google_email ||
                '';

            const productName =
                data.license?.product?.name ||
                data.license?.product ||
                data.product?.name ||
                'Kalkulator HPP';

            if (!googleEmail) {
                console.error('Respons aktivasi:', data);
            }

            showMessage(
                'Aktivasi berhasil! Akun Google: ' +
                (googleEmail || 'Tidak ditemukan') +
                '. Produk: ' +
                productName,
                'success'
            );

            licenseInput.disabled = true;

            showMessage(
                'Aktivasi berhasil! Akun Google: ' +
                (data.google_email || '') +
                '. Produk: ' +
                (data.product?.name || 'Kalkulator HPP'),
                'success'
            );

            licenseInput.disabled = true;

        } catch (error) {
            showMessage(error.message || 'Terjadi kesalahan saat aktivasi.');
        } finally {
            setLoading(false);
        }
    }

    window.onload = function () {
        if (!window.google || !google.accounts || !google.accounts.id) {
            showMessage('Google Sign-In belum berhasil dimuat. Periksa koneksi internet.');
            return;
        }

        google.accounts.id.initialize({
            client_id: GOOGLE_CLIENT_ID,
            callback: handleGoogleLogin
        });

        google.accounts.id.renderButton(
            document.getElementById('googleButton'),
            {
                theme: 'outline',
                size: 'large',
                text: 'signin_with',
                shape: 'rectangular',
                width: 300
            }
        );
    };
</script>

</body>
</html>