<?php

declare(strict_types=1);

namespace Open9\Cpe\Document\Sale;

use Open9\Cpe\Core\Exception\InvalidValue;
use Open9\Cpe\Core\ValueObject\Decimal;
use PDO;

/** El integrador decide cuándo contabilizar una nota confirmada. Usar una conexión por ambiente. */
final readonly class SqliteAdjustmentLedger
{
    public function __construct(private PDO $db)
    {
        if ($db->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'sqlite') {
            throw InvalidValue::because('El adaptador de saldo requiere SQLite.');
        }
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->exec('CREATE TABLE IF NOT EXISTS sale_balances (
            original TEXT PRIMARY KEY, currency TEXT NOT NULL, amount TEXT NOT NULL, remaining TEXT NOT NULL
        )');
        $db->exec('CREATE TABLE IF NOT EXISTS sale_adjustments (
            note TEXT PRIMARY KEY, original TEXT NOT NULL, amount TEXT NOT NULL,
            reason TEXT NOT NULL, issued TEXT NOT NULL
        )');
    }

    public function apply(Invoice $original, CreditNote|DebitNote $note): Decimal
    {
        $key = (string) $original->id();
        $currency = $original->calculation()->currency();
        $total = $original->calculation()->payableAmount();
        $amount = $note->calculation()->payableAmount();
        if (
            !$note->modifiedDocument()->equals($original->id())
            || $note->calculation()->currency() !== $currency
            || $note->issueAt()->format('Y-m-d') < $original->issueAt()->format('Y-m-d')
            || $amount->compare(Decimal::zero($amount->scale())) <= 0
        ) {
            throw InvalidValue::because('Documento, fecha, moneda o importe de ajuste incompatible.');
        }
        $this->db->beginTransaction();
        try {
            // Se toma el bloqueo de escritura antes de leer el saldo.
            $init = $this->db->prepare('INSERT INTO sale_balances VALUES (?,?,?,?) ON CONFLICT(original) DO NOTHING');
            $init->execute([$key, $currency, $total->value(), $total->value()]);
            $select = $this->db->prepare('SELECT * FROM sale_balances WHERE original = ?');
            $select->execute([$key]);
            $row = $select->fetch(PDO::FETCH_ASSOC);
            if (!$row || $row['currency'] !== $currency || $row['amount'] !== $total->value()) {
                throw InvalidValue::because('El saldo corresponde a otro documento original.');
            }
            $balance = Decimal::fromString($row['remaining'], $total->scale());
            $new = $note instanceof CreditNote ? $balance->subtract($amount) : $balance->add($amount);
            if ($new->isNegative() || $new->scale() !== $total->scale()) {
                throw InvalidValue::because('Saldo insuficiente o escala incompatible.');
            }
            $insert = $this->db->prepare('INSERT INTO sale_adjustments VALUES (?,?,?,?,?)
                ON CONFLICT(note) DO NOTHING');
            $insert->execute([
                (string) $note->id(), $key, $amount->value(), $note->reasonCode(), $note->issueAt()->format('Y-m-d'),
            ]);
            if ($insert->rowCount() !== 1) {
                throw InvalidValue::because('Nota ya registrada.');
            }
            $this->db->prepare('UPDATE sale_balances SET remaining = ? WHERE original = ?')
                ->execute([$new->value(), $key]);
            $this->db->commit();
            return $new;
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }
}
