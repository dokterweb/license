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

        #activationFrame {
            display: none;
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
                        HPP License Server
                    </h4>

                    <p class="text-muted text-center mb-4">
                        Aktivasi aplikasi menggunakan License Key
                        dan akun Google milik Anda.
                    </p>

                    <div id="message" class="alert" role="alert"></div>
                    <div id="successAction" class="text-center mb-4" style="display:none">
                        <p class="text-success mb-3">
                            Lisensi dan Spreadsheet berhasil dihubungkan.
                        </p>

                        <a
                            href="https://script.google.com/macros/s/AKfycby4gvgDf9pvqLbFzTuTw5RBwFnRiAq93O-U2_xctYl31f7v00JYNyfGogaWq3drsUc5xQ/exec"
                            id="openHppButton"
                            class="btn btn-primary btn-lg w-100"
                            target="_blank"
                            rel="noopener">
                            Buka Kalkulator HPP
                        </a>
                    </div>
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
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">
                            Verifikasi Akun Google
                        </label>

                        <div id="googleButton"></div>
                    </div>

                    <div id="loading" class="text-center mt-3" style="display:none">
                        <div class="spinner-border spinner-border-sm text-primary"></div>
                        <span id="loadingText" class="ms-2 text-muted">
                            Memproses aktivasi...
                        </span>
                    </div>

                    <iframe
                        id="activationFrame"
                        name="activationFrame">
                    </iframe>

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
    const GOOGLE_CLIENT_ID =
        '191041023608-ulkqtn51ja4948sivgc3b904902itspc.apps.googleusercontent.com';

    const ACTIVATE_URL = '/api/license/activate';

    const APPS_SCRIPT_URL =
        'https://script.google.com/macros/s/AKfycby4gvgDf9pvqLbFzTuTw5RBwFnRiAq93O-U2_xctYl31f7v00JYNyfGogaWq3drsUc5xQ/exec';

    const HPP_APP_URL = APPS_SCRIPT_URL;
    
    const licenseInput = document.getElementById('licenseKey');
    const messageBox = document.getElementById('message');
    const loadingBox = document.getElementById('loading');
    const loadingText = document.getElementById('loadingText');
    const activationFrame = document.getElementById('activationFrame');

    let activationInProgress = false;

    function showMessage(message, type = 'danger') {
        messageBox.className = 'alert alert-' + type;
        messageBox.textContent = message;
        messageBox.style.display = 'block';
    }

    function hideMessage() {
        messageBox.style.display = 'none';
    }

    function setLoading(status, text = 'Memproses aktivasi...') {
        loadingBox.style.display = status ? 'block' : 'none';
        loadingText.textContent = text;
    }

    
    /**
    * Memeriksa status aktivasi melalui Laravel.
    */
    async function pollActivationStatus(ticket) {

        const maxAttempts = 300;
        const interval = 2000;

        for (let attempt = 0; attempt < maxAttempts; attempt++) {

            await new Promise(resolve => setTimeout(resolve, interval));

            try {

                const response = await fetch('/api/license/activation-status', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ ticket: ticket })
                });

                const data = await response.json();

                if (data.success && data.completed) {

                    activationInProgress = false;
                    setLoading(false);

                    licenseInput.disabled = true;

                    showMessage(
                        'Aktivasi berhasil! Akun Google dan Spreadsheet Anda sudah terhubung.',
                        'success'
                    );

                    document.getElementById('successAction').style.display = 'block';

                    return;
                }

                if (!response.ok) {
                    throw new Error(
                        data.message || 'Pemeriksaan status aktivasi gagal.'
                    );
                }

            } catch (error) {

                activationInProgress = false;
                setLoading(false);

                showMessage(
                    error.message || 'Gagal memeriksa status aktivasi.'
                );

                return;
            }
        }

        activationInProgress = false;
        setLoading(false);

        showMessage(
            'Waktu tunggu aktivasi habis. Silakan periksa status lisensi sebelum mencoba kembali.'
        );
    }

    /**
     * Mengirim activation ticket ke Google Apps Script.
     */
    
    function sendTicketToAppsScript(ticket) {

        if (!ticket || ticket.length !== 64) {
            throw new Error('Activation ticket tidak valid.');
        }

        const form = document.createElement('form');

        form.method = 'POST';
        form.action = APPS_SCRIPT_URL;
        form.target = 'activationFrame';
        form.style.display = 'none';

        const ticketInput = document.createElement('input');

        ticketInput.type = 'hidden';
        ticketInput.name = 'ticket';
        ticketInput.value = ticket;

        form.appendChild(ticketInput);
        document.body.appendChild(form);

        form.submit();
        form.remove();

        setLoading(
            true,
            'Membuat Spreadsheet khusus untuk pembeli...'
        );

        // Periksa status langsung ke Laravel.
        pollActivationStatus(ticket);
    }


    /**
     * Login Google dan aktivasi License Key.
     */
    async function handleGoogleLogin(response) {

        if (activationInProgress) {
            return;
        }

        hideMessage();

        const licenseKey = licenseInput.value.trim();

        if (!licenseKey) {
            showMessage('Silakan masukkan License Key terlebih dahulu.');
            return;
        }

        if (!response || !response.credential) {
            showMessage('Google tidak memberikan ID Token.');
            return;
        }

        activationInProgress = true;

        setLoading(true, 'Memverifikasi lisensi...');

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

            if (!result.ok || !data.success) {
                throw new Error(
                    data.message || 'Aktivasi lisensi gagal.'
                );
            }

            if (!data.activation_ticket) {
                throw new Error(
                    'Server tidak memberikan activation ticket.'
                );
            }

            // Kirim ticket ke Apps Script.
            sendTicketToAppsScript(data.activation_ticket);

        } catch (error) {

            activationInProgress = false;
            setLoading(false);

            showMessage(
                error.message || 'Terjadi kesalahan saat aktivasi.'
            );
        }
    }

    /**
     * Inisialisasi Google Identity Services.
     */
    window.onload = function() {

        if (!window.google || !google.accounts || !google.accounts.id) {
            showMessage(
                'Google Sign-In belum berhasil dimuat. Periksa koneksi internet.'
            );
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
