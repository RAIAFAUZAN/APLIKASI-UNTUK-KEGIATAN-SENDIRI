@extends('layouts.app', ['title' => 'Dashboard - Fokusin'])

@section('body')
    @php
        $dueAtValue = old('due_at');

        if ($dueAtValue && str_contains($dueAtValue, ' ')) {
            $dueAtValue = \Illuminate\Support\Carbon::parse($dueAtValue)->format('Y-m-d\TH:i');
        }
    @endphp

    <header class="topbar">
        <div class="shell topbar-inner">
            <a class="brand" href="{{ route('dashboard') }}">
                <span class="brand-mark">F</span>
                <span>Fokusin</span>
            </a>
            <div class="nav-actions">
                <span>{{ auth()->user()->name }} ({{ auth()->user()->roleLabel() }})</span>
                <a class="btn secondary" href="{{ route('boards.index') }}">Boards</a>
                <form method="POST" action="{{ route('logout') }}" class="inline-form">
                    @csrf
                    <button class="btn secondary" type="submit">Keluar</button>
                </form>
            </div>
        </div>
    </header>

    <main class="page">
        <div class="shell">
            @if (session('status'))
                <div class="notice">{{ session('status') }}</div>
            @endif

            @if ($errors->any())
                <div class="error">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <section class="hero">
                <div class="hero-main">
                    <p class="eyebrow">Ruang kerja user</p>
                    <h1>Manfaatkan layanan Fokusin untuk mengatur aktivitas pribadi.</h1>
                    <p>User adalah target utama yang berinteraksi langsung dengan aplikasi. Dashboard ini fokus pada pengalaman harian, tugas pribadi, habit, planner, reminder, dan catatan milik Anda.</p>
                </div>
                <div class="panel metric">
                    <span>Progress selesai</span>
                    <strong>{{ $stats['total'] ? round(($stats['done'] / $stats['total']) * 100) : 0 }}%</strong>
                    <p class="small">{{ $stats['done'] }} selesai dari {{ $stats['total'] }} item.</p>
                </div>
            </section>

            <section class="band">
                <div class="grid grid-5">
                    <div class="card metric"><span>Total item</span><strong>{{ $stats['total'] }}</strong><span>Semua tool</span></div>
                    <div class="card metric"><span>Belum selesai</span><strong>{{ $stats['open'] }}</strong><span>Perlu aksi</span></div>
                    <div class="card metric"><span>Selesai</span><strong>{{ $stats['done'] }}</strong><span>Tuntas</span></div>
                    <div class="card metric"><span>Hari ini</span><strong>{{ $stats['today'] }}</strong><span>Jadwal dekat</span></div>
                    <div class="card metric"><span>Terlambat</span><strong>{{ $stats['overdue'] }}</strong><span>Lewat waktu</span></div>
                </div>
            </section>

            <section class="band">
                <h2>Modul produktivitas</h2>
                <div class="module-card-grid">
                    @foreach ($modules as $key => $module)
                        <a class="module-card" href="{{ route('tools.show', $key) }}">
                            <span class="module-card-kicker">{{ $types[$module['type']] }}</span>
                            <strong>{{ $module['title'] }}</strong>
                            <p>{{ $module['short'] }}</p>
                            <span class="module-card-action">Buka modul</span>
                        </a>
                    @endforeach
                </div>
            </section>

            <section class="grid grid-2">
                <aside class="panel">
                    <h2>Laporan pribadi</h2>
                    <div class="grid">
                        @foreach ($types as $value => $label)
                            <div class="timeline-row">
                                <strong>{{ $typeCounts[$value] }}</strong>
                                <span>{{ $label }}</span>
                            </div>
                        @endforeach
                    </div>
                    <hr class="splitter">
                    <h2>Agenda dekat</h2>
                    <div class="timeline">
                        @forelse ($nextItems as $item)
                            <div class="timeline-row">
                                <span class="small">{{ $item->due_at->format('d M H:i') }}</span>
                                <div>
                                    <strong>{{ $item->title }}</strong>
                                    <div class="small">{{ $types[$item->type] }}</div>
                                </div>
                            </div>
                        @empty
                            <p class="small">Belum ada agenda terjadwal.</p>
                        @endforelse
                    </div>
                </aside>
            </section>

            <section class="band">
                <h2>Daftar aktivitas saya</h2>
                <nav class="tabs" aria-label="Filter tool">
                    <a class="tab {{ $activeType ? '' : 'active' }}" href="{{ route('dashboard') }}">Semua</a>
                    @foreach ($types as $value => $label)
                        <a class="tab {{ $activeType === $value ? 'active' : '' }}" href="{{ route('dashboard', ['type' => $value]) }}">
                            {{ $label }} ({{ $typeCounts[$value] }})
                        </a>
                    @endforeach
                </nav>

                <div class="item-list">
                    @forelse ($items as $item)
                        <article class="item {{ $item->is_done ? 'done' : '' }}">
                            <span class="admin-item-marker">{{ strtoupper(substr($item->type, 0, 1)) }}</span>
                            <div>
                                <div class="item-title">
                                    <span>{{ $item->title }}</span>
                                    <span class="badge">{{ $types[$item->type] }}</span>
                                    <span class="badge {{ $item->priority }}">{{ $priorities[$item->priority] }}</span>
                                </div>
                                @if ($item->description)
                                    <div class="rich-description">{!! $item->description !!}</div>
                                @endif
                                <div class="small">
                                    @if ($item->due_at)
                                        Jadwal: {{ $item->due_at->format('d M Y H:i') }}
                                    @else
                                        Tanpa jadwal
                                    @endif
                                    @if ($item->repeat_rule)
                                        | {{ $item->repeat_rule }}
                                    @endif
                                </div>
                            </div>
                            <div class="item-actions">
                                <a class="btn secondary" href="{{ route('items.edit', $item) }}">Edit</a>
                                <form method="POST" action="{{ route('items.destroy', $item) }}" class="inline-form">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn danger" type="submit" onclick="return confirm('Hapus item ini?')">Hapus</button>
                                </form>
                            </div>
                        </article>
                    @empty
                        <div class="panel">
                            <h3>Belum ada item</h3>
                            <p>Tambahkan item pertama dari form di atas.</p>
                        </div>
                    @endforelse
                </div>
            </section>
        </div>
    </main>
@endsection
