<?php

declare(strict_types=1);

namespace App\Http;

use App\Exception\HttpException;

final class Request
{
    /**
     * @param array<string, string> $headers
     * @param array<string, string> $queryParams
     */
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly array $headers,
        public readonly string $rawBody,
        public readonly array $queryParams = [],
        public readonly string $remoteAddr = '127.0.0.1'
    ) {}

    public static function fromGlobals(): self
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';

        $headers = [];
        foreach ($_SERVER as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $name = str_replace('_', '-', strtolower(substr($key, 5)));
                $headers[$name] = (string)$value;
            }
        }
        if (isset($_SERVER['CONTENT_TYPE'])) {
            $headers['content-type'] = (string)$_SERVER['CONTENT_TYPE'];
        }

        $queryParams = [];
        foreach ($_GET as $k => $v) {
            if (is_scalar($v)) {
                $queryParams[(string)$k] = (string)$v;
            }
        }

        $remoteAddr = (string)($_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
        $remoteAddr = trim(explode(',', $remoteAddr)[0]);

        $rawBody = file_get_contents('php://input') ?: '';
        return new self($method, $path, $headers, $rawBody, $queryParams, $remoteAddr);
    }

    public function header(string $name): ?string
    {
        return $this->headers[strtolower($name)] ?? null;
    }

    public function query(string $name, string $default = ''): string
    {
        return $this->queryParams[$name] ?? $default;
    }

    /** @return array<string, mixed> */
    public function jsonBody(): array
    {
        $contentType = $this->header('content-type') ?? '';
        if (stripos($contentType, 'application/json') === false) {
            throw new HttpException(
                415,
                'unsupported_media_type',
                'O cabeçalho Content-Type deve ser application/json.'
            );
        }

        $decoded = json_decode($this->rawBody, true);
        if (!is_array($decoded) || json_last_error() !== JSON_ERROR_NONE) {
            throw new HttpException(400, 'invalid_json', 'O corpo JSON enviado é inválido.');
        }

        return $decoded;
    }
}