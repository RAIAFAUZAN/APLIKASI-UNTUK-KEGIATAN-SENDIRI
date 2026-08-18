<?php

namespace App\Http\Controllers;

use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class TagController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $q = $request->query('q', $request->query('query', ''));

        $tags = Tag::query()
            ->when($q !== '', fn($qBuilder) => $qBuilder->where('name', 'like', '%'.trim($q).'%'))
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'name']);

        return response()->json($tags);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
        ]);

        $tag = Tag::firstOrCreate(['name' => trim($data['name'])]);

        return response()->json($tag, 201);
    }

    public function destroy(Tag $tag): JsonResponse
    {
        $user = auth()->user();
        abort_unless($user && $user->canManageProjects(), 403);

        $tag->delete();

        return response()->json(['deleted' => true]);
    }
}
