<?php

declare(strict_types=1);

use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

/**
 * The bulk moderation action. Sylius routes its resources itself.
 */
return static function (RoutingConfigurator $routes): void {
    $routes->import(dirname(__DIR__) . '/src/Infrastructure/Symfony/Controller/', 'attribute');
};
