<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ShopBundle\Twig\Extension;

use c975L\ShopBundle\Controller\Management\ProductCategoryCrudController;
use c975L\ShopBundle\Controller\Management\ProductCrudController;
use c975L\ShopBundle\Entity\Product;
use c975L\ShopBundle\Entity\ProductCategory;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;
use Twig\Attribute\AsTwigFunction;

// Points the public "edit" button at the product, category or field shown, with the role checked in templates to cost no query
class ShopEditUrlExtension
{
    public function __construct(
        private readonly AdminUrlGeneratorInterface $adminUrlGenerator,
    ) {
    }

    // A field name opens its tab, scrolls to and focuses it (UiBundle's field-focus.js)
    #[AsTwigFunction('shop_product_edit_url')]
    public function getProductEditUrl(Product $product, ?string $focusField = null): ?string
    {
        return $this->editUrl(ProductCrudController::class, $product->getId(), $focusField);
    }

    // A category page holds nothing of its own but its description, its cards standing for the products they list (see components/Product/Product.html.twig)
    #[AsTwigFunction('shop_product_category_edit_url')]
    public function getProductCategoryEditUrl(ProductCategory $category, ?string $focusField = null): ?string
    {
        return $this->editUrl(ProductCategoryCrudController::class, $category->getId(), $focusField);
    }

    private function editUrl(string $crudControllerFqcn, ?int $entityId, ?string $focusField): ?string
    {
        // An entity with no id has no screen to point at - an in-memory one, a fixture preview
        if (null === $entityId) {
            return null;
        }

        $adminUrl = $this->adminUrlGenerator
            ->unsetAll()
            ->setController($crudControllerFqcn)
            ->setAction(Action::EDIT)
            ->setEntityId($entityId)
        ;

        if (null !== $focusField) {
            $adminUrl->set('focusField', $focusField);
        }

        // Null when the URL cannot be built: emptying EasyAdmin's route cache pool makes generateUrl() throw on public pages, so drop the button
        try {
            return $adminUrl->generateUrl();
        } catch (\Throwable) {
            return null;
        }
    }
}
