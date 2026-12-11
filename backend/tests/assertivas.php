<?php

declare(strict_types=1);

function afirmar(bool $condicao, string $mensagem = 'Falha na asserção.'): void
{
    if (!$condicao) {
        throw new RuntimeException($mensagem);
    }
}

function afirmarIgual(mixed $esperado, mixed $atual, string $mensagem = ''): void
{
    if ($esperado !== $atual) {
        $detalhe = sprintf(
            "%s Esperado: %s | Atual: %s",
            $mensagem,
            var_export($esperado, true),
            var_export($atual, true)
        );
        throw new RuntimeException(trim($detalhe));
    }
}

/** @param class-string<Throwable> $classeEsperada */
function capturar(string $classeEsperada, callable $fn): Throwable
{
    try {
        $fn();
    } catch (Throwable $e) {
        if ($e instanceof $classeEsperada) {
            return $e;
        }
        throw new RuntimeException(
            sprintf('Exceção inesperada: %s (%s)', $e::class, $e->getMessage())
        );
    }
    throw new RuntimeException("Era esperada a exceção {$classeEsperada}, mas nenhuma foi lançada.");
}