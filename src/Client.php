<?php
declare(strict_types=1);

namespace Prefetch;

final class Client
{
    private readonly string $key;

    public function __construct(
        ?string $apiKey = null,
        private readonly string $baseUrl = 'https://api.prefetch.io',
        private readonly int $timeout = 120,
    ) {
        $this->key = trim($apiKey ?? (getenv('PREFETCH_API_KEY') ?: ''));
        if ($this->key === '' || strpbrk($this->key, "\r\n") !== false) {
            throw new \InvalidArgumentException('Missing or invalid PREFETCH_API_KEY');
        }
    }

    private function request(string $method, array $segments, ?array $params = null): array
    {
        $url = rtrim($this->baseUrl, '/');
        foreach ($segments as $segment) {
            if (in_array($segment, ['', '.', '..'], true) || strpbrk($segment, "/\\") !== false) {
                throw new \InvalidArgumentException('Invalid path segment');
            }
            $url .= '/' . rawurlencode($segment);
        }
        $headers = ['X-API-Key: ' . $this->key];
        $options = [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS | CURLPROTO_HTTP,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_FOLLOWLOCATION => false,
        ];
        if ($method === 'GET' && $params) {
            $query = array_map(static fn ($v) => is_bool($v) ? json_encode($v) : $v, $params);
            $url .= '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        } elseif ($params !== null) {
            $headers[] = 'Content-Type: application/json';
            $options[CURLOPT_POSTFIELDS] = json_encode((object) $params, JSON_THROW_ON_ERROR);
        }

        $curl = curl_init($url);
        $options[CURLOPT_HTTPHEADER] = $headers;
        if (!$curl || !curl_setopt_array($curl, $options)) {
            throw new \RuntimeException('Could not initialize cURL');
        }
        $raw = curl_exec($curl);
        if ($raw === false) {
            throw new \RuntimeException(curl_error($curl));
        }
        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $body = json_decode($raw, true);
        if (!is_array($body) || !str_starts_with(ltrim($raw), '{')) {
            throw new ApiException($status, []);
        }
        if ($status < 200 || $status >= 300 || ($body['success'] ?? true) === false) {
            throw new ApiException($status, $body);
        }
        return $body;
    }

    public function openBrowser(array $params = []): array
    {
        return $this->request('POST', ['browser'], $params);
    }

    public function listBrowsers(): array
    {
        return $this->request('GET', ['browser']);
    }

    public function getBrowser(string $id): array
    {
        return $this->request('GET', ['browser', $id]);
    }

    public function closeBrowser(string $id): array
    {
        return $this->request('DELETE', ['browser', $id]);
    }

    public function browserActions(string $id, array $params = []): array
    {
        return $this->request('POST', ['browser', $id, 'actions'], $params);
    }

    public function brand(array $params = []): array
    {
        return $this->request('GET', ['brand'], $params);
    }

    public function enrich(array $params = []): array
    {
        return $this->request('GET', ['enrich'], $params);
    }

    public function classify(array $params = []): array
    {
        return $this->request('GET', ['classify'], $params);
    }

    public function company(array $params = []): array
    {
        return $this->request('GET', ['company'], $params);
    }

    public function screenshot(array $params = []): array
    {
        return $this->request('GET', ['screenshot'], $params);
    }

    public function styleguide(array $params = []): array
    {
        return $this->request('GET', ['styleguide'], $params);
    }

    public function resolve(array $params = []): array
    {
        return $this->request('GET', ['resolve'], $params);
    }

    public function transaction(array $params = []): array
    {
        return $this->request('POST', ['transaction'], $params);
    }

    public function scrape(array $params = []): array
    {
        return $this->request('POST', ['scrape'], $params);
    }

    public function googleSearch(array $params = []): array
    {
        return $this->request('POST', ['scrape', 'google', 'search'], $params);
    }

    public function amazonSearch(array $params = []): array
    {
        return $this->request('POST', ['scrape', 'amazon', 'search'], $params);
    }

    public function amazonProduct(array $params = []): array
    {
        return $this->request('POST', ['scrape', 'amazon', 'product'], $params);
    }

    public function map(array $params = []): array
    {
        return $this->request('GET', ['map'], $params);
    }

    public function search(array $params = []): array
    {
        return $this->request('POST', ['search'], $params);
    }

    public function answers(array $params = []): array
    {
        return $this->request('POST', ['answers'], $params);
    }

    public function crawl(array $params = []): array
    {
        return $this->request('POST', ['crawl'], $params);
    }

    public function crawlStatus(string $id, array $params = []): array
    {
        return $this->request('GET', ['crawl', $id], $params);
    }

    public function cancelCrawl(string $id): array
    {
        return $this->request('DELETE', ['crawl', $id]);
    }

    public function crawlErrors(string $id, array $params = []): array
    {
        return $this->request('GET', ['crawl', $id, 'errors'], $params);
    }

    public function batch(string $endpoint, array $params = []): array
    {
        return $this->request('POST', ['batch', $endpoint], $params);
    }

    public function batchStatus(string $endpoint, string $id, array $params = []): array
    {
        return $this->request('GET', ['batch', $endpoint, $id], $params);
    }

    public function cancelBatch(string $endpoint, string $id): array
    {
        return $this->request('DELETE', ['batch', $endpoint, $id]);
    }

    public function batchErrors(string $endpoint, string $id, array $params = []): array
    {
        return $this->request('GET', ['batch', $endpoint, $id, 'errors'], $params);
    }

    public function createMonitor(array $params = []): array
    {
        return $this->request('POST', ['monitor'], $params);
    }

    public function listMonitors(array $params = []): array
    {
        return $this->request('GET', ['monitor'], $params);
    }

    public function previewMonitor(array $params = []): array
    {
        return $this->request('POST', ['monitor', 'preview'], $params);
    }

    public function getMonitor(string $id): array
    {
        return $this->request('GET', ['monitor', $id]);
    }

    public function updateMonitor(string $id, array $params = []): array
    {
        return $this->request('PATCH', ['monitor', $id], $params);
    }

    public function deleteMonitor(string $id): array
    {
        return $this->request('DELETE', ['monitor', $id]);
    }

    public function runMonitor(string $id): array
    {
        return $this->request('POST', ['monitor', $id, 'run']);
    }

    public function monitorChecks(string $id, array $params = []): array
    {
        return $this->request('GET', ['monitor', $id, 'checks'], $params);
    }

    public function monitorCheck(string $id, string $checkId, array $params = []): array
    {
        return $this->request('GET', ['monitor', $id, 'checks', $checkId], $params);
    }

    public function logoToken(): array
    {
        return $this->request('GET', ['logo', 'token']);
    }

    public function rotateLogoToken(): array
    {
        return $this->request('POST', ['logo', 'token', 'rotate']);
    }
}
