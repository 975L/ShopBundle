<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ShopBundle\Email;

use c975L\UiBundle\Contract\EmailTemplateProviderInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

// The one shop e-mail, back-in-stock, as an admin-editable template with "{{ }}" placeholders, wording in "shop"
class ShopEmailTemplateProvider implements EmailTemplateProviderInterface
{
    // The name the alert travels under, the one ProductItemStockAlertService asks EmailTemplateRenderer for
    public const string BACK_IN_STOCK = 'back_in_stock';

    // Languages with a shop catalogue, listed since translator fallback would seed Spanish rows with French text
    private const array LOCALES = ['fr', 'en', 'es'];

    public function __construct(
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function getEmailTemplates(): array
    {
        $templates = [];
        foreach (self::LOCALES as $locale) {
            foreach ($this->structure($locale) as $name => $blocks) {
                $templates[$name][$locale] = $blocks;
            }
        }

        return $templates;
    }

    /**
     * @return array<string, list<array{0: string, 1: ?string, 2: ?string, 3: ?string, 4: ?string, 5: ?string}>>
     */
    private function structure(string $locale): array
    {
        return [
            self::BACK_IN_STOCK => [
                $this->text('label.back_in_stock_intro', $locale, ['%item%' => '{{ item_title }}']),
                $this->text('label.back_in_stock_hurry', $locale),
                ['button', null, null, null, $this->trans('label.back_in_stock_buy', $locale), '{{ product_url }}'],
                $this->html('label.back_in_stock_unsubscribe', $locale, ['%url%' => '<a href="{{ unsubscribe_url }}">{{ unsubscribe_url }}</a>']),
            ],
        ];
    }

    /** @return array{0: string, 1: ?string, 2: ?string, 3: ?string, 4: ?string, 5: ?string} */
    private function text(string $key, string $locale, array $parameters = []): array
    {
        return ['text', null, null, $this->trans($key, $locale, $parameters), null, null];
    }

    // The anchor comes from the parameter so translators write no HTML, placeholder values being escaped at render time
    /** @return array{0: string, 1: ?string, 2: ?string, 3: ?string, 4: ?string, 5: ?string} */
    private function html(string $key, string $locale, array $parameters = []): array
    {
        return ['html', null, null, $this->trans($key, $locale, $parameters), null, null];
    }

    // Turns a catalogue parameter into the "{{ name }}" placeholder EmailTemplate blocks use, as admins see it in the editor
    private function trans(string $key, string $locale, array $parameters = []): string
    {
        return $this->translator->trans($key, $parameters, 'shop', $locale);
    }
}
