<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\PublicPage;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class AdminController extends Controller
{
    public function index(Request $request): Response
    {
        $users = User::select('id', 'name', 'username', 'email', 'avatar', 'is_admin', 'created_at', 'email_verified_at')
            ->withCount('posts')
            ->latest()
            ->paginate(30, pageName: 'users_page');

        $pages = PublicPage::withCount(['subscribers', 'posts'])
            ->with('admin:id,name,username')
            ->latest()
            ->paginate(20, pageName: 'pages_page');

        return Inertia::render('admin/Index', [
            'users' => $users,
            'pages' => $pages,
        ]);
    }

    public function users(Request $request): Response
    {
        $search = trim((string) $request->get('q', ''));
        $safe = $search !== '' ? addcslashes($search, '%_\\') : '';

        $users = User::select('id', 'name', 'username', 'email', 'avatar', 'is_admin', 'created_at', 'email_verified_at')
            ->withCount('posts')
            ->when($safe !== '', function ($q) use ($safe) {
                $q->where(function ($inner) use ($safe) {
                    $inner->where('name', 'like', "%{$safe}%")
                          ->orWhere('email', 'like', "%{$safe}%")
                          ->orWhere('username', 'like', "%{$safe}%");
                });
            })
            ->latest()
            ->paginate(30)
            ->withQueryString();

        return Inertia::render('admin/Users', [
            'users' => $users,
            'searchQuery' => $search,
        ]);
    }

    public function deletePost(Request $request, Post $post): RedirectResponse
    {
        foreach ($post->media as $media) {
            Storage::disk('public')->delete($media->file_path);
        }

        $post->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Публикация удалена.']);

        return back();
    }

    public function deletePage(PublicPage $page): RedirectResponse
    {
        if ($page->avatar) Storage::disk('public')->delete($page->avatar);
        if ($page->cover) Storage::disk('public')->delete($page->cover);

        $page->posts()->each(function (Post $post) {
            foreach ($post->media as $media) {
                Storage::disk('public')->delete($media->file_path);
            }
        });

        $page->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Сообщество удалено.']);

        return redirect()->route('admin.index');
    }

    public function deleteUser(User $user): RedirectResponse
    {
        abort_if($user->isAdmin(), 403, 'Нельзя удалить администратора.');

        if ($user->avatar) Storage::disk('public')->delete($user->avatar);
        if ($user->cover_photo) Storage::disk('public')->delete($user->cover_photo);

        $user->posts()->each(function (Post $post) {
            foreach ($post->media as $media) {
                Storage::disk('public')->delete($media->file_path);
            }
        });

        $user->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Пользователь удалён.']);

        return redirect()->route('admin.index');
    }
}
