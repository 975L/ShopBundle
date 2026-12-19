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
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\NotBlank;

class ProductButtonBlockType extends AbstractBlockType
{
    protected const string TRANSLATION_DOMAIN = 'shop';

    public function __construct(
        private readonly ShopBlockChoices $choices,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('productSlug', ChoiceType::class, [
                'label' => 'label.block_product',
                'choices' => $this->choices->products(),
                'placeholder' => 'label.block_product_placeholder',
                'required' => true,
                'constraints' => [new NotBlank()],
                'choice_translation_domain' => false,
            ])
            // The same five UiBundle's own "button" offers, this kind differing from it only in where its label and its url come from
            ->add('type', ChoiceType::class, [
                'label' => 'label.block_button_type',
                'required' => false,
                'choices' => [
                    'label.primary' => 'primary',
                    'label.secondary' => 'secondary',
                    'label.success' => 'success',
                    'label.danger' => 'danger',
                    'label.link' => 'link',
                ],
            ])
        ;
    }
}
