# ShopBundle

[![GitHub](https://img.shields.io/github/license/975L/ShopBundle)](https://github.com/975L/ShopBundle/blob/main/LICENSE)
[![Packagist Version](https://img.shields.io/packagist/v/c975l/shop-bundle)](https://packagist.org/packages/c975l/shop-bundle)
[![PHP Version](https://img.shields.io/packagist/php-v/c975l/shop-bundle)](https://packagist.org/packages/c975l/shop-bundle)
[![Codacy Grade](https://app.codacy.com/project/badge/Grade/12a75ecfc03748c5a72a631010794932)](https://app.codacy.com/gh/975L/ShopBundle/dashboard)
[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/975L/ShopBundle/badge)](https://scorecard.dev/viewer/?uri=github.com/975L/ShopBundle)

<p align="center"><img src=".github/images/ShopBundle.svg" alt="ShopBundle"></p>

**A product catalog and shop pages for your site, managed from the back office, with checkout handled by PaymentBundle.**

**[Bundle page](https://bundles.975l.com/en/pages/shop-bundle) · [Tutorials](https://bundles.975l.com/en/tutoriels/shop-bundle) · [Block kinds](https://bundles.975l.com/en/pages/blocks/Shop) · [Live demo](https://bundles.975l.com/demo/) · [Demo back-office](https://bundles.975l.com/demo/login)**

[![Watch the ShopBundle film](.github/images/showcase.jpg)](https://youtu.be/MINzStfv6RU)

▶ [Watch the film](https://youtu.be/MINzStfv6RU) · [ShopBundle's page](https://bundles.975l.com/en/pages/shop-bundle)

> **TL;DR** — ShopBundle gives a c975L site a product catalog managed from the back office, with shop pages built from blocks. It rests on CoreBundle, and the basket and payment go through PaymentBundle. Install it with Composer, run the migrations and load the configuration values.

## What you get

- A product catalog with categories, pictures and downloadable files, managed from the back office
- Shop pages composed from blocks in the back office, with no template to write
- Listing sorted by novelty or price and filtered by price, format and availability, mobile first
- Wish list, customer ratings, back-in-stock alerts and problem reports, each behind one setting
- Gift cards sold as an ordinary item
- Structured data, sitemap and a Google Merchant Center feed built from the product sheets
- A catalog translated product by product, and products exported or imported as a zip
- A test mode warning every visitor that nothing is really sold

## Quick start

```bash
composer require c975l/shop-bundle
```

Then follow the full [installation](#installation) section below.

## For AI agents

- Skills, read straight from `vendor/c975l/shop-bundle/skills/` by a coding agent:
  - [`c975l-shop-catalog`](skills/c975l-shop-catalog/SKILL.md) — products, categories, items and the public pages
  - [`c975l-shop-blocks`](skills/c975l-shop-blocks/SKILL.md) — the block kinds and composing the shop pages
  - [`c975l-shop-checkout`](skills/c975l-shop-checkout/SKILL.md) — the link to PaymentBundle, stock, downloads and test mode
  - [`c975l-shop-seo`](skills/c975l-shop-seo/SKILL.md) — structured data, sitemap, llms.txt and recommendations
- MCP: an AI agent works with the catalog through the site's MCP endpoint (CoreBundle's `/api/mcp`), with the rights of its token's account: `shop_list`, `shop_get`, `shop_create`, `shop_edit` for products, `shop_category_list`, `shop_category_get`, `shop_category_create`, `shop_category_edit` for categories (see [MCP tools](#mcp-tools)).

## Reference

> **For developers** — A product catalog (categories, media, downloadable items, affinity recommendations) managed from EasyAdmin. Checkout isn't here: products are plugged into PaymentBundle's Basket engine through `BasketItemProviderInterface`, and crowdfunding/lottery moved to CrowdfundingBundle in v2.0.

### Contents

- **Setup** — [requirements](#requirements) · [installation](#installation) · [upgrading from v1](#upgrading)
- **Using it** — [usage](#usage) · [shop listing and product sheet](#shop-listing-and-product-sheet) · [breadcrumb](#breadcrumb) · [terms of sales](#terms-of-sales) · [block kinds](#block-kinds) · [composing the shop](#composing-the-shop) · [related products](#related-products) · [languages](#languages) · [commands](#commands) · [export / import products](#export--import-products) · [sitemap, llms.txt and health check](#sitemap-llmstxt-and-health-check) · [structured data](#structured-data) · [Google Merchant Center feed](#google-merchant-center-feed) · [wish list](#wish-list) · [back-in-stock alerts](#back-in-stock-alerts) · [customer ratings](#customer-ratings) · [gift cards](#gift-cards) · [test mode](#test-mode) · [the demo catalog](#the-demo-catalog) · [what the site's dashboard gets](#what-the-sites-dashboard-gets) · [guided projects](#guided-projects) · [MCP tools](#mcp-tools) · [AI agent skills](#ai-agent-skills)

## Why ShopBundle

Add ShopBundle on top of the [c975L core](https://github.com/975L/CoreBundle) - ConfigBundle and UiBundle in a single package - and get a product catalog with EasyAdmin management — categories, media, downloadable items, affinity recommendations. Checkout goes through [c975L/PaymentBundle](https://github.com/975L/PaymentBundle)'s Basket engine; crowdfunding/lottery live in [c975L/CrowdfundingBundle](https://github.com/975L/CrowdfundingBundle): both rest on the same foundation, alongside ShopBundle, never on top of it.

> [!WARNING]
> Since **v2.0**, Crowdfunding/Lottery and Payment/Basket/Stripe checkout are no longer part of
> ShopBundle — they moved to standalone [c975L/CrowdfundingBundle](https://github.com/975L/CrowdfundingBundle)
> and [c975L/PaymentBundle](https://github.com/975L/PaymentBundle). Same table names, no data migration
> needed. See [UPGRADE.md](UPGRADE.md) before upgrading.

> [!TIP]
> If this project **helps you save development time**:
>
> - [**star** it on GitHub](https://github.com/975L/ShopBundle) — helps others find it
> - [**open an issue**](https://github.com/975L/ShopBundle/issues/new) to share how you use it — genuinely useful feedback
>
> And if you'd like to support the work directly, the **Sponsor** button at the top of the GitHub page is there for that. Thank you!

---

## Features

- Customer ratings on the product sheet, behind one setting - UiBundle's widget, one vote per visitor without a login (see [customer ratings](#customer-ratings))
- Wish list on the sheet and on every card, behind one setting - UiBundle's own list on `/favorites`, following a signed-in customer from one device to the next (see [wish list](#wish-list))
- Back-in-stock alerts on a sold-out item, taken by email and sent hourly in batches, each carrying its own
  unsubscribe link (see [back-in-stock alerts](#back-in-stock-alerts))
- The member's stock alerts and download links in their data export (ConfigBundle's `/account/export`, through `AccountDataProviderInterface`), the alerts of their address deleted with the account
- Product catalog with categories, media, and downloadable items
- Shop index, category pages and product sheets composed in the back-office with UiBundle's blocks, no template of your own
- Nine block kinds of its own, putting the catalog on any page of the site, each drawn as a silhouette in the back-office picker
- `Product` structured data (JSON-LD), the only `offers` node of the c975L ecosystem
- The site's age warning stated on a product declaring an age — one sentence written once in the back office (CoreBundle's `site-age-warning`), printed on every such sheet
- A product for adults paid for and downloaded once CoreBundle's age verification found the visitor of age — the sheet says so, the checkout asks, the download link waits, and the site never learns who they are
- Shop index describable from the back office — title and shared sentence written in *Descriptions d'urls*, over the bundle's own labels
- `ItemList` structured data on the shop's index and its category pages
- Plugs products into PaymentBundle's Basket/checkout engine via `BasketItemProviderInterface`, and tells it where the catalogue is (`CatalogueBasketItemProviderInterface`), whether it posts parcels (`ShippingBasketItemProviderInterface`) and which template draws the recommended products (`BasketRecommendationProviderInterface`)
- What a paid order handed over taken back on a full refund (`RefundableBasketItemProviderInterface`): the stock it counted given back, its download links ended, a refunded order's link serving nothing
- A product dated ahead held to its date at the basket and the checkout, not only on its sheet
- A product dated ahead shows on its sheet its title and its day only, neither its texts nor its pictures, out of search engines until then; its editors read the whole sheet through the preview
- One currency shown, published and charged: PaymentBundle's `shop-currency`, read by the cards, the sheet, the filters, the structured data and the feed alike (`shop_currency()` in a template)
- Shipping weight per item, in grams, weighing a basket for PaymentBundle's delivery grid and pricing the rate the structured data publishes
- Product cards stating their own price, formats and availability, read from the items rather than stored; prices are written without their zeros ("12 €", yet "12,50 €"), through PaymentBundle's `payment_short_price`
- Struck-through price and discount badge, on the card as on the sheet, guarded against a figure that no longer holds
- Listing ordered by novelty or price and narrowed by price, format and availability, growing on scroll, mobile first from the phone up
- Breadcrumb above every sheet and category page, published as `BreadcrumbList` structured data
- Product affinity calculation and recommendations, overridden by the products an editor picks by hand
- Catalog translated row by row, behind the site's own language declaration — the three public screens answering under `/{_locale}/`, the back-office offering each sheet in the chosen language (see [languages](#languages))
- Sitemap declaring each screen once per language, every entry carrying its whole `alternates` group
- Sitemap, `llms.txt` section and health check, all from one provider
- Catalogue and deliveries checked on their own weekly, `shop-integrity`: a file paid for and never handed over, a file on sale that left the server, an article sold past its stock
- Shop pages selectable as SiteBundle menu targets
- Products and categories exported/imported as a zip (pictures, items with their paid files, sheet blocks and categories bundled in), plugging into ConfigBundle's **Export sync (everything)** dashboard shortcut and **Import content** screen
- Media directories declared for backup, order backlog and catalog gaps reported to the status report
- Alternative text on every product picture, description of its own on every category
- EasyAdmin CRUD for products, written hidden, ordered by dragging the index rows, duplicated with everything they hold, kept as templates new products are drawn from, kept in a recycle bin once deleted, and exported as SQL/CSV/JSON from their index
- Gift cards sold as an ordinary item, one card issued per unit once the order is paid, its visual built in the
  back-office and copied onto the card (see [gift cards](#gift-cards))
- A shop with nothing on sale kept out of search engines, `noindex, follow` and no sitemap, until its first product
- Test mode switched from the dashboard, warning every visitor that nothing is really sold and keeping the shop out of search engines
- Google Merchant Center feed, one per language the products are written in, built from the sheets' own structured data (see [Google Merchant Center feed](#google-merchant-center-feed))
- Made-up catalog shipped as data, rendering the block showcase and seeding a demo site's shop (see [the demo catalog](#the-demo-catalog))
- Eleven replayable guided projects contributed to the dashboard, via ConfigBundle's `GuidedProjectProviderInterface`, walking a category, the shop's own page, a product, its templates, its translation, the downloadable, the gift card, the test mode, the export, the Merchant Center feed and the recycle bin (see [guided projects](#guided-projects))
- Four skills written for the coding agents of the sites installing this bundle, shipped in the package and read straight from `vendor/`

---

## Requirements

- PHP >= 8.4
- [c975L/CoreBundle](https://github.com/975L/CoreBundle) — ConfigBundle and UiBundle in a single package; UiBundle
  provides `Entity\Trait\VichMediaTrait`, used by this bundle's own `Media` (Doctrine `SINGLE_TABLE` base for
  Product/ProductItem uploads) — fully independent from CrowdfundingBundle's own separate media hierarchy, no
  dependency between the two
- [c975L/PaymentBundle](https://github.com/975L/PaymentBundle) — Basket/checkout engine
- Doctrine ORM
- EasyAdmin
- Imagine
- symfony/ux-live-component
- VichUploader Bundle

---

## Installation

### Download

```bash
composer require c975l/shop-bundle
```

### Run migrations

```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

### Create required directories

```bash
mkdir -p public/medias private/downloads
```

Add `public/medias/` and `private/` to your `.gitignore`. Bought files are copied per purchase into
`private/downloads/`, which the web server must **not** serve - the download route hands them over itself.

A buyer reaches those files twice: by the link emailed once the order is paid, valid for seven days, and from
PaymentBundle's customer area, where `ProductBasketDownloadProvider` hands out those very links for as long as
they live - the page and the email promise the same thing, and the nightly purge takes the copies away together.

### Load configuration values

This bundle declares three configuration keys of its own — `shop-favorites` (see [wish list](#wish-list)),
`shop-rating` (see [customer ratings](#customer-ratings)) and `shop-test-mode` (see [test mode](#test-mode)). It
also reads `site-url`, `site-role-admin` and `site-role-editor`, all three declared by ConfigBundle, and the
shop's e-mail and terms-of-sales keys are declared by
[c975L/PaymentBundle](https://github.com/975L/PaymentBundle), which is what sends and reads them. One command
loads them all:

```bash
php bin/console c975l:config:load-all
```

### Enable routes

Add to `config/routes.yaml`:

```yaml
c975_l_shop:
    resource: "@c975LShopBundle/src/Controller/"
    type: attribute
    prefix: /
```

This bundle has no Stimulus controllers of its own — the basket add/remove UI is registered by
[c975L/PaymentBundle](https://github.com/975L/PaymentBundle) (see its README).

---

## Usage

| URL | Description |
| --- | --- |
| `/shop` | Shop front page, `?order=newest\|price_asc\|price_desc` ordering the listing |
| `/shop/terms-of-sales` | Terms of sales, unless SiteBundle is installed (see below) |
| `/shop/products/{slug}/preview` | The sheet of a product still hidden (requires `ROLE_ADMIN`) |
| `/shop/management` | EasyAdmin management (requires `ROLE_ADMIN`) |

The catalogue's own order is set by dragging the rows of the products index by their `position` cell, rather than by
typing a number into every product it shifts (UiBundle's `ea-index-sort.js`, the same drag as the block collections).
The index is paginated: a page dropped in a new order takes back its own slots among the whole catalogue, so the pages
before it keep theirs. A product's own items and pictures reorder the same way, by dragging their rows in its edit form.

A product carries a **Hidden** switch (`hidden`), offered on the index as well as on the edit form. Ticked, the
product stays out of the catalogue, of the search, of the sitemap, of the recommendations and of every block naming
it, and its own url answers 404 — nothing of it is touched, so unticking the box puts it back exactly as it was.
A product written from now on starts hidden, so nothing goes on sale merely by being saved; the *preview* action
opens its sheet as the visitor will read it, uncached and behind the admin role, so a product is written, composed
and checked before anyone can see it. Showing it is the deliberate act.

The switch is not the recycle bin below, and the two answer differently: hidden means "not shown, nothing lost" and
answers 404, where trashed means "on its way out" and answers 410. The sitemap drops a hidden product at its next
run (`c975l:sitemaps:create`), the file being written when the command runs rather than on the click.

An item has one switch of its own, the same **Hidden**, ticked on the item's row in the product's edit form. An item
set aside leaves the sheet, the price and the formats its card states, the offers of the structured data and
the basket - while keeping its file, its picture and its stock, one tick away from coming back. There is no recycle
bin beside it: what has no url of its own has no address to answer 410 for, so an item nobody wants back is deleted
outright, with its picture and its downloadable file.

Deleting a product moves it to the **recycle bin**, reached from the button above the index: it keeps its pictures,
its items and its blocks, and its url answers 410 for as long as it can still be restored. Restoring brings it back
hidden, to be read once before it goes online again. *Delete permanently* is the only thing that actually
removes it, from that view alone, and takes its pictures and its downloadable files with it. Both gestures also work on
a ticked selection: the batch action moves it to the bin from the catalogue, and empties it for good from the bin, at
`site-role-admin` - ConfigBundle's `TrashBatchDeleteTrait` checks that role before the first row and says once how many
products went.

Both moves leave the urls behind them in order (ConfigBundle's `Redirect`): renaming a product writes a 301 from its
old url to the new one, deleting it for good writes a `gone` row answering 410 there for ever - which a search engine
acts on far faster than the 404 that url would otherwise fall back to. A redirect an admin had set up towards that
product becomes a `gone` row too rather than dangling, and a path already covered by a redirect keeps its own target.

A product is duplicated from its index row or from its own edit screen: the copy takes its pictures, its items with
their own picture and downloadable file, its categories and the blocks composing its sheet, each file copied on the
disk under a name of its own rather than shared with the original. Nothing is sold of the copy - the items' ordered
quantity is reset - and the copy is hidden, opened straight away to be renamed and priced.

A product can also be kept as a **template** (`Product::$template`): *Create a template* copies it into one, the
product itself staying as it is, and *Create a product* draws a new hidden product from a template, texts, items
and their translations included. Templates are listed apart, under the *Templates* button of the products screen,
and stay hidden whatever their switch says - they never reach the catalogue.

Restrict access in `config/packages/security.yaml`:

```yaml
security:
    access_control:
        - { path: ^/shop/management, roles: ROLE_ADMIN }
```

---

## Shop listing and product sheet

Both public templates are mobile first: a single column is the default, the grids widening on their own through
`auto-fill` / `minmax()`, and the few media queries only raise what a phone cannot hold.

Every page of the shop extends `@c975LShop/layout.html.twig`, which overrides UiBundle's `container` block to
drop the wrapper an app's layout puts around a page's content - SiteBundle's `.container` and its 15px among
them. Each template then states the page measure itself, wrapping what is its own in a `.section-wrap` and
leaving the blocks composed on the page bare: they carry one already, and a second one around them would apply
its gutter twice. A shop listing therefore stops at `--body-max-width` like the rest of the site instead of
running the whole window width, and a site adding blocks around its own `layout.html.twig` still has them apply
to the shop's pages.

The listing shows, above the products, how many the shop holds and in how many categories, then one row of
filters - category selector, live search and the three orders `?order=` accepts. An order the listing does not
offer falls back on the shop's own positions.

A second row narrows the listing on what only the items know: `?price=`, `?format=` and `?stock=`. They are a
plain GET form with a submit button rather than a live one - this bundle ships no javascript, and a row that
only filtered on change would leave whoever has none unable to filter at all. The order the visitor came with
travels through them, and through the "load more" link, in both directions.

| Parameter | Values |
| --- | --- |
| `?price=` | `min-max` in **cents**, upper bound exclusive, left empty on the open-ended last band (`6900-`) |
| `?format=` | `physical`, `digital` or `service` |
| `?stock=` | `available`, which is what the card itself calls in stock: nothing sold out, no release still ahead |

The price bands offered are cut from the catalogue's own dearest item rather than written out, so they suit
the shop they are offered on rather than one shop in particular. A range is read as a range and not checked
against the bands currently offered, so a shared url keeps working once a dearer product has moved them.

**The three of them are on `/shop` only.** A category page lists what its category holds, in the shop's own
order and without pagination of its own, so there is nothing there for them to narrow.

The products come twelve at a time and the listing grows as the visitor scrolls, through UiBundle's
`infiniteScroll` controller: it fetches the page the "Voir plus de produits" link already points to and appends
its cards, the footer counting what is on screen out of the whole. No route and no partial template answer for
it - that link carries the order, the category and the search the visitor came with, and without javascript, or
for a crawler, it is the ordinary link to the next page it looks like.

Each card states what the product is worth and whether it can be bought, all of it read from the items it is not
hiding (`Product::getVisibleItems()`) by `ProductStateService` rather than stored on the product:

| Shown | Read from |
| --- | --- |
| Price, and "from" when the items differ | the lowest `ProductItem.price` |
| Struck-through price and "-20 %" | `ProductItem.priceBefore` of that same cheapest item |
| Formats - physical, digital, service | `ProductItem.service` and `ProductItem.file` |
| "Coming soon" | `Product.availableAt` still ahead |
| "Sold out" | not one item still orderable |
| "Limited quantity" | at least one `ProductItem.limitedQuantity` above zero |
| "Free" | a lowest price of zero |
| "New" | `Product.creation` within the last 30 days |

A `priceBefore` that is not **above** the price is ignored everywhere - on the card, on the sheet and in
the structured data - so a value left behind by an offer that ended never advertises a cut of zero or
less, and a cut too small to round up to one whole percent shows no badge rather than "-0 %". The
figure itself is nobody's to compute: in the European Union the "Omnibus" directive requires it to be
the lowest price actually charged over the last 30 days, which the field's help text states and no
column can enforce.

The state is exposed to Twig the same way the structured data is, so overriding the card in your app keeps its
badges and its price:

```twig
{% set state = shop_product_state(product) %}
{{ state.badge ? state.badge|trans({}, 'shop') : '' }}
{{ shop_item_format(productItem)|trans({}, 'shop') }}
```

On the product sheet, the pictures sit beside the decision from 900px up and the items are rows only one of
which opens at a time - HTML's own exclusive accordion through `<details name="product-items">`, so the bundle
ships no JavaScript for it. Quantity is added one click at a time by PaymentBundle's `basket` controller, which
also fills the basket bar at the bottom of the page. That bar is PaymentBundle's own `Basket:Navbar`, placed once
by UiBundle's layout: the shop's pages do not emit it, a second one on the page leaving its counters stale.

An editor browsing the shop is offered UiBundle's own hover button on what they are looking at, exactly as on a
page's blocks: a card on the shop's index or on a category page leads to the product it stands for, a category's
own text to the field it is printed from, and on a sheet the gallery, the description and the items each to
theirs, the blocks composed on it to their own row. Nobody else ever sees it, `site-role-editor` deciding it,
and the URLs are generated rather than written out - `shop_product_edit_url(product, field)` and
`shop_product_category_edit_url(category, field)` for the objects and their fields, `ShopBlockEditUrlProvider`
for the blocks. A card rendered by a block kind carries none: its html is stored in the block cache, shared by
every visitor, and the block's own button already leads there.

```twig
{% set editUrl = is_granted(config('site-role-editor')) ? shop_product_edit_url(product, 'medias') : null %}
```

The three pages are cached in fragments (`{% cache %}`), so a hit reads the product's row alone, or nothing at all
on a listing. What they draw is read from inside those fragments rather than handed by the controllers -
`shop_listing()`, `shop_products_count()`, `shop_categories_count()`, `shop_price_brackets()`, `shop_category_products()`,
`shop_similar_products()`, `shop_product_sheet_data()` - so a template of yours overriding one of them calls those
functions too. The keys carry the language, the reader (an editor's fragments hold the edit urls) and the day,
which brings in a product coming out on its date with no save to mark it; the entries are emptied by the catalog
tags of the [render cache](#render-cache). The index's key is the query itself: a query carrying a parameter the
listing does not read (`utm_*`, `fbclid`...) keeps its entry an hour only (`shop_listing_ttl()`).

---

## Breadcrumb

A product sheet and a category page each open with the trail leading to them - the shop, the product's first
category, the page itself - and publish that same trail as `BreadcrumbList` structured data, which is what a
search engine prints in its results in place of the raw url.

```twig
<twig:c975LShop:Shop:Breadcrumb subject="{{ product }}"/>
```

`ShopBreadcrumbBuilder` resolves the levels once and both read them: the component above the page, and
`shop_breadcrumb_json_ld()` in its own `<script>` tag beside the product's graph. That is what keeps the
markup from claiming a trail the visitor is not shown, and a trail of fewer than two levels publishes nothing.

The trail starts at the shop and **not** at the site's home page: that route belongs to whichever bundle draws
the site, and this bundle runs without any of them.

---

## Terms of sales

Selling online means publishing terms of sales, and the document is this bundle's, not the payment layer's.
UiBundle ships the `france/terms-of-sales` model in twenty-four languages, and there are two ways of
serving it:

- **With [c975L/SiteBundle](https://github.com/975L/SiteBundle)**: nothing to do.
  `c975l:site:pages:import-defaults` already creates the "Terms of sales" page holding a `legal_model` block,
  which the client then customizes section by section from the back-office.
- **Without it**: `/shop/terms-of-sales` renders the model as the bundle ships it. No customization screen
  goes with it, a customization being stored on a block and there being no page to hold one.

The route serves the document only when SiteBundle is absent, and answers `404` otherwise: the page and the
route render the same model, but the page carries whatever the client rewrote in it, and one site publishing
two different contracts is the failure worth preventing.

Either way, point `url-terms-of-sales` at whichever URL serves it — that key is declared and read by
[c975L/PaymentBundle](https://github.com/975L/PaymentBundle), which links to it on the payment form.

---

## Block kinds

![ShopBundle blocks](.github/images/ShopBlocks.png)

One tile per kind, captured on the showcase at [bundles.975l.com](https://bundles.975l.com/pages/blocks/Shop) - a kind with several variants shows only its first one, and a kind with no example there has no tile. Colors are the showcase's own theme, not what a site with its own theme renders.

The bundle registers nine kinds with UiBundle's `BlockRegistry`, all in the **Shop** category, so the catalog
reaches any page composed in the back-office - a SiteBundle `Page`, a `Book`, a product sheet - without a template
of your own.

| Kind | What it shows | Form type | Template |
| --- | --- | --- | --- |
| `shop_products` | A grid of products, limited to a category or not, optionally drawn at random | `ProductsBlockType` | `blocks/Products.html.twig` |
| `shop_categories` | The links to the shop's categories | `CategoriesBlockType` | `blocks/Categories.html.twig` |
| `shop_product` | One product, as a card linking to its sheet | `ProductBlockType` | `blocks/Product.html.twig` |
| `shop_product_button` | A button whose label and link follow the product | `ProductButtonBlockType` | `blocks/ProductButton.html.twig` |
| `shop_search` | The shop's live search, under a heading of its own when given one | `ProductSearchBlockType` | `blocks/Search.html.twig` |
| `shop_recommendations` | The products bought with this one, from the calculated affinities | `RecommendationsBlockType` | `blocks/Recommendations.html.twig` |
| `shop_product_items` | A product's buyable items, as rows only one of which opens at a time | `ProductItemsBlockType` | `blocks/ProductItems.html.twig` |
| `shop_product_slider` | A product's medias, in UiBundle's slider | `ProductSliderBlockType` | `blocks/ProductSlider.html.twig` |
| `shop_gift_cards` | The cards the shop sells: one visual per card, and under each the amounts it is bought for | `GiftCardsBlockType` | `blocks/GiftCards.html.twig` |

> **Maintenance note:** update this table whenever a kind is added, renamed, or removed in `config/services.yaml`.

Each kind states the page measure and the vertical step for itself, wrapping what it writes in a `.block-section`
and a `.section-wrap`: a block hangs straight under UiBundle's `.blocks`, which is `display: contents`, so nothing
above it would measure it. Two do not, and need none: `shop_products` is framed by its own component, and
`shop_product_slider` is laid out by UiBundle's slider.

A block stores what to show - a category slug, a maximum - never the products themselves, which `ShopBlockExtension`
resolves live at render time through the `shop_block_*()` Twig functions. So a block never goes stale against the
catalog, and a product renamed or deleted leaves the blocks pointing at it rendering nothing rather than half a card.

### The three kinds of a product sheet

`shop_recommendations`, `shop_product_items` and `shop_product_slider` accept **no product at all**: left empty, they
show the product of the sheet they sit on, read from the current route. The last two declare the `shop_product`
context, which `ProductCrudController` passes to its blocks collection - they are offered on a product sheet and on
a container's slots, and nowhere else, having no product to read anywhere else.

That is what lets a sheet be composed entirely in the back-office: the buy table sits where the editor puts it,
rather than always after every block.

Placed on a sheet, each of the three **takes over the hardcoded section it replaces**: `product/display.html.twig`
reads the sheet's kinds through `shop_block_sheet_kinds()` - a container's slots included - and renders its own
slider, buy table or recommendations only when no block of that kind is shown. A hidden block, or one out of its
display dates, leaves the section in place until its day, the cached sheet data expiring then. So the sheet keeps
working untouched, and yields section by section as the editor places the blocks.

A context only filters a blocks collection that declares one - SiteBundle's `Page` does, with `page`. A collection
declaring none still offers every pickable kind, those two included; dropped there they render nothing, having no
product to read.

### Sections other bundles add to a sheet

A bundle or the site adds a section of its own to some products and not others through UiBundle's
`PageSectionProviderInterface`, page `shop_product`, the subject being the `Product`. The sheet draws them at three
slots: `after: 'description'` in the column beside the gallery, `after: 'reviews'` across the sheet before the
recommendations, and anything else (no `after`, or a slot the sheet does not name) after the recommendations. The
calls sit outside every cached fragment; the fragment receives `subject`, `section` and the section's variables.

### Block showcase

`ShopShowcaseProvider` renders the nine kinds for a block showcase page (see UiBundle's `GalleryShowcaseRegistry`).
None of them fits `BlockFixtureProviderInterface` - their templates query the catalog live - so each one is rendered
here against the same components, with stand-in data instead of those queries.

**It needs no media file of its own.** The images come from whatever the hosting site already declares through
`PlaceholderMediaProviderInterface`; the slider is handed the real `Media` entities `BlockFixtureMediaAttacher::nextPlaceholderImage()`
builds from those paths, which is what `vich_uploader_asset()` reads. A site declaring no placeholder image simply
gets no shop showcase.

### Render cache

Every kind but `shop_search` is `cacheable: true`. Their entries carry the catalog tags `ShopBlockCacheTagProvider`
applies, and `ShopCacheInvalidationListener` drops those tags whenever a `Product`, a `ProductItem`, a `ProductMedia`,
a `ProductCategory` or a `ProductAffinity` changes - the gap UiBundle's own `BlockCacheInvalidationListener` cannot
close, knowing about the changed `Block` alone. `c975l:shop:affinity:calculate` invalidates them too: its bulk
`DELETE` fires no Doctrine event.

Two exceptions:

- `shop_search` renders a Live Component, whose markup carries the props checksum and the csrf token of the current
  session - the very reason UiBundle's own `form` kind isn't cached either.
- a `shop_products` block drawing **at random** declines its own entry, a cached one freezing the draw until the
  catalog itself changes.

The tags are gathered during the flush and dropped once it is committed (UiBundle's `PostFlushTagInvalidationTrait`),
a concurrent request otherwise caching the old state again. `ShopBlockCacheInvalidator`, which the stock statements, the
reorder and the commands call, holds its tags the same way while a transaction is open, dropping them at its end. A release date fires no event: while a product waits for
its own, the listings render live, and a single product's card, button and items table stay cached until
`c975l:shop:releases:refresh`, scheduled right after midnight, drops them on its day.

---

## Composing the shop

The three pages of the shop carry blocks, so what the shop says of itself - a delivery band, a welcome message,
arguments, a gallery, a FAQ - is composed in the back-office with the block kinds UiBundle ships, and there is no
template of yours to write nor component of this bundle to override:

| Page | Owner | Edited in | Rendered by |
| --- | --- | --- | --- |
| `/shop` | `ShopSettings`, a single row | the dashboard's **Shop page** screen | `shop/index.html.twig`, above the listing |
| a category | `ProductCategory` | the category's own CRUD screen | `category/display.html.twig`, under its description |
| a product sheet | `Product` | the product's own CRUD screen | `product/display.html.twig`, around its items |

Each of them renders the same component:

```twig
<twig:c975LUi:Blocks:Blocks blocks="{{ product.blocks }}"/>
```

A block can be dragged from one of the three to another, `ShopBlockOwnerResolver` telling UiBundle's move screen
which one a block belongs to - `product`, `product_category` or `shop`. The front-end "Edit this block" button
leads back to whichever screen composes it, `ShopBlockEditUrlProvider` resolving it for the three.

The single `ShopSettings` row is created the first time the **Shop page** screen is opened: a shop that never
opened it renders no block above its listing rather than failing on a row that was never created.

That same screen carries the one line the index prints above its blocks, `ShopSettings::$intro`, as plain text
rather than as a block: it is the shop's own sentence, said once. Left empty, the index falls back to
`label.info_shop_link`, the sentence the management menu describes the shop link with.

The blocks live in the `shop_product_block`, `shop_product_category_block` and `shop_settings_block` join tables,
so an existing installation needs a migration:

```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

---

## Related products

The recommendations under a sheet are calculated from what has actually been bought together
(`ProductAffinity`, see the commands below) - which says nothing at all until something has been sold, and
that is exactly when a new catalogue needs cross-selling most.

So a product also carries the products an editor picked for it, chosen in its own CRUD screen. **When it holds
any, they replace the calculation entirely** rather than being merged into it, and only the ones the shop is
standing behind are kept - a hidden or a trashed pick is dropped, as it is from every other block naming it.
The relation is deliberately one-way: a case goes with a phone, where the phone leads on its own.

The sheet and the `shop_recommendations` block both read `ProductRecommendationService::getSimilarProducts()`,
so they can never show two different sets. The picks live in a `shop_product_related` join table.

---

## Commands

| Command | Description |
| --- | --- |
| `php bin/console c975l:shop:downloads:delete` | Deletes expired download copies and the rows kept past them |
| `php bin/console c975l:shop:affinity:calculate` | Calculates product affinities |
| `php bin/console c975l:shop:stock-alerts:send` | Tells the visitors waiting on an item that it is back, `--limit` alerts at a time (50 by default) |
| `php bin/console c975l:shop:releases:refresh` | Drops the cached product blocks on the day a product comes out |

`ShopMaintenanceTaskProvider` schedules all four through the Symfony Scheduler, so a site installing this bundle has nothing to add to its own schedule and needs no system crontab entry.

---

## Export / import products

Selected products can be exported as a zip via the product index's "Export selection" batch action, meant
to be re-uploaded on another site/environment through ConfigBundle's **Import content** dashboard screen
(see `ProductImportProvider`). Ids never need to match between the two sites: a product is matched by slug
on import, an item by its slug within its product, a category by its own slug. `ProductExportProvider` (the
same serialization, every product) also plugs the catalogue into ConfigBundle's **Export sync (everything)**
dashboard shortcut, `ProductCategoryExportProvider` doing the same for the categories.

A product travels whole: its pictures, its items with the picture and the **file they are bought for**, its
[sheet composition](#composing-the-shop) with the medias its blocks hold, its categories and the
[related products](#related-products) an editor picked. Hidden products and the recycle bin travel too, each product
carrying its own hidden and trashed flags: a sync mirrors its source rather than showing what an admin
had taken down. An archive written before the switch was turned round carries `isPublished`, which is read the same
way rather than landing its whole catalogue on sale.

Unlike the flat SQL/CSV/JSON dumps of the same index, which carry one table at a time, this is the archive
that carries a product with everything hanging off it.

**Files travel with their names**, and are laid straight back under them: the upload pipeline is skipped
entirely, so a synced catalogue answers at the very same image urls on every site it is carried to, and
importing three hundred pictures copies files instead of resizing three hundred images. A name coming out of
an archive is only honoured under `medias/shop/` (below `public/`, and below `private/` for the paid files),
as a plain relative name carrying an extension UiBundle's `AllowedUploadExtension` lets through (any plain one
below `private/`, which nothing serves): anything else is refused and the file named by Vich instead, as an
archive exported before the names travelled is. A name another product already holds falls back the same way,
the column being unique site-wide. **The manifest is untrusted**: every file path it names goes through
ConfigBundle's `ArchivePath::resolve()`, so a path or a symbolic link leading out of the extracted archive is
ignored rather than copied, a picture whose bytes are not a JPEG, PNG, WebP or GIF (an SVG, a page) is ignored too,
and the archive's own copy is left where it is (`ReplacingFile($path, true, false, false)`).

**An import never deletes what it cannot put back.** A product the archive doesn't name is left alone, and so
is an item: what a customer has paid for is not re-uploadable, and an item still hanging off a paid basket
has its file named by the download link (see `ProductItemDownload`). A product's own pictures are mirrored,
being one drag to upload again. Nothing is deleted from a product either when the archive holds no bytes for
its item's picture or file - the placeholder such an item carries is read as "nothing to say", not as "empty
it".

Two things are deliberately left out of the archive, both being rebuilt rather than carried: the affinities
between products, which `c975l:shop:affinity:calculate` recomputes from the orders of the site they belong
to, and the download links of the baskets, which belong to the payments rather than to the catalogue.

### Written by another bundle's catalog

`ProductCatalogWriter` is the shop's side of UiBundle's `ProductCatalogWriterInterface`: a bundle holding a catalog of its own (BookBundle and its book files) writes its products here, each found again under the `catalogKey` it was written with. The product is created once, hidden like any new one unless it comes out today or later (its `availableAt` then brings it into the listings by itself), its title and text the shop's from then on; its items follow the catalog - title (the slug kept), text in every language it gives, price, barcode (`gtin`, the editor's kept when the catalog gives none), and the file, copied in again only when its size or date changed. An item the catalog stops listing is hidden, never deleted, and an item the editor hid stays hidden. A new item the catalog sends without a price is written at 0, for the editor to set. The product's `language` and `availableAt` (the day it comes out, a product dated ahead showing only that day and selling nothing) follow the catalog's when it gives them, the shop's own kept otherwise.

---

## Languages

A shop declaring a single language — which is every shop until it says otherwise — is untouched by everything below: the urls, the sitemap and the back-office are exactly what they have always been. The declaration is Symfony's own, read through ConfigBundle's `SiteLocales` (see SiteBundle's README for the `enabled_locales` details); nothing is filled in here.

The bundle's own interface is in the `shop` domain, its settings in `site_config` and its form errors in `validators`, all three in English, French, Spanish, Italian, German, Portuguese, Dutch, Swedish, Norwegian, Finnish, Danish, Polish, Greek, Romanian, Czech, Slovak, Hungarian, Bulgarian, Croatian, Slovenian, Estonian, Latvian, Lithuanian and Icelandic. The spoken narrations of its guided projects, `shop_narration`, are in English, French and Spanish.

### Urls

The writing language keeps its bare urls byte for byte — `/shop`, `/shop/products/{slug}`, `/shop/category/{slug}` — and every other language answers under its own prefix through the `shop_index_localized`, `product_display_localized` and `category_display_localized` routes. `ShopTranslatedLocales` is the whole of the rule saying which languages each screen answers in, held in one file rather than in three controllers.

The three screens answer in **every** language the site declares, translated or not: `/en` is the language the shop is being read in, not a claim about the row. A sheet is mostly this bundle's own interface — the price, the stock, the shipping, the buy button, the cards under it — and a name still in the writing language is a page half translated rather than another page.

This bundle's own links are rewritten into the language the page around them is being read in — `ShopLinkLocalizer`, answering UiBundle's `InternalLinkLocalizerInterface` — anchors and query strings carried over, so `/shop#products` reads as `/en/shop#products`. What a template generates goes through ConfigBundle's `LocalizedUrlGenerator` instead, and what needs an absolute url — the breadcrumb and the `BreadcrumbList` built from it — through `ShopPublicUrlResolver`.

### Translating

A product is one product in every language: one row, one price, one stock, one slug. Only its texts are said again, through the **Translate** action of the Products and Categories indexes, which reopens the very same edit screen in the chosen language (url parameter `contenu`). A field left holding the source text between brackets counts as nothing written, so a half-translated sheet is never broken.

What is translatable: a product's title, description and gift-card text, a category's name and description, an item's title and description (on its product's language screen), and the shop's own intro line. A slug is the url a search engine has indexed, an SKU and a GTIN are the vocabulary of a warehouse and a marketplace, and a brand is named the same everywhere — none of them are words a translator writes. The invoice is left out whole, being in the language of the company issuing it.

The translations themselves are UiBundle's `Translation` rows, read back through `ContentTranslator`; `ShopTranslationPurgeListener` takes a row's translations away with the row.

### Sitemap

`sitemap-shop.xml` declares each screen once per language it answers in, every entry carrying the whole `alternates` group — a language's url is only ever crawled if the sitemap names it. A shop declaring one language keeps the sitemap it has always had, byte for byte.

A shop with no product on sale declares nothing, not even `/shop`, whose page carries `noindex, follow` meanwhile: search engines file an empty listing as a soft 404. Both come back with the first product, the sitemap at its next run.

---

## Sitemap, llms.txt and health check

`ShopSitemapProvider` (ConfigBundle's `SitemapProviderInterface`) declares the shop, its products and its
categories. Its product and category urls also carry the optional `title`/`description` keys of that contract,
which the sitemap ignores and from which ConfigBundle's `SeoFilesWriter` builds the `## Shop` section of the
site's `public/llms.txt`. The shop's own `/shop` url deliberately carries no title, so it stays out of that index:
a heading pointing at the catalog's front door tells a language model nothing it can use.

Those same urls are also **health-checked** for free, ConfigBundle registering one check per sitemap provider: every declared url gets the content-quality checks (title/description length, missing `<h1>`, Open Graph share tags, images without `alt`, broken links) under its own `urls-shop` kind on the Health check dashboard, schedulable apart from the rest:

```bash
php bin/console c975l:health-check:run --kind=urls-shop
```

Nothing to implement for any of the three: declaring the sitemap is the whole contract.

### In the site search

The same titled urls are what UiBundle's **site search** (`ai_search` block) indexes, so a visitor asking about a product gets an answer from its sheet. `ShopAiSearchCardProvider` (UiBundle's `AiSearchCardProviderInterface`) then draws each product the answer read as the shop's own card - `templates/ai_search/card.html.twig`, the catalog's `Product:Product` card plus its basket button when the product is sold as a single item, a product in several formats being chosen on its own page. The product urls are told apart by the router (`product_display`, `product_display_localized`), and only what `findAvailableBySlugs()` still sells is drawn: a hidden, trashed or unreleased product stays a plain link. Override the template to draw it otherwise.

A second check of its own, `product-json-ld`, reads every product sheet the way a search engine does and reports
what it finds there: no structured data at all, a block that does not parse, or one that parses without
describing a `Product`. It is the counterpart of writing that markup — the builder being right proves nothing
about a site whose own template stopped calling `product_json_ld()`:

```bash
php bin/console c975l:health-check:run --kind=product-json-ld
```

A third one, `shop-integrity`, looks for what a shop cannot see about itself — the counterpart of PaymentBundle's
`basket-integrity`, which reads the orders themselves where these three need the catalogue resolved:

| Row | What it reports |
|---|---|
| `#undelivered-downloads` | a paid order holding a file whose copy was never made nor sent - read only as far back as a link lives, the nightly purge taking the copies of older orders away |
| `#oversold-items` | an article ordered more times than the stock declared |
| `#free-items` | an article on sale for nothing - a warning and never an error, and reported only where it is the exception: a catalogue giving away more than it sells has that row skipped |

```bash
php bin/console c975l:health-check:run --kind=shop-integrity
```

Each row lists the articles or the orders behind its count, one link apiece, on the Health check page.

### A file the database declares and the server no longer has

`Management\ShopFilesHealthCheckProvider` (kind `files-shop`) reports, as an error, every file a row of this bundle names and the server no longer holds — one row per file, linking to the product it is re-uploaded from. Everything it does is UiBundle's `AbstractDeclaredFilesHealthCheckProvider`, this only names the rows to look at.

It covers the pictures of a product and of its items, **and the digital item files themselves**, which is what it was written for: a buyer is sent a link to one of those after paying, so a missing file is a sale that cannot be delivered. Those files are moved out of `public/` once uploaded (see UiBundle's `VichPrivateFileInterface`), and the row names the directory they hang off so they are looked for where they actually sit.

```bash
php bin/console c975l:health-check:run --kind=files-shop
```

A file of an article **taken off sale** is covered too — its buyers still hold a live link, where the catalogue checks above only ever walk what is currently sellable.

### Posting the catalog on social networks

Where the site installs SocialBundle, its scheduled publication draws from the catalog through
`ProductSocialContentSource` (`product`), a UiBundle `SocialContentSourceInterface` service, autoconfigured: it
hands out what the shop lists, in the shop's own order, and recalls each product 90 days after it last went out.
Each post carries the product's public page, its first picture, its description and its language. A product with
no public address — `site-url` unset — is never handed out, and one taken off the shop since its post was prepared is
dropped. Which products went out where is SocialBundle's to record; a site without it never asks.

It is also browsable (UiBundle's `BrowsableSocialContentSourceInterface`): on a draft's screen, SocialBundle's "Changer le
contenu" takes another product chosen among those still free, the latest added first — the shop has no groups, so
nothing is narrowed to one. The other way round, the products' list shows a "Réseaux sociaux" column — "Réservé 10/10"
for a product a draft holds, "Publié 09/10" once it went out — read from UiBundle's
`SocialContentStatusProviderInterface`, which SocialBundle implements, for the products the shop lists only — a hidden or
scheduled one gets no badge; it is not shown on the trash nor the templates, nor at all without SocialBundle, and the
*Create a product* guided project ends on it.

---

## Structured data

A product sheet publishes a schema.org `Product` graph as JSON-LD - name, image, description, sku, brand,
category, audience, and one `offers` node per purchasable item carrying its own title, description, sku, gtin,
price, list price, currency (`shop-currency`), availability and condition. That is what a search engine shows as a rich result, and what any site reading the
shop from outside needs to know what is on sale and for how much.

The graph is built by `ProductSnippetBuilder` and rendered by a Twig function rather than by a template of the
bundle, so overriding `product/display.html.twig` in your app keeps the markup - just call it again:

```twig
{% set jsonLd %}{{ product_json_ld(product, ogImage|default(null), url('product_display', {'slug': product.slug})) }}{% endset %}
{% if jsonLd is not empty %}
    <script type="application/ld+json">{{ jsonLd }}</script>
{% endif %}
```

Captured with `{% set %}…{% endset %}` rather than assigned: the capture keeps the function's `is_safe` marking,
so the graph prints without `|raw`, its builder having already escaped every character that could close the tag.

This is the one place of the c975L ecosystem that emits an `offers` node: BookBundle's own `Book` graph
deliberately leaves it out, so a book sold through this shop never publishes its price twice.

Availability follows the very rules the "add to basket" button is disabled on: an item limited to `0` is
`OutOfStock`, one whose orders reached its limit is `SoldOut`, a product with a future release date is
`PreOrder`, everything else is `InStock`. A product dated ahead publishes no graph before its day: its public sheet
is `product/upcoming.html.twig`, its title and its day only, `noindex`, the preview alone reading `PreOrder`.

`Product.age` states who the product is meant for, typed as a range an editor reads (`3-8`, or `15-` from
fifteen up) and published as the `audience` node schema.org expects of a product: a `PeopleAudience` carrying
`suggestedMinAge` and `suggestedMaxAge`, which Google lists among the recommended properties of a merchant
listing. It is not the `typicalAgeRange` a book carries - that property belongs to a `CreativeWork`, and a
product is not one. The field only accepts that shape - anything else is refused by the form rather than saved
and then silently dropped by the graph - and a range written backwards publishes no node at all rather than one
describing nobody. Unlike the brand, the field is read by the sheet too: a product declaring an age prints the
site's age warning above what the visitor decides on.

Three references make the graph readable by a merchant listing rather than by a search engine alone.
`Product.brand` names the maker, which Google Merchant Center declines a branded offer for not stating - a
product naming none carries PaymentBundle's `shop-name` instead.
`ProductItem.sku` is the shop's own reference, and falls back on the item's slug when left empty - which is
what every offer of this graph carried before the column existed. `ProductItem.gtin` is the barcode number, 8
to 14 digits: an EAN-13 on a shelf product, an ISBN-13 on a book. It is what lets a comparison engine
recognize the same product sold by someone else, and a product made in-house simply carries none - claiming
one it does not have is worse than publishing nothing. The sku and the gtin are left out of the graph when
unstated, and so is the brand when the shop has no name either.

An item on offer publishes its previous price as a `priceSpecification` of type `ListPrice`, which is what
Google shows as a crossed-out price. It is guarded by the very rule the sheet prints its struck-through price
on, so the graph and the page can never advertise two different offers.

The condition is stated item by item in the back-office - new, used, refurbished or damaged - because the same
product can be sold in two of them at once. Leaving it unstated publishes nothing: Google reads `itemCondition`
for its merchant listings, but a graph claiming "new" over a second-hand item is worse than a graph saying
nothing.

Each offer also carries what the sheet already displays about delivery and returns, both nodes built by
PaymentBundle's `OfferSnippetBuilder` so a gallery print states the same terms: the shipping rate
PaymentBundle's grid charges for this very item's weight, to the one country `shop-shipping-country` names -
a zero rate on a downloaded file, on an article priced at or above `shop-shipping-free` as the basket charges it, and on a tier priced at zero, which is free shipping, and none on a rendered
service. The rate carries a `deliveryTime` when PaymentBundle's `shop-handling-days` and
`shop-transit-days` both hold a range of business days (`1-3`, or `2` for exactly two) - half of one being no
delivery time, none is published otherwise -, a downloaded file being delivered in zero days. Nothing is published for an item nobody weighed, for a shop naming no default country, or for a grid
answering nothing: a tier published as if it covered every parcel is a guess. The return policy states the
window PaymentBundle's `shop-return-days` holds for that same country, published only above zero - an unfilled
setting reads as `0` -, with a `merchantReturnLink` to `url-terms-of-sales` when there is one; a downloaded file
is never returnable. Without
a window or a country no policy is published at all, an incomplete one being what Google flags.

The shop's index and a category page publish an `ItemList` of the cards they print, through a second function
taking the products the page shows and, where it paginates, how many the pages before it already listed:

```twig
{% set productsJsonLd = shop_products_json_ld(products, (products.getCurrentPageNumber - 1) * perPage) %}
{% if productsJsonLd %}
    <script type="application/ld+json">{{ productsJsonLd }}</script>
{% endif %}
```

Each element carries a name and an url only, the full graph living on the sheet it points at, and the list holds
exactly what the page shows - a hidden or a trashed product is not on the page and so is not in the list. The count
is that of the page and never that of the whole catalog, which a validator refuses, and a page printing no card
publishes nothing.

---

## Google Merchant Center feed

`/shop/merchant-feed.xml` (route `shop_merchant_feed`) serves the products to Google Merchant Center in its RSS 2.0
dialect, built by `ProductMerchantFeed` from the very graph the sheet publishes, so the feed and the page never state
two prices. `Product.language` says which language a product is written in, empty for the site's own: the bare url
lists the products written in the site's language, `?language=en` those written in English, every price in
`shop-currency`. A free item and a digital book Google refuses (an audiobook is kept) are left out.

Every item goes out with its product's first picture, which is what `g:image_link` carries, its next ten as
`g:additional_image_link`. Google refuses anything under 500 x 500 pixels from 31 January 2027: a product picture is
stored 600 pixels wide, an item's only 300 for the row that shows it, so a product's first picture has to reach 500
pixels on both sides. `ProductMedia` also keeps a
`-highres.webp` up to 2000 pixels wide beside each picture (UiBundle's `VichMultiSizeImageInterface`, capped at the
upload's own width), which the feed sends instead whenever it is on disk and wider than the stored file - a picture
uploaded before v2.28.0 has none and goes out at 600 pixels until it is uploaded again. Without that sibling, the first
picture has to be square or upright: its height follows those 600 pixels, so a landscape picture wider than 6:5 stays
under 500 high.

`g:shipping` carries the country and rate of the sheet's shipping node and, when `shop-handling-days` and
`shop-transit-days` are both set, `g:min_handling_time`, `g:max_handling_time`, `g:min_transit_time` and
`g:max_transit_time`, which Merchant Center reads as the delivery time.

The feed answers 404 while `site-url` is not configured and while the shop is in test mode; it is cached an hour and
carries `X-Robots-Tag: noindex`. The urls to give Merchant Center, one per language present in the catalog, are shown
on the shop's index screen of the back-office, which the guided project *List on Google Shopping* walks to.

---

## Wish list

`shop-favorites`, on out of the box, puts UiBundle's heart on the product sheet — next to the rating widget and
before the description — and on every card of the shop listing, outside the card's own link, a button inside a
link being invalid html a click would answer by navigating instead. Nothing personal is printed either way: the
heart is painted from the visitor's own browser, so a card sitting in the block cache stays shareable.

The list itself is UiBundle's, on `/favorites`, and follows a signed-in customer from one device to the next.
What this bundle adds is `ShopFavoriteItemProvider`, which turns the `shop_product` rows the list holds back
into cards — UiBundle stores a name and an id and nothing else. A product set aside simply stops showing on
the lists it was on, and comes back on them the day it is shown again.

---

## Back-in-stock alerts

An item whose stock ran out shows a **Tell me when it is back** button beside its disabled add button, and the
visitor leaves an email address on a page of its own. That page is not the sheet: the sheet's html is handed to a
shared cache per fragment, where a form needs a session, a csrf token and a `Set-Cookie` — the three things that
must never travel with a cached page.

**Sold out is not withdrawn**, and the distinction decides everything. An item is offered for subscription only
when it is capped and the cap has been reached (`orderedQuantity >= limitedQuantity`); an item set to
`limitedQuantity` 0 was taken off sale and promises nothing, so it offers nothing. The rule itself is
`ProductStateServiceInterface::isItemSoldOut()`, read by the button, the badge and the alerts alike.

The subscription is held against the **item**, not the product: somebody waiting on the paperback is not told the
ebook is back. It carries the language it was taken in — there is no order here to read a locale from — and an
unsubscribe token, so the link the email carries never names the address itself. That link opens a confirmation
whose button POSTs (csrf token `shop_stock_alert_unsubscribe`): a link scanner opening it drops nothing. Subscribing twice puts the row
back on the waiting list rather than being refused.

`c975l:shop:stock-alerts:send`, scheduled hourly, walks the queue in batches: a restocked best-seller can carry
thousands of subscriptions, and sending them in one pass would hold the mailer for as long as it takes. Each run
sends at most `--limit` alerts (50 by default) and says how many are still waiting, so a queue that stops going
down is how a shop finds out its mailer is refusing. A send that failed leaves the row waiting and is tried again
next run. Nothing is sent on an item that is back but set aside, on a product hidden, trashed or not yet
on sale — an email the visitor cannot act on is worse than none.

The message itself is an **`EmailTemplate` named `back_in_stock`**, declared by `ShopEmailTemplateProvider` and
seeded by `c975l:ui:email-templates:ensure`, so its wording is rewritten in the back-office rather than in a Twig
file. Its default sentences are read from the `shop` catalogs, in the languages the site offers
(`framework.enabled_locales`) that have one: a site adds a language this bundle does not ship with its own
`translations/shop.<locale>.xlf`. It travels from the `shop-email-*` addresses PaymentBundle declares, falling
back on the site-wide `email-*` when they are blank.

The public route is rate-limited: `c975LShopBundle` declares `shop_stock_alert` (10 an hour per caller) so a site
that never configured a limiter is not serving it unlimited, and the form carries the same honeypot and timer
every public form of the ecosystem does (UiBundle's `FormBotProtection`): the timer is armed when the form is
displayed, a POST with neither session nor display is dropped unread, and one with a session but no display timed
(a second tab, a session expired meanwhile) is shown back filled with `text.form_resend`, never recorded.

---

## Customer ratings

`shop-rating`, on out of the box, puts UiBundle's rating widget on the product sheet, between the categories and
the description, and a compact one at the bottom of every card of the shop listing — the score and the way to set
it, without how many voted, which a card has no room for. The listing reads every tally in **one query** and hands
each card its own (`ui_ratings()`), and only the shop's index asks for the widget: a card rendered inside a block
kind goes into the block cache, whose html is shared by every visitor and would freeze the averages with it. The sheet only says *what* is rated — `ownerType="shop_product"` and the product's id — the
symbol and the scale being the site's own settings (`ui-rating-icon`, `ui-rating-scale`), shared with whatever
else it rates. A scale of 1 turns the whole thing into a plain "like".

Everything else is UiBundle's: one vote per account or per browser, no login required, no cookie banner, and the
vote sent to its own uncached route so the sheet stays cacheable. See its **Visitor ratings** section.

Removing a product for good drops its ratings (`ProductCrudController::deletePermanently()`) — never on the way
to the recycle bin, one that can still be restored having to find them where it left them.

**Reporting a problem.** Under the reviews, the sheet draws UiBundle's discreet *Report a problem* fold
(`ui_report('shop_product', product.id)`), outside every cached fragment. `Service\ProductReportTargetProvider`
offers the products as `shop_product`, **closed by default**: an administrator opens them on the **Report settings**
screen, or product by product with the report field of the product form (`ReportStateField`). A product a visitor
may not see — hidden, trashed or not out yet — is never resolved, the rule being the wishlist's
(`ProductRepository::findAvailableByIds()`). See UiBundle's **Visitor reports** section.

---

## Gift cards

An item whose **gift card value** is filled in is sold as a gift card. Everything else about it is an ordinary
item: it has its own price, its own VAT, its own stock, and it is delivered the way its format says - a code
sent by email, or a card printed and posted. The value is what the card is worth once received, in the currency
the basket was charged in, and is deliberately not the price: a EUR 50 card sold at EUR 45 is a EUR 50 card.

`ProductItem::isGiftCard()` is true as soon as that value is set. `ProductBasketItemProvider` then adds
`Basket::CONTENT_FLAG_GIFT_CARD` to the flag saying how the item is delivered - both travel, a card being money
bought in advance *and* something to hand over - and, once the order is paid, asks PaymentBundle's
`GiftCardService` to issue **one card per unit bought**, each with a code of its own.

Everything after that is PaymentBundle's: the codes, their balance, how they are spent at checkout and what an
expired one does. This bundle only says which item is one, what it is worth, and what it looks like.

> Leave the VAT at 0 on such an item: a multi-purpose voucher is taxed when it is spent, not when it is sold.

### The visual, and the block that sells it

**One product per visual, its items being the amounts.** A shop selling three designs at 20, 30 and 50 EUR
writes three products with three items each, not nine products - the visual is what a customer picks, the amount
is picked under it. `Product::isGiftCard()` answers off its items rather than being stored twice.

Two fields say what the card is printed with, under the product's own **Gift card** fieldset:

| Field | What it does |
| --- | --- |
| `giftCardText` | The words on the recto, beside the logo and the amount - "Bon cadeau", "Joyeux anniversaire" |
| `giftCardScratch` | Whether the code hides under a panel to be scratched off on the card's own page |

The picture is the product's **first media**, and the logo is the site's own - nothing to upload twice, and no
verso to draw: PaymentBundle mirrors and fades the recto for it.

**The visual travels with the basket, not with the card's row.** `toBasketData()` copies it onto the basket
(`parent.giftCardText`, `parent.giftCardScratch`, `parent.image`) and `onBasketPaid()` hands it over as a
`c975L\PaymentBundle\Contract\GiftCardDesign` - a card is minted from the provider's own request, which knows
nothing of this catalogue, and a design withdrawn from sale must not blank a card somebody still holds.

The `shop_gift_cards` block lists those visuals with their amounts, each amount being an ordinary add button, so
a card is put in the basket the way anything else is.

---

## Test mode

`shop-test-mode` is the third configuration entry this bundle declares. Switched on - from the dashboard's tile
rather than by hand - every page of the shop carries a warning banner telling the visitor that nothing is really
sold and nothing will be shipped, which is what a catalog still being filled in owes whoever lands on it. The shop
is also kept out of search engines: every page carries `noindex, follow`, its sitemap is emptied and the Merchant
Center feed answers 404, all three back the moment the switch is turned off.

A basket paid in PaymentBundle's test mode (`Basket::isTestMode()`) counts no stock, its refund giving none back:
its files are still sent and its cards minted as test cards, so the whole delivery can be tried.

It speaks for the catalog alone: PaymentBundle announces its own `payment-test-mode` with its own banner in the
basket, where the charge actually happens, so a visitor is never warned twice over the same page. Its wording is
`label.test_mode`, which your site translates its own way in `translations/shop.<locale>.xlf`.

---

## The demo catalog

Alongside the test mode above, this bundle ships a **made-up catalog** — six products over three categories, one on
sale, one running out of stock, one downloaded, one service — held once in `Service\ShopSampleCatalog` as plain data
and read by two consumers:

- `Service\ShopShowcaseProvider` turns the first of them into never-persisted entities, which is what the block
  showcase renders;
- `Service\ShopDemoFixtureProvider` (UiBundle's `DemoFixtureProviderInterface`) hands the lot over to be
  persisted, so a demo site's shop is filled with something worth browsing — with its pictures, and with a real
  file behind the downloadable item. Loading it is that site's own business: this bundle ships no command that
  writes to a database.

Enriching the catalog therefore shows up in both, which is the whole reason it is not written twice. Everything a
visitor reads is a key of the `shop` domain rather than a sentence, so a demo site seeded in Spanish reads as a
Spanish shop.

The pictures and the downloadable file are taken from whatever the site declares through UiBundle's
`PlaceholderMediaProviderInterface`, **as a temporary copy**: an upload moves the file it is handed, and the
placeholders belong to the whole site. A product takes the photographs the site keys `shop/<slug>` for it, all of
them, in the order they come back — which is the order its sheet's slider leafs through them. Failing those, one of
the generic pool, rotated over the catalog so the cards differ. A site declaring neither still gets its catalog, its
cards falling back on the bundle's own "no picture" image — an empty shop would leave nothing to browse at all.

Only the categories and the products are yielded: their items, pictures and files ride the ORM cascade, so a demo
site taking a product back has VichUploader's removal listener take the uploaded files off the disk with it.

---

## What the site's dashboard gets

Installed alongside ConfigBundle, this bundle contributes on its own, with nothing to declare in your app:

| Contribution | What it does |
| --- | --- |
| `MenuProvider` | The Products, Categories and Shop page entries of the management sidebar, the Shop page one leaving the admin in a new tab |
| `LinkableRouteProvider` | The shop and each of its categories, selectable as a SiteBundle menu target |
| `UrlMetadataProvider` | `/shop`, the one url of this bundle no entity describes, listed on the "Url descriptions" screen |
| `ProductExportProvider` / `ProductImportProvider` | The whole catalogue in the "Export sync (everything)" archive, and read back by the "Import content" screen (see [export / import products](#export--import-products)) |
| `ProductCategoryExportProvider` / `ProductCategoryImportProvider` | The categories with the blocks composed on their page, carried the same way and importable in any order |
| `ShopBackupPathProvider` | `public/medias/shop` and `private/medias/shop` declared as irreplaceable - **the private one holds the files your customers paid for** |
| `ShopShortcutProvider` | The shop test mode tile, under Maintenance, toggling `shop-test-mode` |
| `ShopGuidedProjectProvider` | The eleven parcours of the "Guided projects" panel (see [guided projects](#guided-projects)) |
| `ShopAlertProvider` | A dashboard alert naming the items sold past their stock, two customers having paid for the last one |
| `ShopStatusProvider` | Whether the shop shows its test banner, the orders waiting to be shipped, how long the oldest has waited, the payments started but never confirmed, and the four counts of a catalog published but not finished - a sheet with no picture, a description too thin to rank, a picture with no `alt`, a category with no description - in the `extra` section of `/status/report` |
| `ShopMaintenanceTaskProvider` | This bundle's scheduled commands, so your site does not list them itself |
| `WhatsNewProvider` | This bundle's entries on the "What's new" screen |
| `StylesheetProvider` | The bundle's stylesheet, served in the site's single concatenated request, and the silhouettes of its block kinds, loaded on the back-office block picker |

---

## Guided projects

`ShopGuidedProjectProvider` (ConfigBundle's `GuidedProjectProviderInterface`) contributes eleven replayable
exercises to the dashboard's "Guided projects" panel, in the order a catalog is actually filled: **creating a
category**, which classes the products and is the one thing a shop needs before it holds anything to sell,
**setting up the shop's own page**, the sentence a visitor is greeted with and the blocks composed above the
listing, **creating a product** with the item carrying its price — one sheet without the other sells nothing —,
**creating products from a template**, which is never made from *New*, **translating a product** from its language screen, **selling a file** rather than a parcel, **selling a gift
card**, whose worth is typed on its item, **rehearsing the shop** through the test mode tile, **moving a catalog**
to another site, **listing on Google Shopping** through the Merchant Center feed, and **the recycle bin**, which walks the deletion that is not one, the way back out and the one
that destroys. Nothing to register — the provider is picked up automatically.

Only the opening step of each carries an `url`, which is why creating a category and creating a product are two
parcours rather than the one task they feel like: from there the panel walks the screen the user has been sent to,
highlighting the button or the field they are meant to use next — one they click themselves, which brings the panel
back on that very step:

| Pointed at | What it is |
| --- | --- |
| `.action-new`, `.action-edit`, `.action-saveAndReturn`, `.action-createTemplate`, `.action-templates`, `.action-createProduct`, `.action-translate`, `.action-exportSelection`, `.action-delete`, `.action-trash`, `.action-restore`, `.action-deletePermanently` | EasyAdmin builds an `action-<name>` class from the action's own name — `saveAndReturn`, not `save`. The translate one is only drawn where the site declares several languages, and the step reads as well without the outline |
| `#Product_title`, `#Product_categories + .ts-wrapper`, `#Product_language + .ts-wrapper`, `#Product_age`, `#Product_availableAt`, `#Product_hidden`, `#Product_giftCardText`, `#Product_giftCardScratch`, `#ProductCategory_name`, `#ProductCategory_slug`, `#ProductCategory_position`, `#ShopSettings_intro` | plain form fields, pointed at through their rendered id — an `AssociationField` rendered by TomSelect through the wrapper it inserts after the original select |
| `trix-editor[input="Product_description"]`, `trix-editor[input="ProductCategory_description"]` | the editor itself, `#…_description` being the hidden input trix writes into |
| `[data-shop-product-items]`, `[data-shop-item-translations]`, `[data-shop-settings-blocks]`, `[data-shop-merchant-feed]` | markers this bundle's own CRUD controllers and templates set on what EasyAdmin numbers or does not render as a field, which therefore carry no stable id |
| `th.product-social` | the head of the products' "Réseaux sociaux" column, a class UiBundle's `SocialStatusCrudTrait` sets, only drawn with SocialBundle |
| `[data-content-locales]` | the language tabs ConfigBundle draws above an edit screen |
| `#form-batch-checkbox-all` | EasyAdmin's own select-all of the index, checked before the export button: the batch actions stay hidden until a row is |
| `form[action$="/shop/test-mode-toggle"] button` | the dashboard shortcut of the test mode, the one step leaving this bundle's own screens |

All eleven are gated by `site-role-admin`, the bar the three management screens set on their own index: a parcours is
never offered to someone its very first step turns away. Their `order` (8010 to 8070) runs the 8000 block
`GuidedProjectProviderInterface` reserves this bundle — the same docblock naming every other bundle's block, so a
range is read there rather than recopied here. The step of 10 it states leaves room to slip a parcours where it
belongs rather than appending it at the end, which is what 8015, 8022, 8025 and 8065 are. Each step carries a `narration` of its
own, and each parcours one for its title, so the back-office films say a text written to be heard rather than read.

## MCP tools

The catalog brings its tools to the site's MCP endpoint, `/api/mcp`, which c975l/core-bundle serves and opens (see its README, "Opening the site to AI agents"): `Mcp\ShopMcpProvider`, under the `shop` key of the agent tokens, for an account holding `site-role-admin` as on the back office, the categories' tools joined from `Mcp\ShopCategoryTools` and the items, sheet, visibility, recycle bin and settings from `Mcp\ShopAdminTools`, all checked through `Mcp\ShopMcpAccess`. An edit of a product or category already visible shows on the site at once, as a save on the back office does: the cached fragments are dropped by `ShopCacheInvalidationListener`.

| Tool | Does |
| --- | --- |
| `shop_list` | The products whose title holds the `search` words, every product without them, hidden ones included, trash and templates left aside, in the shop's order |
| `shop_get` | A `product`: title, description, brand, categories with their id (what `shop_edit` replaces), release day, hidden or not, and its items with their price (in cents of `shop-currency`) and stock, read only |
| `shop_create` | A hidden product added with its `title` and `description`, without any item, its slug made unique, checked by the same constraints as the back office's form; pricing and putting it online stay a human's |
| `shop_edit` | Only the `title`, `description`, `slug` or `categories` given of a `product` changed, one at least, saved as the back office saves it: the same constraints (a blank title or description refused), the edit dated, a new slug redirecting the old url (`Service\ProductUpdater`, shared with `ProductCrudController`), and the category ids given replacing its own, an empty list taking it out of all, an unknown id refusing the whole call |
| `shop_category_list` | The categories whose name holds the `search` words, every one without them, in the back office's order, each with its number of products (trash and templates left aside) and `listed` when it holds a product on sale |
| `shop_category_get` | A `category`: name, slug, description, listed or not, and its products with their id, title and hidden state, read only |
| `shop_category_create` | A category added with its `name` and optional `description`, its slug made unique; holding no product, it is listed nowhere (selector, sitemap, categories block) and its page answers 404 until a product on sale is filed under it with `shop_edit` |
| `shop_category_edit` | Only the `name`, `description` or `slug` given of a `category` changed, one at least, checked by the entity's constraints, a new slug redirecting the old url (`ProductUpdater::updateCategory()`, shared with `ProductCategoryCrudController`); its order and blocks stay on the back office |
| `shop_items` | The items a `product` is sold through, with their prices in cents, VAT, stock, weight, references and hidden flag |
| `shop_item_save` | An item added to a `product` (its title and price required) or only the `fields` given of one changed: title, description, price, priceBefore, currency, vat, sku, gtin, limitedQuantity, giftCardValue, itemCondition, weight, position, service, hidden; the entity's constraints run before the flush |
| `shop_item_delete` | An `item` of a `product` deleted |
| `shop_details_edit` | Only the `brand`, `language`, `age`, `availableAt`, `giftCardText`, `giftCardScratch` or `related` products given of a `product` changed |
| `shop_visibility` | A `product` shown or `hidden`, one with no item on sale kept hidden |
| `shop_trashed` | The products in the recycle bin |
| `shop_trash` | A `product` put in the recycle bin, its page answering 410 until restored |
| `shop_restore` | A `product` of the bin brought back hidden |
| `shop_purge` | A `product` of the bin removed for good through `Service\ProductTrash`, shared with the product screen: its url answering 410, its ratings, wishlists and reviews dropped |
| `shop_settings`, `shop_settings_edit` | The intro of the shop page, read and written |

---

## AI agent skills

The package ships four skills of its own, under `skills/`, written for the coding agent of the site
installing this bundle rather than for someone modifying it. Point your agent at them:

```text
vendor/c975l/shop-bundle/skills/
```

| Skill | Subject |
| --- | --- |
| `c975l-shop-catalog` | products, categories, items, the public pages, what a card says of itself |
| `c975l-shop-blocks` | the nine block kinds, composing the shop's three pages, the render cache |
| `c975l-shop-checkout` | the plug into PaymentBundle, stock, digital downloads, test mode |
| `c975l-shop-seo` | the `Product` graph, sitemap and llms.txt, the health report, recommendations |

They hold what an agent gets wrong when left to its own habits — that a product carries no price, that
`limitedQuantity: 0` means withdrawn and not unlimited, that the listing's order parameter is `order`
and not `sort`, that the money settings are PaymentBundle's and must not be redeclared here, that stock
moves on payment and never on adding to the basket, that a bought file is copied per purchase rather
than served from `private/` — alongside the routes, the entities, the config slugs, the blocks, the
Twig functions and the components, each named as it actually is in the sources.

Nothing is installed, nothing is copied into your project: the files sit in `vendor/` like any other
part of the package and follow it at each `composer update`. A user of Claude Code wanting one to load
by itself symlinks it into their own skills directory:

```bash
ln -s ../../vendor/c975l/shop-bundle/skills/c975l-shop-catalog .claude/skills/c975l-shop-catalog
```

`Tests\SkillsTest` keeps them honest: every path, route, config slug, command, class member, Twig
function, block kind and component they quote is checked against the sources, so renaming any of them
fails the suite instead of leaving an agent confidently wrong.

---

## Upgrading

When upgrading between major versions, refer to the [UPGRADE.md](UPGRADE.md) guide for migration instructions and breaking changes.
