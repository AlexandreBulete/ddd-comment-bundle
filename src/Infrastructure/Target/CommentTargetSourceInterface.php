<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Infrastructure\Target;

/**
 * One kind of content visitors may comment on, declared by the application:
 * its key (`review`, `post`…), a label for the back office, and how to name
 * the contents behind references. Declaring a source is what lets a kind
 * take comments; the settings then open or close it. Autoconfigured: an
 * application service implementing it is tagged {@see self::TAG}.
 */
interface CommentTargetSourceInterface
{
    public const string TAG = 'ddd_comment.target_source';

    public function kind(): string;

    /**
     * Translation key or plain text.
     */
    public function label(): string;

    /**
     * The contents behind these references, keyed by reference; a reference
     * whose content is gone is left out.
     *
     * @param list<string> $references
     *
     * @return array<string, DescribedTarget>
     */
    public function describe(array $references): array;
}
