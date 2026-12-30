<?php

/*
 * (c) 2025: 975L <contact@975l.com>
 * (c) 2025: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ShopBundle\Controller;

use c975L\ConfigBundle\Service\LocalizedRouteNegotiator;
use c975L\ShopBundle\Entity\ProductCategory;
use c975L\ShopBundle\Service\ShopTranslatedLocales;
use c975L\ShopBundle\Service\ShopTranslator;
use c975L\ShopBundle\Twig\Extension\ShopListingExtension;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ProductCategoryController extends AbstractController
{
    public function __construct(
        private readonly LocalizedRouteNegotiator $negotiator,
        private readonly ShopTranslatedLocales $translatedLocales,
        private readonly ShopTranslator $shopTranslator,
        private readonly ShopListingExtension $shopListing,
    ) {
    }

    // DISPLAY - the same category, in another language, a route that matches and answers 404 for as long as a category is written in one language alone (see ShopTranslatedLocales::forCategory)
    #[Route(
        '/{_locale}/shop/category/{slug}',
        name: 'category_display_localized',
        requirements: [
            '_locale' => '%c975l_config.locales_pattern%',
            'slug' => '^([a-zA-Z0-9\-]*)',
        ],
        methods: ['GET']
    )]
    #[Route(
        '/shop/category/{slug}',
        name: 'category_display',
        requirements: ['slug' => '^([a-zA-Z0-9\-]*)'],
        methods: ['GET']
    )]
    public function display(
        #[MapEntity(expr: 'repository.findOneBySlug(slug)')]
        ProductCategory $category,
        Request $request,
    ): Response {
        // Empty category answers 404 until its first product to avoid soft 404, sharing the listing query memo
        if ([] === $this->shopListing->getCategoryProducts($category)) {
            throw $this->createNotFoundException();
        }

        $locales = $this->translatedLocales->forCategory($category);

        // Guard refusing undeclared localised urls, currently refusing none (ShopTranslatedLocales)
        if (!$this->negotiator->isTranslated($request, $locales)) {
            throw $this->createNotFoundException();
        }

        $askedLanguage = $this->negotiator->redirectToAskedLanguage($request, $locales, 'category_display', ['slug' => $category->getSlug()]);
        if (null !== $askedLanguage) {
            return $this->negotiator->vary($request, $askedLanguage);
        }

        // Category translated (ShopTranslator::apply), cards read and translated by the template in their cached fragment
        $this->shopTranslator->apply([$category]);

        return $this->negotiator->vary($request, $this->render(
            '@c975LShop/category/display.html.twig',
            [
                'category' => $category,
            ]
        ));
    }
}
