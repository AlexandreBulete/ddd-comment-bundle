<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Infrastructure\Doctrine;

use AlexandreBulete\DddCommentBundle\Domain\Model\CommentThread;
use AlexandreBulete\DddCommentBundle\Domain\Repository\CommentThreadRepositoryInterface;
use AlexandreBulete\DddCommentBundle\Domain\Service\DomainEventPublisherInterface;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentTarget;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineCommentThreadRepository implements CommentThreadRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $em,
        private DomainEventPublisherInterface $eventPublisher,
    ) {}

    public function findByTarget(CommentTarget $target): ?CommentThread
    {
        return $this->em->getRepository(CommentThread::class)->findOneBy(['target.kind' => $target->kind, 'target.reference' => $target->reference]);
    }

    public function save(CommentThread $thread): void
    {
        $this->em->wrapInTransaction(function () use ($thread): void {
            $this->em->persist($thread);
            $this->em->flush();
            $this->eventPublisher->publishAll($thread->releaseEvents());
        });
    }
}
