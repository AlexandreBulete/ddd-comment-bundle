<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Tests\Integration\Fixture;

use AlexandreBulete\DddCommentBundle\Domain\Service\DomainEventPublisherInterface;

final class NullEventPublisher implements DomainEventPublisherInterface
{
    public function publishAll(iterable $events): void {}
}
