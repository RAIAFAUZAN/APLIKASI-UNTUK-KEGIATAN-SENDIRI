@extends('layouts.app', ['title' => 'Pilih Login - Fokusin'])

@section('body')
    <main class="spotify-auth-page">
        <section class="spotify-auth-card spotify-choice-card">
            <a class="spotify-brand" href="{{ route('login') }}">
                <span class="spotify-brand-mark">F</span>
                <span>Fokusin</span>
            </a>

            <div class="spotify-auth-head">
                <h1>Selamat datang kembali</h1>
                <p>Pilih jenis akun yang ingin digunakan untuk masuk.</p>
            </div>

            @if (session('status'))
                <div class="notice spotify-notice">{{ session('status') }}</div>
            @endif

            <div class="spotify-role-stack">
                <a class="spotify-role-button" href="{{ route('login.role', ['role' => 'user']) }}">
                    <span class="spotify-role-icon">U</span>
                    <span>
                        <strong>Masuk sebagai User</strong>
                        <small>Kelola agenda, habit, planner, reminder, dan catatan pribadi.</small>
                    </span>
                </a>

                <a class="spotify-role-button" href="{{ route('login.role', ['role' => 'project_manager']) }}">
                    <span class="spotify-role-icon">P</span>
                    <span>
                        <strong>Masuk sebagai Project Manager</strong>
                        <small>Buat proyek, atur jadwal dan anggaran, bagi tugas, dan pantau progres tim.</small>
                    </span>
                </a>

                <a class="spotify-role-button" href="{{ route('login.role', ['role' => 'admin']) }}">
                    <span class="spotify-role-icon dark">A</span>
                    <span>
                        <strong>Masuk sebagai Admin</strong>
                        <small>Atur sistem, data pengguna, hak akses, dan konfigurasi global aplikasi.</small>
                    </span>
                </a>
            </div>

            <div class="spotify-register-link">
                <span>Belum punya akun?</span>
                <a href="{{ route('register.form') }}">Daftar sebagai user</a>
            </div>
        </section>
    </main>
@endsection
