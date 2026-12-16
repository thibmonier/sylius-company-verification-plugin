<?php

declare(strict_types=1);

namespace Tmonier\SyliusCompanyVerificationPlugin\Verification;

interface UnverifiedBacklogCounterInterface
{
    /**
     * Read-only: the companies whose latest verification is "not verified" (register or VAT) and was made strictly before
     * the given date, no entity is loaded.
     */
    public function before(\DateTimeImmutable $limit): UnverifiedBacklog;
}
