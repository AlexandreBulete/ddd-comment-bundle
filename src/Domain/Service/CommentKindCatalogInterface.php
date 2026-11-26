<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Domain\Service;

/**
 * The kinds of content the application lets visitors comment on.
 */
interface CommentKindCatalogInterface
{
    public function has(string $kind): bool;

    /**
     * @return list<string>
     */
    public function kinds(): array;
}
