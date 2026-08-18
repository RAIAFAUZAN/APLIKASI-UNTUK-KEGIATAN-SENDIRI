@extends('layouts.app', ['title' => 'Kanban - Setup Required'])

@section('body')
    <header class="topbar">
        <div class="shell topbar-inner">
            <a class="brand" href="{{ route('dashboard') }}">
                <span class="brand-mark">F</span>
                <span>Fokusin</span>
            </a>
            <div class="nav-actions">
                <a class="btn secondary" href="{{ route('dashboard') }}">Dashboard</a>
            </div>
        </div>
    </header>

    <main class="page">
        <div class="shell">
            <div class="panel">
                <h1>Kanban belum siap</h1>
                <p class="small">Tabel database untuk fitur Kanban belum ditemukan. Untuk mengaktifkan fitur ini, jalankan migrasi database pada lingkungan Anda.</p>

                <div class="card">
                    <strong>Langkah cepat:</strong>
                    <pre style="padding:12px; background:#f6f8fb; border-radius:6px;">php artisan migrate</pre>
                    <p class="small">Pastikan .env memiliki pengaturan database yang benar, lalu jalankan perintah di atas dari direktori proyek.</p>
                </div>

                @if(config('app.env') === 'local')
                    <div style="margin-top:12px">
                        <details>
                            <summary class="small">Detail error (untuk debugging)</summary>
                            <pre style="padding:12px; background:#fff; border-radius:6px;">{{ $error }}</pre>
                        </details>
                    </div>
                @endif

            </div>
        </div>
    </main>
@endsection
