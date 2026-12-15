<?php

namespace App\Http\Controllers\Chat;

use App\Http\Controllers\Controller;
use App\Http\Requests\Chat\ChatMessagesRequest;
use App\Http\Requests\Chat\SendChatMessageRequest;
use App\Models\Chat\ChatMessage;
use App\Services\AI\GeminiException;
use App\Services\Chat\ConversationService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class AgentConversationController extends Controller
{
    public function __construct(private readonly ConversationService $conversations)
    {
    }

    public function index(): View
    {
        return view('chat.agent.index', [
            'conversations' => $this->conversations->getActiveForAgent(),
        ]);
    }

    public function show(int $conversation): View
    {
        $model = $this->conversations->findForAgent($conversation);
        abort_if($model === null, 404);

        return view('chat.agent.show', [
            'conversation' => $model,
            'agentName' => session('chat_agent_name', 'Agente'),
        ]);
    }

    public function takeOver(int $conversation): JsonResponse
    {
        $model = $this->conversations->findForAgent($conversation);
        abort_if($model === null, 404);

        $model = $this->conversations->takeOver($model, session('chat_agent_name', 'Agente'));

        return response()->json([
            'handling_mode' => $model->handling_mode,
            'agent_name' => $model->agent_name,
        ]);
    }

    public function send(SendChatMessageRequest $request, int $conversation): JsonResponse
    {
        $model = $this->conversations->findForAgent($conversation);
        abort_if($model === null, 404);

        $message = $this->conversations->sendFromAgent(
            $model,
            session('chat_agent_name', 'Agente'),
            $request->validated('message'),
        );

        return response()->json(['message' => $this->messageData($message)], 201);
    }

    public function updates(ChatMessagesRequest $request, int $conversation): JsonResponse
    {
        $model = $this->conversations->findForAgent($conversation);
        abort_if($model === null, 404);

        $messages = $this->conversations->getMessagesAfter($model, (int) $request->validated('after_id', 0));

        return response()->json([
            'messages' => $messages->map(fn (ChatMessage $message) => $this->messageData($message)),
            'handling_mode' => $model->handling_mode,
            'agent_name' => $model->agent_name,
        ]);
    }

    public function suggestReply(int $conversation): JsonResponse
    {
        $model = $this->conversations->findForAgent($conversation);
        abort_if($model === null, 404);

        try {
            return response()->json([
                'suggestion' => $this->conversations->suggestAgentReply($model),
                'provider' => 'Gemini',
            ]);
        } catch (GeminiException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
                'code' => $exception->errorCode,
            ], $exception->httpStatus);
        }
    }

    private function messageData(ChatMessage $message): array
    {
        return [
            'id' => $message->id,
            'sender_type' => $message->sender_type,
            'sender_name' => $message->sender_name,
            'body' => $message->body,
            'created_at' => $message->created_at->toIso8601String(),
        ];
    }
}
