<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Infrastructure\Symfony\Form\Admin;

use AlexandreBulete\DddCommentBundle\Application\Query\FindCommentSummary\CommentSummary;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * A content's comments on its own back-office page: open or closed, how many,
 * and a link to them in the moderation queue.
 */
final class CommentCardType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('open', CheckboxType::class, [
            'label' => 'comment.card.open',
            'required' => false,
            'switch' => true,
        ]);
    }

    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $view->vars['summary'] = $options['summary'];
        $view->vars['list_url'] = $options['list_url'];
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired(['summary']);
        $resolver->setDefaults([
            'label' => 'comment.card.title',
            'list_url' => null,
        ]);
        $resolver->setAllowedTypes('summary', CommentSummary::class);
        $resolver->setAllowedTypes('list_url', ['null', 'string']);
    }

    public function getBlockPrefix(): string
    {
        return 'comment_card';
    }
}
