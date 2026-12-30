<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ShopBundle\Form\Block;

use c975L\ShopBundle\Service\ShopBlockChoices;
use c975L\UiBundle\Form\Block\AbstractBlockType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;

class ProductsBlockType extends AbstractBlockType
{
    protected const string TRANSLATION_DOMAIN = 'shop';

    public function __construct(
        private readonly ShopBlockChoices $choices,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'label.block_title',
                'required' => false,
            ])
            // A deleted or renamed category drops out and the block must be re-pointed rather than showing the whole shop
            ->add('categorySlug', ChoiceType::class, [
                'label' => 'label.block_category',
                'choices' => $this->choices->categories(),
                'placeholder' => 'label.block_all_categories',
                'required' => false,
                'choice_translation_domain' => false,
            ])
            ->add('max', IntegerType::class, [
                'label' => 'label.block_max_products',
                'required' => false,
                'attr' => ['min' => 1],
            ])
            // Only meaningful together with a maximum: it decides which products of the shop that maximum keeps, the block then declining its own cache entry so the draw is renewed at every render
            ->add('random', CheckboxType::class, [
                'label' => 'label.block_random',
                'required' => false,
            ])
            ->add('displayMore', CheckboxType::class, [
                'label' => 'label.block_display_more',
                'required' => false,
            ])
        ;
    }
}
