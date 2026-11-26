<?php

declare(strict_types=1);

use AlexandreBulete\DddCommentBundle\Infrastructure\Sylius\Grid\CommentGrid;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\param;

/**
 * Loaded only when `comment.admin.enabled` is true: everything Sylius, the
 * bulk moderation action, nothing else. Resources are DTOs, not services.
 */
return static function (ContainerConfigurator $container): void {
    $src = dirname(__DIR__) . '/src';
    $services = $container->services();
    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->load('AlexandreBulete\\DddCommentBundle\\Infrastructure\\Sylius\\', $src . '/Infrastructure/Sylius/')
        ->exclude([$src . '/Infrastructure/Sylius/Resource/CommentResource.php', $src . '/Infrastructure/Sylius/Resource/CommentSettingsResource.php']);
    $services->load('AlexandreBulete\\DddCommentBundle\\Infrastructure\\Symfony\\Form\\Admin\\', $src . '/Infrastructure/Symfony/Form/Admin/');
    $services->load('AlexandreBulete\\DddCommentBundle\\Infrastructure\\Symfony\\Controller\\', $src . '/Infrastructure/Symfony/Controller/')
        ->tag('controller.service_arguments');

    $services->set(CommentGrid::class)->args([param('comment.admin.grid_limits')]);
};
