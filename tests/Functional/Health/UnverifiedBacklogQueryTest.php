<?php

declare(strict_types=1);

namespace Tests\Tmonier\SyliusCompanyVerificationPlugin\Functional\Health;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Tmonier\SyliusCompanyVerificationPlugin\Verification\UnverifiedBacklog;
use Tmonier\SyliusCompanyVerificationPlugin\Verification\UnverifiedBacklogCounterInterface;

/**
 * The aggregate query behind the probe, against the real schema: the latest verification of each company, read on the
 * (company_id, id) index, no entity loaded.
 */
final class UnverifiedBacklogQueryTest extends KernelTestCase
{
    use BacklogTestTrait;

    private const LIMIT = '2026-12-14 12:00:00';

    protected function setUp(): void
    {
        self::bootKernel();
        $this->emptyTheHistoryInATransaction();
    }

    protected function tearDown(): void
    {
        $this->rollBackTheHistory();
        parent::tearDown();
    }

    public function testAnEmptyHistoryCountsNothing(): void
    {
        self::assertEquals(new UnverifiedBacklog(0, null), $this->backlog());
    }

    public function testACompanyCreatedForExactlyTwentyFourHoursAndNeverVerifiedIsNotCounted(): void
    {
        $this->company(1, self::LIMIT);

        self::assertEquals(new UnverifiedBacklog(0, null), $this->backlog());
    }

    public function testACompanyCreatedForTwentyFourHoursAndOneSecondAndNeverVerifiedIsCountedFromItsCreation(): void
    {
        $this->company(1, '2026-12-14 11:59:59');

        self::assertEquals(new UnverifiedBacklog(1, new \DateTimeImmutable('2026-12-14 11:59:59')), $this->backlog());
    }

    public function testACompanyCreatedAfterTheLimitAndNeverVerifiedIsNotCounted(): void
    {
        $this->company(1, '2026-12-15 08:00:00');

        self::assertEquals(new UnverifiedBacklog(0, null), $this->backlog());
    }

    public function testNeverVerifiedAndNotVerifiedCompaniesAreCountedTogetherWithTheOldestAge(): void
    {
        $this->verify($this->company(1), 'not_verified', 'valid', '2026-12-10 08:00:00');
        $this->company(2, '2026-12-05 10:00:00');
        $this->company(3, '2026-12-13 10:00:00');

        self::assertEquals(new UnverifiedBacklog(3, new \DateTimeImmutable('2026-12-05 10:00:00')), $this->backlog());
    }

    public function testAVerificationNotVerifiedForExactlyTwentyFourHoursIsNotCounted(): void
    {
        $this->verify($this->company(1), 'not_verified', 'not_verified', self::LIMIT);

        self::assertEquals(new UnverifiedBacklog(0, null), $this->backlog());
    }

    public function testAVerificationNotVerifiedForTwentyFourHoursAndOneSecondIsCounted(): void
    {
        $this->verify($this->company(1), 'not_verified', 'not_verified', '2026-12-14 11:59:59');

        self::assertEquals(new UnverifiedBacklog(1, new \DateTimeImmutable('2026-12-14 11:59:59')), $this->backlog());
    }

    public function testAnUnreachableRegisterAloneIsCounted(): void
    {
        $this->verify($this->company(1), 'not_verified', 'valid', '2026-12-10 08:00:00');

        self::assertSame(1, $this->backlog()->count);
    }

    public function testAnUnreachableViesAloneIsCounted(): void
    {
        $this->verify($this->company(1), 'active', 'not_verified', '2026-12-10 08:00:00');

        self::assertSame(1, $this->backlog()->count);
    }

    public function testEveryOtherStatusIsNotCounted(): void
    {
        foreach (['active', 'closed', 'not_found', 'not_applicable'] as $number => $register) {
            $this->verify($this->company($number + 1), $register, 'valid', '2026-12-10 08:00:00');
        }
        $this->verify($this->company(5), 'active', 'invalid', '2026-12-10 08:00:00');
        $this->verify($this->company(6), 'not_applicable', 'not_applicable', '2026-12-10 08:00:00');

        self::assertEquals(new UnverifiedBacklog(0, null), $this->backlog());
    }

    public function testOnlyTheLatestVerificationOfACompanyCounts(): void
    {
        $recovered = $this->company(1);
        $this->verify($recovered, 'not_verified', 'not_verified', '2026-12-01 08:00:00');
        $this->verify($recovered, 'active', 'valid', '2026-12-10 08:00:00');
        $lost = $this->company(2);
        $this->verify($lost, 'active', 'valid', '2026-12-01 08:00:00');
        $this->verify($lost, 'not_verified', 'not_verified', '2026-12-10 08:00:00');

        self::assertEquals(new UnverifiedBacklog(1, new \DateTimeImmutable('2026-12-10 08:00:00')), $this->backlog());
    }

    public function testTheOldestVerificationAndTheCountOfSeveralCompaniesAreGiven(): void
    {
        $this->verify($this->company(1), 'not_verified', 'valid', '2026-12-12 08:00:00');
        $this->verify($this->company(2), 'active', 'not_verified', '2026-12-03 09:30:00');
        $this->verify($this->company(3), 'not_verified', 'not_verified', '2026-12-14 12:00:00');
        $this->verify($this->company(4), 'not_verified', 'not_verified', '2026-12-08 00:00:00');

        self::assertEquals(new UnverifiedBacklog(3, new \DateTimeImmutable('2026-12-03 09:30:00')), $this->backlog());
    }

    private function backlog(): UnverifiedBacklog
    {
        $counter = self::getContainer()->get('tmonier_company_verification.verification.unverified_backlog_counter');
        self::assertInstanceOf(UnverifiedBacklogCounterInterface::class, $counter);

        return $counter->before(new \DateTimeImmutable(self::LIMIT));
    }
}
