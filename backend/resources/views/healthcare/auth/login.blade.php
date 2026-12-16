<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f7f3fc">

    <title>Masuk Petugas - RujukKu</title>

    @vite(['resources/css/app.css'])

    <style>
        .hc-login-page {
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px;
            background: var(--hc-page);
            color: var(--hc-ink);
        }

        .hc-login-card {
            width: 100%;
            max-width: 400px;
            padding: 36px 32px;
            border-radius: 24px;
            background: var(--hc-paper);
            box-shadow: var(--hc-shadow);
        }

        .hc-login-brand {
            font-family: 'Nunito', sans-serif;
            font-weight: 900;
            font-size: 1.6rem;
            color: var(--hc-purple-dark);
            margin: 0 0 4px;
        }

        .hc-login-sub {
            margin: 0 0 28px;
            color: var(--hc-muted);
            font-size: .95rem;
        }

        .hc-login-field {
            display: block;
            margin-bottom: 18px;
        }

        .hc-login-field span {
            display: block;
            margin-bottom: 6px;
            font-weight: 600;
            font-size: .9rem;
        }

        .hc-login-field input[type="email"],
        .hc-login-field input[type="password"] {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid var(--hc-line);
            border-radius: 12px;
            background: #fff;
            color: var(--hc-ink);
            font-size: 1rem;
        }

        .hc-login-field input:focus {
            outline: 2px solid var(--hc-purple);
            outline-offset: 1px;
        }

        .hc-login-remember {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 22px;
            font-size: .9rem;
            color: var(--hc-muted);
        }

        .hc-login-error {
            margin-bottom: 18px;
            padding: 10px 14px;
            border-radius: 12px;
            background: var(--hc-pink);
            color: #9b3a62;
            font-size: .9rem;
        }

        .hc-login-submit {
            width: 100%;
            padding: 13px;
            border: 0;
            border-radius: 12px;
            background: var(--hc-purple);
            color: #fff;
            font-weight: 700;
            font-size: 1rem;
            cursor: pointer;
            transition: background-color .15s var(--hc-ease);
        }

        .hc-login-submit:hover {
            background: var(--hc-purple-dark);
        }

        .hc-login-note {
            margin: 20px 0 0;
            text-align: center;
            font-size: .82rem;
            color: var(--hc-muted);
        }
    </style>
</head>

<body class="hc-body">

    <main class="hc-login-page">

        <form class="hc-login-card" method="POST" action="{{ route('login.attempt') }}">
            @csrf

            <h1 class="hc-login-brand">RujukKu</h1>
            <p class="hc-login-sub">Masuk ke Healthcare Portal untuk petugas fasilitas kesehatan.</p>

            @if ($errors->any())
                <div class="hc-login-error" role="alert">
                    {{ $errors->first() }}
                </div>
            @endif

            <label class="hc-login-field">
                <span>Email</span>
                <input
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    autocomplete="username"
                    required
                    autofocus>
            </label>

            <label class="hc-login-field">
                <span>Password</span>
                <input
                    type="password"
                    name="password"
                    autocomplete="current-password"
                    required>
            </label>

            <label class="hc-login-remember">
                <input type="checkbox" name="remember" value="1">
                Ingat saya
            </label>

            <button type="submit" class="hc-login-submit">Masuk</button>

            <p class="hc-login-note">
                Khusus admin dan dokter. Pasien menggunakan aplikasi mobile RujukKu.
            </p>
        </form>

    </main>

</body>
</html>
