<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Infrastructure\Target;

use AlexandreBulete\DddCommentBundle\Domain\Service\CommentKindCatalogInterface;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentTarget;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * The declared sources, by kind: the catalogue of kinds that may take
 * comments, and the names of commented contents for the back office.
 */
final class CommentTargets implements CommentKindCatalogInterface
{
    /** @var array<string, CommentTargetSourceInterface> */
    private array $sources = [];

    /**
     * @param iterable<CommentTargetSourceInterface> $sources
     */
    public function __construct(
        #[AutowireIterator(CommentTargetSourceInterface::TAG)]
        iterable $sources,
    ) {
        foreach ($sources as $source) {
            $kind = $source->kind();
            new CommentTarget($kind, 'x'); // validates the kind
            if (isset($this->sources[$kind])) {
                throw new \LogicException(sprintf('Two comment target sources declare the kind "%s".', $kind));
            }
            $this->sources[$kind] = $source;
        }
    }

    public function has(string $kind): bool
    {
        return isset($this->sources[$kind]);
    }

    public function kinds(): array
    {
        return array_keys($this->sources);
    }

    /**
     * @return array<string, string> label => kind, for a choice field
     */
    public function choices(): array
    {
        $choices = [];
        foreach ($this->sources as $kind => $source) {
            $choices[$source->label()] = $kind;
        }

        return $choices;
    }

    public function label(string $kind): string
    {
        return isset($this->sources[$kind]) ? $this->sources[$kind]->label() : $kind;
    }

    /**
     * One call per kind, whatever the number of targets.
     *
     * @param list<CommentTarget> $targets
     *
     * @return array<string, DescribedTarget> keyed by "kind:reference"
     */
    public function describe(array $targets): array
    {
        $byKind = [];
        foreach ($targets as $target) {
            $byKind[$target->kind][$target->reference] = $target->reference;
        }

        $described = [];
        foreach ($byKind as $kind => $references) {
            if (!isset($this->sources[$kind])) {
                continue;
            }
            foreach ($this->sources[$kind]->describe(array_values($references)) as $reference => $target) {
                $described[$kind . ':' . $reference] = $target;
            }
        }

        return $described;
    }
}
