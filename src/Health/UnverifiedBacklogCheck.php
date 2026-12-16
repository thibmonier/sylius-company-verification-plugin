<?php

declare(strict_types=1);

namespace Tmonier\SyliusCompanyVerificationPlugin\Health;

use Psr\Clock\ClockInterface;
use Symfony\Component\Translation\TranslatableMessage;
use Tmonier\SyliusCompanyVerificationPlugin\Verification\UnverifiedBacklogCounterInterface;
use Tmonier\SyliusPlatformHealthPlugin\Health\HealthActionLink;
use Tmonier\SyliusPlatformHealthPlugin\Health\HealthCategory;
use Tmonier\SyliusPlatformHealthPlugin\Health\HealthCheckInterface;
use Tmonier\SyliusPlatformHealthPlugin\Health\HealthResult;

/**
 * Is the verification of the companies still running? Counts the companies whose latest verification could not reach a
 * service for over 24 hours: warning from one, critical from 50 or when the oldest is over 7 days old (cron stopped, register
 * or VIES down). The summary gives a count and an age only, never a name, a SIREN or a VAT number. Loaded only when the health plugin is installed: this class implements its interface.
 */
final readonly class UnverifiedBacklogCheck implements HealthCheckInterface
{
    private const COUNT_LIMIT = 500;

    private const CRITICAL_AT = 50;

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
        $now = $this->clock->now();
        $backlog = $this->counter->before($now->modify('-24 hours'));
        if ($backlog->count < 1) {
            return HealthResult::ok(new TranslatableMessage('tmonier_company_verification.health.unverified_backlog.ok'));
        }

        $summary = new TranslatableMessage('tmonier_company_verification.health.unverified_backlog.unverified', [
            '%count%' => $backlog->count > self::COUNT_LIMIT ? self::COUNT_LIMIT . '+' : (string) $backlog->count,
            '%days%' => $backlog->oldest instanceof \DateTimeImmutable ? (string) $backlog->oldest->diff($now)->days : '0',
        ]);
        $action = new HealthActionLink('tmonier_company_accounts_admin_company_index');
        $critical = $backlog->count >= self::CRITICAL_AT || ($backlog->oldest instanceof \DateTimeImmutable && $backlog->oldest < $now->modify('-7 days'));

        return $critical ? HealthResult::critical($summary, action: $action) : HealthResult::warning($summary, action: $action);
    }
}
