<?php

namespace App\Http\Controllers;

use App\Models\HabitCompletion;
use App\Models\ProductivityItem;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class HabitCompletionController extends Controller
{
    public function store(Request $request, ProductivityItem $item)
    {
        $user = auth()->user();
        abort_unless($user->canManageProjects() || $item->user_id === $user->getKey(), 403);

        abort_unless($item->type === 'habit', 400);

        $date = $request->input('date');
        $completedAt = $date ? Carbon::parse($date)->toDateString() : Carbon::today()->toDateString();

        HabitCompletion::firstOrCreate([
            'productivity_item_id' => $item->getKey(),
            'completed_at' => $completedAt,
        ]);

        return back()->with('status', 'Habit dicatat untuk '.$completedAt.'.');
    }

    public function destroy(ProductivityItem $item, $date)
    {
        $user = auth()->user();
        abort_unless($user->canManageProjects() || $item->user_id === $user->getKey(), 403);

        $parsed = Carbon::parse($date)->toDateString();

        HabitCompletion::where('productivity_item_id', $item->getKey())
            ->where('completed_at', $parsed)
            ->delete();

        return back()->with('status', 'Catatan habit dihapus untuk '.$parsed.'.');
    }
}
