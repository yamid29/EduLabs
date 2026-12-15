<?php

namespace App\Services\Chat;

use App\Models\Chat\ChatMessage;
use App\Models\Chat\Conversation;
use App\Repositories\Chat\ConversationRepository;
use App\Services\AI\GeminiException;
use Illuminate\Database\Eloquent\Collection;

class ConversationService
{
    public function __construct(
        private readonly ConversationRepository $repository,
        private readonly ChatAssistantService $assistant,
    ) {
    }

    public function start(string $ownerToken, string $message): array
    {
        $conversation = $this->repository->create(hash('sha256', $ownerToken), $message);
        $userMessage = $this->repository->addMessage($conversation, 'user', 'Usuario', $message);

        return $this->createAutomaticReply($conversation, $userMessage);
    }

    public function getUserConversations(string $ownerToken): Collection
    {
        return $this->repository->getForOwner(hash('sha256', $ownerToken));
    }

    public function findForOwner(int $id, string $ownerToken): ?Conversation
    {
        return $this->repository->findForOwner($id, hash('sha256', $ownerToken));
    }

    public function findForAgent(int $id): ?Conversation
    {
        return $this->repository->findForAgent($id);
    }

    public function getActiveForAgent(): Collection
    {
        return $this->repository->getActiveForAgent();
    }

    public function sendFromUser(Conversation $conversation, string $message): array
    {
        $userMessage = $this->repository->addMessage($conversation, 'user', 'Usuario', $message);

        if ($conversation->handling_mode !== 'ai') {
            return ['user_message' => $userMessage, 'automatic_reply' => null, 'ai_error' => null];
        }

        return $this->createAutomaticReply($conversation, $userMessage);
    }

    public function takeOver(Conversation $conversation, string $agentName): Conversation
    {
        return $this->repository->takeOver($conversation, $agentName);
    }

    public function sendFromAgent(Conversation $conversation, string $agentName, string $message): ChatMessage
    {
        if ($conversation->handling_mode !== 'agent') {
            $conversation = $this->takeOver($conversation, $agentName);
        }

        return $this->repository->addMessage($conversation, 'agent', $agentName, $message);
    }

    public function suggestAgentReply(Conversation $conversation): string
    {
        return $this->assistant->suggestAgentReply($conversation, $this->repository->messages($conversation));
    }

    public function getMessagesAfter(Conversation $conversation, int $afterId): Collection
    {
        return $this->repository->messagesAfter($conversation, $afterId);
    }

    private function createAutomaticReply(Conversation $conversation, ChatMessage $userMessage): array
    {
        try {
            $reply = $this->assistant->replyToUser($conversation, $this->repository->messages($conversation));
            $aiMessage = $this->repository->addMessage($conversation, 'ai', 'Gemini', $reply);

            return ['user_message' => $userMessage, 'automatic_reply' => $aiMessage, 'ai_error' => null];
        } catch (GeminiException $exception) {
            return ['user_message' => $userMessage, 'automatic_reply' => null, 'ai_error' => $exception->getMessage()];
        }
    }
}
