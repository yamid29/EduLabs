<?php

namespace App\Http\Controllers\Chat;

use App\Http\Controllers\Controller;
use App\Http\Requests\Chat\ChatAgentLoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Services\Chat\ConversationService;

class ChatAgentLoginController extends Controller
{
    public function __construct(private readonly ConversationService $conversations)
    {
    }

    public function create(): View
    {
        return view('chat.agent.login');
    }

    public function store(ChatAgentLoginRequest $request): RedirectResponse
    {
        $configuredKey = config('services.chat.agent_access_key');

        if (! is_string($configuredKey) || $configuredKey === '') {
            return back()->withErrors([
                'access_key' => 'El acceso de agentes no está configurado en este servidor.',
            ]);
        }

        if (! hash_equals($configuredKey, $request->validated('access_key'))) {
            return back()->withErrors(['access_key' => 'La clave de acceso no es correcta.']);
        }

        $request->session()->regenerate();
        $request->session()->put('chat_agent_authenticated', true);
        $agentName = trim($request->validated('agent_name'));
        $request->session()->put('chat_agent_name', $agentName);
        $this->conversations->markAgentAvailable($request->session()->getId(), $agentName);

        return redirect()->intended(route('chat.agent.index'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->conversations->markAgentUnavailable($request->session()->getId());
        session()->forget(['chat_agent_authenticated', 'chat_agent_name']);

        return redirect()->route('chat.agent.login');
    }
}
