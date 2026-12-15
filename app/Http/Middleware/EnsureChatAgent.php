<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureChatAgent
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->session()->get('chat_agent_authenticated') !== true) {
            return redirect()->guest(route('chat.agent.login'));
        }

        return $next($request);
    }
}
