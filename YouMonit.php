<?php
declare(strict_types=1);

/**
 * Small client for the YouMonit API (https://www.youmonit.com).
 *
 * One file, no dependencies beyond the curl extension. Copy it into your
 * project or use it as a starting point for your own client.
 *
 * API reference: https://www.youmonit.com/docs
 */
final class YouMonit
{
    private const BASE = 'https://api.youmonit.com/api/v2';

    public function __construct(private string $apiKey, private int $timeout = 20)
    {
        if ($apiKey === '') throw new InvalidArgumentException('The API key is empty.');
    }

    /** The account (workspace) the key belongs to. Scope: read:members. */
    public function me(): array
    {
        return $this->request('GET', '/me')['account'];
    }

    /**
     * One page of monitors. Scope: read:monitors.
     *
     * @param array{page?:int, per_page?:int, type?:string, status?:string, tag?:string} $filter
     * @return array{monitors: list<array>, pagination: array, links: array}
     */
    public function monitors(array $filter = []): array
    {
        return $this->request('GET', '/monitors', $filter);
    }

    /** Every monitor, page after page. */
    public function allMonitors(array $filter = []): Generator
    {
        $page = 1;
        do {
            $res = $this->monitors(['page' => $page, 'per_page' => 100] + $filter);
            yield from $res['monitors'];
            $page++;
        } while ($res['pagination']['has_more'] ?? false);
    }

    public function monitor(int $id): array
    {
        return $this->request('GET', "/monitors/$id")['monitor'];
    }

    /**
     * Create a monitor. Scope: write:monitors.
     * Required: type, name, target. Example:
     *   ['type' => 'web', 'name' => 'Storefront', 'target' => 'https://shop.example.com', 'interval_seconds' => 300]
     */
    public function createMonitor(array $data): array
    {
        return $this->request('POST', '/monitors', [], $data)['monitor'];
    }

    /** Change a monitor; send only the fields to change. Scope: write:monitors. */
    public function updateMonitor(int $id, array $changes): array
    {
        return $this->request('PATCH', "/monitors/$id", [], $changes)['monitor'];
    }

    public function pauseMonitor(int $id): array  { return $this->updateMonitor($id, ['is_paused' => true]); }
    public function resumeMonitor(int $id): array { return $this->updateMonitor($id, ['is_paused' => false]); }

    /** Delete a monitor for good. Scope: write:monitors. */
    public function deleteMonitor(int $id): void
    {
        $this->request('DELETE', "/monitors/$id");
    }

    /** Recent check results of a monitor, newest first. */
    public function checks(int $monitorId, int $page = 1, int $perPage = 20): array
    {
        return $this->request('GET', "/monitors/$monitorId/checks", ['page' => $page, 'per_page' => $perPage]);
    }

    /**
     * Uptime of a monitor. $period is 24h, 7d, 30d or 90d.
     * @return array{count:int, avg_ms:?int, uptime_pct:float}
     */
    public function uptime(int $monitorId, string $period = '24h'): array
    {
        return $this->request('GET', "/monitors/$monitorId/uptime", ['period' => $period])['uptime'];
    }

    /**
     * One page of incidents, newest first. Scope: read:incidents.
     *
     * @param array{page?:int, per_page?:int, status?:string, monitor_id?:int, tag?:string} $filter
     */
    public function incidents(array $filter = []): array
    {
        return $this->request('GET', '/incidents', $filter);
    }

    public function incident(int $id): array
    {
        return $this->request('GET', "/incidents/$id")['incident'];
    }

    /** Mark an incident as being handled. Scope: write:incidents. */
    public function acknowledgeIncident(int $id): void
    {
        $this->request('POST', "/incidents/$id/acknowledge");
    }

    /** Send one request and return the decoded JSON body. */
    public function request(string $method, string $path, array $query = [], ?array $body = null): array
    {
        $url = self::BASE . $path . ($query ? '?' . http_build_query($query) : '');
        $headers = ['Authorization: Bearer ' . $this->apiKey, 'Accept: application/json'];

        $ch = curl_init($url);
        $opts = [
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $this->timeout,
            CURLOPT_USERAGENT      => 'youmonit-api-php-example/1.0',
        ];
        if ($body !== null) {
            $opts[CURLOPT_POSTFIELDS] = json_encode($body, JSON_THROW_ON_ERROR);
            $headers[] = 'Content-Type: application/json';
        }
        $opts[CURLOPT_HTTPHEADER] = $headers;
        curl_setopt_array($ch, $opts);

        $raw  = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);

        if ($raw === false) throw new YouMonitException("Request failed: $err", 0);

        $json = json_decode((string) $raw, true);
        if ($code >= 400) {
            // Errors come as {"error": "what went wrong"}.
            $message = is_array($json) && isset($json['error']) ? (string) $json['error'] : "HTTP $code";
            throw new YouMonitException($message, $code);
        }
        return is_array($json) ? $json : [];
    }
}

/** getCode() is the HTTP status: 401 bad key, 403 missing scope, 404 not found, 422 invalid input or plan limit. */
final class YouMonitException extends RuntimeException
{
}
