<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;
use Throwable;

final class PdoTransactionManager implements TransactionManager
{
    public function __construct(private readonly PDO $pdo) {}

    public function executar(callable $operacao): mixed
    {
        if ($this->pdo->inTransaction()) {
            return $operacao();
        }

        $this->pdo->beginTransaction();
        try {
            $resultado = $operacao();
            $this->pdo->commit();
            return $resultado;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
}