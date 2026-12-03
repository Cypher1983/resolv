<?php

namespace App\Services;

use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * Live system status from WatchTowerX's GET /api/v1/systems/status, keyed by
 * Resolv application slug. One request serves every ticket page for a minute;
 * when WatchTowerX is slow, down or not configured, there is simply no status.
 */
class WatchTowerStatus
{
    private const TIMEOUT_SECONDS = 3;

    private const CACHE_SECONDS = 60;

    private const CACHE_KEY = 'watchtower.systems.status';

    /** Worst first: the state shown when several systems share an application. */
    private const STATE_ORDER = ['down', 'maintenance', 'unknown', 'up'];

    public function __construct(
        private readonly Http $http,
        private readonly Cache $cache,
    ) {}

    /**
     * The worst state among the WatchTowerX systems linked to an application,
     * or null when it isn't monitored or WatchTowerX can't be reached.
     *
     * @return array{state: string, down_since: ?Carbon}|null
     */
    public function forApplication(string $slug): ?array
    {
        $rows = array_values(array_filter(
            $this->systems(),
            fn (array $row) => ($row['application'] ?? null) === $slug && in_array($row['state'] ?? null, self::STATE_ORDER, true),
        ));

        if ($rows === []) {
            return null;
        }

        usort($rows, fn (array $a, array $b) => array_search($a['state'], self::STATE_ORDER, true) <=> array_search($b['state'], self::STATE_ORDER, true));

        $state = $rows[0]['state'];
        $downSince = null;

        if ($state === 'down') {
            $downSince = collect($rows)
                ->where('state', 'down')
                ->pluck('down_since')
                ->filter()
                ->map(fn (string $time) => Carbon::parse($time))
                ->min();
        }

        return ['state' => $state, 'down_since' => $downSince];
    }

    /**
     * Every linked system's row, fetched at most once a minute. A failure is
     * cached as "no systems" too, so a WatchTowerX outage costs one timeout a
     * minute rather than one per page view.
     *
     * @return list<array<string, mixed>>
     */
    private function systems(): array
    {
        $baseUrl = $this->baseUrl();
        $token = config('services.watchtower.status_token');

        if (! $baseUrl || ! $token) {
            return [];
        }

        return $this->cache->remember(self::CACHE_KEY, self::CACHE_SECONDS, function () use ($baseUrl, $token) {
            try {
                $response = $this->http
                    ->withToken($token)
                    ->acceptJson()
                    ->timeout(self::TIMEOUT_SECONDS)
                    ->get($baseUrl.'/api/v1/systems/status');
            } catch (Throwable) {
                return [];
            }

            $rows = $response->successful() ? $response->json('data') : null;

            return is_array($rows) ? array_values(array_filter($rows, 'is_array')) : [];
        });
    }

    /**
     * WATCHTOWER_URL when set, otherwise the scheme and host of the BeaconX hub URL.
     */
    private function baseUrl(): ?string
    {
        $url = config('services.watchtower.url');

        if ($url) {
            return rtrim($url, '/');
        }

        $hub = parse_url((string) config('beacon.hub_url'));

        if (empty($hub['scheme']) || empty($hub['host'])) {
            return null;
        }

        return $hub['scheme'].'://'.$hub['host'].(isset($hub['port']) ? ':'.$hub['port'] : '');
    }
}
