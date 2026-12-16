<?php

declare(strict_types=1);

namespace Tests\Tmonier\SyliusCompanyVerificationPlugin\Unit\Health;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Translation\TranslatableMessage;
use Tmonier\SyliusCompanyVerificationPlugin\Health\UnverifiedBacklogCheck;
use Tmonier\SyliusCompanyVerificationPlugin\Verification\UnverifiedBacklog;
use Tmonier\SyliusCompanyVerificationPlugin\Verification\UnverifiedBacklogCounterInterface;
use Tmonier\SyliusPlatformHealthPlugin\Health\HealthCategory;
use Tmonier\SyliusPlatformHealthPlugin\Health\HealthCheckRunner;
use Tmonier\SyliusPlatformHealthPlugin\Health\HealthStatus;

final class UnverifiedBacklogCheckTest extends TestCase
{
    private const NOW = '2026-12-15 12:00:00';

    /**
     * One row per row of the table of cases of US-305 (companies whose latest verification is "not verified" for over 24 hours).
     * The age is the one of the oldest of them, what the counter gives back.
     *
     * @return iterable<string, array{int, ?string, HealthStatus}>
     */
    public static function backlogs(): iterable
    {
        yield 'no company' => [0, null, HealthStatus::Ok];
        yield '1 company, 24 h 1 s' => [1, '-24 hours -1 second', HealthStatus::Warning];
        yield '49 companies' => [49, '-2 days', HealthStatus::Warning];
        yield '50 companies' => [50, '-2 days', HealthStatus::Critical];
        yield '1 company, 7 days 1 s' => [1, '-7 days -1 second', HealthStatus::Critical];
        yield '1 company, exactly 7 days' => [1, '-7 days', HealthStatus::Warning];
        yield '3 companies, 6 days' => [3, '-6 days', HealthStatus::Warning];
        yield '51 companies' => [51, '-25 hours', HealthStatus::Critical];
    }

    #[DataProvider('backlogs')]
    public function testTheStatusFollowsTheCountAndTheAgeOfTheBacklog(int $count, ?string $age, HealthStatus $expected): void
    {
        $oldest = null === $age ? null : (new \DateTimeImmutable(self::NOW))->modify($age);

        self::assertSame($expected, $this->check(new UnverifiedBacklog($count, $oldest))->run()->status);
    }

    public function testTheSummaryGivesTheCountAndTheAgeInDaysAndNothingElse(): void
    {
        $summary = $this->check(new UnverifiedBacklog(3, new \DateTimeImmutable('2026-12-13 08:00:00')))->run()->summary;

        self::assertInstanceOf(TranslatableMessage::class, $summary);
        self::assertSame('tmonier_company_verification.health.unverified_backlog.unverified', $summary->getMessage());
        self::assertSame(['%count%' => '3', '%days%' => '2'], $summary->getParameters());
    }

    public function testAHealthySummaryNeedsNoParameter(): void
    {
        $summary = $this->check(new UnverifiedBacklog(0, null))->run()->summary;

        self::assertInstanceOf(TranslatableMessage::class, $summary);
        self::assertSame('tmonier_company_verification.health.unverified_backlog.ok', $summary->getMessage());
        self::assertSame([], $summary->getParameters());
    }

    public function testBeyondFiveHundredTheSummarySaysMoreThanFiveHundred(): void
    {
        $summary = $this->check(new UnverifiedBacklog(501, new \DateTimeImmutable('2026-12-14 08:00:00')))->run()->summary;

        self::assertInstanceOf(TranslatableMessage::class, $summary);
        self::assertSame(['%count%' => '500+', '%days%' => '1'], $summary->getParameters());
    }

    public function testFiveHundredCompaniesAreCountedExactly(): void
    {
        $summary = $this->check(new UnverifiedBacklog(500, new \DateTimeImmutable('2026-12-14 08:00:00')))->run()->summary;

        self::assertInstanceOf(TranslatableMessage::class, $summary);
        self::assertSame(['%count%' => '500', '%days%' => '1'], $summary->getParameters());
    }

    public function testTheLimitIsTwentyFourHoursBeforeNow(): void
    {
        $counter = $this->createMock(UnverifiedBacklogCounterInterface::class);
        $counter->expects(self::once())->method('before')
            ->with(new \DateTimeImmutable('2026-12-14 12:00:00'))
            ->willReturn(new UnverifiedBacklog(0, null));

        (new UnverifiedBacklogCheck($counter, new MockClock(self::NOW)))->run();
    }

    public function testAnUnverifiedBacklogResultLinksToTheCompaniesGrid(): void
    {
        $result = $this->check(new UnverifiedBacklog(1, new \DateTimeImmutable('2026-12-14 08:00:00')))->run();

        self::assertNotNull($result->action);
        self::assertSame('tmonier_company_accounts_admin_company_index', $result->action->route);
    }

    public function testTheProbeBelongsToThePluginsCategoryWithAFixedIdentifier(): void
    {
        $check = $this->check(new UnverifiedBacklog(0, null));

        self::assertSame('company_verification.unverified_backlog', $check->identifier());
        self::assertSame(HealthCategory::Plugins, $check->category());
    }

    public function testAFailingQueryMakesTheProbeUnknownWithoutTheCause(): void
    {
        $counter = $this->createStub(UnverifiedBacklogCounterInterface::class);
        $counter->method('before')->willThrowException(new \RuntimeException('Connection refused to db.internal:3306'));

        $reports = (new HealthCheckRunner([new UnverifiedBacklogCheck($counter, new MockClock(self::NOW))], new NullLogger()))->run();

        self::assertSame(HealthStatus::Unknown, $reports[0]->result->status);
    }

    private function check(UnverifiedBacklog $backlog): UnverifiedBacklogCheck
    {
        $counter = $this->createStub(UnverifiedBacklogCounterInterface::class);
        $counter->method('before')->willReturn($backlog);

        return new UnverifiedBacklogCheck($counter, new MockClock(self::NOW));
    }
}
