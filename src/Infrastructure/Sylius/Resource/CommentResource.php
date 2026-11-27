<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Infrastructure\Sylius\Resource;

use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentStatus;
use AlexandreBulete\DddCommentBundle\Infrastructure\Sylius\Grid\CommentGrid;
use AlexandreBulete\DddCommentBundle\Infrastructure\Sylius\State\Processor\DeleteCommentProcessor;
use AlexandreBulete\DddCommentBundle\Infrastructure\Sylius\State\Processor\UpdateCommentProcessor;
use AlexandreBulete\DddCommentBundle\Infrastructure\Sylius\State\Provider\CommentBulkItemsProvider;
use AlexandreBulete\DddCommentBundle\Infrastructure\Sylius\State\Provider\CommentItemProvider;
use AlexandreBulete\DddCommentBundle\Infrastructure\Symfony\Form\Admin\CommentType;
use AlexandreBulete\DddSyliusBundle\Admin\View\AdminRecordInterface;
use AlexandreBulete\DddSyliusBundle\Admin\View\StatusBadge;
use Sylius\Resource\Metadata\AsResource;
use Sylius\Resource\Metadata\BulkDelete;
use Sylius\Resource\Metadata\Delete;
use Sylius\Resource\Metadata\Index;
use Sylius\Resource\Metadata\Update;
use Sylius\Resource\Model\ResourceInterface;
use Symfony\Component\Uid\AbstractUid;

/**
 * A comment in the back office: read as written, then approved, held or
 * marked as spam. No creation screen: comments come from the public form.
 */
#[AsResource(
    alias: 'comment.comment',
    section: 'admin',
    formType: CommentType::class,
    templatesDir: '@SyliusAdminUi/crud',
    routePrefix: '/admin',
    driver: false,
    operations: [
        new Update(provider: CommentItemProvider::class, processor: UpdateCommentProcessor::class),
        new Delete(provider: CommentItemProvider::class, processor: DeleteCommentProcessor::class),
        new BulkDelete(provider: CommentBulkItemsProvider::class, processor: DeleteCommentProcessor::class),
        new Index(grid: CommentGrid::class),
    ],
)]
final class CommentResource implements ResourceInterface, AdminRecordInterface
{
    public function __construct(
        public ?AbstractUid $id = null,
        // As written: shown, never edited.
        public ?string $authorName = null,
        public ?string $body = null,
        public ?string $excerpt = null,
        public ?\DateTimeImmutable $postedAt = null,
        public ?string $targetKind = null,
        public ?string $targetReference = null,
        public ?string $targetTitle = null,
        public ?string $targetUrl = null,
        public ?string $reasons = null,
        // Decided by the moderator.
        public CommentStatus $status = CommentStatus::Pending,
        public ?string $statusLabel = null,
        public bool $threadClosed = false,
    ) {}

    public function getId(): ?AbstractUid
    {
        return $this->id;
    }

    public function adminLabel(): ?string
    {
        return $this->authorName;
    }

    public function adminStatus(): StatusBadge
    {
        return new StatusBadge($this->statusLabel ?? 'comment.comment.status_' . $this->status->value, match ($this->status) {
            CommentStatus::Approved => StatusBadge::SUCCESS,
            CommentStatus::Spam => StatusBadge::DANGER,
            default => StatusBadge::WARNING,
        });
    }

    public function adminPublicUrl(): ?string
    {
        return $this->targetUrl;
    }
}
