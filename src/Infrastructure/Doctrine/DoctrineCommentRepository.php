<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Infrastructure\Doctrine;

use AlexandreBulete\DddCommentBundle\Domain\Model\Comment;
use AlexandreBulete\DddCommentBundle\Domain\Repository\CommentRepositoryInterface;
use AlexandreBulete\DddCommentBundle\Domain\Service\DomainEventPublisherInterface;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentStatus;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentTarget;
use AlexandreBulete\DddDoctrineBridge\DoctrineRepository;
use AlexandreBulete\DddFoundation\Domain\ValueObject\IdentifierVO;
use Doctrine\ORM\EntityManagerInterface;

/**
 * @extends DoctrineRepository<Comment>
 */
final class DoctrineCommentRepository extends DoctrineRepository implements CommentRepositoryInterface
{
    private const string ALIAS = 'comment';

    public function __construct(
        EntityManagerInterface $em,
        private readonly DomainEventPublisherInterface $eventPublisher,
    ) {
        parent::__construct($em, Comment::class, self::ALIAS);
    }

    public function save(Comment $comment): void
    {
        $this->em->wrapInTransaction(function () use ($comment): void {
            $this->em->persist($comment);
            $this->em->flush();
            $this->eventPublisher->publishAll($comment->releaseEvents());
        });
    }

    public function remove(Comment $comment): void
    {
        $this->em->wrapInTransaction(function () use ($comment): void {
            $this->em->remove($comment);
            $this->em->flush();
            $this->eventPublisher->publishAll($comment->releaseEvents());
        });
    }

    public function findById(IdentifierVO $id): ?Comment
    {
        return $this->em->find(Comment::class, $id->value());
    }

    public function approvedFor(CommentTarget $target): array
    {
        /** @var list<Comment> $comments */
        $comments = $this->em->createQueryBuilder()
            ->select('c')
            ->from(Comment::class, 'c')
            ->where('c.target.kind = :kind')
            ->andWhere('c.target.reference = :reference')
            ->andWhere('c.status = :status')
            ->setParameter('kind', $target->kind)
            ->setParameter('reference', $target->reference)
            ->setParameter('status', CommentStatus::Approved->value)
            ->orderBy('c.postedAt', 'ASC')
            ->addOrderBy('c.id', 'ASC')
            ->getQuery()
            ->getResult();

        return $comments;
    }

    public function countByStatusFor(CommentTarget $target): array
    {
        /** @var list<array{status: CommentStatus|string, total: int|string}> $rows */
        $rows = $this->em->createQueryBuilder()
            ->select('c.status AS status', 'COUNT(c.id) AS total')
            ->from(Comment::class, 'c')
            ->where('c.target.kind = :kind')
            ->andWhere('c.target.reference = :reference')
            ->setParameter('kind', $target->kind)
            ->setParameter('reference', $target->reference)
            ->groupBy('c.status')
            ->getQuery()
            ->getArrayResult();

        $counts = [];
        foreach ($rows as $row) {
            $status = $row['status'] instanceof CommentStatus ? $row['status']->value : $row['status'];
            $counts[$status] = (int) $row['total'];
        }

        return $counts;
    }

    public function countWithStatus(CommentStatus $status): int
    {
        $count = $this->em->createQueryBuilder()
            ->select('COUNT(c.id)')
            ->from(Comment::class, 'c')
            ->where('c.status = :status')
            ->setParameter('status', $status->value)
            ->getQuery()
            ->getSingleScalarResult();

        return (int) $count;
    }
}
