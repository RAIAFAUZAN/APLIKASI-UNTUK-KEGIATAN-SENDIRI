<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class AttachmentController extends Controller
{
    public function destroy(Attachment $attachment): RedirectResponse
    {
        $user = auth()->user();
        $item = $attachment->productivityItem;

        abort_unless($user && ($user->canManageProjects() || $item->user_id === $user->getKey()), 403);

        if ($attachment->path && Storage::disk('public')->exists($attachment->path)) {
            Storage::disk('public')->delete($attachment->path);
        }

        $attachment->delete();

        return back()->with('status', 'Lampiran dihapus.');
    }

    public function uploadImage(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'image', 'max:5120'],
        ]);

        $file = $request->file('file');
        $path = $file->store('tinymce', 'public');

        return response()->json(['location' => Storage::url($path)]);
    }
}
