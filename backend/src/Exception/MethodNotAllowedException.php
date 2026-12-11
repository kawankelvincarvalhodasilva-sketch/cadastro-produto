<?php

declare(strict_types=1);

namespace App\Exception;

final class MethodNotAllowedException extends HttpException
{
    /** @param string[] $allowedMethods */
    public function __construct(
        public readonly array $allowedMethods,
        string $message = 'Método HTTP não permitido para esta rota.'
    ) {
        parent::__construct(405, 'method_not_allowed', $message);
    }
}