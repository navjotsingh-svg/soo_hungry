<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Messaging\ChatFlowGuide;
use App\Domain\Shared\Auditor;
use App\Models\BotReply;
use App\Models\ChatFlow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BotReplyController extends StaffController
{
    public function index(Request $request, ChatFlowGuide $guide): View
    {
        $merchant = $this->merchant($request);
        $guide->ensure($merchant);
        $replies = BotReply::query()
            ->where('merchant_id', $merchant->id)
            ->orderBy('question')
            ->get();

        return view('bot.index', [
            'replies' => $replies,
            'keywordCount' => $replies->where('active', true)->count(),
            'flowCount' => ChatFlow::query()->where('merchant_id', $merchant->id)->where('active', true)->count(),
            'startName' => ChatFlow::query()->where('merchant_id', $merchant->id)->where('is_start', true)->value('name') ?: 'None',
        ]);
    }

    public function store(Request $request, Auditor $auditor): RedirectResponse
    {
        $merchant = $this->merchant($request);
        $data = $this->validated($request);
        $reply = BotReply::create([
            'merchant_id' => $merchant->id,
            'question' => $data['question'],
            'phrases' => $data['phrases'],
            'reply' => $data['reply'],
            'active' => $request->boolean('active'),
        ]);
        $auditor->record($merchant->id, $request->user(), 'bot_reply.created', $reply, 'staff', [
            'question' => $reply->question,
        ]);

        return redirect()->route('bot.index')->with('status', $reply->question.' will be answered automatically.');
    }

    public function edit(Request $request, BotReply $botReply): View
    {
        $merchant = $this->merchant($request);
        abort_unless($botReply->merchant_id === $merchant->id, 404);

        return view('bot.edit', ['reply' => $botReply]);
    }

    public function update(Request $request, BotReply $botReply, Auditor $auditor): RedirectResponse
    {
        $merchant = $this->merchant($request);
        abort_unless($botReply->merchant_id === $merchant->id, 404);
        $data = $this->validated($request);
        $botReply->update([
            'question' => $data['question'],
            'phrases' => $data['phrases'],
            'reply' => $data['reply'],
            'active' => $request->boolean('active'),
        ]);
        $auditor->record($merchant->id, $request->user(), 'bot_reply.updated', $botReply, 'staff', [
            'question' => $botReply->question,
        ]);

        return redirect()->route('bot.index')->with('status', $botReply->question.' was updated.');
    }

    public function destroy(Request $request, BotReply $botReply, Auditor $auditor): RedirectResponse
    {
        $merchant = $this->merchant($request);
        abort_unless($botReply->merchant_id === $merchant->id, 404);
        $question = $botReply->question;
        $auditor->record($merchant->id, $request->user(), 'bot_reply.removed', $botReply, 'staff', [
            'question' => $question,
        ]);
        $botReply->delete();

        return redirect()->route('bot.index')->with('status', $question.' was removed.');
    }

    /** @return array{question:string, phrases:string, reply:string} */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'max:160'],
            'phrases' => ['required', 'string', 'max:2000'],
            'reply' => ['required', 'string', 'max:1000'],
            'active' => ['nullable', 'boolean'],
        ]);
        $lines = preg_split('/\r\n|\r|\n/', (string) $data['phrases']) ?: [];
        $phrases = [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if (mb_strlen($line) < 2) {
                throw ValidationException::withMessages([
                    'phrases' => 'Each keyword needs at least 2 characters.',
                ]);
            }
            if (mb_strlen($line) > 160) {
                throw ValidationException::withMessages([
                    'phrases' => 'Each phrase can be 160 characters.',
                ]);
            }
            $phrases[] = $line;
        }
        if ($phrases === []) {
            throw ValidationException::withMessages([
                'phrases' => 'Add at least one phrase a customer might write.',
            ]);
        }

        return [
            'question' => trim($data['question']),
            'phrases' => implode("\n", $phrases),
            'reply' => trim($data['reply']),
        ];
    }
}
