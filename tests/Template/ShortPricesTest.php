<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ShopBundle\Tests\Template;

use c975L\PaymentBundle\Twig\SubscriptionExtension;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\TwigFilter;
use Twig\TwigFunction;

// The prices a visitor reads before the basket: without their zeros, the basket alone keeping them to line its figures up
class ShortPricesTest extends TestCase
{
    private string $locale;

    // The French amounts the assertions are written in, whatever the machine's locale
    protected function setUp(): void
    {
        $this->locale = \Locale::getDefault();
        \Locale::setDefault('fr');
    }

    // The machine's locale given back to the other tests
    protected function tearDown(): void
    {
        \Locale::setDefault($this->locale);
    }

    // The button names the price it adds: zeros left out, cents kept, nothing to pay said in words
    #[DataProvider('prices')]
    public function testTheAddButtonNamesTheShortPrice(int $cents, string $expected): void
    {
        $this->assertStringContainsString('label.add — ' . $expected, $this->addButton($cents));
    }

    /** @return iterable<string, array{int, string}> */
    public static function prices(): iterable
    {
        yield 'whole amount' => [1200, '12 €'];
        yield 'cents that count' => [1250, '12,50 €'];
        yield 'free' => [0, 'label.free'];
    }

    // Every template of the shop writes its prices through the same filter
    public function testNoTemplateWritesAPriceWithItsZeros(): void
    {
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(\dirname(__DIR__, 2) . '/templates', \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            $this->assertStringNotContainsString('format_currency', (string) file_get_contents($file->getPathname()), $file->getPathname());
        }
    }

    // The button rendered for an item at this price, the UiBundle components left out
    private function addButton(int $cents): string
    {
        $source = (string) file_get_contents(\dirname(__DIR__, 2) . '/templates/components/ProductItem/AddButton.html.twig');
        $twig = new Environment(new ArrayLoader(['button' => (string) preg_replace('/<\/?twig:[^>]*>/', '', $source)]));
        $shortPrice = new \ReflectionClass(SubscriptionExtension::class)->newInstanceWithoutConstructor()->shortPrice(...);
        $twig->addFilter(new TwigFilter('payment_short_price', $shortPrice));
        $twig->addFilter(new TwigFilter('trans', static fn (string $id): string => $id));
        $twig->addFunction(new TwigFunction('shop_currency', static fn (): string => 'eur'));
        $twig->addFunction(new TwigFunction('shop_item_sold_out', static fn (): bool => false));
        $twig->addFunction(new TwigFunction('path', static fn (): string => '/'));

        return (string) preg_replace('/\s/u', ' ', $twig->render('button', ['productItem' => ['id' => 1, 'title' => 'item-1', 'price' => $cents, 'limitedQuantity' => null, 'orderedQuantity' => 0]]));
    }
}
