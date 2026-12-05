<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminChatController
{
    public function index(): array
    {
        return ['threads' => self::threads(), 'waiting' => self::waiting()];
    }

    public static function waiting(): int
    {
        return DB::table('chat_threads')->where('status', 'open')->where('staff_unread', true)->count();
    }

    public static function threads(): \Illuminate\Support\Collection
    {
        return DB::table('chat_threads')->join('users', 'users.id', '=', 'chat_threads.user_id')
            ->where('chat_threads.status', 'open')
            ->select('chat_threads.id', 'chat_threads.mode', 'chat_threads.staff_unread', 'chat_threads.last_message_at', 'users.first_name', 'users.last_name', 'users.email', 'users.phone', 'chat_threads.user_id')
            ->selectSub(DB::table('chat_messages')->select('body')->whereColumn('thread_id', 'chat_threads.id')->orderByDesc('id')->limit(1), 'preview')
            ->orderByDesc('chat_threads.staff_unread')->orderByDesc('chat_threads.last_message_at')->limit(100)->get();
    }

    public function show(Request $request, int $thread): array
    {
        $row = DB::table('chat_threads')->where('id', $thread)->first();
        abort_unless($row !== null, 404);
        DB::table('chat_threads')->where('id', $thread)->update(['staff_unread' => false]);

        return ['status' => $row->status, 'messages' => ChatController::present(DB::table('chat_messages')->where('thread_id', $thread)->where('id', '>', (int) $request->query('after', 0))->orderBy('id')->get(), '/admin/chats/attachments/')];
    }

    public function reply(Request $request, int $thread): array
    {
        $data = $request->validate(['message' => ['nullable', 'required_without:attachment', 'string', 'max:1000'], 'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120']]);
        $row = DB::table('chat_threads')->where('id', $thread)->first();
        abort_unless($row !== null && $row->status === 'open', 409);
        $file = $request->file('attachment');
        ChatController::say($thread, 'staff', trim($data['message'] ?? ''), $file ? ['attachment' => $file->store('chat', 'local'), 'attachment_name' => mb_substr($file->getClientOriginalName(), 0, 120), 'attachment_mime' => $file->getMimeType()] : []);
        DB::table('chat_threads')->where('id', $thread)->update(['mode' => 'human', 'user_unread' => true, 'staff_unread' => false, 'last_message_at' => now()->utc()]);

        return $this->show($request, $thread);
    }

    public function attachment(int $message): StreamedResponse
    {
        return ChatController::download(DB::table('chat_messages')->where('id', $message)->first());
    }

    public function close(int $thread): array
    {
        $row = DB::table('chat_threads')->where('id', $thread)->first();
        abort_unless($row !== null, 404);
        if ($row->status === 'open') {
            ChatController::say($thread, 'bot', 'Support closed this chat. Send a message to start a new one.');
            DB::table('chat_threads')->where('id', $thread)->update(['status' => 'closed', 'staff_unread' => false, 'user_unread' => true, 'last_message_at' => now()->utc()]);
        }

        return $this->index();
    }
}
