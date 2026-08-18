@extends('layouts.app', ['title' => $module['title'] . ' - Fokusin'])

@section('body')
    @php
        $dueAtValue = old('due_at');

        if ($dueAtValue && str_contains($dueAtValue, ' ')) {
            $dueAtValue = \Illuminate\Support\Carbon::parse($dueAtValue)->format('Y-m-d\TH:i');
        }

        $notifyAtValue = old('notify_at');
        $snoozeUntilValue = old('snooze_until');

        if ($notifyAtValue && str_contains($notifyAtValue, ' ')) {
            $notifyAtValue = \Illuminate\Support\Carbon::parse($notifyAtValue)->format('Y-m-d\TH:i');
        }

        if ($snoozeUntilValue && str_contains($snoozeUntilValue, ' ')) {
            $snoozeUntilValue = \Illuminate\Support\Carbon::parse($snoozeUntilValue)->format('Y-m-d\TH:i');
        }
    @endphp

    <header class="topbar">
        <div class="shell topbar-inner">
            <a class="brand" href="{{ route('dashboard') }}">
                <span class="brand-mark">F</span>
                <span>Fokusin</span>
            </a>
            <div class="nav-actions">
                <a class="btn secondary" href="{{ route('dashboard') }}">Dashboard</a>
                <a class="btn secondary" href="{{ route('boards.index') }}">Boards</a>
                <form method="POST" action="{{ route('logout') }}" class="inline-form">
                    @csrf
                    <button class="btn secondary" type="submit">Keluar</button>
                </form>
            </div>
        </div>
    </header>

    <main class="page module-page module-page-{{ $moduleKey }}">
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

            <section class="hero module-hero">
                <div class="hero-main">
                    <p class="eyebrow">Modul produktivitas</p>
                    <h1>{{ $module['title'] }}</h1>
                    <p>{{ $module['purpose'] }}</p>
                </div>
                <div class="panel metric">
                    <span>Progress modul</span>
                    <strong>{{ $stats['total'] ? round(($stats['done'] / $stats['total']) * 100) : 0 }}%</strong>
                    <p class="small">{{ $stats['done'] }} selesai dari {{ $stats['total'] }} item {{ strtolower($module['title']) }}.</p>
                </div>
            </section>

            <section class="band">
                <nav class="module-nav" aria-label="Navigasi modul">
                    @foreach ($modules as $key => $moduleItem)
                        <a class="module-nav-link {{ $moduleKey === $key ? 'active' : '' }}" href="{{ route('tools.show', $key) }}">
                            {{ $moduleItem['title'] }}
                        </a>
                    @endforeach
                </nav>
            </section>

            <section class="band">
                <div class="grid grid-5">
                    <div class="card metric"><span>Total</span><strong>{{ $stats['total'] }}</strong><span>Semua item</span></div>
                    <div class="card metric"><span>Belum selesai</span><strong>{{ $stats['open'] }}</strong><span>Perlu aksi</span></div>
                    <div class="card metric"><span>Selesai</span><strong>{{ $stats['done'] }}</strong><span>Tuntas</span></div>
                    <div class="card metric"><span>Hari ini</span><strong>{{ $stats['today'] }}</strong><span>Jadwal dekat</span></div>
                    <div class="card metric"><span>Terlambat</span><strong>{{ $stats['overdue'] }}</strong><span>Lewat waktu</span></div>
                </div>
            </section>

            @if ($moduleKey === 'notes')
                <section class="notes-workspace">
                    <div class="panel note-editor-panel">
                        <div class="note-editor-head">
                            <div>
                                <p class="eyebrow">Editor catatan</p>
                                <h2>Tambah Catatan</h2>
                            </div>
                            <span class="badge low">TinyMCE</span>
                        </div>

                        <form id="notes-form" method="POST" action="{{ route('items.store') }}" class="notes-form" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="type" value="{{ $module['type'] }}">

                            <div class="note-title-row">
                                <div class="field">
                                    <label for="title">{{ $module['title_label'] }}</label>
                                    <input id="title" name="title" value="{{ old('title') }}" placeholder="{{ $module['title_placeholder'] }}" required>
                                </div>
                                <div class="field compact">
                                    <label for="priority">Prioritas</label>
                                    <select id="priority" name="priority" required>
                                        @foreach ($priorities as $value => $label)
                                            <option value="{{ $value }}" @selected(old('priority', 'medium') === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="field full">
                                <label for="description">{{ $module['description_label'] }}</label>
                                <textarea id="description" class="js-notes-editor" name="description" placeholder="{{ $module['description_placeholder'] }}">{{ old('description') }}</textarea>
                            </div>

                            <div class="note-meta-grid">
                                <div class="field">
                                    <label for="due_at">{{ $module['date_label'] }}</label>
                                    <input id="due_at" name="due_at" type="datetime-local" value="{{ $dueAtValue }}">
                                </div>
                                <div class="field">
                                    <label for="repeat_rule">Kategori</label>
                                    <input id="repeat_rule" name="repeat_rule" value="{{ old('repeat_rule') }}" placeholder="mis. Rapat, Ide, Keputusan">
                                </div>
                                <div class="field">
                                    <label for="tags">Tags</label>
                                    <input id="tags" name="tags" value="{{ old('tags') }}" placeholder="mis. rapat, keputusan">
                                </div>
                                <div class="field">
                                    <label for="attachments">Lampiran</label>
                                    <input id="attachments" name="attachments[]" type="file" multiple>
                                </div>
                            </div>

                            <div id="attachments-preview" class="attachments-preview" aria-live="polite"></div>

                            <div class="note-action-row">
                                <label class="toggle-line" for="is_private">
                                    <input id="is_private" type="checkbox" name="is_private" value="1" @checked(old('is_private'))>
                                    <span>Privasi: hanya saya yang melihat</span>
                                </label>
                                <label class="toggle-line" for="send_to_admin">
                                    <input id="send_to_admin" type="checkbox" name="send_to_admin" value="1" @checked(old('send_to_admin'))>
                                    <span>Kirim ke admin untuk ditinjau</span>
                                </label>
                                <button class="btn mint" type="submit">Tambah Catatan</button>
                            </div>

                            <div id="notes-draft-status" class="small"></div>
                        </form>
                    </div>

                    <aside class="panel notes-side-panel">
                        <h2>Kegunaan modul</h2>
                        <p>{{ $module['purpose'] }}</p>
                        <hr class="splitter">
                        <h2>Fokus catatan</h2>
                        <div class="admin-mini-list">
                            <span>{{ $stats['total'] }} catatan tersimpan</span>
                            <span>{{ $stats['today'] }} catatan berkonteks hari ini</span>
                            <span>{{ $stats['open'] }} catatan masih aktif</span>
                        </div>
                    </aside>
                </section>
            @else
                <section class="grid grid-2">
                    <div class="panel">
                        <h2>{{ $module['form_title'] }}</h2>
                        <form method="POST" action="{{ route('items.store') }}" class="form-grid">
                            @csrf
                            <input type="hidden" name="type" value="{{ $module['type'] }}">

                            <div class="field">
                                <label for="title">{{ $module['title_label'] }}</label>
                                <input id="title" name="title" value="{{ old('title') }}" placeholder="{{ $module['title_placeholder'] }}" required>
                            </div>
                            <div class="field">
                                <label for="priority">Prioritas</label>
                                <select id="priority" name="priority" required>
                                    @foreach ($priorities as $value => $label)
                                        <option value="{{ $value }}" @selected(old('priority', 'medium') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="field full">
                                <label for="description">{{ $module['description_label'] }}</label>
                                <textarea id="description" name="description" placeholder="{{ $module['description_placeholder'] }}">{{ old('description') }}</textarea>
                            </div>
                            <div class="field">
                                <label for="due_at">{{ $module['date_label'] }}</label>
                                <input id="due_at" name="due_at" type="datetime-local" value="{{ $dueAtValue }}">
                            </div>
                            <div class="field">
                                <label for="repeat_rule">{{ $module['repeat_label'] }}</label>
                                <input id="repeat_rule" name="repeat_rule" value="{{ old('repeat_rule') }}">
                            </div>

                            @if ($moduleKey === 'planner')
                                <div class="field">
                                    <label for="estimated_hours">Perkiraan jam</label>
                                    <input id="estimated_hours" name="estimated_hours" type="number" step="0.25" min="0" value="{{ old('estimated_hours') }}">
                                </div>
                            @endif

                            @if ($moduleKey === 'reminder')
                                <div class="field">
                                    <label for="notify_at">Waktu pengingat</label>
                                    <input id="notify_at" name="notify_at" type="datetime-local" value="{{ $notifyAtValue }}">
                                </div>
                                <div class="field">
                                    <label for="snooze_until">Tunda sampai</label>
                                    <input id="snooze_until" name="snooze_until" type="datetime-local" value="{{ $snoozeUntilValue }}">
                                </div>
                            @endif

                            <div class="field full">
                                <button class="btn mint" type="submit">Tambah {{ $module['title'] }}</button>
                            </div>
                        </form>
                    </div>

                    <aside class="panel">
                        <h2>Kegunaan modul</h2>
                        <p>{{ $module['purpose'] }}</p>
                        <hr class="splitter">
                        <h2>Fokus kerja</h2>
                        <div class="admin-mini-list">
                            <span>{{ $stats['open'] }} item perlu diselesaikan</span>
                            <span>{{ $stats['today'] }} item memiliki jadwal hari ini</span>
                            <span>{{ $stats['done'] }} item sudah tuntas</span>
                        </div>
                    </aside>
                </section>
            @endif

            <section class="band">
                <h2>Daftar {{ $module['title'] }}</h2>
                <div class="item-list">
                    @forelse ($items as $item)
                        <article class="item {{ $item->is_done ? 'done' : '' }}">
                            <span class="admin-item-marker">{{ strtoupper(substr($module['title'], 0, 1)) }}</span>
                            <div>
                                <div class="item-title">
                                    <span>{{ $item->title }}</span>
                                    <span class="badge {{ $item->priority }}">{{ $priorities[$item->priority] }}</span>
                                    @if ($moduleKey === 'notes' && $item->is_private)
                                        <span class="badge low">Privat</span>
                                    @endif
                                </div>

                                @if ($item->description)
                                    @if ($moduleKey === 'notes')
                                        <div class="rich-description">{!! $item->description !!}</div>
                                    @else
                                        <p>{{ strip_tags($item->description) }}</p>
                                    @endif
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

                                @if ($moduleKey === 'todo')
                                    @php
                                        $total = $item->subtasks->count();
                                        $doneCount = $item->subtasks->where('is_done', true)->count();
                                        $progress = $total ? round(($doneCount / $total) * 100) : ($item->is_done ? 100 : 0);
                                    @endphp
                                    <div class="subtask-summary">Checklist: {{ $doneCount }} / {{ $total }} - {{ $progress }}%</div>
                                    <ul class="subtask-list">
                                        @foreach ($item->subtasks as $sub)
                                            <li class="{{ $sub->is_done ? 'done' : '' }}">
                                                <form method="POST" action="{{ route('subtasks.toggle', $sub) }}" class="inline-form">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button class="btn tiny" type="submit">{{ $sub->is_done ? 'Selesai' : 'Belum' }}</button>
                                                </form>
                                                <span>{{ $sub->title }}</span>
                                                <form method="POST" action="{{ route('subtasks.destroy', $sub) }}" class="inline-form">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button class="btn danger tiny" type="submit">Hapus</button>
                                                </form>
                                            </li>
                                        @endforeach
                                    </ul>
                                    <form method="POST" action="{{ route('subtasks.store', $item) }}" class="inline-form module-inline-add">
                                        @csrf
                                        <input name="title" placeholder="Tambah checklist..." required>
                                        <button class="btn" type="submit">Tambah</button>
                                    </form>
                                @elseif ($moduleKey === 'habit')
                                    @php
                                        $completedToday = $item->habitCompletions->contains(fn ($completion) => $completion->completed_at->isSameDay(\Illuminate\Support\Carbon::today()));
                                        $recentCount = $item->habitCompletions->where('completed_at', '>=', \Illuminate\Support\Carbon::today()->subDays(6)->toDateString())->count();
                                    @endphp
                                    <div class="habit-summary">Streak 7 hari: {{ $recentCount }} hari</div>
                                    @if ($completedToday)
                                        <form method="POST" action="{{ route('habit-completions.destroy', [$item, \Illuminate\Support\Carbon::today()->toDateString()]) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn danger" type="submit">Batalkan hari ini</button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('habit-completions.store', $item) }}">
                                            @csrf
                                            <input type="hidden" name="date" value="{{ \Illuminate\Support\Carbon::today()->toDateString() }}">
                                            <button class="btn mint" type="submit">Tandai selesai hari ini</button>
                                        </form>
                                    @endif
                                @elseif ($moduleKey === 'planner')
                                    @if ($item->estimated_hours)
                                        <div class="small">Estimasi: {{ $item->estimated_hours }} jam</div>
                                    @endif
                                    @if ($item->children->count())
                                        <div class="small">Sub-tugas: {{ $item->children->count() }}</div>
                                    @endif
                                @elseif ($moduleKey === 'reminder')
                                    @if ($item->notify_at)
                                        <div class="small">Pengingat: {{ $item->notify_at->format('d M Y H:i') }}</div>
                                    @endif
                                    @if ($item->snooze_until)
                                        <div class="small">Ditunda sampai: {{ $item->snooze_until->format('d M Y H:i') }}</div>
                                    @endif
                                @elseif ($moduleKey === 'notes')
                                    @if ($item->tags->count())
                                        <div class="note-tag-row">
                                            @foreach ($item->tags as $tag)
                                                <span class="badge">{{ $tag->name }}</span>
                                            @endforeach
                                        </div>
                                    @endif
                                    @if ($item->sent_to_admin)
                                        <div class="small">Status tinjauan: dikirim ke admin</div>
                                    @endif
                                @endif

                                @if ($item->attachments->count())
                                    <div class="attachments">
                                        @foreach ($item->attachments as $attachment)
                                            <div class="small attachment-row">
                                                <a href="{{ \Illuminate\Support\Facades\Storage::url($attachment->path) }}" target="_blank">{{ $attachment->filename }}</a>
                                                <form method="POST" action="{{ route('attachments.destroy', $attachment) }}" class="inline-form">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button class="btn danger tiny" type="submit" onclick="return confirm('Hapus lampiran ini?')">Hapus</button>
                                                </form>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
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
                            <h3>Belum ada {{ strtolower($module['title']) }}</h3>
                            <p>Tambahkan data pertama lewat form di atas.</p>
                        </div>
                    @endforelse
                </div>
            </section>
        </div>
    </main>

    @if ($moduleKey === 'notes')
        <style>
            .notes-workspace {
                display: grid;
                gap: 16px;
                grid-template-columns: minmax(0, 1fr);
                align-items: start;
            }

            @media (min-width: 960px) {
                .notes-workspace {
                    grid-template-columns: minmax(0, 1.6fr) minmax(280px, 0.7fr);
                }
            }

            .note-editor-panel {
                border-color: rgba(21, 130, 98, 0.22);
            }

            .note-editor-head,
            .note-action-row,
            .note-title-row,
            .note-meta-grid {
                display: grid;
                gap: 12px;
            }

            .note-editor-head {
                grid-template-columns: 1fr auto;
                align-items: start;
                margin-bottom: 16px;
            }

            .note-title-row,
            .note-meta-grid {
                grid-template-columns: 1fr;
            }

            @media (min-width: 760px) {
                .note-title-row {
                    grid-template-columns: minmax(0, 1fr) 220px;
                }

                .note-meta-grid {
                    grid-template-columns: repeat(2, minmax(0, 1fr));
                }
            }

            .notes-form .field {
                margin-bottom: 14px;
            }

            .notes-form textarea {
                min-height: 320px;
            }

            .notes-form .tox-tinymce {
                border-color: var(--line);
                border-radius: 8px;
                min-height: 360px;
            }

            .note-action-row {
                grid-template-columns: 1fr;
                align-items: center;
                margin-top: 14px;
            }

            @media (min-width: 900px) {
                .note-action-row {
                    grid-template-columns: minmax(180px, 1fr) minmax(200px, 1fr) auto;
                }
            }

            .toggle-line {
                display: flex;
                align-items: center;
                gap: 10px;
                min-height: 40px;
                color: var(--muted);
                font-size: 14px;
                font-weight: 700;
            }

            .toggle-line input {
                width: 18px;
                height: 18px;
                accent-color: var(--mint-dark);
            }

            .attachments-preview {
                display: flex;
                flex-wrap: wrap;
                gap: 8px;
                margin-top: 8px;
            }

            .attachment-pill {
                border: 1px solid var(--line);
                border-radius: 8px;
                background: var(--surface-soft);
                padding: 8px 10px;
                font-size: 13px;
                color: var(--muted);
            }

            .rich-description {
                margin-top: 8px;
                color: var(--ink);
                line-height: 1.65;
            }

            .rich-description p,
            .rich-description ul,
            .rich-description ol,
            .rich-description blockquote,
            .rich-description pre {
                margin: 0 0 10px;
            }

            .rich-description ul,
            .rich-description ol {
                padding-left: 22px;
            }

            .rich-description blockquote {
                border-left: 3px solid var(--mint);
                padding-left: 12px;
                color: var(--muted);
            }

            .rich-description img {
                max-width: 100%;
                border-radius: 8px;
                border: 1px solid var(--line);
            }

            .note-tag-row,
            .attachments {
                display: flex;
                flex-wrap: wrap;
                gap: 8px;
                margin-top: 10px;
            }

            .module-inline-add {
                display: flex;
                flex-wrap: wrap;
                gap: 8px;
                margin-top: 10px;
            }

            .module-inline-add input {
                min-width: 220px;
                flex: 1;
            }
        </style>

        @include('productivity.partials.tinymce', [
            'selector' => '#description',
            'formSelector' => '#notes-form',
            'height' => 440,
        ])

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const form = document.getElementById('notes-form');
                const editor = document.getElementById('description');
                const draftStatus = document.getElementById('notes-draft-status');
                const attachments = document.getElementById('attachments');
                const preview = document.getElementById('attachments-preview');
                const draftKey = 'fokusin-notes-draft-{{ auth()->id() ?? 'guest' }}';

                if (! form || ! editor) {
                    return;
                }

                function setDraftStatus(message) {
                    if (draftStatus) {
                        draftStatus.textContent = message;
                    }
                }

                function saveDraft() {
                    if (window.tinymce) {
                        window.tinymce.triggerSave();
                    }

                    const payload = {
                        title: document.getElementById('title')?.value || '',
                        description: editor.value || '',
                        due_at: document.getElementById('due_at')?.value || '',
                        repeat_rule: document.getElementById('repeat_rule')?.value || '',
                        tags: document.getElementById('tags')?.value || '',
                        is_private: document.getElementById('is_private')?.checked || false,
                        send_to_admin: document.getElementById('send_to_admin')?.checked || false,
                    };

                    try {
                        localStorage.setItem(draftKey, JSON.stringify(payload));
                        setDraftStatus('Draft tersimpan otomatis.');
                    } catch (error) {
                        setDraftStatus('');
                    }
                }

                function restoreDraft() {
                    try {
                        const raw = localStorage.getItem(draftKey);
                        if (! raw) {
                            return;
                        }

                        const payload = JSON.parse(raw);
                        const pairs = {
                            title: payload.title,
                            due_at: payload.due_at,
                            repeat_rule: payload.repeat_rule,
                            tags: payload.tags,
                        };

                        Object.entries(pairs).forEach(([id, value]) => {
                            const input = document.getElementById(id);
                            if (input && ! input.value && value) {
                                input.value = value;
                            }
                        });

                        if (! editor.value && payload.description) {
                            editor.value = payload.description;
                        }

                        const privateInput = document.getElementById('is_private');
                        const adminInput = document.getElementById('send_to_admin');

                        if (privateInput) {
                            privateInput.checked = Boolean(payload.is_private);
                        }

                        if (adminInput) {
                            adminInput.checked = Boolean(payload.send_to_admin);
                        }
                    } catch (error) {
                        localStorage.removeItem(draftKey);
                    }
                }

                function bindAutosave() {
                    let timer = null;

                    form.querySelectorAll('input, textarea, select').forEach((input) => {
                        input.addEventListener('input', function () {
                            clearTimeout(timer);
                            timer = setTimeout(saveDraft, 500);
                        });
                        input.addEventListener('change', saveDraft);
                    });
                }

                function renderAttachmentPreview() {
                    if (! attachments || ! preview) {
                        return;
                    }

                    preview.innerHTML = '';

                    Array.from(attachments.files || []).forEach((file) => {
                        const item = document.createElement('span');
                        item.className = 'attachment-pill';
                        item.textContent = `${file.name} (${Math.ceil(file.size / 1024)} KB)`;
                        preview.appendChild(item);
                    });
                }

                restoreDraft();
                bindAutosave();

                if (attachments) {
                    attachments.addEventListener('change', renderAttachmentPreview);
                }

                document.addEventListener('fokusin:tinymce-change', saveDraft);

                form.addEventListener('submit', function () {
                    if (window.tinymce) {
                        window.tinymce.triggerSave();
                    }

                    try {
                        localStorage.removeItem(draftKey);
                    } catch (error) {
                        // Ignore storage errors.
                    }
                });
            });
        </script>
    @endif
@endsection
