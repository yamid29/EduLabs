<?php

namespace App\Http\Controllers\Chat;

use App\Http\Controllers\Controller;
use App\Http\Requests\Chat\ChatMessagesRequest;
use App\Http\Requests\Chat\SendChatMessageRequest;
use App\Http\Requests\Chat\StartConversationRequest;
use App\Models\Chat\ChatMessage;
use App\Services\Chat\ConversationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Support\Str;

class ConversationController extends Controller
{
    public function __construct(private readonly ConversationService $conversations)
    {
    }

    public function index(): View
    {
        return view('chat.index', [
            'conversations' => $this->conversations->getUserConversations($this->ownerToken()),
        ]);
    }

    public function create(): View
    {
        return view('chat.create');
    }

    public function store(StartConversationRequest $request): RedirectResponse
    {
        $result = $this->conversations->start($this->ownerToken(), $request->validated('message'));

        return redirect()
            ->route('chat.conversations.show', $result['user_message']->conversation_id)
            ->with('chat_ai_error', $result['ai_error']);
    }

    public function show(int $conversation): View
    {
        $model = $this->conversations->findForOwner($conversation, $this->ownerToken());
        abort_if($model === null, 404);

        return view('chat.show', ['conversation' => $model]);
    }

    public function send(SendChatMessageRequest $request, int $conversation): JsonResponse
    {
        $model = $this->conversations->findForOwner($conversation, $this->ownerToken());
        abort_if($model === null, 404);

        $result = $this->conversations->sendFromUser($model, $request->validated('message'));

        return response()->json([
            'messages' => array_values(array_filter([
                $this->messageData($result['user_message']),
                $result['automatic_reply'] ? $this->messageData($result['automatic_reply']) : null,
            ])),
            'handling_mode' => $model->fresh()->handling_mode,
            'ai_error' => $result['ai_error'],
        ], 201);
    }

    public function updates(ChatMessagesRequest $request, int $conversation): JsonResponse
    {
        $model = $this->conversations->findForOwner($conversation, $this->ownerToken());
        abort_if($model === null, 404);

        $messages = $this->conversations->getMessagesAfter($model, (int) $request->validated('after_id', 0));

        return response()->json([
            'messages' => $messages->map(fn (ChatMessage $message) => $this->messageData($message)),
            'handling_mode' => $model->handling_mode,
            'agent_name' => $model->agent_name,
        ]);
    }

    private function ownerToken(): string
    {
        $token = session('chat_owner_token');

        if (! is_string($token) || $token === '') {
            $token = Str::random(64);
            session(['chat_owner_token' => $token]);
        }

        return $token;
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
