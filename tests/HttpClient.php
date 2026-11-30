<?php
declare(strict_types=1);
namespace GameHubTests;

/** Small same-origin HTTP client with an independent cookie jar, used only by tests. */
final class HttpClient
{
    public string $cookie = '';
    public string $csrf = '';
    public function __construct(private string $base) {}

    public function request(string $method, string $path, array|string $data = [], bool $json = false, bool $csrf = true): array
    {
        $headers = ['Cookie: ' . $this->cookie, 'Connection: close'];
        if ($method === 'POST') {
            if ($json) {
                $headers[] = 'Content-Type: application/json';
                if ($csrf) $headers[] = 'X-CSRF-Token: ' . $this->csrf;
                $body = is_string($data) ? $data : json_encode($data, JSON_THROW_ON_ERROR);
            } else {
                $headers[] = 'Content-Type: application/x-www-form-urlencoded';
                $body = http_build_query(($csrf ? ['_csrf' => $this->csrf] : []) + $data);
            }
        } else {
            $body = '';
        }
        $context = stream_context_create(['http' => [
            'method' => $method, 'header' => implode("\r\n", $headers), 'content' => $body,
            'ignore_errors' => true, 'follow_location' => 0, 'timeout' => 5,
        ]]);
        $http_response_header = [];
        $response = @file_get_contents($this->base . $path, false, $context);
        if ($response === false || !$http_response_header) throw new \RuntimeException('HTTP request failed: ' . $path);
        preg_match('/\s(\d{3})\s/', $http_response_header[0], $match);
        foreach ($http_response_header as $header) {
            if (preg_match('/^Set-Cookie: (gamehub_session=[^;]+)/i', $header, $cookie)) $this->cookie = $cookie[1];
        }
        if (preg_match('/name="csrf-token" content="([a-f0-9]+)"/', $response, $token)) $this->csrf = $token[1];
        return ['status' => (int) $match[1], 'body' => $response, 'headers' => $http_response_header, 'json' => json_decode($response, true)];
    }

    public function get(string $path): array { return $this->request('GET', $path); }
    public function post(string $path, array $data = [], bool $csrf = true): array { return $this->request('POST', $path, $data, false, $csrf); }
    public function api(string $path, array|string $data): array { return $this->request('POST', $path, $data, true); }
}
