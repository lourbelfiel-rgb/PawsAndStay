<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ChatController
{
    private const HANDOFF = '/get me (through|to|thru) (a )?(support|human|agent|staff|person)|(talk|speak) (to|with) (a )?(human|person|agent|staff|support)/i';

    public function show(Request $request): array
    {
        $thread = $this->current($request->user()->id);
        if ($thread && $request->boolean('open')) {
            DB::table('chat_threads')->where('id', $thread->id)->update(['user_unread' => false]);
            $thread->user_unread = false;
        }

        return $this->payload($thread, (int) $request->query('after', 0), (int) $request->query('thread', 0));
    }

    public function send(Request $request): array
    {
        $data = $request->validate([
            'message' => ['nullable', 'required_without:attachment', 'string', 'max:500'], 'after' => ['nullable', 'integer'], 'thread' => ['nullable', 'integer'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ]);
        $text = trim($data['message'] ?? '');
        $file = $request->file('attachment');
        abort_if($text === '' && ! $file, 422);
        $attachment = $file ? ['attachment' => $file->store('chat', 'local'), 'attachment_name' => mb_substr($file->getClientOriginalName(), 0, 120), 'attachment_mime' => $file->getMimeType()] : [];
        $thread = DB::transaction(function () use ($request, $text, $attachment) {
            $thread = DB::table('chat_threads')->where('user_id', $request->user()->id)->where('status', 'open')->lockForUpdate()->first();
            if (! $thread) {
                $id = DB::table('chat_threads')->insertGetId(['user_id' => $request->user()->id, 'mode' => 'bot', 'status' => 'open', 'created_at' => now()->utc(), 'last_message_at' => now()->utc()]);
                $thread = DB::table('chat_threads')->where('id', $id)->first();
            }
            self::say($thread->id, 'user', $text, $attachment);
            if ($thread->mode === 'human') {
                DB::table('chat_threads')->where('id', $thread->id)->update(['staff_unread' => true, 'last_message_at' => now()->utc()]);
            } elseif ($attachment) {
                $this->escalate($thread->id, 'Thanks, I passed your file to our support team. Staff will reply here.');
            } elseif (preg_match(self::HANDOFF, $text)) {
                $this->escalate($thread->id, 'You are connected to our support team. Stay in this chat; staff will reply here.');
            } elseif (($answer = $this->answer($text)) !== null) {
                self::say($thread->id, 'bot', $answer);
                DB::table('chat_threads')->where('id', $thread->id)->update(['last_message_at' => now()->utc()]);
            } else {
                $this->escalate($thread->id, 'I could not answer that, so I passed it to our support team. Staff will reply here.');
            }

            return DB::table('chat_threads')->where('id', $thread->id)->first();
        }, 3);
        DB::table('chat_threads')->where('id', $thread->id)->update(['user_unread' => false]);
        $thread->user_unread = false;

        return $this->payload($thread, (int) ($data['after'] ?? 0), (int) ($data['thread'] ?? 0));
    }

    public static function say(int $thread, string $sender, string $body, array $attachment = []): void
    {
        DB::table('chat_messages')->insert(['thread_id' => $thread, 'sender' => $sender, 'body' => $body, 'created_at' => now()->utc(), ...$attachment]);
    }

    /** Message rows for the browser: the attachment path stays private, only a download URL is shared. */
    public static function present(\Illuminate\Support\Collection $messages, string $prefix): \Illuminate\Support\Collection
    {
        return $messages->map(fn ($m) => [
            'id' => $m->id, 'sender' => $m->sender, 'body' => $m->body, 'created_at' => $m->created_at,
            'attachment' => $m->attachment ? ['url' => $prefix.$m->id, 'name' => $m->attachment_name, 'image' => str_starts_with((string) $m->attachment_mime, 'image/')] : null,
        ]);
    }

    public static function download(?object $message): StreamedResponse
    {
        abort_unless($message && $message->attachment && Storage::disk('local')->exists($message->attachment), 404);
        $image = str_starts_with((string) $message->attachment_mime, 'image/');
        $name = str_replace(['"', "\r", "\n", '\\', '/'], '_', $message->attachment_name ?: 'attachment');

        return Storage::disk('local')->response($message->attachment, $name, ['Content-Type' => $image ? $message->attachment_mime : 'application/pdf', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff', 'Content-Security-Policy' => "default-src 'none'; sandbox"], $image ? 'inline' : 'attachment');
    }

    public function attachment(Request $request, int $message): StreamedResponse
    {
        return self::download(DB::table('chat_messages')->join('chat_threads', 'chat_threads.id', '=', 'chat_messages.thread_id')->where('chat_messages.id', $message)->where('chat_threads.user_id', $request->user()->id)->select('chat_messages.*')->first());
    }

    private function escalate(int $thread, string $notice): void
    {
        self::say($thread, 'bot', $notice);
        DB::table('chat_threads')->where('id', $thread)->update(['mode' => 'human', 'staff_unread' => true, 'last_message_at' => now()->utc()]);
    }

    private function current(int $user): ?object
    {
        return DB::table('chat_threads')->where('user_id', $user)->orderByRaw("status = 'open' desc")->orderByDesc('id')->first();
    }

    private function payload(?object $thread, int $after, int $known): array
    {
        if (! $thread) {
            return ['thread' => null, 'mode' => 'bot', 'status' => 'open', 'unread' => false, 'messages' => []];
        }
        $messages = DB::table('chat_messages')->where('thread_id', $thread->id)->when($known === $thread->id, fn ($query) => $query->where('id', '>', $after))->orderBy('id')->get();

        return ['thread' => $thread->id, 'mode' => $thread->mode, 'status' => $thread->status, 'unread' => (bool) $thread->user_unread, 'messages' => self::present($messages, '/chat/attachments/'), 'reset' => $known !== $thread->id];
    }

    private function answer(string $text): ?string
    {
        $search = mb_strtolower($text);
        $services = DB::table('services')->where('active', true)->orderBy('id')->get();
        $money = fn ($value): string => '₱'.number_format((float) $value);
        if (preg_match('/^(hi|hello|hey|kumusta|good (morning|afternoon|evening))\b/', $search)) {
            return 'Hi! Ask about services, rates, payments, hours or booking.';
        }
        if (preg_match('/refund|cancel|resched|move my (visit|booking)/', $search)) {
            return 'Open Visits to reschedule or cancel before work starts. For a paid visit, tick the refund option when cancelling. Staff review each refund.';
        }
        if (preg_match('/price|rate|cost|fee|magkano|tagpila|presyo/', $search)) {
            return $services->map(fn ($item) => $item->name.': '.$money($item->price))->implode("\n");
        }
        if (preg_match('/\b(pay|payment|gcash|cash|bayad|card|paypal)\b/', $search)) {
            return 'We accept cash, card, GCash, PayPal, Google Pay and Apple Pay. Pick one at checkout.';
        }
        if (preg_match('/hour|open|close|schedule|oras/', $search)) {
            return 'Monday to Friday 8 to 6. Saturday 9 to 5. Sunday closed.';
        }
        $service = $services->first(fn ($item) => collect(preg_split('/[ -]/', mb_strtolower($item->name)))->filter(fn ($word) => mb_strlen($word) > 3)->contains(fn ($word) => str_contains($search, $word)));
        if ($service) {
            return $service->name.': '.$service->descr.' From '.$money($service->price).'.';
        }
        if (preg_match('/service|offer|serbisyo/', $search)) {
            return $services->pluck('name')->implode("\n");
        }
        if (preg_match('/book|visit|appointment/', $search)) {
            return 'Choose a service and time, select an address, then choose payment.';
        }

        return null;
    }
}
