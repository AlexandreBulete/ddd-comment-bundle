<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Infrastructure\Sylius\Resource;

use AlexandreBulete\DddCommentBundle\Domain\Model\CommentSettings;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\ModerationMode;
use AlexandreBulete\DddCommentBundle\Infrastructure\Sylius\Grid\CommentSettingsGrid;
use AlexandreBulete\DddCommentBundle\Infrastructure\Sylius\State\Processor\UpdateCommentSettingsProcessor;
use AlexandreBulete\DddCommentBundle\Infrastructure\Sylius\State\Provider\CommentSettingsItemProvider;
use AlexandreBulete\DddCommentBundle\Infrastructure\Symfony\Form\Admin\CommentSettingsType;
use Sylius\Resource\Metadata\AsResource;
use Sylius\Resource\Metadata\Index;
use Sylius\Resource\Metadata\Update;
use Sylius\Resource\Model\ResourceInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * The moderation rules: one row. The index lists it alone, so that the
 * back-office links and breadcrumbs have somewhere to go.
 */
#[AsResource(
    alias: 'comment.comment_settings',
    section: 'admin',
    formType: CommentSettingsType::class,
    templatesDir: '@SyliusAdminUi/crud',
    routePrefix: '/admin',
    // Not plain `settings`: another bundle's settings would take the same path.
    name: 'comment_settings',
    pluralName: 'comment_settings',
    driver: false,
    operations: [
        new Update(provider: CommentSettingsItemProvider::class, processor: UpdateCommentSettingsProcessor::class),
        new Index(grid: CommentSettingsGrid::class),
    ],
)]
final class CommentSettingsResource implements ResourceInterface
{
    /**
     * @param list<string> $openKinds
     */
    public function __construct(
        public string $id = CommentSettings::KEY,
        public ModerationMode $moderation = ModerationMode::Manual,
        public array $openKinds = [],
        #[Assert\PositiveOrZero]
        #[Assert\LessThanOrEqual(100)]
        public ?int $maxLinks = null,
        // One word or phrase per line.
        #[Assert\Length(max: 30000)]
        public ?string $bannedWords = null,
        public ?\DateTimeImmutable $updatedAt = null,
        public ?string $moderationLabel = null,
    ) {}

    public function getId(): string
    {
        return $this->id;
    }

    public static function fromModel(CommentSettings $settings): self
    {
        return new self(
            $settings->key,
            $settings->moderation,
            $settings->openKinds,
            $settings->maxLinks,
            implode("\n", $settings->bannedWords),
            $settings->updatedAt,
            'comment.settings.moderation_' . $settings->moderation->value,
        );
    }

    /**
     * @return list<string>
     */
    public function bannedWordList(): array
    {
        return array_values(array_filter(array_map('trim', explode("\n", (string) $this->bannedWords)), static fn (string $word): bool => $word !== ''));
    }
}
