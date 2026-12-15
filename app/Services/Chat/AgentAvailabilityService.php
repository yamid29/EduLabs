<?php

namespace App\Services\Chat;

use Illuminate\Support\Facades\Cache;

class AgentAvailabilityService
{
    private const CACHE_KEY = 'chat.available_agents';

    private const LOCK_KEY = 'chat.available_agents.lock';

    private const PRESENCE_SECONDS = 60;

    public function markAvailable(string $sessionId, string $name): void
    {
        $this->withLockedAgents(function (array $agents) use ($sessionId, $name): void {
            $agents[hash('sha256', $sessionId)] = [
                'name' => $name,
                'last_seen' => now()->timestamp,
            ];

            $this->save($agents);
        });
    }

    public function markUnavailable(string $sessionId): void
    {
        $this->withLockedAgents(function (array $agents) use ($sessionId): void {
            unset($agents[hash('sha256', $sessionId)]);
            $this->save($agents);
        });
    }

    public function firstAvailableName(): ?string
    {
        return $this->withLockedAgents(function (array $agents): ?string {
            $agent = reset($agents);

            return is_array($agent) && is_string($agent['name'] ?? null)
                ? $agent['name']
                : null;
        });
    }

    public function isAvailable(?string $name): bool
    {
        if ($name === null || $name === '') {
            return false;
        }

        return $this->withLockedAgents(function (array $agents) use ($name): bool {
            foreach ($agents as $agent) {
                if (is_array($agent) && ($agent['name'] ?? null) === $name) {
                    return true;
                }
            }

            return false;
        });
    }

    private function withLockedAgents(callable $callback): mixed
    {
        return Cache::lock(self::LOCK_KEY, 5)->block(2, function () use ($callback): mixed {
            $agents = Cache::get(self::CACHE_KEY, []);
            $cutoff = now()->subSeconds(self::PRESENCE_SECONDS)->timestamp;

            $agents = is_array($agents)
                ? array_filter($agents, fn ($agent) => is_array($agent)
                    && is_string($agent['name'] ?? null)
                    && is_int($agent['last_seen'] ?? null)
                    && $agent['last_seen'] >= $cutoff)
                : [];

            return $callback($agents);
        });
    }

    private function save(array $agents): void
    {
        if ($agents === []) {
            Cache::forget(self::CACHE_KEY);

            return;
        }

        Cache::put(self::CACHE_KEY, $agents, now()->addSeconds(self::PRESENCE_SECONDS));
    }
}
