<?php

namespace App\Http\Controllers\Tickets;

use App\Http\Controllers\Controller;
use App\Http\Requests\TicketAssistantQuestionRequest;
use App\Http\Requests\TicketAssistantSuggestionRequest;
use App\Services\AI\GeminiException;
use App\Services\Tickets\TicketAssistantService;
use App\Services\Tickets\TicketService;
use Illuminate\Http\JsonResponse;

class TicketAssistantController extends Controller
{
    public function __construct(
        private readonly TicketAssistantService $assistantService,
        private readonly TicketService $ticketService,
    ) {
    }

    public function suggest(TicketAssistantSuggestionRequest $request): JsonResponse
    {
        return $this->respond(fn () => $this->assistantService->suggest(
            $request->validated('title'),
            $request->validated('description'),
        ));
    }

    public function analyze(int $ticket): JsonResponse
    {
        $model = $this->ticketService->findById($ticket);
        abort_if($model === null, 404);

        return $this->respond(fn () => $this->assistantService->analyze($model));
    }

    public function ask(TicketAssistantQuestionRequest $request, int $ticket): JsonResponse
    {
        $model = $this->ticketService->findById($ticket);
        abort_if($model === null, 404);

        return $this->respond(fn () => ['answer' => $this->assistantService->answer(
            $model,
            $request->validated('question'),
        )]);
    }

    private function respond(callable $operation): JsonResponse
    {
        try {
            return response()->json([
                'provider' => 'Gemini',
                'model' => config('services.gemini.model'),
                'result' => $operation(),
            ]);
        } catch (GeminiException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
                'code' => $exception->errorCode,
            ], $exception->httpStatus);
        }
    }
}
