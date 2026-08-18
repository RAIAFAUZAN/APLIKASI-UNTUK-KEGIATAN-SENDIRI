@extends('layouts.app', ['title' => 'Kanban Board - Fokusin'])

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

    <main class="page kanban-page">
        <div class="shell" style="max-width:1200px;">
            <section class="panel kanban-board-panel">
                <div class="kanban-board-head">
                    <div>
                        <h1>{{ $board->title }}</h1>
                        <p class="small">Atur kartu dengan seret dan lepas. Tambah, edit, dan hapus kartu langsung dari board.</p>
                    </div>
                    <span id="kanban-status" class="small" aria-live="polite"></span>
                </div>

                <div class="kanban-wrapper">
                    @foreach($board->lists as $list)
                        <section class="kanban-column" data-list-id="{{ $list->id }}">
                            <div class="kanban-column-header">
                                <h2>{{ $list->title }}</h2>
                                <span class="badge">{{ $list->cards->count() }}</span>
                            </div>

                            <div class="kanban-list" data-list-id="{{ $list->id }}">
                                @foreach($list->cards as $card)
                                    <article class="kanban-card" data-id="{{ $card->id }}" data-description="{{ $card->description }}">
                                        <div class="kanban-card-body">
                                            <strong class="kanban-card-title">{{ $card->title }}</strong>
                                            @if($card->description)
                                                <div class="kanban-card-desc">{{ \Illuminate\Support\Str::limit(strip_tags($card->description), 110) }}</div>
                                            @endif
                                        </div>
                                        <div class="kanban-card-actions">
                                            <button class="kanban-icon-btn js-edit-card" type="button" aria-label="Edit kartu">Edit</button>
                                            <button class="kanban-icon-btn danger js-delete-card" type="button" aria-label="Hapus kartu">Hapus</button>
                                        </div>
                                    </article>
                                @endforeach
                            </div>

                            <form class="kanban-add js-add-card" data-list-id="{{ $list->id }}">
                                <input name="title" placeholder="Judul kartu" class="kanban-add-input" maxlength="160" required>
                                <textarea name="description" placeholder="Deskripsi singkat" class="kanban-add-textarea"></textarea>
                                <button class="btn mint" type="submit">Tambah</button>
                            </form>
                        </section>
                    @endforeach
                </div>
            </section>
        </div>
    </main>

    <div id="kanban-edit-modal" class="kanban-modal" hidden>
        <form class="kanban-modal-dialog" id="kanban-edit-form">
            <div class="kanban-modal-head">
                <h2>Edit kartu</h2>
                <button class="kanban-icon-btn" type="button" id="kanban-edit-close" aria-label="Tutup">Tutup</button>
            </div>
            <input type="hidden" id="kanban-edit-id">
            <label for="kanban-edit-title">Judul</label>
            <input id="kanban-edit-title" maxlength="160" required>
            <label for="kanban-edit-description">Deskripsi</label>
            <textarea id="kanban-edit-description"></textarea>
            <div class="kanban-modal-actions">
                <button class="btn secondary" type="button" id="kanban-edit-cancel">Batal</button>
                <button class="btn mint" type="submit">Simpan</button>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            const status = document.getElementById('kanban-status');
            const modal = document.getElementById('kanban-edit-modal');
            const editForm = document.getElementById('kanban-edit-form');
            const editId = document.getElementById('kanban-edit-id');
            const editTitle = document.getElementById('kanban-edit-title');
            const editDescription = document.getElementById('kanban-edit-description');
            const routes = {
                store: @json(route('kanban.cards.store')),
                reorder: @json(route('kanban.reorder')),
                update: @json(route('kanban.cards.update', ['card' => '__CARD_ID__'])),
                destroy: @json(route('kanban.cards.destroy', ['card' => '__CARD_ID__'])),
            };

            function setStatus(message) {
                if (! status) {
                    return;
                }

                status.textContent = message;
                if (message) {
                    window.clearTimeout(setStatus.timer);
                    setStatus.timer = window.setTimeout(function () {
                        status.textContent = '';
                    }, 2400);
                }
            }

            function cardUrl(template, id) {
                return template.replace('__CARD_ID__', encodeURIComponent(id));
            }

            function requestJson(url, options) {
                return fetch(url, Object.assign({
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                }, options || {})).then(function (response) {
                    if (! response.ok) {
                        return response.text().then(function (text) {
                            throw new Error(text || 'Request gagal.');
                        });
                    }

                    return response.json();
                });
            }

            function updateColumnCounts() {
                document.querySelectorAll('.kanban-column').forEach(function (column) {
                    const badge = column.querySelector('.kanban-column-header .badge');
                    if (badge) {
                        badge.textContent = column.querySelectorAll('.kanban-card').length;
                    }
                });
            }

            function collectColumns() {
                return Array.from(document.querySelectorAll('.kanban-list')).map(function (list) {
                    return {
                        list_id: list.getAttribute('data-list-id'),
                        card_ids: Array.from(list.querySelectorAll('.kanban-card')).map(function (card) {
                            return card.getAttribute('data-id');
                        }),
                    };
                });
            }

            function syncOrder() {
                setStatus('Menyimpan urutan...');

                return requestJson(routes.reorder, {
                    method: 'POST',
                    body: JSON.stringify({ columns: collectColumns() }),
                }).then(function () {
                    updateColumnCounts();
                    setStatus('Urutan tersimpan.');
                }).catch(function (error) {
                    console.error(error);
                    setStatus('Gagal menyimpan urutan. Memuat ulang...');
                    window.setTimeout(function () {
                        location.reload();
                    }, 700);
                });
            }

            function createCardElement(card) {
                const article = document.createElement('article');
                article.className = 'kanban-card';
                article.dataset.id = card.id;
                article.dataset.description = card.description || '';

                const body = document.createElement('div');
                body.className = 'kanban-card-body';

                const title = document.createElement('strong');
                title.className = 'kanban-card-title';
                title.textContent = card.title;
                body.appendChild(title);

                if (card.description) {
                    const description = document.createElement('div');
                    description.className = 'kanban-card-desc';
                    description.textContent = card.description.replace(/<[^>]*>/g, '').slice(0, 110);
                    body.appendChild(description);
                }

                const actions = document.createElement('div');
                actions.className = 'kanban-card-actions';

                const edit = document.createElement('button');
                edit.className = 'kanban-icon-btn js-edit-card';
                edit.type = 'button';
                edit.textContent = 'Edit';
                edit.setAttribute('aria-label', 'Edit kartu');

                const remove = document.createElement('button');
                remove.className = 'kanban-icon-btn danger js-delete-card';
                remove.type = 'button';
                remove.textContent = 'Hapus';
                remove.setAttribute('aria-label', 'Hapus kartu');

                actions.append(edit, remove);
                article.append(body, actions);

                return article;
            }

            function openEditor(cardEl) {
                editId.value = cardEl.dataset.id;
                editTitle.value = cardEl.querySelector('.kanban-card-title')?.textContent || '';
                editDescription.value = cardEl.dataset.description || '';
                modal.hidden = false;
                editTitle.focus();
            }

            function closeEditor() {
                modal.hidden = true;
                editForm.reset();
                editId.value = '';
            }

            if (window.Sortable) {
                document.querySelectorAll('.kanban-list').forEach(function (list) {
                    new Sortable(list, {
                        group: 'kanban',
                        animation: 150,
                        ghostClass: 'kanban-card-ghost',
                        dragClass: 'kanban-card-drag',
                        onEnd: syncOrder,
                    });
                });
            } else {
                setStatus('SortableJS belum bisa dimuat. Drag dan drop belum tersedia.');
            }

            document.querySelectorAll('.js-add-card').forEach(function (form) {
                form.addEventListener('submit', function (event) {
                    event.preventDefault();

                    const title = form.elements.title.value.trim();
                    const description = form.elements.description.value.trim();

                    if (! title) {
                        return;
                    }

                    requestJson(routes.store, {
                        method: 'POST',
                        body: JSON.stringify({
                            list_id: form.getAttribute('data-list-id'),
                            title: title,
                            description: description,
                        }),
                    }).then(function (json) {
                        form.closest('.kanban-column').querySelector('.kanban-list').appendChild(createCardElement(json.card));
                        form.reset();
                        updateColumnCounts();
                        setStatus('Kartu ditambahkan.');
                    }).catch(function (error) {
                        console.error(error);
                        setStatus('Gagal menambah kartu.');
                    });
                });
            });

            document.addEventListener('click', function (event) {
                const editButton = event.target.closest('.js-edit-card');
                const deleteButton = event.target.closest('.js-delete-card');

                if (editButton) {
                    openEditor(editButton.closest('.kanban-card'));
                }

                if (deleteButton) {
                    const card = deleteButton.closest('.kanban-card');
                    if (! window.confirm('Hapus kartu ini?')) {
                        return;
                    }

                    requestJson(cardUrl(routes.destroy, card.dataset.id), {
                        method: 'DELETE',
                    }).then(function () {
                        card.remove();
                        updateColumnCounts();
                        setStatus('Kartu dihapus.');
                    }).catch(function (error) {
                        console.error(error);
                        setStatus('Gagal menghapus kartu.');
                    });
                }
            });

            editForm.addEventListener('submit', function (event) {
                event.preventDefault();

                const id = editId.value;
                const title = editTitle.value.trim();
                const description = editDescription.value.trim();

                if (! id || ! title) {
                    return;
                }

                requestJson(cardUrl(routes.update, id), {
                    method: 'PATCH',
                    body: JSON.stringify({ title: title, description: description }),
                }).then(function (json) {
                    const existing = document.querySelector('.kanban-card[data-id="' + CSS.escape(String(id)) + '"]');
                    if (existing) {
                        existing.replaceWith(createCardElement(json.card));
                    }

                    closeEditor();
                    setStatus('Kartu diperbarui.');
                }).catch(function (error) {
                    console.error(error);
                    setStatus('Gagal memperbarui kartu.');
                });
            });

            document.getElementById('kanban-edit-close').addEventListener('click', closeEditor);
            document.getElementById('kanban-edit-cancel').addEventListener('click', closeEditor);
            modal.addEventListener('click', function (event) {
                if (event.target === modal) {
                    closeEditor();
                }
            });
        });
    </script>

    <style>
        .kanban-page {
            background: linear-gradient(180deg, #f6f8fb 0%, #f2f5f7 100%);
        }

        .kanban-board-panel {
            overflow: hidden;
        }

        .kanban-board-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 18px;
        }

        .kanban-board-head h1 {
            margin-bottom: 6px;
        }

        .kanban-wrapper {
            display: flex;
            gap: 16px;
            align-items: flex-start;
            overflow-x: auto;
            padding: 2px 2px 10px;
        }

        .kanban-column {
            flex: 1 0 280px;
            max-width: 380px;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: #eef2f4;
            padding: 12px;
        }

        .kanban-column-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 10px;
        }

        .kanban-column-header h2 {
            margin: 0;
            font-size: 15px;
        }

        .kanban-list {
            display: flex;
            min-height: 108px;
            max-height: 58vh;
            flex-direction: column;
            gap: 8px;
            overflow-y: auto;
            padding: 2px;
        }

        .kanban-card {
            display: grid;
            gap: 10px;
            border: 1px solid rgba(217, 224, 231, 0.9);
            border-left: 4px solid var(--mint-dark);
            border-radius: 8px;
            background: #fff;
            padding: 12px;
            box-shadow: 0 8px 18px rgba(23, 32, 38, 0.06);
            cursor: grab;
            transition: transform .12s ease, box-shadow .12s ease;
        }

        .kanban-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 14px 30px rgba(23, 32, 38, 0.08);
        }

        .kanban-card:active {
            cursor: grabbing;
        }

        .kanban-card-ghost {
            opacity: 0.55;
        }

        .kanban-card-title {
            display: block;
            margin-bottom: 5px;
            color: var(--ink);
            font-weight: 850;
            line-height: 1.35;
            overflow-wrap: anywhere;
        }

        .kanban-card-desc {
            color: var(--muted);
            font-size: 13px;
            line-height: 1.45;
            overflow-wrap: anywhere;
        }

        .kanban-card-actions {
            display: flex;
            justify-content: flex-end;
            gap: 6px;
        }

        .kanban-icon-btn {
            min-height: 30px;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: #fff;
            color: var(--ink);
            padding: 0 9px;
            font-size: 12px;
            font-weight: 800;
        }

        .kanban-icon-btn.danger {
            border-color: #fac7c7;
            color: var(--danger);
        }

        .kanban-add {
            display: grid;
            gap: 8px;
            margin-top: 12px;
        }

        .kanban-add-input,
        .kanban-add-textarea {
            border-color: rgba(217, 224, 231, 0.95);
            background: #fff;
        }

        .kanban-add-textarea {
            min-height: 72px;
        }

        .kanban-modal {
            position: fixed;
            inset: 0;
            z-index: 30;
            display: grid;
            place-items: center;
            padding: 20px;
            background: rgba(23, 32, 38, 0.38);
        }

        .kanban-modal[hidden] {
            display: none;
        }

        .kanban-modal-dialog {
            display: grid;
            gap: 10px;
            width: min(100%, 520px);
            border: 1px solid var(--line);
            border-radius: 8px;
            background: #fff;
            padding: 18px;
            box-shadow: 0 24px 60px rgba(23, 32, 38, 0.24);
        }

        .kanban-modal-head,
        .kanban-modal-actions {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .kanban-modal-head h2 {
            margin: 0;
        }

        .kanban-modal-actions {
            justify-content: flex-end;
            margin-top: 6px;
        }

        @media (max-width: 760px) {
            .kanban-board-head {
                flex-direction: column;
            }

            .kanban-column {
                flex-basis: 86vw;
            }
        }
    </style>
@endsection
