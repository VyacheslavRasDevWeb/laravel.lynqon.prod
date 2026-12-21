<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class FeedController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $friendIds = DB::table('friendships')
            ->where(function ($q) use ($user) {
                $q->where('sender_id', $user->id)->orWhere('receiver_id', $user->id);
            })
            ->where('status', 'accepted')
            ->get()
            ->map(fn($f) => $f->sender_id === $user->id ? $f->receiver_id : $f->sender_id)
            ->toArray();

        $subscribedPageIds = $user->subscriptions()->pluck('public_page_id')->toArray();

        $posts = Post::with(['user:id,name,username,avatar', 'publicPage:id,name,slug,avatar', 'media'])
            ->where(function ($q) use ($friendIds, $subscribedPageIds) {
                // Friends' public posts only
                $q->where(function ($inner) use ($friendIds) {
                    $inner->whereIn('user_id', $friendIds)->where('is_public', true);
                })
                // Subscribed page posts
                ->orWhereIn('public_page_id', $subscribedPageIds);
            })
            ->latest()
            ->paginate(20);

        return Inertia::render('social/Feed', [
            'posts' => $posts,
        ]);
    }
}
