<?php

declare(strict_types=1);

namespace App\Http;

use App\Exception\HttpException;
use App\Exception\MethodNotAllowedException;
use App\Exception\NotFoundException;
use App\Exception\ValidationException;
use PDOException;
use Throwable;

final class ErrorHandler
{
    public function handle(Throwable $e): Response
    {
        if ($e instanceof ValidationException) {
            return Response::json([
                'error' => [
                    'code'    => 'validation_error',
                    'message' => $e->getMessage(),
                    'fields'  => $e->fields,
                ],
            ], 422);
        }

        if ($e instanceof NotFoundException) {
            return Response::json([
                'error' => [
                    'code'    => 'not_found',
                    'message' => $e->getMessage(),
                ],
            ], 404);
        }

        if ($e instanceof MethodNotAllowedException) {
            return Response::json([
                'error' => [
                    'code'    => $e->errorCode,
                    'message' => $e->getMessage(),
                ],
            ], 405)->withHeader('Allow', implode(', ', $e->allowedMethods));
        }

        if ($e instanceof HttpException) {
            return Response::json([
                'error' => [
                    'code'    => $e->errorCode,
                    'message' => $e->getMessage(),
                ],
            ], $e->statusCode);
        }

        if ($e instanceof PDOException) {
            $sqlState = (string)$e->getCode();
            if ($sqlState === '23505') {
                return Response::json([
                    'error' => [
                        'code'    => 'unique_conflict',
                        'message' => 'Registro duplicado: já existe um item com estes mesmos dados.',
                    ],
                ], 409);
            }
            if ($sqlState === '23503') {
                return Response::json([
                    'error' => [
                        'code'    => 'integrity_conflict',
                        'message' => 'Operação bloqueada por integridade referencial: o registro está vinculado a outros dados.',
                    ],
                ], 409);
            }
        }

        error_log('[API Error] ' . $e->getMessage() . "\n" . $e->getTraceAsString());

        return Response::json([
            'error' => [
                'code'    => 'internal_error',
                'message' => 'Erro interno inesperado no servidor.',
            ],
        ], 500);
    }
}