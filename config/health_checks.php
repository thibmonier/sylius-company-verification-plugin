<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Tmonier\SyliusCompanyVerificationPlugin\Health\UnverifiedBacklogCheck;
use Tmonier\SyliusCompanyVerificationPlugin\Verification\DbalUnverifiedBacklogCounter;

use function Symfony\Component\DependencyInjection\Loader\Configurator\param;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

/*
 * The probe of the plugin, apart from its other services: the extension loads this file only when the health plugin
 * is installed. The autoconfiguration of the health plugin gives it its tag, never tag it by hand.
 */
return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->set('tmonier_company_verification.verification.unverified_backlog_counter', DbalUnverifiedBacklogCounter::class)
        ->args([service('doctrine.orm.entity_manager'), param('tmonier_company_accounts.model.company.class')])
    ;
    $services
        ->set('tmonier_company_verification.health.unverified_backlog', UnverifiedBacklogCheck::class)
        ->args([service('tmonier_company_verification.verification.unverified_backlog_counter'), service('clock')])
        ->autoconfigure()
    ;
};
