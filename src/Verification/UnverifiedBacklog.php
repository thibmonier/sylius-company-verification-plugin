<?php

declare(strict_types=1);

namespace Tmonier\SyliusCompanyVerificationPlugin\Verification;

/** Companies whose latest verification could not reach a service: how many, and since when for the oldest one. */
final readonly class UnverifiedBacklog
{
    public function __construct(
        public int $count,
        public ?\DateTimeImmutable $oldest,
    ) {
    }
}
