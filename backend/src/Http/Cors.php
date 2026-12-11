<?php

declare(strict_types=1);

namespace App\Http;

final class Cors
{
    /** @param string[] $allowedOrigins */
    public function __construct(private readonly array $allowedOrigins) {}

    /** @return array<string, string> */
    public function headers(?string $origin): array
    {
        $headers = ['Vary' => 'Origin'];
        if ($origin !== null && in_array($origin, $this->allowedOrigins, true)) {
            $headers['Access-Control-Allow-Origin'] = $origin;
            $headers['Access-Control-Allow-Methods'] = 'GET, POST, PUT, DELETE, OPTIONS';
            $headers['Access-Control-Allow-Headers'] = 'Content-Type, Accept';
            $headers['Access-Control-Max-Age'] = '86400';
        }
        return $headers;
    }
}