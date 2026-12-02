<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Login Kalkulator HPP</title>

    <script src="https://accounts.google.com/gsi/client" async defer></script>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            font-family: Arial, sans-serif;
            background: #f5f7f9;
        }

        .login-card {
            width: 100%;
            max-width: 400px;
            padding: 35px 25px;
            background: white;
            border: 1px solid #e9ecef;
            border-radius: 16px;
            text-align: center;
            box-shadow: 0 8px 30px rgba(0,0,0,.05);
        }

        .logo {
            width: 65px;
            height: 65px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 18px;
            border-radius: 16px;
            background: #e9f7ef;
            color: #198754;
            font-size: 30px;
        }

        h2 {
            margin-bottom: 10px;
        }

        p {
            color: #6c757d;
            font-size: 14px;
            line-height: 1.6;
        }

        #googleButton {
            display: flex;
            justify-content: center;
            margin-top: 25px;
        }

        #message {
            display: none;
            margin-top: 20px;
            padding: 12px;
            color: #842029;
            background: #f8d7da;
            border-radius: 8px;
            font-size: 13px;
        }
    </style>
</head>

<body>

<div class="login-card">

    <div class="logo">HPP</div>

    <h2>Kalkulator HPP</h2>

    <p>
        Masuk menggunakan akun Google yang sudah
        terdaftar pada lisensi Kalkulator HPP.
    </p>

    <div id="googleButton"></div>

    <div id="message"></div>

    <p style="margin-top:25px;font-size:12px">
        Silakan gunakan akun Google yang sama
        dengan akun saat aktivasi lisensi.
    </p>

</div>

<script>
    const GOOGLE_CLIENT_ID =
        '191041023608-ulkqtn51ja4948sivgc3b904902itspc.apps.googleusercontent.com';

    function showError(message) {
        const element = document.getElementById('message');
        element.textContent = message;
        element.style.display = 'block';
    }

    function handleGoogleLogin(response) {
        if (!response || !response.credential) {
            showError('Google tidak memberikan ID Token.');
            return;
        }

        if (!window.opener || window.opener.closed) {
            showError('Aplikasi Kalkulator HPP tidak ditemukan. Silakan buka kembali aplikasi.');
            return;
        }

        window.opener.postMessage({
            type: 'HPP_GOOGLE_LOGIN',
            id_token: response.credential
        }, '*');

        document.body.innerHTML = `
            <div class="login-card">
                <h2>Login berhasil</h2>
                <p>Silakan kembali ke aplikasi Kalkulator HPP.</p>
            </div>
        `;

        setTimeout(function () {
            window.close();
        }, 1000);
    }

    window.onload = function () {
        if (!window.google || !google.accounts) {
            showError('Layanan Login Google belum berhasil dimuat.');
            return;
        }

        google.accounts.id.initialize({
            client_id: GOOGLE_CLIENT_ID,
            callback: handleGoogleLogin,
            ux_mode: 'popup'
        });

        google.accounts.id.renderButton(
            document.getElementById('googleButton'),
            {
                theme: 'outline',
                size: 'large',
                shape: 'rectangular',
                text: 'signin_with',
                width: 280
            }
        );
    };
</script>

</body>
</html>
