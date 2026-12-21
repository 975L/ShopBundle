<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ShopBundle\Tests\Controller;

use c975L\ConfigBundle\Service\LocalizedRouteNegotiator;
use c975L\ConfigBundle\Service\SiteLocales;
use c975L\ShopBundle\Controller\ProductCategoryController;
use c975L\ShopBundle\Entity\Product;
use c975L\ShopBundle\Entity\ProductCategory;
use c975L\ShopBundle\Service\ProductServiceInterface;
use c975L\ShopBundle\Service\ShopServiceInterface;
use c975L\ShopBundle\Service\ShopTranslatedLocales;
use c975L\ShopBundle\Service\ShopTranslator;
use c975L\ShopBundle\Twig\Extension\ShopListingExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Translation\LocaleSwitcher;
use Twig\Environment;

class ProductCategoryControllerTest extends TestCase
{
    // A category with nothing on sale is a soft 404 to a search engine, so it answers a real one
    public function testAnEmptyCategoryAnswers404(): void
    {
        $this->expectException(NotFoundHttpException::class);

        $this->createController([])->display($this->createCategory(), new Request());
    }

    // A category holding a product is rendered as before
    public function testACategoryHoldingAProductIsRendered(): void
    {
        $response = $this->createController([new Product()])->display($this->createCategory(), new Request());

        $this->assertSame('<category>', $response->getContent());
    }

    // The controller reads the same listing extension the template does, so its memo serves both
    private function createController(array $products): ProductCategoryController
    {
        $productService = $this->createStub(ProductServiceInterface::class);
        $productService->method('findByCategorySlug')->willReturn($products);

        $twig = $this->createStub(Environment::class);
        $twig->method('render')->willReturn('<category>');

        $container = new Container();
        $container->set('twig', $twig);

        $siteLocales = new SiteLocales(['fr'], 'fr');
        $router = $this->createStub(UrlGeneratorInterface::class);
        $translator = $this->createStub(ShopTranslator::class);

        $controller = new ProductCategoryController(
            new LocalizedRouteNegotiator($siteLocales, new LocaleSwitcher('fr', []), $router),
            new ShopTranslatedLocales($siteLocales),
            $translator,
            new ShopListingExtension($this->createStub(ShopServiceInterface::class), $productService, $translator, new RequestStack()),
        );
        $controller->setContainer($container);

        return $controller;
    }

    // A category as the route resolves it
    private function createCategory(): ProductCategory
    {
        return new ProductCategory()
            ->setName('Catalog')
            ->setSlug('catalog')
        ;
    }
}
