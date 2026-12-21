<?php

namespace App\Http\Controllers;

use App\Models\Friendship;
use App\Models\PublicPage;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SearchController extends Controller
{
    public function index(Request $request): Response
    {
        $query = $request->get('q', '');
        $authUser = $request->user();

        $users = collect();
        $pages = collect();

        if (mb_strlen($query) >= 2) {
            $safeQuery = addcslashes($query, '%_\\');

            $friendIds = Friendship::where('status', 'accepted')
                ->where(function ($q) use ($authUser) {
                    $q->where('sender_id', $authUser->id)
                      ->orWhere('receiver_id', $authUser->id);
                })
                ->get()
                ->map(fn($f) => $f->sender_id === $authUser->id ? $f->receiver_id : $f->sender_id)
                ->flip()
                ->all();

            $pendingSentIds = Friendship::where('sender_id', $authUser->id)
                ->where('status', 'pending')
                ->pluck('receiver_id')
                ->flip()
                ->all();

            $users = User::where('id', '!=', $authUser->id)
                ->where(function ($q) use ($safeQuery) {
                    $q->where('name', 'like', "%{$safeQuery}%")
                        ->orWhere('username', 'like', "%{$safeQuery}%");
                })
                ->select('id', 'name', 'username', 'avatar', 'bio')
                ->limit(20)
                ->get()
                ->map(function ($user) use ($friendIds, $pendingSentIds) {
                    $user->friendship_status = isset($friendIds[$user->id])
                        ? 'friends'
                        : (isset($pendingSentIds[$user->id]) ? 'pending_sent' : 'none');
                    return $user;
                });

            $pages = PublicPage::where('name', 'like', "%{$safeQuery}%")
                ->withCount('subscribers')
                ->with('admin:id,name,username')
                ->limit(20)
                ->get();
        }

        return Inertia::render('social/Search', [
            'query' => $query,
            'users' => $users,
            'pages' => $pages,
        ]);
    }
}
