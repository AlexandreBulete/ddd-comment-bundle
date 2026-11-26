<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Domain\ValueObject;

/**
 * What a comment is about: a kind of content the application declares
 * (`review`, `post`…) and the content's own reference, usually its id. The
 * bundle never reads the content itself.
 */
final readonly class CommentTarget
{
    public const string KIND_PATTERN = '[a-z][a-z0-9_]{0,29}';
    public const int REFERENCE_MAX_LENGTH = 100;

    public function __construct(
        public string $kind,
        public string $reference,
    ) {
        if (preg_match('/^' . self::KIND_PATTERN . '$/', $kind) !== 1) {
            throw new \InvalidArgumentException(sprintf('A comment target kind is lowercase letters, digits and underscores, "%s" given.', $kind));
        }
        if ($reference === '' || mb_strlen($reference) > self::REFERENCE_MAX_LENGTH) {
            throw new \InvalidArgumentException(sprintf('A comment target reference has 1 to %d characters.', self::REFERENCE_MAX_LENGTH));
        }
    }

    public function equals(self $other): bool
    {
        return $this->kind === $other->kind && $this->reference === $other->reference;
    }

    public function __toString(): string
    {
        return $this->kind . ':' . $this->reference;
    }
}
