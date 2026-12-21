<?php

namespace App\Http\Controllers;

use App\Models\Friendship;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class UserProfileController extends Controller
{
    public function show(Request $request, User $user): Response
    {
        $authUser = $request->user();

        $isOwner = $authUser && $authUser->id === $user->id;

        $posts = $user->posts()
            ->with(['user:id,name,username,avatar', 'media', 'publicPage:id,name,slug'])
            ->whereNull('public_page_id')
            ->when(!$isOwner, fn($q) => $q->where('is_public', true))
            ->paginate(20);

        $friendsCount = DB::table('friendships')
            ->where(function ($q) use ($user) {
                $q->where('sender_id', $user->id)->orWhere('receiver_id', $user->id);
            })
            ->where('status', 'accepted')
            ->count();

        $friendship = null;
        $friendshipStatus = 'none';

        if ($authUser && $authUser->id !== $user->id) {
            $friendship = Friendship::where(function ($q) use ($authUser, $user) {
                $q->where('sender_id', $authUser->id)->where('receiver_id', $user->id);
            })->orWhere(function ($q) use ($authUser, $user) {
                $q->where('sender_id', $user->id)->where('receiver_id', $authUser->id);
            })->first();

            if ($friendship) {
                if ($friendship->isAccepted()) {
                    $friendshipStatus = 'friends';
                } elseif ($friendship->sender_id === $authUser->id) {
                    $friendshipStatus = 'pending_sent';
                } else {
                    $friendshipStatus = 'pending_received';
                }
            }
        } elseif ($authUser && $authUser->id === $user->id) {
            $friendshipStatus = 'self';
        }

        return Inertia::render('social/Profile', [
            'profileUser' => array_merge($user->only([
                'id', 'name', 'username', 'bio', 'avatar', 'cover_photo',
                'location', 'website', 'created_at',
                'first_name', 'last_name', 'middle_name',
                'profession', 'workplace', 'marital_status',
            ]), [
                'avatar_url'      => $user->avatar_url,
                'cover_photo_url' => $user->cover_photo_url,
                'birth_date'      => $user->birth_date?->format('Y-m-d'),
                'friends_count'   => $friendsCount,
            ]),
            'posts' => $posts,
            'friendshipStatus' => $friendshipStatus,
            'friendshipId' => $friendship?->id,
        ]);
    }
}
