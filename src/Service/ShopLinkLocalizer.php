<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ShopBundle\Service;

use c975L\ConfigBundle\Service\LocalizedUrlGenerator;
use c975L\UiBundle\Contract\InternalLinkLocalizerInterface;

// Rewrites this shop's links into the current page's language for its three screens, so "/en/" visitors are not sent back to the writing language
class ShopLinkLocalizer implements InternalLinkLocalizerInterface
{
    // The three localised screens are listed, not matched on "/shop" prefix shared with the basket; "rest" is "[?#]" only so sub-paths are not matched
    private const array PATHS = [
        '#^/shop(?<rest>[?\#].*)?$#' => 'shop_index',
        '#^/shop/products/(?<slug>[a-zA-Z0-9\-]+)(?<rest>[?\#].*)?$#' => 'product_display',
        '#^/shop/category/(?<slug>[a-zA-Z0-9\-]+)(?<rest>[?\#].*)?$#' => 'category_display',
    ];

    public function __construct(private readonly LocalizedUrlGenerator $localizedUrlGenerator)
    {
    }

    public function localize(string $value): string
    {
        // A whole rich text: only what an href holds is a link, the same words elsewhere in the prose being prose
        if (str_contains($value, 'href="')) {
            return (string) preg_replace_callback(
                '#href="([^"]*)"#',
                fn (array $matches): string => sprintf('href="%s"', $this->localizePath($matches[1])),
                $value
            );
        }

        return $this->localizePath($value);
    }

    // The generator holds the whole rule - the language being read, the twin, the fallback - so a stored link, a menu item and a template's own "localized_path" all read a link the same way
    private function localizePath(string $path): string
    {
        foreach (self::PATHS as $pattern => $route) {
            if (1 !== preg_match($pattern, $path, $matches)) {
                continue;
            }

            // Named groups (slug or none) read off the match, so a new route parameter only needs a pattern change; "rest" excluded as anchor or query
            $parameters = [];
            foreach ($matches as $name => $value) {
                if (\is_string($name) && 'rest' !== $name) {
                    $parameters[$name] = $value;
                }
            }

            // Put back as it was read: an anchor names a place inside the page, and a query the way the visitor was already reading it
            return $this->localizedUrlGenerator->path($route, $parameters) . ($matches['rest'] ?? '');
        }

        return $path;
    }
}
