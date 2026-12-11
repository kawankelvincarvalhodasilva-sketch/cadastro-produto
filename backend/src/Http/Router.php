<?php

declare(strict_types=1);

namespace App\Http;

use App\Exception\HttpException;
use App\Exception\MethodNotAllowedException;
use InvalidArgumentException;

final class Router
{
    /** @var array<int, array{method:string,pattern:string,regex:string,paramNames:string[],handler:callable}> */
    private array $routes = [];

    public function map(string $method, string $pattern, callable $handler): void
    {
        $paramNames = [];
        $regex = preg_replace_callback(
            '/\{([a-zA-Z_][a-zA-Z0-9_]*)(?::([a-zA-Z]+))?\}/',
            function (array $matches) use (&$paramNames): string {
                $name = $matches[1];
                $type = $matches[2] ?? 'str';
                $paramNames[] = $name;

                return match ($type) {
                    'int' => '([0-9]+)',
                    'str' => '([^/]+)',
                    default => throw new InvalidArgumentException("Tipo de parâmetro desconhecido: {$type}"),
                };
            },
            $pattern
        );

        $this->routes[] = [
            'method'     => strtoupper($method),
            'pattern'    => $pattern,
            'regex'      => '#^' . $regex . '$#',
            'paramNames' => $paramNames,
            'handler'    => $handler,
        ];
    }

    public function dispatch(Request $request): Response
    {
        $allowedForPath = [];

        foreach ($this->routes as $route) {
            if (preg_match($route['regex'], $request->path, $matches) !== 1) {
                continue;
            }

            if ($route['method'] !== $request->method) {
                $allowedForPath[] = $route['method'];
                continue;
            }

            $params = [];
            foreach ($route['paramNames'] as $idx => $name) {
                $params[$name] = $matches[$idx + 1];
            }

            return ($route['handler'])($request, $params);
        }

        if ($allowedForPath !== []) {
            throw new MethodNotAllowedException(array_values(array_unique($allowedForPath)));
        }

        throw new HttpException(404, 'route_not_found', 'Rota não encontrada.');
    }
}