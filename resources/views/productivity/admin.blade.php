@extends('layouts.app', ['title' => 'Admin Center - Fokusin'])

@section('body')
    <header class="topbar">
        <div class="shell topbar-inner">
            <a class="brand" href="{{ route('dashboard') }}">
                <span class="brand-mark">F</span>
                <span>Fokusin Admin</span>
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

    <main class="page admin-page">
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

            <section class="hero admin-hero">
                <div class="hero-main admin-hero-main">
                    <p class="eyebrow">Pusat kendali utama</p>
                    <h1>Atur sistem, pengguna, hak akses, dan konfigurasi global aplikasi.</h1>
                    <p>
                        Admin mengatur seluruh sistem, mengelola data pengguna, menetapkan hak akses,
                        serta menjaga konfigurasi global agar aplikasi berjalan aman dan konsisten.
                    </p>
                </div>
                <div class="panel metric">
                    <span>Kesehatan konten</span>
                    <strong>{{ $stats['total'] ? round(($stats['done'] / $stats['total']) * 100) : 0 }}%</strong>
                    <p class="small">{{ $stats['done'] }} konten selesai dari {{ $stats['total'] }} item produktivitas.</p>
                </div>
            </section>

            <section class="band">
                <div class="grid grid-5">
                    <div class="card metric"><span>Total pengguna</span><strong>{{ $adminStats['users'] }}</strong><span>Semua akun</span></div>
                    <div class="card metric"><span>User aktif</span><strong>{{ $adminStats['regularUsers'] }}</strong><span>Target platform</span></div>
                    <div class="card metric"><span>Project Manager</span><strong>{{ $adminStats['projectManagers'] }}</strong><span>Pengelola proyek</span></div>
                    <div class="card metric"><span>Admin</span><strong>{{ $adminStats['admins'] }}</strong><span>Pengelola sistem</span></div>
                    <div class="card metric"><span>Konfigurasi</span><strong>{{ $adminStats['content'] }}</strong><span>Item terkontrol</span></div>
                </div>
            </section>

            <section class="grid grid-3 admin-control-grid">
                <article class="panel admin-control-panel">
                    <span class="admin-section-label">Operasional</span>
                    <h2>Kontrol sistem</h2>
                    <p>Pantau kondisi platform, konfigurasi konten, dan agenda yang butuh perhatian.</p>
                    <div class="admin-mini-list">
                        <span>{{ $stats['open'] }} item belum selesai</span>
                        <span>{{ $stats['today'] }} item terjadwal hari ini</span>
                        <span>{{ $stats['overdue'] }} item terlambat</span>
                    </div>
                </article>

                <article class="panel admin-control-panel">
                    <span class="admin-section-label">Konten</span>
                    <h2>Konfigurasi global</h2>
                    <p>Kontrol kategori modul, data produktivitas, dan kualitas konten aplikasi.</p>
                    <div class="admin-mini-list">
                        @foreach ($types as $value => $label)
                            <span>{{ $label }}: {{ $typeCounts[$value] }}</span>
                        @endforeach
                    </div>
                </article>

                <article class="panel admin-control-panel">
                    <span class="admin-section-label">Pengguna</span>
                    <h2>Hak akses</h2>
                    <p>Lihat distribusi admin, project manager, dan user sebagai dasar pengelolaan akses.</p>
                    <div class="admin-mini-list">
                        <span>{{ $adminStats['regularUsers'] }} user menggunakan layanan</span>
                        <span>{{ $adminStats['projectManagers'] }} project manager mengelola proyek</span>
                        <span>{{ $adminStats['admins'] }} admin mengelola sistem</span>
                    </div>
                </article>
            </section>

            <section class="grid grid-2 admin-action-grid">
                <div class="panel">
                    <span class="admin-section-label">Akun dan akses</span>
                    <h2>Tambah akun baru</h2>
                    <form method="POST" action="{{ route('admin.users.store') }}" class="form-grid">
                        @csrf
                        <div class="field">
                            <label for="admin_user_name">Nama akun</label>
                            <input id="admin_user_name" name="name" value="{{ old('name') }}" required>
                        </div>
                        <div class="field">
                            <label for="admin_user_email">Email akun</label>
                            <input id="admin_user_email" name="email" type="email" value="{{ old('email') }}" required>
                        </div>
                        <div class="field full">
                            <label for="admin_user_role">Hak akses</label>
                            <select id="admin_user_role" name="role" required>
                                @foreach ($roleOptions as $value => $label)
                                    <option value="{{ $value }}" @selected(old('role', 'user') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="admin_user_password">Password</label>
                            <input id="admin_user_password" name="password" type="password" required>
                        </div>
                        <div class="field">
                            <label for="admin_user_password_confirmation">Konfirmasi password</label>
                            <input id="admin_user_password_confirmation" name="password_confirmation" type="password" required>
                        </div>
                        <div class="field full">
                            <button class="btn mint" type="submit">Tambah akun</button>
                        </div>
                    </form>
                </div>

                <div class="panel">
                    <span class="admin-section-label">CRUD konten</span>
                    <h2>Tambah konten untuk user</h2>
                    <form method="POST" action="{{ route('items.store') }}" class="form-grid">
                        @csrf
                        <div class="field">
                            <label for="admin_item_user">Pemilik konten</label>
                            <select id="admin_item_user" name="user_id" required>
                                <option value="">Pilih user</option>
                                @foreach ($userOptions as $managedUser)
                                    <option value="{{ $managedUser->id }}" @selected((string) old('user_id') === (string) $managedUser->id)>
                                        {{ $managedUser->name }} - {{ $managedUser->email }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="admin_item_type">Jenis konten</label>
                            <select id="admin_item_type" name="type" required>
                                @foreach ($types as $value => $label)
                                    <option value="{{ $value }}" @selected(old('type') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="admin_item_priority">Prioritas</label>
                            <select id="admin_item_priority" name="priority" required>
                                @foreach ($priorities as $value => $label)
                                    <option value="{{ $value }}" @selected(old('priority', 'medium') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="admin_item_due_at">Tanggal dan waktu</label>
                            <input id="admin_item_due_at" name="due_at" type="datetime-local" value="{{ old('due_at') }}">
                        </div>
                        <div class="field full">
                            <label for="admin_item_title">Judul konten</label>
                            <input id="admin_item_title" name="title" value="{{ old('title') }}" required>
                        </div>
                        <div class="field full">
                            <label for="admin_item_description">Catatan konten</label>
                            <textarea id="admin_item_description" name="description">{{ old('description') }}</textarea>
                        </div>
                        <div class="field">
                            <label for="admin_item_repeat_rule">Pengulangan</label>
                            <input id="admin_item_repeat_rule" name="repeat_rule" value="{{ old('repeat_rule') }}">
                        </div>
                        <div class="field">
                            <button class="btn mint admin-form-button" type="submit">Tambah konten</button>
                        </div>
                    </form>
                </div>
            </section>

            <section class="grid grid-2">
                <div class="panel">
                    <h2>Pengguna platform</h2>
                    <div class="admin-table-wrap">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Nama</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Item</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($users as $managedUser)
                                    <tr>
                                        <td>{{ $managedUser->name }}</td>
                                        <td>{{ $managedUser->email }}</td>
                                        <td>
                                            <span class="badge {{ $managedUser->role === 'admin' ? 'high' : ($managedUser->role === 'project_manager' ? 'medium' : 'low') }}">
                                                {{ $managedUser->roleLabel() }}
                                            </span>
                                        </td>
                                        <td>{{ $managedUser->productivity_items_count }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <aside class="panel">
                    <h2>Agenda seluruh platform</h2>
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
                <h2>Manajemen konten produktivitas</h2>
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
                            <span class="admin-item-marker">CRUD</span>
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
                                    Pemilik: {{ $item->user?->name ?? 'User tidak ditemukan' }}
                                    |
                                    @if ($item->due_at)
                                        Jadwal: {{ $item->due_at->format('d M Y H:i') }}
                                    @else
                                        Tanpa jadwal
                                    @endif
                                </div>
                            </div>
                            <div class="item-actions">
                                <a class="btn secondary" href="{{ route('items.edit', $item) }}">Edit</a>
                                <form method="POST" action="{{ route('items.destroy', $item) }}" class="inline-form">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn danger" type="submit" onclick="return confirm('Hapus konten ini?')">Hapus</button>
                                </form>
                            </div>
                        </article>
                    @empty
                        <div class="panel">
                            <h3>Belum ada konten</h3>
                            <p>Belum ada item produktivitas dari pengguna.</p>
                        </div>
                    @endforelse
                </div>
            </section>
        </div>
    </main>
@endsection
