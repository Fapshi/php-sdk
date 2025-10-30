<?php

namespace Fapshi\Exceptions;

use Throwable;

class FapshiException extends \RuntimeException
{
    private int|null $statusCode;
    private array|null $responseBody;

    public function __construct(string $message, int $statusCode = null, array $responseBody = null, Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
        $this->statusCode = $statusCode;
        $this->responseBody = $responseBody;
    }

    public function getStatusCode(): ?int
    {
        return $this->statusCode;
    }

    public function getResponseBody(): ?array
    {
        return $this->responseBody;
    }
}


