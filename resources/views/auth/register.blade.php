@extends('layouts.app', ['title' => 'Register User - Fokusin'])

@section('body')
    <main class="spotify-auth-page">
        <section class="spotify-auth-card">
            <a class="spotify-brand" href="{{ route('login') }}">
                <span class="spotify-brand-mark">F</span>
                <span>Fokusin</span>
            </a>

            <div class="spotify-auth-head">
                <h1>Buat akun user</h1>
                <p>Daftar untuk mulai menggunakan layanan produktivitas dan mengelola aktivitas pribadi.</p>
            </div>

            <a class="spotify-role-switch" href="{{ route('login.role', ['role' => 'user']) }}">Sudah punya akun? Login</a>

            @if ($errors->any())
                <div class="error spotify-error">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('register') }}" class="spotify-register-form">
                @csrf
                <div class="field">
                    <label for="name">Nama</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus>
                </div>
                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required>
                </div>
                <div class="field">
                    <label for="password">Password</label>
                    <input id="password" name="password" type="password" required>
                </div>
                <div class="field">
                    <label for="password_confirmation">Konfirmasi password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required>
                </div>
                <button class="spotify-primary-button" type="submit">Daftar</button>
            </form>
        </section>
    </main>
@endsection
