<?php

namespace App\Http\Controllers;

use App\Models\Chat;
use App\Models\Friendship;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ChatController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $chats = $user->chats()
            ->with([
                'lastMessage.sender:id,name,avatar',
                'participants:id,name,username,avatar',
            ])
            ->orderByDesc(function ($q) {
                $q->select('created_at')
                    ->from('messages')
                    ->whereColumn('chat_id', 'chats.id')
                    ->latest()
                    ->limit(1);
            })
            ->get()
            ->map(function (Chat $chat) use ($user) {
                $other = $chat->isPrivate()
                    ? $chat->participants->firstWhere('id', '!=', $user->id)
                    : null;

                $lastMsg   = $chat->lastMessage;
                $lastRead  = $chat->pivot->last_read_at;
                $hasUnread = $lastMsg
                    && $lastMsg->sender_id !== $user->id
                    && (! $lastRead || $lastMsg->created_at->gt(\Carbon\Carbon::parse($lastRead)));

                return [
                    'id' => $chat->id,
                    'type' => $chat->type,
                    'name' => $chat->isPrivate() ? ($other?->name ?? 'Unknown') : $chat->name,
                    'avatar' => $chat->isPrivate() ? $other?->avatar : $chat->avatar,
                    'last_message' => $lastMsg,
                    'participants_count' => $chat->participants->count(),
                    'has_unread' => $hasUnread,
                ];
            });

        // Friends for the "new chat" modal
        $friendIds = DB::table('friendships')
            ->where(function ($q) use ($user) {
                $q->where('sender_id', $user->id)->orWhere('receiver_id', $user->id);
            })
            ->where('status', 'accepted')
            ->get()
            ->map(fn($f) => $f->sender_id === $user->id ? $f->receiver_id : $f->sender_id)
            ->toArray();

        $friends = User::whereIn('id', $friendIds)
            ->select('id', 'name', 'username', 'avatar')
            ->orderBy('name')
            ->get()
            ->map(fn($u) => [
                'id'       => $u->id,
                'name'     => $u->name,
                'username' => $u->username,
                'avatar'   => $u->avatar,
                'avatar_url' => $u->avatar_url,
            ]);

        return Inertia::render('social/Chats', [
            'chats'   => $chats,
            'friends' => $friends,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:private,group'],
            'name' => ['nullable', 'required_if:type,group', 'string', 'max:100'],
            'user_ids' => ['required', 'array', 'min:1'],
            'user_ids.*' => ['exists:users,id'],
        ]);

        $user = $request->user();

        if ($validated['type'] === 'private') {
            $otherId = (int) $validated['user_ids'][0];
            abort_if($otherId === $user->id, 422);

            $existing = Chat::where('type', 'private')
                ->whereHas('participants', fn($q) => $q->where('user_id', $user->id))
                ->whereHas('participants', fn($q) => $q->where('user_id', $otherId))
                ->first();

            if ($existing) {
                return redirect()->route('chats.show', $existing);
            }
        }

        $chat = Chat::create([
            'type' => $validated['type'],
            'name' => $validated['name'] ?? null,
            'created_by' => $user->id,
        ]);

        $participantIds = array_unique(array_merge([$user->id], $validated['user_ids']));
        $chat->participants()->attach($participantIds, ['joined_at' => now()]);

        return redirect()->route('chats.show', $chat);
    }

    public function show(Request $request, Chat $chat): Response
    {
        $user = $request->user();
        abort_unless($chat->participants()->where('user_id', $user->id)->exists(), 403);

        $messages = $chat->messages()
            ->with('sender:id,name,username,avatar')
            ->reorder()
            ->latest()
            ->paginate(50);

        $chat->load(['participants:id,name,username,avatar']);

        $other = $chat->isPrivate()
            ? $chat->participants->firstWhere('id', '!=', $user->id)
            : null;

        $chat->participants()->updateExistingPivot($user->id, ['last_read_at' => now()]);

        // For group chats: friends not yet in the chat (for "add participants" modal)
        $availableFriends = [];
        if (!$chat->isPrivate()) {
            $participantIds = $chat->participants->pluck('id')->all();

            $friendIds = DB::table('friendships')
                ->where(function ($q) use ($user) {
                    $q->where('sender_id', $user->id)->orWhere('receiver_id', $user->id);
                })
                ->where('status', 'accepted')
                ->get()
                ->map(fn($f) => $f->sender_id === $user->id ? $f->receiver_id : $f->sender_id)
                ->reject(fn($id) => in_array($id, $participantIds))
                ->values()
                ->all();

            $availableFriends = User::whereIn('id', $friendIds)
                ->select('id', 'name', 'username', 'avatar')
                ->orderBy('name')
                ->get()
                ->map(fn($u) => [
                    'id'         => $u->id,
                    'name'       => $u->name,
                    'username'   => $u->username,
                    'avatar'     => $u->avatar,
                    'avatar_url' => $u->avatar_url,
                ]);
        }

        return Inertia::render('social/ChatDetail', [
            'chat' => [
                'id'           => $chat->id,
                'type'         => $chat->type,
                'name'         => $chat->isPrivate() ? ($other?->name ?? 'Unknown') : $chat->name,
                'avatar'       => $chat->isPrivate() ? $other?->avatar : $chat->avatar,
                'participants' => $chat->participants,
                'created_by'   => $chat->created_by,
            ],
            'messages'         => $messages,
            'availableFriends' => $availableFriends,
        ]);
    }

    public function removeParticipant(Request $request, Chat $chat, User $user): RedirectResponse
    {
        abort_if($chat->isPrivate(), 422);

        $authUser = $request->user();
        abort_unless($authUser->id === $chat->created_by, 403);
        abort_if($user->id === $authUser->id, 422);

        $chat->participants()->detach($user->id);

        return back();
    }

    public function addParticipants(Request $request, Chat $chat): RedirectResponse
    {
        abort_if($chat->isPrivate(), 422);

        $user = $request->user();
        abort_unless($chat->participants()->where('user_id', $user->id)->exists(), 403);

        $validated = $request->validate([
            'user_ids'   => ['required', 'array', 'min:1'],
            'user_ids.*' => ['exists:users,id'],
        ]);

        $existingIds = $chat->participants()->pluck('user_id')->all();
        $newIds      = array_values(array_diff($validated['user_ids'], $existingIds));

        if (!empty($newIds)) {
            $chat->participants()->attach($newIds, ['joined_at' => now()]);
        }

        return back();
    }
}
