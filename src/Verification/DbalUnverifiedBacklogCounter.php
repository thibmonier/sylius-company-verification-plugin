<?php

declare(strict_types=1);

namespace Tmonier\SyliusCompanyVerificationPlugin\Verification;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Tmonier\SyliusCompanyVerificationPlugin\Status\RegisterStatus;
use Tmonier\SyliusCompanyVerificationPlugin\Status\VatStatus;

/**
 * Same join as DoctrineVerificationRepository::findCompanyIdsToVerify(): the latest verification of each company, found
 * through the (company_id, id) index. A company never verified has no verification: its age is its creation date.
 * The table and the column of the company come from the mapping of the configured company class; no entity is loaded.
 */
final readonly class DbalUnverifiedBacklogCounter implements UnverifiedBacklogCounterInterface
{
    /** @param class-string $companyClass */
    public function __construct(
        private EntityManagerInterface $entityManager,
        private string $companyClass,
    ) {
    }

    public function before(\DateTimeImmutable $limit): UnverifiedBacklog
    {
        $metadata = $this->entityManager->getClassMetadata($this->companyClass);
        $company = $metadata->getTableName();
        $createdAt = $metadata->getColumnName('createdAt');
        $id = $metadata->getSingleIdentifierColumnName();

        $row = $this->entityManager->getConnection()->fetchNumeric(
            sprintf(
                'SELECT COUNT(*), MIN(COALESCE(v.verified_at, c.%2$s)) FROM %1$s c '
                . 'LEFT JOIN tmonier_company_verification v ON v.id = (SELECT MAX(l.id) FROM tmonier_company_verification l WHERE l.company_id = c.%3$s) '
                . 'WHERE COALESCE(v.verified_at, c.%2$s) < ? AND (v.id IS NULL OR v.register_status = ? OR v.vat_status = ?)',
                $company,
                $createdAt,
                $id,
            ),
            [$limit, RegisterStatus::NotVerified->value, VatStatus::NotVerified->value],
            [Types::DATETIME_IMMUTABLE, Types::STRING, Types::STRING],
        );
        if (false === $row || !is_numeric($row[0]) || 0 === (int) $row[0]) {
            return new UnverifiedBacklog(0, null);
        }

        return new UnverifiedBacklog((int) $row[0], \is_string($row[1]) ? new \DateTimeImmutable($row[1]) : null);
    }
}
