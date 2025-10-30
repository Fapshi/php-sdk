<?php

require __DIR__ . '/../vendor/autoload.php';

use Fapshi\Client;
use Fapshi\Environment;
use Fapshi\Exceptions\FapshiException;

$apiUser = getenv('FAPSHI_APIUSER') ?: 'your_sandbox_api_user';
$apiKey  = getenv('FAPSHI_APIKEY') ?: 'your_sandbox_api_key';

// Force sandbox explicitly regardless of key prefix for this test
$client = new Client($apiUser, $apiKey, Environment::SANDBOX);

function out(string $label, $data): void {
    echo "\n=== $label ===\n";
    if (is_array($data)) {
        echo json_encode($data, JSON_PRETTY_PRINT) . "\n";
    } else {
        var_dump($data);
    }
}

try {
    $balance = $client->getBalance();
    out('GET /balance', $balance);

    $init = $client->initiatePay([
        'amount' => 100,
        'email' => 'test.success@fapshi.com',
        'redirectUrl' => 'https://example.com/return',
        'message' => 'SDK test',
    ]);
    out('POST /initiate-pay', $init);

    $status = $client->getPaymentStatus($init['transId'] ?? '');
    out('GET /payment-status/{transId}', $status);

    $search = $client->searchTransactions(['limit' => 5]);
    out('GET /search', $search);

} catch (FapshiException $e) {
    out('API ERROR', [
        'message' => $e->getMessage(),
        'status' => $e->getStatusCode(),
        'body' => $e->getResponseBody(),
    ]);
    exit(1);
} catch (Throwable $e) {
    out('UNEXPECTED ERROR', $e->getMessage());
    exit(1);
}

echo "\nAll test calls done.\n";


