<?php

declare(strict_types=1);

namespace Tmonier\SyliusCompanyVerificationPlugin\Verification;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Types\Types;
use Tmonier\SyliusCompanyVerificationPlugin\Status\RegisterStatus;
use Tmonier\SyliusCompanyVerificationPlugin\Status\VatStatus;

/**
 * Same join as DoctrineVerificationRepository::findCompanyIdsToVerify(): the latest verification of each company, found
 * through the (company_id, id) index. A company never verified has no verification and is not counted here.
 */
final readonly class DbalUnverifiedBacklogCounter implements UnverifiedBacklogCounterInterface
{
    public function __construct(
        private Connection $connection,
    ) {
    }

    public function before(\DateTimeImmutable $limit): UnverifiedBacklog
    {
        $row = $this->connection->fetchNumeric(
            'SELECT COUNT(*), MIN(v.verified_at) FROM tmonier_company c '
            . 'INNER JOIN tmonier_company_verification v ON v.id = (SELECT MAX(l.id) FROM tmonier_company_verification l WHERE l.company_id = c.id) '
            . 'WHERE (v.register_status = ? OR v.vat_status = ?) AND v.verified_at < ?',
            [RegisterStatus::NotVerified->value, VatStatus::NotVerified->value, $limit],
            [Types::STRING, Types::STRING, Types::DATETIME_IMMUTABLE],
        );
        if (false === $row || !is_numeric($row[0]) || 0 === (int) $row[0]) {
            return new UnverifiedBacklog(0, null);
        }

        return new UnverifiedBacklog((int) $row[0], \is_string($row[1]) ? new \DateTimeImmutable($row[1]) : null);
    }
}
