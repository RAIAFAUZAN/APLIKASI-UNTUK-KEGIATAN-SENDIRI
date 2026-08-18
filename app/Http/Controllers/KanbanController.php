<?php

namespace App\Http\Controllers;

use App\Models\KanbanBoard;
use App\Models\KanbanCard;
use App\Models\KanbanList;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KanbanController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        try {
            $board = KanbanBoard::where('user_id', $user->id)->first();

            if (! $board) {
                DB::transaction(function () use ($user, &$board): void {
                    $board = KanbanBoard::create([
                        'user_id' => $user->id,
                        'title' => $user->name . "'s Board",
                    ]);

                    KanbanList::create(['board_id' => $board->id, 'title' => 'Todo', 'position' => 0]);
                    KanbanList::create(['board_id' => $board->id, 'title' => 'Doing', 'position' => 1]);
                    KanbanList::create(['board_id' => $board->id, 'title' => 'Done', 'position' => 2]);
                });

                $board->refresh();
            }

            $board->load(['lists.cards']);

            return view('productivity.kanban', ['board' => $board]);
        } catch (QueryException $e) {
            return view('productivity.kanban-missing', ['error' => $e->getMessage()]);
        }
    }

    public function storeCard(Request $request): JsonResponse
    {
        $data = $request->validate([
            'list_id' => ['required', 'integer', 'exists:kanban_lists,id'],
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);

        $list = KanbanList::with('board')->findOrFail($data['list_id']);
        $this->authorizeList($list);

        $card = KanbanCard::create([
            'list_id' => $list->id,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'created_by' => Auth::id(),
            'position' => ((int) KanbanCard::where('list_id', $list->id)->max('position')) + 1,
        ]);

        return response()->json(['card' => $card]);
    }

    public function updateCard(Request $request, KanbanCard $card): JsonResponse
    {
        $this->authorizeCard($card);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);

        $card->update([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
        ]);

        return response()->json(['card' => $card->fresh()]);
    }

    public function destroyCard(KanbanCard $card): JsonResponse
    {
        $this->authorizeCard($card);

        $listId = $card->list_id;
        $card->delete();
        $this->compactListPositions($listId);

        return response()->json(['ok' => true]);
    }

    public function reorder(Request $request): JsonResponse
    {
        $payload = $request->has('columns')
            ? $request->validate([
                'columns' => ['required', 'array'],
                'columns.*.list_id' => ['required', 'integer', 'exists:kanban_lists,id'],
                'columns.*.card_ids' => ['present', 'array'],
                'columns.*.card_ids.*' => ['integer', 'exists:kanban_cards,id'],
            ])
            : $request->validate([
                'list_id' => ['required', 'integer', 'exists:kanban_lists,id'],
                'card_ids' => ['required', 'array'],
                'card_ids.*' => ['integer', 'exists:kanban_cards,id'],
            ]);

        $columns = $payload['columns'] ?? [[
            'list_id' => $payload['list_id'],
            'card_ids' => $payload['card_ids'],
        ]];

        $lists = KanbanList::with('board')
            ->whereIn('id', collect($columns)->pluck('list_id')->all())
            ->get()
            ->keyBy('id');

        foreach ($columns as $column) {
            $list = $lists->get($column['list_id']);
            abort_unless($list instanceof KanbanList, 404);
            $this->authorizeList($list);
        }

        $cardIds = collect($columns)->flatMap(fn (array $column) => $column['card_ids'])->unique()->values();
        $authorizedCardCount = KanbanCard::query()
            ->whereIn('id', $cardIds)
            ->whereHas('list.board', fn ($query) => $query->where('user_id', Auth::id()))
            ->count();

        abort_unless($authorizedCardCount === $cardIds->count(), 403);

        DB::transaction(function () use ($columns): void {
            foreach ($columns as $column) {
                foreach ($column['card_ids'] as $position => $cardId) {
                    KanbanCard::where('id', $cardId)->update([
                        'list_id' => $column['list_id'],
                        'position' => $position,
                    ]);
                }
            }
        });

        return response()->json(['ok' => true]);
    }

    private function authorizeList(KanbanList $list): void
    {
        abort_unless((int) $list->board?->user_id === (int) Auth::id(), 403);
    }

    private function authorizeCard(KanbanCard $card): void
    {
        $card->loadMissing('list.board');

        abort_unless((int) $card->list?->board?->user_id === (int) Auth::id(), 403);
    }

    private function compactListPositions(int $listId): void
    {
        KanbanCard::where('list_id', $listId)
            ->orderBy('position')
            ->orderBy('id')
            ->get()
            ->each(function (KanbanCard $card, int $position): void {
                $card->update(['position' => $position]);
            });
    }
}
