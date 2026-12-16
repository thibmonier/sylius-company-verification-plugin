<?php

declare(strict_types=1);

namespace Tests\Tmonier\SyliusCompanyVerificationPlugin\Functional\Health;

use Doctrine\DBAL\Connection;

/**
 * Companies and verifications written with plain SQL and explicit identifiers, in a transaction rolled back after each test.
 * No identifier is left to the database (sequence or auto increment), so the same statements run on MySQL, MariaDB and PostgreSQL.
 */
trait BacklogTestTrait
{
    private const FIRST_COMPANY_ID = 900001;

    private int $nextVerificationId = 800001;

    private function connection(): Connection
    {
        $connection = self::getContainer()->get('database_connection');
        self::assertInstanceOf(Connection::class, $connection);

        return $connection;
    }

    private function emptyTheHistoryInATransaction(): void
    {
        $this->nextVerificationId = 800001;
        $this->connection()->beginTransaction();
        $this->connection()->executeStatement('DELETE FROM tmonier_company_verification');
    }

    private function rollBackTheHistory(): void
    {
        while ($this->connection()->isTransactionActive()) {
            $this->connection()->rollBack();
        }
    }

    /** A company numbered from 1, never verified until verify() is called; created long ago unless told otherwise. */
    private function company(int $number, string $createdAt = '2026-01-01 00:00:00'): int
    {
        $id = self::FIRST_COMPANY_ID + $number;
        $this->connection()->executeStatement(
            'INSERT INTO tmonier_company (id, code, name, enabled, created_at) VALUES (?, ?, ?, TRUE, ?)',
            [$id, 'HEALTH_' . $number, 'Health ' . $number, $createdAt],
        );

        return $id;
    }

    /** One run of the verification of the company, the identifiers grow with the calls: the latest call is the latest run. */
    private function verify(int $companyId, string $registerStatus, string $vatStatus, string $verifiedAt): void
    {
        $this->connection()->executeStatement(
            'INSERT INTO tmonier_company_verification (id, company_id, register_status, vat_status, verified_at) VALUES (?, ?, ?, ?, ?)',
            [$this->nextVerificationId++, $companyId, $registerStatus, $vatStatus, $verifiedAt],
        );
    }

    /** $count companies, numbered from $from, each one with a single run whose service could not be reached. */
    private function unverifiedCompanies(int $count, string $verifiedAt, int $from = 1): void
    {
        for ($number = $from; $number < $from + $count; ++$number) {
            $this->verify($this->company($number), 'not_verified', 'not_verified', $verifiedAt);
        }
    }

    /** $count companies, numbered from $from, created at the given date and never verified (no verification at all). */
    private function neverVerifiedCompanies(int $count, string $createdAt, int $from = 1): void
    {
        for ($number = $from; $number < $from + $count; ++$number) {
            $this->company($number, $createdAt);
        }
    }
}
