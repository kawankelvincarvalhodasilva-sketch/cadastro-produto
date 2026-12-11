<?php

declare(strict_types=1);

namespace App\Http;

final class Response
{
    /** @param array<string, string> $headers */
    public function __construct(
        public readonly int $statusCode,
        public readonly string $body = '',
        public readonly array $headers = []
    ) {}

    /** @param array<string, mixed> $payload */
    public static function json(array $payload, int $statusCode = 200): self
    {
        return new self(
            statusCode: $statusCode,
            body: (string)json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            headers: [
                'Content-Type' => 'application/json; charset=utf-8',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    public static function empty(int $statusCode = 204): self
    {
        return new self($statusCode, '', ['X-Content-Type-Options' => 'nosniff']);
    }

    public function withHeader(string $name, string $value): self
    {
        $headers = $this->headers;
        $headers[$name] = $value;
        return new self($this->statusCode, $this->body, $headers);
    }

    /** @param array<string, string> $extraHeaders */
    public function withHeaders(array $extraHeaders): self
    {
        return new self($this->statusCode, $this->body, array_merge($this->headers, $extraHeaders));
    }
}