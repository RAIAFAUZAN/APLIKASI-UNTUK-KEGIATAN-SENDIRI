<?php

namespace App\Http\Controllers;

use App\Models\ProductivityItem;
use App\Models\User;
use App\Models\Tag;
use App\Models\Attachment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use HTMLPurifier;
use HTMLPurifier_Config;

class ProductivityController extends Controller
{
    public function index(Request $request): View
    {
        $requestedType = $request->query('type');
        $activeType = is_string($requestedType) ? $requestedType : null;
        $user = $this->currentUser();
        $baseQuery = $this->productivityQuery($user);

        $itemsQuery = clone $baseQuery;

        if ($activeType !== null && array_key_exists($activeType, ProductivityItem::TYPES)) {
            $itemsQuery->where('type', $activeType);
        }

        if ($user->canManageProjects()) {
            $itemsQuery->with('user');
        }

        $items = $itemsQuery->orderBy('is_done')
            ->orderByRaw('due_at is null')
            ->orderBy('due_at')
            ->latest()
            ->get();

        $allItems = (clone $baseQuery)->get();
        $today = Carbon::today();

        $stats = [
            'total' => $allItems->count(),
            'done' => $allItems->where('is_done', true)->count(),
            'open' => $allItems->where('is_done', false)->count(),
            'today' => $allItems->filter(fn (ProductivityItem $item) => $item->due_at?->isSameDay($today))->count(),
            'overdue' => $allItems->filter(fn (ProductivityItem $item) => ! $item->is_done && $item->due_at && $item->due_at->isPast())->count(),
        ];

        $typeCounts = collect(ProductivityItem::TYPES)
            ->mapWithKeys(fn (string $label, string $type) => [$type => $allItems->where('type', $type)->count()]);

        $nextItems = $allItems
            ->where('is_done', false)
            ->filter(fn (ProductivityItem $item) => $item->due_at !== null)
            ->sortBy('due_at')
            ->take(5);

        if ($user->isAdmin()) {
            $users = User::query()
                ->withCount('productivityItems')
                ->orderBy('role')
                ->orderBy('name')
                ->get();

            $adminStats = [
                'users' => $users->count(),
                'admins' => $users->where('role', User::ROLE_ADMIN)->count(),
                'projectManagers' => $users->where('role', User::ROLE_PROJECT_MANAGER)->count(),
                'regularUsers' => $users->where('role', User::ROLE_USER)->count(),
                'content' => $allItems->count(),
            ];

            return view('productivity.admin', [
                'items' => $items,
                'types' => ProductivityItem::TYPES,
                'priorities' => ProductivityItem::PRIORITIES,
                'activeType' => $activeType,
                'stats' => $stats,
                'typeCounts' => $typeCounts,
                'nextItems' => $nextItems,
                'users' => $users,
                'adminStats' => $adminStats,
                'userOptions' => $users->where('role', User::ROLE_USER),
                'roleOptions' => User::ROLE_LABELS,
            ]);
        }

        if ($user->isProjectManager()) {
            $members = User::query()
                ->where('role', User::ROLE_USER)
                ->withCount('productivityItems')
                ->orderBy('name')
                ->get();

            $projectStats = [
                'projects' => $allItems->where('type', 'planner')->count(),
                'tasks' => $allItems->where('type', 'task')->count(),
                'members' => $members->count(),
                'budgetPlans' => $allItems->where('type', 'planner')->filter(fn (ProductivityItem $item) => filled($item->repeat_rule))->count(),
            ];

            return view('productivity.project-manager', [
                'items' => $items,
                'types' => ProductivityItem::TYPES,
                'priorities' => ProductivityItem::PRIORITIES,
                'activeType' => $activeType,
                'stats' => $stats,
                'typeCounts' => $typeCounts,
                'nextItems' => $nextItems,
                'members' => $members,
                'projectStats' => $projectStats,
            ]);
        }

        return view('productivity.index', [
            'items' => $items,
            'types' => ProductivityItem::TYPES,
            'modules' => ProductivityItem::MODULES,
            'priorities' => ProductivityItem::PRIORITIES,
            'activeType' => $activeType,
            'stats' => $stats,
            'typeCounts' => $typeCounts,
            'nextItems' => $nextItems,
        ]);
    }

