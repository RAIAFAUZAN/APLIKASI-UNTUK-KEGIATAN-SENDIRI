<?php

namespace App\Http\Controllers;

use App\Models\Subtask;
use App\Models\ProductivityItem;
use Illuminate\Http\Request;

class SubtaskController extends Controller
{
    public function store(Request $request, ProductivityItem $item)
    {
        $user = auth()->user();
        abort_unless($user->canManageProjects() || $item->user_id === $user->getKey(), 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:300'],
        ]);

        $item->subtasks()->create($data);

        return back()->with('status', 'Subtask berhasil ditambahkan.');
    }

    public function toggle(Subtask $subtask)
    {
        $user = auth()->user();
        $item = $subtask->productivityItem;
        abort_unless($user->canManageProjects() || $item->user_id === $user->getKey(), 403);

        $subtask->update(['is_done' => ! $subtask->is_done]);

        return back();
    }

    public function destroy(Subtask $subtask)
    {
        $user = auth()->user();
        $item = $subtask->productivityItem;
        abort_unless($user->canManageProjects() || $item->user_id === $user->getKey(), 403);

        $subtask->delete();

        return back()->with('status', 'Subtask dihapus.');
    }
}
