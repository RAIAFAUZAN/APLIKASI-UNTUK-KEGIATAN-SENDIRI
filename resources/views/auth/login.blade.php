@extends('layouts.app', ['title' => 'Login ' . $roleLabel . ' - Fokusin'])

@section('body')
    <main class="spotify-auth-page">
        <section class="spotify-auth-card">
            <a class="spotify-brand" href="{{ route('login') }}">
                <span class="spotify-brand-mark">F</span>
                <span>Fokusin</span>
            </a>

            <div class="spotify-auth-head">
                <h1>Login {{ $roleLabel }}</h1>
                <p>
                    @if ($role === 'admin')
                        Masuk untuk mengatur sistem, data pengguna, hak akses, dan konfigurasi global aplikasi.
                    @elseif ($role === 'project_manager')
                        Masuk untuk membuat proyek, merencanakan jadwal dan anggaran, membagi tugas, serta memantau perkembangan kerja.
                    @else
                        Masuk untuk menggunakan layanan produktivitas dan mengelola aktivitas pribadi.
                    @endif
                </p>
            </div>

            <a class="spotify-role-switch" href="{{ route('login') }}">Ganti jenis akun</a>

            @if (session('status'))
                <div class="notice spotify-notice">{{ session('status') }}</div>
            @endif

            @if ($errors->any())
                <div class="error spotify-error">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('login.attempt.role', $role) }}" class="spotify-login-form">
                @csrf
                <div class="field">
                    <label for="email">Email {{ $roleLabel }}</label>
                    <input id="email" name="login_email" type="email" value="{{ old('login_email') }}" required autofocus>
                </div>
                <div class="field">
                    <label for="password">Password</label>
                    <input id="password" name="login_password" type="password" placeholder="Masukkan password" required>
                </div>

                <label class="spotify-check-row" for="remember">
                    <input id="remember" type="checkbox" name="remember" value="1">
                    <span>Ingat saya</span>
                </label>

                <button class="spotify-primary-button" type="submit">Lanjutkan</button>
            </form>

            @if ($showRegister)
                <div class="spotify-register-link">
                    <span>Tidak punya akun?</span>
                    <a href="{{ route('register.form') }}">Daftar</a>
                </div>
            @endif
        </section>
    </main>
@endsection
