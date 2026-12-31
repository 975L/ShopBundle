<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ShopBundle\Tests\Template;

use PHPUnit\Framework\TestCase;
use Symfony\Bridge\Twig\Extension\TranslationExtension;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Adapter\TagAwareAdapter;
use Twig\Environment;
use Twig\Extra\Cache\CacheExtension;
use Twig\Extra\Cache\CacheRuntime;
use Twig\Loader\ArrayLoader;
use Twig\RuntimeLoader\FactoryRuntimeLoader;
use Twig\TwigFunction;

// The robots the index hands to the layout, its own head being rendered for real above a layout printing them alone
class ShopEmptyIndexRobotsTest extends TestCase
{
    private const string INDEX = 'templates/shop/index.html.twig';

    private int $reads = 0;

    // An empty shop is a soft 404, kept out of search engines until its first product
    public function testAnEmptyShopIsNotIndexed(): void
    {
        $this->assertSame('noindex, follow', $this->render($this->createTwig(0)));
    }

    public function testAShopSellingSomethingIsIndexed(): void
    {
        $this->assertSame('index, follow', $this->render($this->createTwig(10)));
    }

    // The count sits in a fragment, so a second visit gets the same robots and queries nothing
    public function testTheCountIsReadOnce(): void
    {
        $twig = $this->createTwig(0);

        $this->assertSame($this->render($twig), $this->render($twig));
        $this->assertSame(1, $this->reads);
    }

    private function render(Environment $twig): string
    {
        return trim($twig->render('index', ['app' => ['request' => ['locale' => 'fr']]]));
    }

    // The template is cut at its content, whose components need a kernel this test does not boot
    private function createTwig(int $products): Environment
    {
        $head = strstr((string) file_get_contents(\dirname(__DIR__, 2) . '/' . self::INDEX), '{% block content %}', true);
        $this->assertIsString($head);

        $twig = new Environment(new ArrayLoader([
            'index' => $head,
            '@c975LShop/layout.html.twig' => "{{ robots|default('index, follow') }}",
        ]), ['strict_variables' => true]);
        $twig->addExtension(new TranslationExtension());
        $twig->addExtension(new CacheExtension());

        $cache = new TagAwareAdapter(new ArrayAdapter());
        $twig->addRuntimeLoader(new FactoryRuntimeLoader([CacheRuntime::class => static fn (): CacheRuntime => new CacheRuntime($cache)]));

        foreach (['url_metadata_title', 'url_metadata_summary', 'config', 'is_granted', 'shop_listing_key', 'shop_listing_ttl', 'ui_rating_type_cache_tag'] as $name) {
            $twig->addFunction(new TwigFunction($name, static fn (mixed ...$arguments): string => ''));
        }
        $twig->addFunction(new TwigFunction('shop_products_count', function () use ($products): int {
            ++$this->reads;

            return $products;
        }));

        return $twig;
    }
}
