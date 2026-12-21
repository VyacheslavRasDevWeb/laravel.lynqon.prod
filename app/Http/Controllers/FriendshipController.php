<?php

namespace App\Http\Controllers;

use App\Models\Friendship;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FriendshipController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $friends = User::whereIn('id', function ($q) use ($user) {
            $q->select('receiver_id')->from('friendships')
                ->where('sender_id', $user->id)->where('status', 'accepted');
        })->orWhereIn('id', function ($q) use ($user) {
            $q->select('sender_id')->from('friendships')
                ->where('receiver_id', $user->id)->where('status', 'accepted');
        })->select('id', 'name', 'username', 'avatar', 'bio')->get();

        $incoming = Friendship::with('sender:id,name,username,avatar,bio')
            ->where('receiver_id', $user->id)
            ->where('status', 'pending')
            ->get();

        $outgoing = Friendship::with('receiver:id,name,username,avatar,bio')
            ->where('sender_id', $user->id)
            ->where('status', 'pending')
            ->get();

        return Inertia::render('social/Friends', [
            'friends' => $friends,
            'incomingRequests' => $incoming,
            'outgoingRequests' => $outgoing,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_if($request->user()->isAdmin(), 403, 'Администратор не может добавлять друзей.');

        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
        ]);

        $targetId = (int) $validated['user_id'];
        $userId = $request->user()->id;

        abort_if($targetId === $userId, 422, 'Cannot send request to yourself.');

        $exists = Friendship::where(function ($q) use ($userId, $targetId) {
            $q->where('sender_id', $userId)->where('receiver_id', $targetId);
        })->orWhere(function ($q) use ($userId, $targetId) {
            $q->where('sender_id', $targetId)->where('receiver_id', $userId);
        })->exists();

        abort_if($exists, 422, 'A friendship or request already exists.');

        Friendship::create([
            'sender_id' => $userId,
            'receiver_id' => $targetId,
            'status' => 'pending',
        ]);

        return back()->with('success', 'Friend request sent.');
    }

    public function accept(Request $request, Friendship $friendship): RedirectResponse
    {
        abort_unless($friendship->receiver_id === $request->user()->id, 403);
        abort_unless($friendship->isPending(), 422);

        $friendship->update(['status' => 'accepted']);

        return back()->with('success', 'Friend request accepted.');
    }

    public function reject(Request $request, Friendship $friendship): RedirectResponse
    {
        abort_unless($friendship->receiver_id === $request->user()->id, 403);

        $friendship->delete();

        return back()->with('success', 'Friend request rejected.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $authUser = $request->user();

        Friendship::where(function ($q) use ($authUser, $user) {
            $q->where('sender_id', $authUser->id)->where('receiver_id', $user->id);
        })->orWhere(function ($q) use ($authUser, $user) {
            $q->where('sender_id', $user->id)->where('receiver_id', $authUser->id);
        })->delete();

        return back()->with('success', 'Friend removed.');
    }
}
