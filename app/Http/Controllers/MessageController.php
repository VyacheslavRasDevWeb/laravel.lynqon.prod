<?php

namespace App\Http\Controllers;

use App\Models\Chat;
use App\Models\Message;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\File;

class MessageController extends Controller
{
    public function store(Request $request, Chat $chat): RedirectResponse
    {
        $user = $request->user();
        abort_unless($chat->participants()->where('user_id', $user->id)->exists(), 403);

        $validated = $request->validate([
            'body'    => ['nullable', 'string', 'max:10000'],
            'files'   => ['nullable', 'array', 'max:10'],
            'files.*' => [
                'file',
                File::types(['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx', 'txt', 'mp4', 'mov'])
                    ->max(20 * 1024),
            ],
        ]);

        $body  = trim($validated['body'] ?? '');
        $files = $request->file('files') ?? [];

        if ($body === '' && empty($files)) {
            return back();
        }

        if (empty($files)) {
            Message::create([
                'chat_id'   => $chat->id,
                'user_id'   => $user->id,
                'body'      => $body,
                'file_path' => null,
                'file_type' => null,
            ]);
        } else {
            foreach ($files as $index => $file) {
                Message::create([
                    'chat_id'   => $chat->id,
                    'user_id'   => $user->id,
                    'body'      => $index === 0 ? $body : '',
                    'file_path' => $file->store('messages', 'public'),
                    'file_type' => $file->getMimeType(),
                ]);
            }
        }

        $chat->participants()->updateExistingPivot($user->id, ['last_read_at' => now()]);

        return back();
    }

    public function destroy(Request $request, Message $message): RedirectResponse
    {
        abort_unless($message->user_id === $request->user()->id, 403);

        if ($message->file_path) {
            Storage::disk('public')->delete($message->file_path);
        }

        $message->delete();

        return back()->with('success', 'Message deleted.');
    }
}
