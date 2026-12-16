<?php
declare(strict_types=1);

interface RepositorioCaso
{
    public function filas(string $sql, array $parametros = []): array;
    public function escribir(string $sql, array $parametros): void;
    public function ultimoId(): int;
    public function iniciar(): void;
    public function confirmar(): void;
    public function revertir(): void;
}

final class RepositorioPDO implements RepositorioCaso
{
    public function __construct(private PDO $pdo)
    {
    }

    public function filas(string $sql, array $parametros = []): array
    {
        $consulta = $this->pdo->prepare($sql);
        $consulta->execute($parametros);
        $filas = $consulta->fetchAll();
        $consulta->closeCursor();
        return $filas;
    }

    public function escribir(string $sql, array $parametros): void
    {
        $consulta = $this->pdo->prepare($sql);
        $consulta->execute($parametros);
    }

    public function ultimoId(): int
    {
        return (int) $this->pdo->lastInsertId();
    }

    public function iniciar(): void
    {
        $this->pdo->beginTransaction();
    }

    public function confirmar(): void
    {
        $this->pdo->commit();
    }

    public function revertir(): void
    {
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
    }
}
