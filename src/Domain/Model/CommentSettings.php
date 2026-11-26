<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Domain\Model;

use AlexandreBulete\DddCommentBundle\Domain\Event\CommentSettingsChanged;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentTarget;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\ModerationMode;
use AlexandreBulete\DddFoundation\Domain\Model\RecordsEvents;

/**
 * The moderation rules, one set for the site: who sees a comment first, which
 * kinds of content take comments, what looks like spam.
 */
final class CommentSettings
{
    use RecordsEvents;

    public const string KEY = 'default';
    public const int MAX_BANNED_WORDS = 500;
    public const int WORD_MAX_LENGTH = 60;

    /**
     * @param list<string> $openKinds
     * @param list<string> $bannedWords
     */
    private function __construct(
        public private(set) string $key,
        public private(set) ModerationMode $moderation,
        public private(set) array $openKinds,
        public private(set) ?int $maxLinks,
        public private(set) array $bannedWords,
        public private(set) ?\DateTimeImmutable $updatedAt,
    ) {}

    /**
     * Until someone saves them: every comment waits for a moderator, the
     * given kinds take comments, one link at most.
     *
     * @param list<string> $kinds
     */
    public static function defaults(array $kinds): self
    {
        return new self(self::KEY, ModerationMode::Manual, self::kinds($kinds), 1, [], null);
    }

    /**
     * @param list<string> $openKinds
     * @param list<string> $bannedWords
     */
    public function change(ModerationMode $moderation, array $openKinds, ?int $maxLinks, array $bannedWords, \DateTimeImmutable $at): void
    {
        $openKinds = self::kinds($openKinds);
        $bannedWords = self::words($bannedWords);
        if ($maxLinks !== null && $maxLinks < 0) {
            throw new \InvalidArgumentException('The number of links allowed cannot be negative.');
        }
        if ($moderation === $this->moderation && $openKinds === $this->openKinds && $maxLinks === $this->maxLinks && $bannedWords === $this->bannedWords) {
            return;
        }

        $this->moderation = $moderation;
        $this->openKinds = $openKinds;
        $this->maxLinks = $maxLinks;
        $this->bannedWords = $bannedWords;
        $this->updatedAt = $at;
        $this->recordEvent(new CommentSettingsChanged());
    }

    public function takesCommentsOn(string $kind): bool
    {
        return in_array($kind, $this->openKinds, true);
    }

    /**
     * @param list<string> $kinds
     *
     * @return list<string>
     */
    private static function kinds(array $kinds): array
    {
        foreach ($kinds as $kind) {
            new CommentTarget($kind, 'x'); // validates the kind
        }
        $kinds = array_values(array_unique($kinds));
        sort($kinds);

        return $kinds;
    }

    /**
     * @param list<string> $words
     *
     * @return list<string>
     */
    private static function words(array $words): array
    {
        $kept = [];
        foreach ($words as $word) {
            $word = trim($word);
            if ($word === '') {
                continue;
            }
            if (mb_strlen($word) > self::WORD_MAX_LENGTH) {
                throw new \InvalidArgumentException(sprintf('A banned word has %d characters at most.', self::WORD_MAX_LENGTH));
            }
            $kept[mb_strtolower($word)] = $word;
        }
        if (count($kept) > self::MAX_BANNED_WORDS) {
            throw new \InvalidArgumentException(sprintf('%d banned words at most.', self::MAX_BANNED_WORDS));
        }

        return array_values($kept);
    }
}
