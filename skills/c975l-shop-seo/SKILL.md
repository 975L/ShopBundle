---
name: c975l-shop-seo
description: "Use this skill when working on how the shop is read from outside in a Symfony application built on the c975L ecosystem — the schema.org Product graph and its offers, the shop's sitemap and llms.txt section, the Google Merchant Center feed, the health report of the catalog, and the recommendations built from co-purchase affinities. Covers why this is the ecosystem's only offers node and why the affinities are recomputed rather than read live. Triggers on: age, audience, PeopleAudience, suggestedMinAge, suggestedMaxAge, label.age_invalid, label.age_range_reversed, validateAgeRange, ProductSnippetBuilder, product_json_ld, products_json_ld, shop_products_json_ld, buildItemList, ItemList, JsonLdBuilder, numberOfItems, ProductJsonLdExtension, offers, InStock, OutOfStock, SoldOut, PreOrder, itemCondition, shippingDetails, shippingDestination, shippingRate, ShippingRateResolverInterface, OfferSnippetBuilder, shop-shipping-country, weight, merchantReturnLink, hasMerchantReturnPolicy, MerchantReturnPolicy, merchantReturnDays, MerchantReturnNotPermitted, shop-return-days, ShopSitemapProvider, sitemap-shop.xml, findAllListed, noindex, soft 404, llms.txt, SeoFilesWriter, ShopStatusProvider, productsWithoutImage, mediasWithoutAlt, ProductStructuredDataHealthCheckProvider, ProductJsonLdClient, product-json-ld, USER_AGENT, c975LHealthCheck, isProbe, site-rate-limit, ProductAffinity, ProductRecommendationService, BasketRecommendationProviderInterface, getTemplate, c975l:shop:affinity:calculate, ogImage, fallbackAlt, summarySocialNetwork, url_metadata_title, url_metadata_summary, text.meta_shop, text.meta_category, UrlMetadataProvider, Url descriptions, ShopPublicUrlResolver, resolveAlternates, resolveLocalizedUrl, alternates, hreflang, ShopTranslatedLocales, localized urls, ShopAiSearchCardProvider, AiSearchCardProviderInterface, findAvailableBySlugs, ai_search, site search, ProductSocialContentSource, SocialContentSourceInterface, BrowsableSocialContentSourceInterface, findContents, getContentScope, SocialContentStatusProviderInterface, SocialStatusCrudTrait, socialStatusRowShown, SOURCE_TYPE, product-social, label.product_social, SocialBundle, ProductMerchantFeed, shop_merchant_feed, merchant-feed.xml, Merchant Center, Google Shopping, ProductImageUrlResolver, forProduct, allForProduct, getHighresWidth, -highres.webp, g:image_link, g:additional_image_link, g:min_handling_time, g:max_transit_time, Product::$language, merchant_feed_urls, data-shop-merchant-feed, shop-test-mode, X-Robots-Tag."
---

# c975L ShopBundle — structured data, sitemap, health, recommendations

> A shop is read by machines as much as by visitors: a search engine wants a price, a model wants a description, and the shop's owner wants to be told which sheets neither of them can use.

