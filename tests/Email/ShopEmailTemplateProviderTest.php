<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ShopBundle\Tests\Email;

use c975L\ConfigBundle\Service\CatalogueLocales;
use c975L\ConfigBundle\Service\SiteLocales;
use c975L\ShopBundle\Email\ShopEmailTemplateProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\Loader\XliffFileLoader;
use Symfony\Component\Translation\Translator;

// Checks seeded emails against real catalogues, since a mistyped key would be seeded and mailed as is
class ShopEmailTemplateProviderTest extends TestCase
{
    private const array LOCALES = ['fr', 'en', 'es', 'it', 'no', 'pt', 'sv', 'nl', 'de', 'fi', 'da', 'pl', 'el', 'cs', 'hu', 'ro', 'sk', 'bg', 'hr', 'sl', 'et', 'lv', 'lt', 'is'];

    // The one email this bundle sends on its own account, written in every language it ships
    public function testTheAlertIsDeclaredInEveryLanguageTheBundleShips(): void
    {
        $templates = $this->provider()->getEmailTemplates();

        $this->assertSame([ShopEmailTemplateProvider::BACK_IN_STOCK], array_keys($templates));
        $this->assertSame(self::LOCALES, array_keys($templates[ShopEmailTemplateProvider::BACK_IN_STOCK]));
    }

    // A language the site does not offer is left out, and so is one the bundle has no catalogue for, Japanese here
    public function testTheAlertFollowsTheLanguagesOfTheSite(): void
    {
        $templates = $this->provider(['en', 'ja'], 'en')->getEmailTemplates();

        $this->assertSame(['en'], array_keys($templates[ShopEmailTemplateProvider::BACK_IN_STOCK]));
    }

    public function testNothingComposedIntoTheAlertIsAnUntranslatedKey(): void
    {
        foreach ($this->provider()->getEmailTemplates() as $name => $blocksByLocale) {
            foreach ($blocksByLocale as $locale => $blocks) {
                foreach ($blocks as [, $heading, , $content, $label]) {
                    foreach ([$heading, $content, $label] as $wording) {
                        $this->assertDoesNotMatchRegularExpression(
                            '/^(label|text)\./',
                            (string) $wording,
                            sprintf('"%s" (%s, %s) holds an untranslated key, which would be mailed as-is', $wording, $name, $locale)
                        );
                    }
                }
            }
        }
    }

    // Sentence placeholders must match those the service fills, else raw braces are mailed or a value is silently dropped
    public function testEveryPlaceholderIsOneTheServiceFillsIn(): void
    {
        $filled = ['item_title', 'product_url', 'unsubscribe_url'];
        $placed = [];

        foreach ($this->provider()->getEmailTemplates() as $blocksByLocale) {
            foreach ($blocksByLocale as $blocks) {
                foreach ($blocks as [, $heading, , $content, $label, $url]) {
                    preg_match_all('/\{\{\s*([a-z_]+)\s*}}/', $heading . $content . $label . $url, $matches);
                    $placed = [...$placed, ...$matches[1]];
                }
            }
        }

        $placed = array_values(array_unique($placed));
        sort($placed);
        sort($filled);

        $this->assertSame($filled, $placed);
    }

    // Written down as an url and nothing else, the reader was left to copy it into a browser by hand
    public function testTheWayOutIsALinkAndNotALineToCopy(): void
    {
        foreach ($this->provider()->getEmailTemplates()[ShopEmailTemplateProvider::BACK_IN_STOCK] as $blocks) {
            $this->assertSame('html', $blocks[3][0]);
            $this->assertStringContainsString('<a href="{{ unsubscribe_url }}">{{ unsubscribe_url }}</a>', (string) $blocks[3][3]);
        }
    }

    // Read from translations/, so a catalogue and a declaration cannot drift
    /** @param list<string> $siteLocales */
    private function provider(array $siteLocales = self::LOCALES, string $defaultLocale = 'fr'): ShopEmailTemplateProvider
    {
        $translator = new Translator('fr');
        $translator->addLoader('xlf', new XliffFileLoader());
        foreach (self::LOCALES as $locale) {
            $translator->addResource('xlf', __DIR__ . '/../../translations/shop.' . $locale . '.xlf', $locale, 'shop');
        }

        return new ShopEmailTemplateProvider($translator, new CatalogueLocales($translator, new SiteLocales($siteLocales, $defaultLocale)));
    }
}
