<?php

namespace Fapshi;

use Fapshi\Exceptions\FapshiException;
Use Fapshi\Environment;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Exception\GuzzleException;

class Client
{
    private string $apiUser;
    private string $apiKey;
    private string $baseUrl;
    private GuzzleClient $http;

    public function __construct(string $apiUser, string $apiKey, ?string $environment = null, string $baseUrlOverride = null, float $timeoutSeconds = 30.0)
    {
        $this->apiUser = $apiUser;
        $this->apiKey = $apiKey;
        $effectiveEnv = $environment;
        if ($baseUrlOverride === null) {
            if ($environment === null) {
                // Auto-detect environment from API key only when env is not provided
                try {
                    $effectiveEnv = Environment::fromApiKey($apiKey);
                } catch (\InvalidArgumentException $e) {
                    $effectiveEnv = Environment::SANDBOX; // safe default
                }
            }
        }
        $this->baseUrl = $baseUrlOverride ?: Environment::baseUrl($effectiveEnv);
        $this->http = new GuzzleClient([
            'base_uri' => rtrim($this->baseUrl, '/'),
            'timeout' => $timeoutSeconds,
            'http_errors' => false,
        ]);
    }

    public static function sandbox(string $apiUser, string $apiKey, float $timeoutSeconds = 30.0): self
    {
        return new self($apiUser, $apiKey, Environment::SANDBOX, null, $timeoutSeconds);
    }

    public static function live(string $apiUser, string $apiKey, float $timeoutSeconds = 30.0): self
    {
        return new self($apiUser, $apiKey, Environment::LIVE, null, $timeoutSeconds);
    }

    /**
     * POST /initiate-pay
     * @param array{amount:int,email?:string,redirectUrl?:string,userId?:string,externalId?:string,message?:string} $payload
     * @return array
     */
    public function initiatePay(array $payload): array
    {
        return $this->request('POST', '/initiate-pay', ['json' => $payload]);
    }

    /**
     * POST /direct-pay
     * @param array{amount:int,phone:string,medium?:string,name?:string,email?:string,userId?:string,externalId?:string,message?:string} $payload
     * @return array
     */
    public function directPay(array $payload): array
    {
        return $this->request('POST', '/direct-pay', ['json' => $payload]);
    }

    /**
     * GET /payment-status/{transId}
     */
    public function getPaymentStatus(string $transId): array
    {
        $path = '/payment-status/' . rawurlencode($transId);
        return $this->request('GET', $path);
    }

    /**
     * POST /expire-pay
     */
    public function expirePay(string $transId): array
    {
        return $this->request('POST', '/expire-pay', ['json' => ['transId' => $transId]]);
    }

    /**
     * GET /transaction/{userId}
     */
    public function getTransactionsByUserId(string $userId): array
    {
        $path = '/transaction/' . rawurlencode($userId);
        return $this->request('GET', $path);
    }

    /**
     * GET /search
     * @param array{status?:string,medium?:string,start?:string,end?:string,amt?:int,limit?:int,sort?:string} $filters
     */
    public function searchTransactions(array $filters = []): array
    {
        return $this->request('GET', '/search', ['query' => $filters]);
    }

    /**
     * GET /balance
     */
    public function getBalance(): array
    {
        return $this->request('GET', '/balance');
    }

    /**
     * POST /payout
     * @param array{amount:int,phone?:string,medium?:string,name?:string,email?:string,userId?:string,externalId?:string,message?:string} $payload
     */
    public function payout(array $payload): array
    {
        return $this->request('POST', '/payout', ['json' => $payload]);
    }

    /**
     * Core request helper.
     * @param array{json?:array,query?:array} $options
     */
    private function request(string $method, string $path, array $options = []): array
    {
        $headers = [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'apiuser' => $this->apiUser,
            'apikey' => $this->apiKey,
        ];

        try {
            $response = $this->http->request($method, $path, [
                'headers' => $headers,
                'json' => $options['json'] ?? null,
                'query' => $options['query'] ?? null,
            ]);
        } catch (GuzzleException $e) {
            throw new FapshiException('Network error: ' . $e->getMessage(), null, null, $e);
        }

        $status = $response->getStatusCode();
        $bodyString = (string) $response->getBody();
        $decoded = $bodyString !== '' ? json_decode($bodyString, true) : null;

        if ($decoded === null && $bodyString !== '') {
            throw new FapshiException('Invalid JSON response from server', $status);
        }

        if ($status < 200 || $status >= 300) {
            $message = is_array($decoded) && isset($decoded['message']) ? (string) $decoded['message'] : 'Request failed with status ' . $status;
            throw new FapshiException($message, $status, is_array($decoded) ? $decoded : null);
        }

        return is_array($decoded) ? $decoded : [];
    }
}


