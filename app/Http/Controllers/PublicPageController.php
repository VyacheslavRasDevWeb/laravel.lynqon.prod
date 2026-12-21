<?php

namespace App\Http\Controllers;

use App\Models\PublicPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PublicPageController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $search = trim((string) $request->get('q', ''));
        $safeSearch = $search !== '' ? addcslashes($search, '%_\\') : '';

        $subscribedIds = $user->subscriptions()->pluck('public_page_id')->toArray();

        // Subscribed pages — always at the top (all of them, no pagination)
        $subscribedPages = PublicPage::withCount('subscribers')
            ->with('admin:id,name,avatar')
            ->whereIn('id', $subscribedIds)
            ->when($safeSearch !== '', fn($q) => $q->where('name', 'like', "%{$safeSearch}%"))
            ->get();

        // Other pages — random order, paginated
        $otherPages = PublicPage::withCount('subscribers')
            ->with('admin:id,name,avatar')
            ->whereNotIn('id', $subscribedIds)
            ->when($safeSearch !== '', fn($q) => $q->where('name', 'like', "%{$safeSearch}%"))
            ->inRandomOrder()
            ->paginate(24);

        return Inertia::render('social/Pages', [
            'subscribedPages' => $subscribedPages,
            'otherPages' => $otherPages,
            'subscribedIds' => $subscribedIds,
            'searchQuery' => $search,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('social/CreatePage');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'website' => ['nullable', 'url', 'max:255'],
            'avatar' => ['nullable', 'image', 'max:2048'],
            'cover' => ['nullable', 'image', 'max:5120'],
        ]);

        $slug = Str::slug($validated['name']) . '-' . Str::random(6);

        $avatarPath = isset($validated['avatar'])
            ? $request->file('avatar')->store('pages/avatars', 'public')
            : null;

        $coverPath = isset($validated['cover'])
            ? $request->file('cover')->store('pages/covers', 'public')
            : null;

        $page = PublicPage::create([
            'admin_id' => $request->user()->id,
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'website' => $validated['website'] ?? null,
            'avatar' => $avatarPath,
            'cover' => $coverPath,
        ]);

        return redirect()->route('pages.show', $page)->with('success', 'Page created.');
    }

    public function show(Request $request, PublicPage $page): Response
    {
        $user = $request->user();

        $page->load(['admin:id,name,username,avatar']);
        $page->loadCount('subscribers');

        $posts = $page->posts()->with(['user:id,name,username,avatar', 'media'])->paginate(20);
        $isSubscribed = $user ? $user->isSubscribedTo($page) : false;
        $isAdmin = $user && $page->admin_id === $user->id;
        $isSiteAdmin = $user && $user->isAdmin();

        return Inertia::render('social/PageDetail', [
            'page' => $page,
            'posts' => $posts,
            'isSubscribed' => $isSubscribed,
            'isAdmin' => $isAdmin,
            'isSiteAdmin' => $isSiteAdmin,
        ]);
    }

    public function edit(Request $request, PublicPage $page): Response
    {
        abort_unless($page->admin_id === $request->user()->id, 403);

        return Inertia::render('social/EditPage', [
            'page' => $page,
        ]);
    }

    public function update(Request $request, PublicPage $page): RedirectResponse
    {
        abort_unless($page->admin_id === $request->user()->id, 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'website' => ['nullable', 'url', 'max:255'],
            'avatar' => ['nullable', 'image', 'max:2048'],
            'cover' => ['nullable', 'image', 'max:5120'],
        ]);

        if ($request->hasFile('avatar')) {
            if ($page->avatar) Storage::disk('public')->delete($page->avatar);
            $validated['avatar'] = $request->file('avatar')->store('pages/avatars', 'public');
        } else {
            unset($validated['avatar']);
        }

        if ($request->hasFile('cover')) {
            if ($page->cover) Storage::disk('public')->delete($page->cover);
            $validated['cover'] = $request->file('cover')->store('pages/covers', 'public');
        } else {
            unset($validated['cover']);
        }

        $page->update($validated);

        return redirect()->route('pages.show', $page)->with('success', 'Сообщество обновлено.');
    }

    public function destroy(Request $request, PublicPage $page): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || $page->admin_id === $user->id, 403);

        if ($page->avatar) Storage::disk('public')->delete($page->avatar);
        if ($page->cover) Storage::disk('public')->delete($page->cover);

        $page->delete();

        return redirect()->route('pages.index')->with('success', 'Page deleted.');
    }

    public function subscribe(Request $request, PublicPage $page): RedirectResponse
    {
        $user = $request->user();

        if (!$user->isSubscribedTo($page)) {
            $user->subscriptions()->attach($page->id);
        }

        return back()->with('success', 'Subscribed.');
    }

    public function unsubscribe(Request $request, PublicPage $page): RedirectResponse
    {
        $request->user()->subscriptions()->detach($page->id);

        return back()->with('success', 'Unsubscribed.');
    }
}
