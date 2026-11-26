<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Tests\Unit\Domain;

use AlexandreBulete\DddCommentBundle\Domain\Event\CommentApproved;
use AlexandreBulete\DddCommentBundle\Domain\Event\CommentPosted;
use AlexandreBulete\DddCommentBundle\Domain\Model\Comment;
use AlexandreBulete\DddCommentBundle\Domain\Model\CommentSettings;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentId;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentStatus;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentTarget;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\ModerationMode;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CommentTest extends TestCase
{
    #[Test]
    public function a_comment_keeps_its_paragraphs_but_not_its_blank_runs(): void
    {
        $comment = $this->post("  Bien vu.  \r\n\r\n\r\n\r\nJe le lis.  ");

        self::assertSame("Bien vu.\n\nJe le lis.", $comment->body);
        self::assertInstanceOf(CommentPosted::class, $comment->releaseEvents()[0]);
    }

    #[Test]
    public function a_comment_needs_a_name_and_a_text(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Comment::post(CommentId::generate(), new CommentTarget('review', 'x'), ' ', 'Texte', CommentStatus::Pending, [], new \DateTimeImmutable());
    }

    #[Test]
    public function approving_twice_records_one_event(): void
    {
        $comment = $this->post('Texte');
        $comment->releaseEvents();

        $comment->approve(new \DateTimeImmutable());
        $comment->approve(new \DateTimeImmutable());

        self::assertTrue($comment->isShown());
        $events = $comment->releaseEvents();
        self::assertCount(1, $events);
        self::assertInstanceOf(CommentApproved::class, $events[0]);
    }

    #[Test]
    public function a_target_kind_is_a_lowercase_key(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new CommentTarget('Review', 'x');
    }

    #[Test]
    public function settings_take_banned_words_once_whatever_their_case(): void
    {
        $settings = CommentSettings::defaults(['review']);
        $settings->change(ModerationMode::Automatic, ['review', 'review'], 1, ['Casino', ' casino ', '', 'viagra'], new \DateTimeImmutable());

        self::assertSame(['review'], $settings->openKinds);
        self::assertSame(['casino', 'viagra'], $settings->bannedWords);
        self::assertTrue($settings->takesCommentsOn('review'));
        self::assertFalse($settings->takesCommentsOn('post'));
    }

    private function post(string $body): Comment
    {
        return Comment::post(CommentId::generate(), new CommentTarget('review', 'x'), 'Claire', $body, CommentStatus::Pending, [], new \DateTimeImmutable());
    }
}
