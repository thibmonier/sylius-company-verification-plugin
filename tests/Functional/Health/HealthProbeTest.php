<?php

declare(strict_types=1);

namespace Tests\Tmonier\SyliusCompanyVerificationPlugin\Functional\Health;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Tmonier\SyliusPlatformHealthPlugin\Health\HealthCheckReport;
use Tmonier\SyliusPlatformHealthPlugin\Health\HealthCheckRunner;
use Tmonier\SyliusPlatformHealthPlugin\Health\HealthStatus;

/**
 * The probe as the health page runs it: through the runner of the health plugin, against the test application.
 * The exact edges of the 24 hours and of the 7 days are in the query test and the unit test, where the time is given.
 */
final class HealthProbeTest extends KernelTestCase
{
    use BacklogTestTrait;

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

    public function testTheProbeIsOkWhenNoCompanyIsLeftUnverified(): void
    {
        $this->verify($this->company(1), 'active', 'valid', $this->ago('-5 days'));

        self::assertSame(HealthStatus::Ok, $this->probeStatus());
    }

    public function testACompanyNotVerifiedForLessThanADayIsStillOk(): void
    {
        $this->unverifiedCompanies(1, $this->ago('-23 hours'));

        self::assertSame(HealthStatus::Ok, $this->probeStatus());
    }

    public function testACompanyNotVerifiedForMoreThanADayMakesTheProbeWarn(): void
    {
        $this->unverifiedCompanies(1, $this->ago('-25 hours'));

        self::assertSame(HealthStatus::Warning, $this->probeStatus());
    }

    public function testFortyNineCompaniesMakeTheProbeWarn(): void
    {
        $this->unverifiedCompanies(49, $this->ago('-25 hours'));

        self::assertSame(HealthStatus::Warning, $this->probeStatus());
    }

    public function testFiftyCompaniesMakeTheProbeCritical(): void
    {
        $this->unverifiedCompanies(50, $this->ago('-25 hours'));

        self::assertSame(HealthStatus::Critical, $this->probeStatus());
    }

    public function testASingleCompanyNotVerifiedForMoreThanSevenDaysMakesTheProbeCritical(): void
    {
        $this->unverifiedCompanies(1, $this->ago('-8 days'));

        self::assertSame(HealthStatus::Critical, $this->probeStatus());
    }

    public function testACompanyNeverVerifiedAndCreatedMoreThanADayAgoMakesTheProbeWarn(): void
    {
        $this->neverVerifiedCompanies(1, $this->ago('-25 hours'));

        self::assertSame(HealthStatus::Warning, $this->probeStatus());
    }

    public function testACompanyNeverVerifiedAndCreatedLessThanADayAgoIsStillOk(): void
    {
        $this->neverVerifiedCompanies(1, $this->ago('-23 hours'));

        self::assertSame(HealthStatus::Ok, $this->probeStatus());
    }

    public function testASingleCompanyNeverVerifiedAndCreatedMoreThanSevenDaysAgoMakesTheProbeCritical(): void
    {
        $this->neverVerifiedCompanies(1, $this->ago('-8 days'));

        self::assertSame(HealthStatus::Critical, $this->probeStatus());
    }

    public function testFortyNineNotVerifiedAndOneNeverVerifiedCompanyMakeTheProbeCritical(): void
    {
        $this->unverifiedCompanies(49, $this->ago('-25 hours'));
        $this->neverVerifiedCompanies(1, $this->ago('-25 hours'), 50);

        self::assertSame(HealthStatus::Critical, $this->probeStatus());
    }

    private function ago(string $modifier): string
    {
        return (new \DateTimeImmutable($modifier))->format('Y-m-d H:i:s');
    }

    private function probeStatus(): ?HealthStatus
    {
        $runner = self::getContainer()->get('tmonier_sylius_platform_health.runner');
        self::assertInstanceOf(HealthCheckRunner::class, $runner);

        foreach ($runner->run() as $report) {
            self::assertInstanceOf(HealthCheckReport::class, $report);
            if ('company_verification.unverified_backlog' === $report->identifier) {
                return $report->result->status;
            }
        }

        return null;
    }
}
