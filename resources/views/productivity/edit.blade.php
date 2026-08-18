@extends('layouts.app', ['title' => 'Edit Item - Fokusin'])

@section('body')
    @php
        $dueAtValue = old('due_at', optional($item->due_at)->format('Y-m-d\TH:i'));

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
                <a class="btn secondary" href="{{ route('dashboard') }}">Kembali</a>
                <a class="btn secondary" href="{{ route('boards.index') }}">Boards</a>
            </div>
        </div>
    </header>

    <main class="page">
        <div class="shell" style="max-width: 760px;">
            <div class="panel">
                <h1>Edit item</h1>

                @if ($errors->any())
                    <div class="error">
                        @foreach ($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('items.update', $item) }}" class="form-grid" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    <div class="field">
                        <label for="type">Jenis tool</label>
                        <select id="type" name="type" required>
                            @foreach ($types as $value => $label)
                                <option value="{{ $value }}" @selected(old('type', $item->type) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="priority">Prioritas</label>
                        <select id="priority" name="priority" required>
                            @foreach ($priorities as $value => $label)
                                <option value="{{ $value }}" @selected(old('priority', $item->priority) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field full">
                        <label for="title">Judul</label>
                        <input id="title" name="title" value="{{ old('title', $item->title) }}" required>
                    </div>
                    <div class="field full">
                        <label for="description">Catatan</label>
                        <textarea id="description" class="{{ $item->type === 'note' ? 'js-rich-editor' : '' }}" name="description">{{ old('description', $item->description) }}</textarea>
                    </div>

                    <div class="field">
                        <label for="tags">Tags (pisahkan koma)</label>
                        <input id="tags" name="tags" value="{{ old('tags', $item->tags->pluck('name')->join(', ')) }}" placeholder="rapat, keputusan">
                        @if ($item->tags->count())
                            <div class="small">Tags saat ini:
                                @foreach($item->tags as $tag)
                                    <form method="POST" action="{{ route('items.tags.detach', [$item, $tag]) }}" style="display:inline; margin-right:6px">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn tiny" type="submit">&times; {{ $tag->name }}</button>
                                    </form>
                                @endforeach
                            </div>
                        @endif
                    </div>
                    <div class="field">
                        <label for="due_at">Tanggal dan waktu</label>
                        <input id="due_at" name="due_at" type="datetime-local" value="{{ $dueAtValue }}">
                    </div>

                    @if ($item->type === 'planner' && auth()->user() && auth()->user()->canManageProjects())
                        <div class="field">
                            <label for="assigned_to">Tugaskan ke</label>
                            <select id="assigned_to" name="assigned_to">
                                <option value="">(Pilih anggota)</option>
                                @foreach(App\Models\User::where('role', App\Models\User::ROLE_USER)->orderBy('name')->get() as $u)
                                    <option value="{{ $u->id }}" @selected(old('assigned_to', $item->assigned_to) == $u->id)>{{ $u->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    @if ($item->attachments->count())
                        <div class="field full">
                            <label>Lampiran</label>
                            <div>
                                @foreach($item->attachments as $att)
                                    <div style="margin-bottom:6px">
                                        <a href="{{ Storage::url($att->path) }}" target="_blank">{{ $att->filename }}</a>
                                        <form method="POST" action="{{ route('attachments.destroy', $att) }}" style="display:inline; margin-left:8px">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn danger tiny" type="submit" onclick="return confirm('Hapus lampiran?')">Hapus</button>
                                        </form>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="field">
                        <label for="attachments">Tambahkan lampiran</label>
                        <input id="attachments" name="attachments[]" type="file" multiple>
                    </div>

                    @if ($item->type === 'note')
                        @include('productivity.partials.tinymce', [
                            'selector' => '#description',
                            'formSelector' => 'form[action="' . route('items.update', $item) . '"]',
                            'height' => 380,
                        ])
                    @endif

                    <div class="field">
                        <label for="repeat_rule">Pengulangan</label>
                        <input id="repeat_rule" name="repeat_rule" value="{{ old('repeat_rule', $item->repeat_rule) }}">
                    </div>
                    <div class="field small-checkbox">
                        <input id="send_to_admin" type="checkbox" name="send_to_admin" value="1" @checked(old('send_to_admin', $item->sent_to_admin))>
                        <label for="send_to_admin">Kirim ke admin untuk ditinjau</label>
                    </div>

                    <div class="field full" style="display: flex; gap: 10px; flex-wrap: wrap;">
                        <button class="btn mint" type="submit">Simpan</button>
                        <a class="btn secondary" href="{{ route('dashboard') }}">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </main>
@endsection
