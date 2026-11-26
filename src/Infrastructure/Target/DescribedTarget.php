<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Infrastructure\Target;

/**
 * A commented content, as the back office names it: its title, and where to
 * read it (null when it is not public any more).
 */
final readonly class DescribedTarget
{
    public function __construct(
        public string $title,
        public ?string $url,
    ) {}
}
