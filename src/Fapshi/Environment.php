<?php

namespace Fapshi;

final class Environment
{
    public const SANDBOX = 'sandbox';
    public const LIVE = 'live';

    public static function fromApiKey(string $apiKey): string
    {
        if (preg_match('/^FAK_TEST_/', $apiKey) === 1) {
            return self::SANDBOX;
        }
        if (preg_match('/^FAK_/', $apiKey) === 1) {
            return self::LIVE;
        }
        throw new \InvalidArgumentException('Unrecognized API key format');
    }

    public static function baseUrl(string $environment): string
    {
        return match ($environment) {
            self::SANDBOX => 'https://sandbox.fapshi.com',
            self::LIVE => 'https://live.fapshi.com',
            default => throw new \InvalidArgumentException('Unknown environment: ' . $environment),
        };
    }
}


