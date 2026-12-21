<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\PostMedia;
use App\Models\PublicPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\File;
use Inertia\Inertia;

class PostController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'content' => ['nullable', 'string', 'max:5000'],
            'public_page_id' => ['nullable', 'exists:public_pages,id'],
            'is_public' => ['boolean'],
            'media' => ['nullable', 'array', 'max:10'],
            'media.*' => [
                File::types(['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'mov'])
                    ->max(50 * 1024),
            ],
        ]);

        $content = trim($validated['content'] ?? '');

        if ($content === '' && !$request->hasFile('media')) {
            return back()->withErrors(['content' => 'Добавьте текст или прикрепите медиафайл.']);
        }

        if (isset($validated['public_page_id'])) {
            $page = PublicPage::findOrFail($validated['public_page_id']);
            abort_unless($page->admin_id === $request->user()->id, 403);
        }

        $post = Post::create([
            'user_id' => $request->user()->id,
            'public_page_id' => $validated['public_page_id'] ?? null,
            'content' => $content,
            'is_public' => $validated['is_public'] ?? true,
        ]);

        if ($request->hasFile('media')) {
            foreach ($request->file('media') as $index => $file) {
                $path = $file->store('posts', 'public');
                $type = str_starts_with($file->getMimeType(), 'video') ? 'video' : 'image';

                PostMedia::create([
                    'post_id' => $post->id,
                    'file_path' => $path,
                    'type' => $type,
                    'sort_order' => $index,
                ]);
            }
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Публикация создана!']);

        return back();
    }

    public function update(Request $request, Post $post): RedirectResponse
    {
        abort_unless($post->user_id === $request->user()->id, 403);

        $validated = $request->validate([
            'content' => ['required', 'string', 'max:5000'],
            'is_public' => ['boolean'],
        ]);

        $post->update($validated);

        return back()->with('success', 'Post updated.');
    }

    public function destroy(Request $request, Post $post): RedirectResponse
    {
        $user = $request->user();
        $canDelete = $user->isAdmin() ||
            $post->user_id === $user->id ||
            ($post->public_page_id && $post->publicPage->admin_id === $user->id);

        abort_unless($canDelete, 403);

        foreach ($post->media as $media) {
            Storage::disk('public')->delete($media->file_path);
        }

        $post->delete();

        return back()->with('success', 'Post deleted.');
    }
}
