<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle;

use AlexandreBulete\DddCommentBundle\Infrastructure\Doctrine\Type\CommentIdType;
use AlexandreBulete\DddCommentBundle\Infrastructure\Doctrine\Type\CommentThreadIdType;
use AlexandreBulete\DddCommentBundle\Infrastructure\Notification\NotifyCommentPosted;
use AlexandreBulete\DddCommentBundle\Infrastructure\Target\CommentTargetSourceInterface;
use AlexandreBulete\DddNotificationBundle\DddNotificationBundle;
use Doctrine\Bundle\MigrationsBundle\DoctrineMigrationsBundle;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

/**
 * Comments under any content, moderated in a Sylius back office.
 *
 * The application declares what may be commented on, one
 * `CommentTargetSourceInterface` per kind of content; the back office opens
 * or closes each kind, and each content on its own. Spam checks come from
 * alexandrebulete/ddd-antispam-bundle, notices from
 * alexandrebulete/ddd-notification-bundle when installed.
 *
 * @phpstan-type CommentConfig array{
 *     spam: array{min_seconds: int, max_age: int, rate_limit: array{limit: int, interval: string}},
 *     admin: array{enabled: bool, grid_limits: list<int>},
 *     forms: array<class-string, string>,
 * }
 */
final class DddCommentBundle extends AbstractBundle
{
    public const string RATE_LIMITER = 'comment_form';
    private const array RATE_LIMIT = ['limit' => 5, 'interval' => '15 minutes'];

    protected string $extensionAlias = 'comment';

    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->arrayNode('spam')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->integerNode('min_seconds')
                            ->defaultValue(3)->min(0)
                            ->info('A form sent faster than this after being shown is a robot\'s.')
                        ->end()
                        ->integerNode('max_age')
                            ->defaultValue(86400)->min(60)
                            ->info('A form older than this (seconds) is refused as a replay.')
                        ->end()
                        ->arrayNode('rate_limit')
                            ->addDefaultsIfNotSet()
                            ->children()
                                ->integerNode('limit')->defaultValue(self::RATE_LIMIT['limit'])->min(1)->end()
                                ->scalarNode('interval')->defaultValue(self::RATE_LIMIT['interval'])->end()
                            ->end()
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('forms')
                    ->info('Back-office forms that get a comments card: form type => kind of content.')
                    ->useAttributeAsKey('type')
                    ->scalarPrototype()->end()
                ->end()
                ->arrayNode('admin')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('enabled')
                            ->defaultTrue()
                            ->info('Sylius back-office screens. Turn off for a headless deployment.')
                        ->end()
                        ->arrayNode('grid_limits')
                            ->integerPrototype()->end()
                            ->defaultValue([20, 50, 100])
                        ->end()
                    ->end()
                ->end()
            ->end();
    }

    /**
     * @param array<mixed> $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        /** @var CommentConfig $config */
        $container->parameters()
            ->set('comment.spam.min_seconds', $config['spam']['min_seconds'])
            ->set('comment.spam.max_age', $config['spam']['max_age'])
            ->set('comment.admin.grid_limits', $config['admin']['grid_limits'])
            ->set('comment.forms', $config['forms']);

        $container->import($this->getPath() . '/config/services.php');

        if ($config['admin']['enabled']) {
            $container->import($this->getPath() . '/config/services_admin.php');
        }
        if (self::hasBundle($builder, DoctrineMigrationsBundle::class)) {
            $container->import($this->getPath() . '/config/services_migrations.php');
        }
        if (self::hasBundle($builder, DddNotificationBundle::class)) {
            $container->import($this->getPath() . '/config/services_notification.php');
        }
    }

    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        $container->registerForAutoconfiguration(CommentTargetSourceInterface::class)
            ->addTag(CommentTargetSourceInterface::TAG);
    }

    public function prependExtension(ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        // Before the config tree is processed: defaults are not applied yet.
        $adminEnabled = true;
        $rateLimit = self::RATE_LIMIT;
        /** @var list<array<string, mixed>> $configs */
        $configs = $builder->getExtensionConfig($this->extensionAlias);
        foreach ($configs as $config) {
            $admin = $config['admin'] ?? null;
            if (is_array($admin) && is_bool($admin['enabled'] ?? null)) {
                $adminEnabled = $admin['enabled'];
            }
            $spam = $config['spam'] ?? null;
            if (is_array($spam) && is_array($spam['rate_limit'] ?? null)) {
                $rateLimit = array_merge($rateLimit, array_intersect_key($spam['rate_limit'], $rateLimit));
            }
        }

        $builder->prependExtensionConfig('doctrine', [
            'dbal' => ['types' => [
                CommentIdType::NAME => CommentIdType::class,
                CommentThreadIdType::NAME => CommentThreadIdType::class,
            ]],
            'orm' => [
                'mappings' => [
                    'Comment' => [
                        'type' => 'xml',
                        'is_bundle' => false,
                        'dir' => $this->getPath() . '/src/Infrastructure/Doctrine/Mapping',
                        'prefix' => 'AlexandreBulete\DddCommentBundle\Domain',
                        'alias' => 'Comment',
                    ],
                ],
            ],
        ]);

        if (self::hasBundle($builder, DoctrineMigrationsBundle::class)) {
            $builder->prependExtensionConfig('doctrine_migrations', ['enable_service_migrations' => true]);
        }

        $builder->prependExtensionConfig('framework', [
            'translator' => ['paths' => [$this->getPath() . '/translations']],
            // Per client address, in the application cache.
            'rate_limiter' => [
                self::RATE_LIMITER => ['policy' => 'sliding_window'] + $rateLimit,
            ],
        ]);

        if (self::hasBundle($builder, DddNotificationBundle::class)) {
            $builder->prependExtensionConfig('notification', [
                'topics' => [NotifyCommentPosted::TOPIC => 'Commentaires : nouveau commentaire'],
            ]);
        }

        if ($adminEnabled) {
            // DddSyliusBundle only globs the application's own resources.
            $builder->prependExtensionConfig('sylius_resource', [
                'mapping' => ['paths' => [$this->getPath() . '/src/Infrastructure/Sylius/Resource']],
            ]);
            $builder->prependExtensionConfig('twig', ['form_themes' => ['@DddComment/form/comment_card.html.twig']]);
            $builder->prependExtensionConfig('sylius_grid', [
                'templates' => ['bulk_action' => [
                    Infrastructure\Symfony\Controller\ModerateCommentsAction::BULK_ACTION_TYPE => '@DddComment/admin/grid/bulk_action/moderate.html.twig',
                ]],
            ]);
        }
    }

    /**
     * From `kernel.bundles`: inside loadExtension() the builder is scoped to
     * this extension, so hasExtension() would answer false.
     *
     * @param class-string $bundle
     */
    private static function hasBundle(ContainerBuilder $builder, string $bundle): bool
    {
        /** @var array<string, class-string> $bundles */
        $bundles = $builder->getParameter('kernel.bundles');

        return in_array($bundle, $bundles, true);
    }
}
