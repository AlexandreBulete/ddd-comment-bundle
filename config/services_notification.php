<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

/**
 * Loaded only when alexandrebulete/ddd-notification-bundle is registered: a
 * notice on `comment.posted` for each comment that is not spam.
 */
return static function (ContainerConfigurator $container): void {
    $src = dirname(__DIR__) . '/src';
    $services = $container->services();
    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->load('AlexandreBulete\\DddCommentBundle\\Infrastructure\\Notification\\', $src . '/Infrastructure/Notification/');
};
