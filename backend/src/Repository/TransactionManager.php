<?php

declare(strict_types=1);

namespace App\Repository;

interface TransactionManager
{
    /**
     * @template T
     * @param callable():T $operacao
     * @return T
     */
    public function executar(callable $operacao): mixed;
}