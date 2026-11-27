<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Tests\Integration;

use AlexandreBulete\DddCommentBundle\Domain\Model\Comment;
use AlexandreBulete\DddCommentBundle\Domain\Model\CommentSettings;
use AlexandreBulete\DddCommentBundle\Domain\Model\CommentThread;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentId;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentStatus;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentTarget;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentThreadId;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\ModerationMode;
use AlexandreBulete\DddCommentBundle\Infrastructure\Doctrine\DoctrineCommentRepository;
use AlexandreBulete\DddCommentBundle\Infrastructure\Doctrine\DoctrineCommentSettingsRepository;
use AlexandreBulete\DddCommentBundle\Infrastructure\Doctrine\DoctrineCommentThreadRepository;
use AlexandreBulete\DddCommentBundle\Infrastructure\Target\CommentTargets;
use AlexandreBulete\DddCommentBundle\Tests\Integration\Fixture\NullEventPublisher;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Comments, threads and settings as stored, on the database under test.
 */
final class CommentThreadsTest extends TestCase
{
    private EntityManagerInterface $em;
    private DoctrineCommentRepository $comments;

    protected function setUp(): void
    {
        $this->em = CommentDatabase::migrated();
        $this->comments = new DoctrineCommentRepository($this->em, new NullEventPublisher());
    }

    protected function tearDown(): void
    {
        $this->em->getConnection()->close();
    }

    #[Test]
    public function only_the_approved_comments_of_a_content_show_oldest_first(): void
    {
        $review = new CommentTarget('review', 'a');
        $this->post($review, 'Second', CommentStatus::Approved, '2026-11-20 11:00');
        $this->post($review, 'First', CommentStatus::Approved, '2026-11-20 10:00');
        $this->post($review, 'Waiting', CommentStatus::Pending, '2026-11-20 12:00');
        $this->post($review, 'Spammer', CommentStatus::Spam, '2026-11-20 13:00');
        $this->post(new CommentTarget('review', 'b'), 'Elsewhere', CommentStatus::Approved, '2026-11-20 09:00');
        $this->post(new CommentTarget('post', 'a'), 'Other kind', CommentStatus::Approved, '2026-11-20 09:00');
        $this->em->clear();

        self::assertSame(['First', 'Second'], array_map(static fn (Comment $c): string => $c->authorName, $this->comments->approvedFor($review)));
        self::assertSame(1, $this->comments->countWithStatus(CommentStatus::Pending));
    }

    #[Test]
    public function a_content_counts_its_comments_by_status_and_the_queue_filters_on_it(): void
    {
        $review = new CommentTarget('review', 'a');
        $this->post($review, 'One', CommentStatus::Approved, '2026-11-20 10:00');
        $this->post($review, 'Two', CommentStatus::Approved, '2026-11-20 11:00');
        $this->post($review, 'Waiting', CommentStatus::Pending, '2026-11-20 12:00');
        $this->post(new CommentTarget('review', 'b'), 'Elsewhere', CommentStatus::Pending, '2026-11-20 09:00');
        $this->em->clear();

        $counts = $this->comments->countByStatusFor($review);
        ksort($counts);
        self::assertSame(['approved' => 2, 'pending' => 1], $counts);
        self::assertSame([], $this->comments->countByStatusFor(new CommentTarget('post', 'a')));

        $names = [];
        foreach ($this->comments->filter(['target.kind' => 'review', 'target.reference' => 'a']) as $comment) {
            $names[] = $comment->authorName;
        }
        sort($names);
        self::assertSame(['One', 'Two', 'Waiting'], $names);
    }

    #[Test]
    public function the_queue_filters_by_status(): void
    {
        $review = new CommentTarget('review', 'a');
        $this->post($review, 'Waiting', CommentStatus::Pending, '2026-11-20 12:00');
        $this->post($review, 'Shown', CommentStatus::Approved, '2026-11-20 10:00');
        $this->em->clear();

        $names = [];
        foreach ($this->comments->filter(['status' => 'pending']) as $comment) {
            $names[] = $comment->authorName;
        }
        self::assertSame(['Waiting'], $names);
    }

    #[Test]
    public function a_thread_is_found_by_its_content(): void
    {
        $threads = new DoctrineCommentThreadRepository($this->em, new NullEventPublisher());
        $review = new CommentTarget('review', 'a');
        $threads->save(CommentThread::closedOn(CommentThreadId::generate(), $review, new \DateTimeImmutable()));
        $this->em->clear();

        self::assertTrue($threads->findByTarget(new CommentTarget('review', 'a'))?->closed);
        self::assertNull($threads->findByTarget(new CommentTarget('review', 'b')));
    }

    #[Test]
    public function settings_default_to_manual_moderation_on_every_declared_kind(): void
    {
        $settings = new DoctrineCommentSettingsRepository($this->em, new NullEventPublisher(), new CommentTargets([]));
        self::assertSame(ModerationMode::Manual, $settings->get()->moderation);

        $saved = $settings->get();
        $saved->change(ModerationMode::Automatic, [], 2, ['casino'], new \DateTimeImmutable());
        $settings->save($saved);
        $this->em->clear();

        $reloaded = $settings->get();
        self::assertSame(ModerationMode::Automatic, $reloaded->moderation);
        self::assertSame(['casino'], $reloaded->bannedWords);
        self::assertSame(CommentSettings::KEY, $reloaded->key);
    }

    private function post(CommentTarget $target, string $name, CommentStatus $status, string $at): void
    {
        $this->comments->save(Comment::post(CommentId::generate(), $target, $name, 'Un mot.', $status, [], new \DateTimeImmutable($at)));
    }
}
