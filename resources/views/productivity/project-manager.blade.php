@extends('layouts.app', ['title' => 'Project Manager - Fokusin'])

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
                <span>Fokusin Project</span>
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
                    <p class="eyebrow">Ruang kendali proyek</p>
                    <h1>Buat proyek, susun jadwal, bagi tugas, dan pantau progres tim.</h1>
                    <p>
                        Project Manager mengelola rencana kerja dari awal sampai akhir: membuat proyek baru,
                        menentukan jadwal dan anggaran, membagi tugas ke anggota, lalu memantau perkembangan
                        kerja secara keseluruhan.
                    </p>
                </div>
                <div class="panel metric">
                    <span>Progress tim</span>
                    <strong>{{ $stats['total'] ? round(($stats['done'] / $stats['total']) * 100) : 0 }}%</strong>
                    <p class="small">{{ $stats['done'] }} selesai dari {{ $stats['total'] }} item kerja.</p>
                </div>
            </section>

            <section class="band">
                <div class="grid grid-5">
                    <div class="card metric"><span>Proyek</span><strong>{{ $projectStats['projects'] }}</strong><span>Planner aktif</span></div>
                    <div class="card metric"><span>Tugas</span><strong>{{ $projectStats['tasks'] }}</strong><span>To-do tim</span></div>
                    <div class="card metric"><span>Anggota</span><strong>{{ $projectStats['members'] }}</strong><span>User tersedia</span></div>
                    <div class="card metric"><span>Anggaran</span><strong>{{ $projectStats['budgetPlans'] }}</strong><span>Rencana tercatat</span></div>
                    <div class="card metric"><span>Terlambat</span><strong>{{ $stats['overdue'] }}</strong><span>Perlu follow up</span></div>
                </div>
            </section>

            <section class="grid grid-2 admin-action-grid">
                <div class="panel">
                    <span class="admin-section-label">Proyek baru</span>
                    <h2>Rencanakan jadwal dan anggaran</h2>
                    <form method="POST" action="{{ route('items.store') }}" class="form-grid">
                        @csrf
                        <input type="hidden" name="type" value="planner">
                        <input type="hidden" name="priority" value="{{ old('priority', 'medium') }}">
                        <div class="field">
                            <label for="project_user_id">Penanggung jawab</label>
                            <select id="project_user_id" name="user_id" required>
                                <option value="">Pilih anggota</option>
                                @foreach ($members as $member)
                                    <option value="{{ $member->id }}" @selected((string) old('user_id') === (string) $member->id)>
                                        {{ $member->name }} - {{ $member->email }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="project_due_at">Target selesai</label>
                            <input id="project_due_at" name="due_at" type="datetime-local" value="{{ $dueAtValue }}">
                        </div>
                        <div class="field full">
                            <label for="project_title">Nama proyek</label>
                            <input id="project_title" name="title" value="{{ old('title') }}" placeholder="Contoh: Peluncuran dashboard laporan" required>
                        </div>
                        <div class="field full">
                            <label for="project_description">Rencana kerja</label>
                            <textarea id="project_description" name="description" placeholder="Tujuan, ruang lingkup, milestone, dan kebutuhan tim">{{ old('description') }}</textarea>
                        </div>
                        <div class="field">
                            <label for="project_budget">Anggaran</label>
                            <input id="project_budget" name="repeat_rule" value="{{ old('repeat_rule') }}" placeholder="Contoh: Rp 5.000.000">
                        </div>
                        <div class="field">
                            <button class="btn mint admin-form-button" type="submit">Buat proyek</button>
                        </div>
                    </form>
                </div>

                <div class="panel">
                    <span class="admin-section-label">Pembagian tugas</span>
                    <h2>Assign pekerjaan ke anggota</h2>
                    <form method="POST" action="{{ route('items.store') }}" class="form-grid">
                        @csrf
                        <div class="field">
                            <label for="task_user_id">Anggota</label>
                            <select id="task_user_id" name="user_id" required>
                                <option value="">Pilih anggota</option>
                                @foreach ($members as $member)
                                    <option value="{{ $member->id }}" @selected((string) old('user_id') === (string) $member->id)>
                                        {{ $member->name }} - {{ $member->email }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="task_type">Jenis kerja</label>
                            <select id="task_type" name="type" required>
                                @foreach ($types as $value => $label)
                                    <option value="{{ $value }}" @selected(old('type', 'task') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="task_priority">Prioritas</label>
                            <select id="task_priority" name="priority" required>
                                @foreach ($priorities as $value => $label)
                                    <option value="{{ $value }}" @selected(old('priority', 'medium') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="task_due_at">Deadline</label>
                            <input id="task_due_at" name="due_at" type="datetime-local" value="{{ $dueAtValue }}">
                        </div>
                        <div class="field full">
                            <label for="task_title">Judul tugas</label>
                            <input id="task_title" name="title" value="{{ old('title') }}" placeholder="Contoh: Susun dokumen kebutuhan proyek" required>
                        </div>
                        <div class="field full">
                            <label for="task_description">Instruksi kerja</label>
                            <textarea id="task_description" name="description" placeholder="Detail output, referensi, dan catatan koordinasi">{{ old('description') }}</textarea>
                        </div>
                        <div class="field">
                            <label for="task_repeat_rule">Konteks proyek</label>
                            <input id="task_repeat_rule" name="repeat_rule" value="{{ old('repeat_rule') }}" placeholder="Nama proyek atau sprint">
                        </div>
                        <div class="field">
                            <button class="btn mint admin-form-button" type="submit">Bagikan tugas</button>
                        </div>
                    </form>
                </div>
            </section>

            <section class="grid grid-2">
                <div class="panel">
                    <h2>Anggota tim</h2>
                    <div class="admin-table-wrap">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Nama</th>
                                    <th>Email</th>
                                    <th>Item</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($members as $member)
                                    <tr>
                                        <td>{{ $member->name }}</td>
                                        <td>{{ $member->email }}</td>
                                        <td>{{ $member->productivity_items_count }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <aside class="panel">
                    <h2>Agenda proyek dekat</h2>
                    <div class="timeline">
                        @forelse ($nextItems as $item)
                            <div class="timeline-row">
                                <span class="small">{{ $item->due_at->format('d M H:i') }}</span>
                                <div>
                                    <strong>{{ $item->title }}</strong>
                                    <div class="small">{{ $types[$item->type] }} - {{ $item->user?->name ?? 'Anggota tidak ditemukan' }}</div>
                                </div>
                            </div>
                        @empty
                            <p class="small">Belum ada agenda proyek terjadwal.</p>
                        @endforelse
                    </div>
                </aside>
            </section>

            <section class="band">
                <h2>Pemantauan perkembangan kerja</h2>
                <nav class="tabs" aria-label="Filter kerja">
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
                            <form method="POST" action="{{ route('items.toggle', $item) }}" class="inline-form">
                                @csrf
                                @method('PATCH')
                                <button class="check {{ $item->is_done ? 'checked' : '' }}" type="submit" aria-label="Ubah status"></button>
                            </form>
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
                                    Anggota: {{ $item->user?->name ?? 'Anggota tidak ditemukan' }}
                                    |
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
                                    <button class="btn danger" type="submit" onclick="return confirm('Hapus item kerja ini?')">Hapus</button>
                                </form>
                            </div>
                        </article>
                    @empty
                        <div class="panel">
                            <h3>Belum ada pekerjaan</h3>
                            <p>Buat proyek atau bagikan tugas pertama dari form di atas.</p>
                        </div>
                    @endforelse
                </div>
            </section>
        </div>
    </main>
@endsection
