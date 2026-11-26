<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Infrastructure\Doctrine;

use AlexandreBulete\DddCommentBundle\Domain\Model\CommentSettings;
use AlexandreBulete\DddCommentBundle\Domain\Repository\CommentSettingsRepositoryInterface;
use AlexandreBulete\DddCommentBundle\Domain\Service\CommentKindCatalogInterface;
use AlexandreBulete\DddCommentBundle\Domain\Service\DomainEventPublisherInterface;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineCommentSettingsRepository implements CommentSettingsRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $em,
        private DomainEventPublisherInterface $eventPublisher,
        private CommentKindCatalogInterface $kinds,
    ) {}

    public function get(): CommentSettings
    {
        return $this->em->find(CommentSettings::class, CommentSettings::KEY) ?? CommentSettings::defaults($this->kinds->kinds());
    }

    public function save(CommentSettings $settings): void
    {
        $this->em->wrapInTransaction(function () use ($settings): void {
            $this->em->persist($settings);
            $this->em->flush();
            $this->eventPublisher->publishAll($settings->releaseEvents());
        });
    }
}
