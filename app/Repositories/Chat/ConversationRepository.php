<?php

namespace App\Repositories\Chat;

use App\Models\Chat\ChatMessage;
use App\Models\Chat\Conversation;
use Illuminate\Database\Eloquent\Collection;

class ConversationRepository
{
    public function create(string $ownerTokenHash, string $firstMessage): Conversation
    {
        return Conversation::query()->create([
            'owner_token_hash' => $ownerTokenHash,
            'subject' => mb_substr(trim($firstMessage), 0, 120),
            'status' => 'active',
            'handling_mode' => 'ai',
        ]);
    }

    public function getForOwner(string $ownerTokenHash): Collection
    {
        return Conversation::query()
            ->where('owner_token_hash', $ownerTokenHash)
            ->latest('last_message_at')
            ->get();
    }

    public function getActiveForAgent(): Collection
    {
        return Conversation::query()
            ->where('status', 'active')
            ->withCount('messages')
            ->latest('last_message_at')
            ->get();
    }

    public function findForOwner(int $id, string $ownerTokenHash): ?Conversation
    {
        return Conversation::query()
            ->where('owner_token_hash', $ownerTokenHash)
            ->with('messages')
            ->find($id);
    }

    public function findForAgent(int $id): ?Conversation
    {
        return Conversation::query()->with('messages')->find($id);
    }

    public function addMessage(Conversation $conversation, string $senderType, ?string $senderName, string $body): ChatMessage
    {
        $message = $conversation->messages()->create([
            'sender_type' => $senderType,
            'sender_name' => $senderName,
            'body' => $body,
        ]);

        $conversation->forceFill(['last_message_at' => $message->created_at])->save();

        return $message;
    }

    public function messages(Conversation $conversation): Collection
    {
        return $conversation->messages()->get();
    }

    public function messagesAfter(Conversation $conversation, int $afterId): Collection
    {
        return $conversation->messages()->where('id', '>', $afterId)->get();
    }

    public function takeOver(Conversation $conversation, string $agentName): Conversation
    {
        return $this->assignAgent($conversation, $agentName);
    }

    public function assignAgent(Conversation $conversation, string $agentName): Conversation
    {
        $conversation->forceFill([
            'handling_mode' => 'agent',
            'agent_name' => $agentName,
        ])->save();

        return $conversation->refresh();
    }

    public function returnToAi(Conversation $conversation): Conversation
    {
        $conversation->forceFill([
            'handling_mode' => 'ai',
            'agent_name' => null,
        ])->save();

        return $conversation->refresh();
    }

    public function close(Conversation $conversation): Conversation
    {
        $conversation->forceFill(['status' => 'closed'])->save();

        return $conversation->refresh();
    }
}
