<?php

declare(strict_types=1);

use AlexandreBulete\DddCommentBundle\Domain\Repository\CommentRepositoryInterface;
use AlexandreBulete\DddCommentBundle\Domain\Repository\CommentSettingsRepositoryInterface;
use AlexandreBulete\DddCommentBundle\Domain\Repository\CommentThreadRepositoryInterface;
use AlexandreBulete\DddCommentBundle\Domain\Service\CommentKindCatalogInterface;
use AlexandreBulete\DddCommentBundle\Domain\Service\DomainEventPublisherInterface;
use AlexandreBulete\DddCommentBundle\Infrastructure\Doctrine\DoctrineCommentRepository;
use AlexandreBulete\DddCommentBundle\Infrastructure\Doctrine\DoctrineCommentSettingsRepository;
use AlexandreBulete\DddCommentBundle\Infrastructure\Doctrine\DoctrineCommentThreadRepository;
use AlexandreBulete\DddCommentBundle\Infrastructure\Doctrine\ImmediateEventPublisher;
use AlexandreBulete\DddCommentBundle\Infrastructure\Target\CommentTargets;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $src = dirname(__DIR__) . '/src';
    $services = $container->services();
    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->load('AlexandreBulete\\DddCommentBundle\\', $src . '/')
        ->exclude([
            // Aggregates and value objects are never services.
            $src . '/Domain',
            $src . '/DddCommentBundle.php',
            // Doctrine instantiates types itself.
            $src . '/Infrastructure/Doctrine/Type',
            $src . '/Infrastructure/Doctrine/Mapping',
            // Conditional: services_migrations.php, services_admin.php,
            // services_notification.php.
            $src . '/Infrastructure/Doctrine/Migrations',
            $src . '/Infrastructure/Sylius',
            $src . '/Infrastructure/Symfony/Controller',
            $src . '/Infrastructure/Symfony/Form/Admin',
            $src . '/Infrastructure/Notification',
            // Data, not services.
            $src . '/Application/Query/FindCommentThread/CommentThreadView.php',
            $src . '/Infrastructure/Symfony/CommentOutcome.php',
            $src . '/Infrastructure/Symfony/Form/CommentFormData.php',
            $src . '/Infrastructure/Target/DescribedTarget.php',
            $src . '/Infrastructure/Target/CommentTargetSourceInterface.php',
        ]);

    // ── Ports → adapters ────────────────────────────────────────────────────
    $services->alias(CommentRepositoryInterface::class, DoctrineCommentRepository::class);
    $services->alias(CommentSettingsRepositoryInterface::class, DoctrineCommentSettingsRepository::class);
    $services->alias(CommentThreadRepositoryInterface::class, DoctrineCommentThreadRepository::class);
    $services->alias(CommentKindCatalogInterface::class, CommentTargets::class);
    $services->alias(DomainEventPublisherInterface::class, ImmediateEventPublisher::class);
};
