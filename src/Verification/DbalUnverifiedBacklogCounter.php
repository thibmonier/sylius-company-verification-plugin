<?php

declare(strict_types=1);

namespace Tmonier\SyliusCompanyVerificationPlugin\Verification;

final class DbalUnverifiedBacklogCounter implements UnverifiedBacklogCounterInterface
{
    public function before(\DateTimeImmutable $limit): UnverifiedBacklog
    {
        return new UnverifiedBacklog(0, null);
    }
}