**Package:** `c975l/shop-bundle` · **Bundle:** `c975L\ShopBundle\` · **Twig namespace:** `@c975LShop` · **Translation domain:** `shop`

**Key source paths:**
`src/Service/ProductSnippetBuilder.php`, `src/Service/ProductMerchantFeed.php`, `src/Service/ProductImageUrlResolver.php`, `src/Controller/ProductMerchantFeedController.php`, `src/Twig/ProductJsonLdExtension.php`, `src/Service/ShopBreadcrumbBuilder.php`, `src/Service/ShopPublicUrlResolver.php`, `src/Management/ShopSitemapProvider.php`, `src/Management/ShopStatusProvider.php`, `src/Management/ProductStructuredDataHealthCheckProvider.php`, `src/Service/ProductJsonLdClient.php`, `src/Management/UrlMetadataProvider.php`, `src/Service/ProductRecommendationService.php`, `src/Service/ProductSocialContentSource.php`, `src/Entity/ProductAffinity.php`, `src/Command/CalculateProductAffinityCommand.php`, `templates/product/display.html.twig`, `templates/category/display.html.twig`, `templates/shop/index.html.twig`

**Related skills:** `c975l-shop-catalog`, `c975l-shop-blocks`, `c975l-shop-checkout` in this same bundle, and `c975l-management`, `c975l-operations` in ConfigBundle beside it.

## The Product graph

A product sheet publishes a schema.org `Product` as JSON-LD, with **one `offers` node per purchasable
item** carrying its own title, description, sku, gtin, price, list price, currency,
availability, condition, shipping details and return link. The product node itself carries a `brand`
and an `audience`.
Purchasable means **not set aside**: both the builder and the extension read `Product::getVisibleItems()`,
an item hidden publishing no offer for something the sheet no longer sells.

```twig
{% set jsonLd %}{{ product_json_ld(product, ogImage|default(null), url('product_display', {'slug': product.slug})) }}{% endset %}
{% if jsonLd is not empty %}
    <script type="application/ld+json">{{ jsonLd }}</script>
{% endif %}
```

A Twig function and not a template, so an app overriding `product/display.html.twig` keeps its
structured data by calling the same function.

**This is the one place in the c975L ecosystem that emits an `offers` node.** BookBundle's own `Book`
graph deliberately leaves it out, so a book sold through this shop never publishes its price twice.
**Do not add an `offers` node anywhere else.**

Availability follows the very rules the add button is disabled on: `limitedQuantity: 0` is
`OutOfStock`, orders reaching the limit are `SoldOut`, a future `availableAt` is `PreOrder`, everything
else `InStock` - `PreOrder` read on the preview alone, the public sheet of a product dated ahead being
`product/upcoming.html.twig`, its title and its day, `noindex` and without any graph. **Those rules live in one place per concern** — the graph here, the badge in
`ProductStateService` (see `c975l-shop-catalog`) — and a change to one is a change to both.

Both delivery nodes are built by PaymentBundle's `OfferSnippetBuilder`, shared with GalleryBundle's prints,
this bundle only deciding what an item is (a service, a download, its weight).

`shippingDetails` is priced by PaymentBundle's `ShippingRateResolverInterface` on **that item's own
weight**, for the one country `shop-shipping-country` names, which the node states as its
`shippingDestination`. A downloaded file publishes a **zero rate**, as do an article priced at or above
`shop-shipping-free` (the item's own price, as the basket charges it) and a tier priced at zero —
that is free shipping, and Google reads it from the rate. Four cases publish **nothing at all** rather
than a guess: a rendered service, an item nobody weighed, a shop naming no country, and a grid
answering nothing for that parcel. What tells a posted item from the rest is `ProductBasketItemProvider`'s
rule, so a graph and a delivery note never disagree. **Do not publish a tier of the grid as if it
covered every parcel.**

`hasMerchantReturnPolicy` states PaymentBundle's `shop-return-days` for the `shop-shipping-country`
as its `applicableCountry`: `MerchantReturnFiniteReturnWindow` with `merchantReturnDays`, or
`MerchantReturnNotPermitted` on any downloaded file, plus a `merchantReturnLink` to
`url-terms-of-sales` when set. **Without a window or a country, no node at all** — the link alone is
an incomplete policy, which is what Google flags. An unfilled `int` setting is read as `0`, so a
window is published only above zero: **a shop that never answered the question claims nothing**,
least of all that it takes no returns.

`sku` is the shop's own reference, and **falls back on the item's slug** when the column is left empty,
which is what every offer carried before the column existed. `gtin` is the barcode number — an EAN-13
on a shelf product, an ISBN-13 on a book — and is what lets a comparison engine recognize the same
product sold elsewhere; a product made in-house carries none, and claiming one it does not have is
worse than publishing nothing. `brand` sits on `Product`, not on the item, and Google Merchant Center
declines a branded offer naming none: left empty, it falls back on `shop-name` through
`OfferSnippetBuilder::brand()`.

`Product::$age` publishes the `audience` node, a `PeopleAudience` carrying `suggestedMinAge` and, when
the range names one, `suggestedMaxAge`. The column takes the range as an editor types it (`3-8`, or
`15-` from fifteen up) and the entity refuses anything else (`label.age_invalid`, in the `validators`
domain), the builder reading the two figures off that one string. A range written backwards is refused
at the form by `Product::validateAgeRange()` (`label.age_range_reversed`) and publishes no node at all
if it ever reaches the builder. It is **not** `typicalAgeRange`, which belongs to a `CreativeWork` — see BookBundle.

An item on offer also publishes a `priceSpecification` of type `ListPrice`, which is what Google shows
as a crossed-out price. Its guard is `ProductStateService::getItemPriceBefore()` — the very one the
struck-through price on the card is printed on — so the graph and the sheet can never advertise
different offers.

`itemCondition` is stated item by item, because the same product can be sold new and second-hand at
once. **Leaving it unstated publishes nothing**: a graph claiming "new" over a used item is worse than
a graph saying nothing. The same restraint applies throughout — an empty field is dropped, never
published blank, and no destination country or return window is published because nothing in the
ecosystem holds them.

## The listing's ItemList

The shop's index and a category page each publish an `ItemList` of the cards they print, through
`shop_products_json_ld()`:

```twig
{% set productsJsonLd = shop_products_json_ld(products, (products.getCurrentPageNumber - 1) * perPage) %}
```

It lists **the products the page shows**, in the order it shows them, which is the already-filtered set:
a hidden or a trashed product is not on the page and so is not in the list. Each element carries a name
and an url only — the summary form, the full graph living on the sheet the url points at.

`$offset` is what the pages before this one already listed, handed over by the template from the
paginator rather than guessed at here, so the second page numbers its cards from where the first
stopped. A category page passes none, being a single page. `numberOfItems` counts **the elements this
page carries**, never the whole catalogue: a count claiming more than the list below it is what a
validator refuses. A card with no name or no url is dropped rather than numbered, a list whose
positions skip one being malformed, and a page printing no card publishes nothing at all.

The list, the breadcrumb, the encoding and the plain-text description are **UiBundle's `JsonLdBuilder`**:
`ProductSnippetBuilder` delegates to it rather than carrying a copy of its own.

## The breadcrumb

Its three levels are read in the language the page around them is being read in
(`ShopPublicUrlResolver::resolveLocalizedUrl()`): the trail a visitor on `/en/shop/products/x` clicks
stays in English, and the `BreadcrumbList` describes the page really open. The host comes from
`site-url`, falling back on the router's own absolute url while it is unconfigured.

A product sheet and a category page each publish a `BreadcrumbList` in a **second `<script>` tag**,
beside the product graph rather than merged into it:

```twig
{% set breadcrumbJsonLd = shop_breadcrumb_json_ld(product) %}
```

`ShopBreadcrumbBuilder` resolves the trail — shop, first category, page — and `shop_breadcrumb()`
hands the same levels to the `Shop:Breadcrumb` component printed above the page. **Both read the one
builder**, so the markup never claims a trail the visitor is not shown. The trail starts at the shop
and not at the site's home page: that route belongs to whichever bundle draws the site, and this one
runs without any of them. A trail of fewer than two levels publishes nothing.

The sheet also sets `ogImage`, `ogImageAlt` and `summarySocialNetwork` for the layout. The template
setting the share image is the only one that knows what it shows, so it says it there rather than
leaving the layout to read a media column this bundle's medias do not have.

The sheet's gallery and the `shop_product_slider` block pass the product's title as UiBundle's slider
`fallbackAlt`, so a media without an alternative text of its own is never published with an empty
`alt`. **A media's own alt, typed in the back office, always wins.**

The shop's index passes its own labels through `url_metadata_title()` and `url_metadata_summary()`,
so the row an editor wrote for `/shop` in ConfigBundle's *Url descriptions* wins and the shipped
`label.shop` / `text.meta_shop` (a sentence naming the site) are its fallback. **Setting `title` and `summarySocialNetwork`
outright would make that row unreachable** — the layouts only read one for what the template left
unsaid.

A category's page uses its own description as `summarySocialNetwork`, and `text.meta_category` (naming
the category and the site) when it has none, so no listing page publishes an empty meta description.
A category holding no available product answers 404 (`ProductCategoryController::display()`, through `ShopListingExtension::getCategoryProducts()`, whose memo the template then reuses), and comes back with its first one: a `noindex` page with nothing on it was still filed as a soft 404.

## Sitemap and llms.txt

`ShopSitemapProvider` declares the shop, its products and its listed categories (`findAllListed()`, an empty one left out) as `sitemap-shop.xml`, written
by ConfigBundle's `SitemapWriter`. Product and category urls also carry a `title` and a `description`,
which the sitemap ignores and which `SeoFilesWriter` turns into the **Shop** section of the site's
`llms.txt`.

The shop's own url deliberately carries neither: a heading pointing at the catalog's front door says
nothing a model can use, and an url with no title is simply left out.

**The same titled urls feed UiBundle's site search**, and `ShopAiSearchCardProvider` draws a product an
answer read as the shop's card (`templates/ai_search/card.html.twig`, with the basket button when there is
a single item), matched through the router and read by `findAvailableBySlugs()` — never a product the
shop no longer sells.

**Nothing is declared before `site-url` is configured** — a sitemap only accepts absolute urls, so the
provider returns an empty array rather than relative ones. Every url is built through
`ShopPublicUrlResolver` rather than by hand, so the sitemap cannot drift from the routes themselves.

**Each screen is declared once per language it answers in**, every entry carrying the whole
`alternates` group (`ShopPublicUrlResolver::resolveAlternates()`, gated by `ShopTranslatedLocales`): a
language's url is only ever crawled if the sitemap names it, and the group alone leaves the other
languages undeclared. The writing language comes first, so a shop declaring one language keeps the
sitemap it has always had, byte for byte — `alternates` is then empty. A route without a localised
twin yields no group rather than an exception, so one missing pair cannot fail the whole write.

Descriptions are passed as they are; the writer strips the markup, flattens and truncates. **Do not
pre-truncate them here.**

**A shop in test mode declares nothing**: `getUrls()` returns an empty array while `shop-test-mode` is on, `layout.html.twig` setting `noindex, follow` on every page — a sitemap naming noindex urls is a Search Console error.

**A shop with no product on sale declares nothing either**: `getUrls()` returns an empty array when `ProductService::findAll()` is empty, and `shop/index.html.twig` sets `noindex, follow` from `shop_products_count()`, which ignores the filters of the listing — a filter keeping nothing never takes a shop out of search engines.

## The Merchant Center feed

`/shop/merchant-feed.xml` (`shop_merchant_feed`, `ProductMerchantFeedController`) is rendered on request by `ProductMerchantFeed::build()`, from the very graph `ProductSnippetBuilder` publishes on the sheet, each offer paired with its item by the `sku` the graph gives it (the item's slug when empty). One feed per language a product is written in: `Product::$language`, null for the site's writing language, the bare url serving that one and `?language=xx` (two or three lowercase letters) the others. Every item goes out with its product's first picture as `g:image_link` and its next ten as `g:additional_image_link` (repeated elements), from `ProductImageUrlResolver::allForProduct()`, and its `g:shipping` holds `g:min_handling_time`, `g:max_handling_time`, `g:min_transit_time` and `g:max_transit_time` whenever the graph's shipping node has a `deliveryTime` (PaymentBundle's `shop-handling-days` and `shop-transit-days`, both set). About the first picture: Google refuses anything under 500 x 500 pixels from 31 January 2027, and an item's own picture is stored 300 pixels wide for the row that shows it, so the graph's offers carry no image either. A product picture is stored 600 pixels wide at most, its height following; `ProductMedia` being a `VichMultiSizeImageInterface`, a `-highres.webp` up to 2000 pixels wide (`getHighresWidth()`, no thumbnail) is kept beside it, and `ProductImageUrlResolver` sends it whenever `ImageDimensionsReader` finds it on disk wider than the stored file. A picture uploaded before that has no sibling and goes out at 600 pixels, so a landscape one wider than 6:5 stays under 500 high: the first picture has to be square or upright, or uploaded again. A free item, one priced in no currency and a downloaded file that is not audio are left out.

`build()` returns null — a 404 — while `site-url` is unset and while `shop-test-mode` is on. The response is public, cached an hour, and carries `X-Robots-Tag: noindex`. `ProductMerchantFeed::urls()` lists the urls per language, shown on the ShopSettings edit screen inside `[data-shop-merchant-feed]`, which the `shop-merchant-feed` guided project highlights.

## The health report

`ShopStatusProvider` reports under the `shop` key: `productsWithoutImage`,
`productsWithThinDescription`, `mediasWithoutAlt`, `categoriesWithoutDescription`.

The four are the catalog gaps that keep a sheet from ranking or from being read by a screen reader.
**The order backlog is not here:** `ordersToShip`, `stalledPayments` and the payment test mode are read
off `Basket` and off the payment config, so `PaymentStatusProvider` carries them under the `payment` key
— a site running Payment without Shop reported none of them while they lived here.

`ProductStructuredDataHealthCheckProvider` (kind `product-json-ld`) is the other half: it fetches every
product sheet through `ProductJsonLdClient` and reports the ones serving no structured data, one that
does not parse, or one that parses without describing a `Product`. **The check belongs to whoever emits
the markup** — the builder being right proves nothing about a site whose own template stopped calling
`product_json_ld()`.

**The probe announces itself as the ecosystem's shared health-check agent** — `ProductJsonLdClient::USER_AGENT`,
the same string every c975L probe sends, which is what `HealthCheck::isProbe()` recognises and what exempts a
run from the front rate limiter. A site behind `site-rate-limit` would otherwise answer a full catalogue sweep
with 429s, and every row would read as a failed call.

## Posted on social networks

`Service\ProductSocialContentSource` (`SOURCE_TYPE` `product`, recalled after 90 days) implements UiBundle's
`BrowsableSocialContentSourceInterface`, which SocialBundle's scheduled publication reads where the site installs it.
It reads what the shop lists, in the shop's own order (`findAvailableProductsExcluding()`), skips a product
with no public url (`ShopPublicUrlResolver::resolve()` null) and answers `null` from `getContent()` for a
product hidden, trashed or not yet available since its post was prepared; each content carries
`Product::$language` as its `locale`. `findContents()` offers a draft
the free products, latest first (`findAvailableLatestExcluding()`), up to the limit; `getContentScope()` is
always `null`, the shop having no groups.

What went out where is SocialBundle's to record, never stored here: `ProductCrudController` only reads it
through UiBundle's `SocialStatusCrudTrait`, asking `SocialContentStatusProviderInterface` about the page's rows, hidden and
scheduled products left out (`socialStatusRowShown()`), as a "Réservé"/"Publié" badge dated in the site's time zone
(`label.product_social_*`) - not on the trash nor the templates, and not at all without SocialBundle. Its `th.product-social`
head is what the `shop-product` guided project ends on, a step only added with SocialBundle.

## Recommendations

`ProductAffinity` stores a co-purchase count and a score per product pair, recomputed by
`c975l:shop:affinity:calculate` — monthly, since it is a full pass over the orders.
`ProductRecommendationService` scores candidates on three criteria: same category (45 points), similar
price (20), historical co-purchases (35).

**A product's hand-picked `relatedProducts` come first and replace the calculation entirely** — the
affinities read a sales history, which is exactly what a catalogue just filled in does not have. Only
published, non-trashed picks are kept. Falling back on the calculation happens only when nobody picked
anything.

It serves both the sheet's "you might also like" (`getSimilarProducts()`) and PaymentBundle's basket
recommendations (`BasketRecommendationProviderInterface`). Only `product` items are read from a basket —
never a crowdfunding counterpart or a lottery ticket.

`getTemplate()` names `@c975LShop/components/Product/Recommendations.html.twig`, which the basket page
includes with the entries as a `recommendations` variable. **The markup belongs here, not to
PaymentBundle** — the entries are `Product` entities, which it knows nothing of.

**The affinities are a stored score, not a live query.** A block reading them shows what the last run
computed, and that command invalidates the block cache itself: its bulk `DELETE` fires no Doctrine
event.

## Do not

- **Do not emit an `offers` node from another bundle.**
- **Do not publish an empty or guessed field** — drop it instead.
- **Do not claim a condition** the back office left unstated.
- **Do not duplicate the availability rules** — they belong to the snippet builder and to
  `ProductStateService`, and must agree.
- **Do not render structured data from a template** — call `product_json_ld()` and `shop_breadcrumb_json_ld()`.
- **Do not publish a `gtin` a product does not have**, and do not invent a `sku` — the slug already stands in.
- **Do not copy `JsonLdBuilder`'s list, breadcrumb or encoding here** — delegate to UiBundle's.
- **Do not write a breadcrumb by hand** — the printed trail and its markup both come from `ShopBreadcrumbBuilder`.
- **Do not list an empty category** — read `ProductCategoryService::findAllListed()`, not `findAll()`, on a public screen.
- **Do not build sitemap urls before `site-url` is set**, and do not truncate a description there.
- **Do not compute affinities live** on a page render.
- **Do not read the feed's fields off the entities** — build them from the graph, and keep the feed off while the shop is in test mode.
- **Do not read non-`product` basket items** when scoring recommendations.
