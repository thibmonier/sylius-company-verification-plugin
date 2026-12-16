<?php

declare(strict_types=1);

namespace Tmonier\SyliusCompanyVerificationPlugin\Health;

use Psr\Clock\ClockInterface;
use Symfony\Component\Translation\TranslatableMessage;
use Tmonier\SyliusCompanyVerificationPlugin\Verification\UnverifiedBacklogCounterInterface;
use Tmonier\SyliusPlatformHealthPlugin\Health\HealthCategory;
use Tmonier\SyliusPlatformHealthPlugin\Health\HealthCheckInterface;
use Tmonier\SyliusPlatformHealthPlugin\Health\HealthResult;

/**
 * Is the verification of the companies still running? Loaded only when the health plugin is installed: this class implements its interface.
 */
final readonly class UnverifiedBacklogCheck implements HealthCheckInterface
{
    public function __construct(
        private UnverifiedBacklogCounterInterface $counter,
        private ClockInterface $clock,
    ) {
    }

    public function identifier(): string
    {
        return 'company_verification.unverified_backlog';
    }

    public function category(): HealthCategory
    {
        return HealthCategory::Plugins;
    }

    public function run(): HealthResult
    {
        // No effect yet: the counter and the clock are only read for their identity, the query is not run.
        return HealthResult::ok(new TranslatableMessage('tmonier_company_verification.health.unverified_backlog.ok', [
            '%counter%' => $this->counter::class,
            '%at%' => $this->clock->now()->format('c'),
        ]));
    }
}
