<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Tests\Unit\Application;

use AlexandreBulete\DddCommentBundle\Application\Command\PostComment\PostCommentCommand;
use AlexandreBulete\DddCommentBundle\Application\Command\PostComment\PostCommentHandler;
use AlexandreBulete\DddCommentBundle\Application\Service\CommentGate;
use AlexandreBulete\DddCommentBundle\Domain\Exception\CommentsClosedException;
use AlexandreBulete\DddCommentBundle\Domain\Model\Comment;
use AlexandreBulete\DddCommentBundle\Domain\Model\CommentSettings;
use AlexandreBulete\DddCommentBundle\Domain\Model\CommentThread;
use AlexandreBulete\DddCommentBundle\Domain\Repository\CommentRepositoryInterface;
use AlexandreBulete\DddCommentBundle\Domain\Repository\CommentSettingsRepositoryInterface;
use AlexandreBulete\DddCommentBundle\Domain\Repository\CommentThreadRepositoryInterface;
use AlexandreBulete\DddCommentBundle\Domain\Service\CommentKindCatalogInterface;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentId;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentStatus;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentTarget;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentThreadId;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\ModerationMode;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

/**
 * What becomes of a comment on arrival: the settings decide, the spam checks
 * overrule, a closed content refuses.
 */
final class PostCommentHandlerTest extends TestCase
{
    private CommentSettings $settings;
    private ?CommentThread $thread = null;
    /** @var list<Comment> */
    private array $saved = [];

    protected function setUp(): void
    {
        $this->settings = CommentSettings::defaults(['review']);
    }

    #[Test]
    public function by_hand_every_comment_waits(): void
    {
        self::assertSame(CommentStatus::Pending, $this->post()->status);
    }

    #[Test]
    public function automatically_a_comment_shows_at_once(): void
    {
        $this->settings->change(ModerationMode::Automatic, ['review'], 1, [], new \DateTimeImmutable());

        self::assertSame(CommentStatus::Approved, $this->post()->status);
    }

    #[Test]
    public function a_suspicious_comment_is_held_as_spam_whatever_the_mode(): void
    {
        $this->settings->change(ModerationMode::Automatic, ['review'], 1, [], new \DateTimeImmutable());

        $comment = $this->post(['3 links']);

        self::assertSame(CommentStatus::Spam, $comment->status);
        self::assertSame(['3 links'], $comment->reasons);
    }

    #[Test]
    public function a_kind_closed_in_the_settings_takes_no_comment(): void
    {
        $this->settings->change(ModerationMode::Manual, [], 1, [], new \DateTimeImmutable());

        $this->expectException(CommentsClosedException::class);
        $this->post();
    }

    #[Test]
    public function a_closed_thread_takes_no_comment(): void
    {
        $this->thread = CommentThread::closedOn(CommentThreadId::generate(), new CommentTarget('review', 'a'), new \DateTimeImmutable());

        try {
            $this->post();
            self::fail('A closed thread took a comment.');
        } catch (CommentsClosedException) {
            self::assertSame([], $this->saved);
        }
    }

    #[Test]
    public function an_undeclared_kind_takes_no_comment(): void
    {
        $this->expectException(CommentsClosedException::class);
        $this->handler()(new PostCommentCommand(CommentId::generate(), new CommentTarget('post', 'a'), 'Claire', 'Bien vu.'));
    }

    /**
     * @param list<string> $reasons
     */
    private function post(array $reasons = []): Comment
    {
        return $this->handler()(new PostCommentCommand(CommentId::generate(), new CommentTarget('review', 'a'), 'Claire', 'Bien vu.', $reasons));
    }

    private function handler(): PostCommentHandler
    {
        $test = $this;
        $settings = new class($test) implements CommentSettingsRepositoryInterface {
            public function __construct(private PostCommentHandlerTest $test) {}

            public function get(): CommentSettings
            {
                return $this->test->currentSettings();
            }

            public function save(CommentSettings $settings): void {}
        };
        $threads = new class($test) implements CommentThreadRepositoryInterface {
            public function __construct(private PostCommentHandlerTest $test) {}

            public function findByTarget(CommentTarget $target): ?CommentThread
            {
                return $this->test->currentThread();
            }

            public function save(CommentThread $thread): void {}
        };
        $kinds = new class implements CommentKindCatalogInterface {
            public function has(string $kind): bool
            {
                return $kind === 'review';
            }

            public function kinds(): array
            {
                return ['review'];
            }
        };
        $comments = self::createStub(CommentRepositoryInterface::class);
        $comments->method('save')->willReturnCallback(function (Comment $comment): void {
            $this->saved[] = $comment;
        });

        return new PostCommentHandler($comments, $settings, new CommentGate($kinds, $settings, $threads), new MockClock());
    }

    public function currentSettings(): CommentSettings
    {
        return $this->settings;
    }

    public function currentThread(): ?CommentThread
    {
        return $this->thread;
    }
}