    public function module(string $module): View|RedirectResponse
    {
        $user = $this->currentUser();

        abort_unless(array_key_exists($module, ProductivityItem::MODULES), 404);

        if ($user->canManageProjects()) {
            return redirect()->route('dashboard');
        }

        $moduleData = ProductivityItem::MODULES[$module];
        $type = $moduleData['type'];

        $items = ProductivityItem::query()
            ->where('user_id', $user->getKey())
            ->where('type', $type)
            ->orderBy('is_done')
            ->orderByRaw('due_at is null')
            ->orderBy('due_at')
            ->latest()
            ->get();

        $today = Carbon::today();
        $stats = [
            'total' => $items->count(),
            'done' => $items->where('is_done', true)->count(),
            'open' => $items->where('is_done', false)->count(),
            'today' => $items->filter(fn (ProductivityItem $item) => $item->due_at?->isSameDay($today))->count(),
            'overdue' => $items->filter(fn (ProductivityItem $item) => ! $item->is_done && $item->due_at && $item->due_at->isPast())->count(),
        ];

        return view('productivity.module', [
            'moduleKey' => $module,
            'module' => $moduleData,
            'items' => $items,
            'stats' => $stats,
            'modules' => ProductivityItem::MODULES,
            'priorities' => ProductivityItem::PRIORITIES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $this->currentUser();
        $data = $this->validatedData($request);

        // When project managers/admins create for other users
        if ($user->canManageProjects()) {
            $ownerData = $request->validate([
                'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', User::ROLE_USER)],
            ]);

            // if manager creating, allow assigned_to if included and valid
            $itemData = $data + ['user_id' => $ownerData['user_id']];
            if (! empty($data['assigned_to']) && is_numeric($data['assigned_to'])) {
                $itemData['assigned_to'] = $data['assigned_to'];
            }

            $item = ProductivityItem::create($itemData);
        } else {
            // Regular user creates their own item; assigned_to forced to creator
            $item = $user->productivityItems()->create($data + ['assigned_to' => $user->getKey()]);
        }

        // Tags (allow comma separated string or array)
        if ($request->filled('tags')) {
            $tagsInput = $request->input('tags');
            $tags = is_array($tagsInput) ? $tagsInput : array_filter(array_map('trim', explode(',', $tagsInput)));

            foreach ($tags as $tagName) {
                if ($tagName === '') {
                    continue;
                }

                $tag = Tag::firstOrCreate(['name' => $tagName]);
                $item->tags()->syncWithoutDetaching($tag->getKey());
            }
        }

        // Attachments (file uploads)
        if ($request->hasFile('attachments')) {
            $files = $request->file('attachments');

            foreach ($files as $file) {
                if (! $file->isValid()) {
                    continue;
                }

                $path = $file->store('attachments', 'public');

                Attachment::create([
                    'productivity_item_id' => $item->getKey(),
                    'filename' => $file->getClientOriginalName(),
                    'path' => $path,
                    'mime' => $file->getClientMimeType(),
                    'size' => $file->getSize(),
                ]);
            }
        }

        // If user requested to send to admin, notify admins and mark flag
        if ($request->boolean('send_to_admin')) {
            $admins = User::query()->where('role', User::ROLE_ADMIN)->get();
            if ($admins->isNotEmpty()) {
                \Illuminate\Support\Facades\Notification::send($admins, new \App\Notifications\ItemAssignedToAdminNotification($item));
            }

            $item->update(['sent_to_admin' => true]);
        }

        return back()->with('status', 'Item produktivitas berhasil ditambahkan.');
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $this->authorizeAdmin();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'role' => ['required', Rule::in(array_keys(User::ROLE_LABELS))],
        ]);

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
        ]);

        return back()->with('status', 'Akun dan hak akses baru berhasil dibuat.');
    }

    public function edit(ProductivityItem $item): View
    {
        $this->authorizeOwner($item);

        return view('productivity.edit', [
            'item' => $item,
            'types' => ProductivityItem::TYPES,
            'priorities' => ProductivityItem::PRIORITIES,
        ]);
    }

    public function update(Request $request, ProductivityItem $item): RedirectResponse
    {
        $this->authorizeOwner($item);

        $data = $this->validatedData($request);

        // Only allow assigned_to change if the current user can manage projects
        if (! $this->currentUser()->canManageProjects()) {
            unset($data['assigned_to']);
        }

        $item->update($data);

        // Tags update (replace tags if provided)
        if ($request->filled('tags')) {
            $tagsInput = $request->input('tags');
            $tags = is_array($tagsInput) ? $tagsInput : array_filter(array_map('trim', explode(',', $tagsInput)));
            $tagIds = [];
            foreach ($tags as $tagName) {
                if ($tagName === '') continue;
                $tag = Tag::firstOrCreate(['name' => $tagName]);
                $tagIds[] = $tag->getKey();
            }
            $item->tags()->sync($tagIds);
        }

        // New attachments
        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                if (! $file->isValid()) continue;
                $path = $file->store('attachments', 'public');
                Attachment::create([
                    'productivity_item_id' => $item->getKey(),
                    'filename' => $file->getClientOriginalName(),
                    'path' => $path,
                    'mime' => $file->getClientMimeType(),
                    'size' => $file->getSize(),
                ]);
            }
        }

        return redirect()->route('dashboard')->with('status', 'Item berhasil diperbarui.');
    }

    public function toggle(ProductivityItem $item): RedirectResponse
    {
        $this->authorizeAdmin();

        $item->update([
            'is_done' => ! $item->is_done,
            'done_at' => $item->is_done ? null : now(),
        ]);

        return back()->with('status', $item->is_done ? 'Status konten ditandai selesai.' : 'Status konten dibuka kembali.');
    }

    public function destroy(ProductivityItem $item): RedirectResponse
    {
        $this->authorizeOwner($item);
        DB::table('productivity_items')
            ->where('id', $item->getKey())
            ->delete();

        return redirect()->route('dashboard')->with('status', 'Item berhasil dihapus.');
    }

    private function validatedData(Request $request): array
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(ProductivityItem::TYPES))],
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:20000'],
            'priority' => ['required', Rule::in(array_keys(ProductivityItem::PRIORITIES))],
            'due_at' => ['nullable', 'date'],
            'repeat_rule' => ['nullable', 'string', 'max:80'],

            // Planner
            'estimated_hours' => ['nullable', 'numeric'],
            'assigned_to' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'parent_id' => ['nullable', 'integer', Rule::exists('productivity_items', 'id')],

            // Reminder
            'notify_at' => ['nullable', 'date'],
            'snooze_until' => ['nullable', 'date'],

            // Notes
            'tags' => ['nullable'], // string or array
            'attachments.*' => ['file', 'max:5120'], // max 5MB per file
            'is_private' => ['nullable', 'boolean'],

            // send to admin
            'send_to_admin' => ['nullable', 'boolean'],
        ]);

        $data['due_at'] = empty($data['due_at']) ? null : Carbon::parse($data['due_at']);
        $data['notify_at'] = empty($data['notify_at']) ? null : Carbon::parse($data['notify_at']);
        $data['snooze_until'] = empty($data['snooze_until']) ? null : Carbon::parse($data['snooze_until']);

        if (! empty($data['description'])) {
            $data['description'] = $this->sanitizeHtml($data['description']);
        }

        return $data;
    }

    private function sanitizeHtml(string $html): string
    {
        $config = HTMLPurifier_Config::createDefault();
        $config->set('HTML.SafeIframe', true);
        $config->set('HTML.Allowed', 'p[style],div[style],span[style],b,strong,i,em,u,s,sub,sup,a[href|title|target],ul[style],ol[style],li[style],br,img[src|alt|width|height|style],h1[style],h2[style],h3[style],h4[style],h5[style],h6[style],blockquote[style],code,pre,table[style|border|cellpadding|cellspacing],thead,tbody,tfoot,tr[style],th[style|colspan|rowspan|scope],td[style|colspan|rowspan],hr');
        $config->set('CSS.AllowedProperties', [
            'text-align',
            'text-decoration',
            'font-weight',
            'font-style',
            'color',
            'background-color',
            'width',
            'height',
            'border',
            'border-collapse',
            'padding',
            'margin-left',
            'margin-right',
        ]);
        $config->set('Attr.AllowedFrameTargets', ['_blank']);
        $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true]);
        $config->set('AutoFormat.RemoveEmpty', true);

        $purifier = new HTMLPurifier($config);

        return $purifier->purify($html);
    }

    private function authorizeOwner(ProductivityItem $item): void
    {
        $user = $this->currentUser();

        abort_unless($user->canManageProjects() || $item->user_id === $user->id, 403);
    }

    public function detachTag(ProductivityItem $item, \App\Models\Tag $tag): \Illuminate\Http\RedirectResponse
    {
        $this->authorizeOwner($item);

        $item->tags()->detach($tag->getKey());

        return back()->with('status', 'Tag dihapus dari item.');
    }

    /**
     * Show a simple Kanban board (Todo / Doing / Done).
     */
    public function kanban(): \Illuminate\View\View
    {
        $user = $this->currentUser();

        // Only show user's own items unless project manager/admin
        $query = ProductivityItem::query();
        if (! $user->canManageProjects()) {
            $query->where('user_id', $user->getKey());
        }

        // We'll use simple mapping: Todo = is_done = false and no assigned_to; Doing = is_done = false and assigned_to != null; Done = is_done = true
        $items = $query->orderBy('is_done')->orderBy('due_at')->get();

        $todo = $items->filter(fn (ProductivityItem $i) => ! $i->is_done && empty($i->assigned_to));
        $doing = $items->filter(fn (ProductivityItem $i) => ! $i->is_done && ! empty($i->assigned_to));
        $done = $items->filter(fn (ProductivityItem $i) => $i->is_done);

        return view('productivity.kanban', [
            'todo' => $todo,
            'doing' => $doing,
            'done' => $done,
        ]);
    }

    /**
     * Move an item between kanban columns. Accepts 'column' = todo|doing|done
     */
    public function move(Request $request, ProductivityItem $item): \Illuminate\Http\JsonResponse
    {
        $this->authorizeOwner($item);

        $data = $request->validate([
            'column' => ['required', Rule::in(['todo', 'doing', 'done'])],
        ]);

        $column = $data['column'];

        if ($column === 'done') {
            $item->update(['is_done' => true]);
        } elseif ($column === 'doing') {
            // mark not done and keep assigned_to if exists; set assigned_to to owner if empty
            $update = ['is_done' => false];
            if (empty($item->assigned_to)) {
                $update['assigned_to'] = $this->currentUser()->getKey();
            }
            $item->update($update);
        } else { // todo
            $item->update(['is_done' => false, 'assigned_to' => null]);
        }

        return response()->json(['ok' => true]);
    }

    private function authorizeAdmin(): void
    {
        abort_unless($this->currentUser()->canManageProjects(), 403);
    }

    private function currentUser(): User
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            abort(403);
        }

        return $user;
    }

    /**
     * @return Builder
     */
    private function productivityQuery(User $user): Builder
    {
        $query = ProductivityItem::query();

        if (! $user->canManageProjects()) {
            $query->where('user_id', $user->getKey());
        }

        return $query;
    }
}
