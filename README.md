<div align="center">

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="media/readme/logo-light.svg">
  <img src="media/readme/logo.svg" alt="SMCstylus" width="72">
</picture>

# Product Search

**A Magento 2 extension for product-only search suggestions, with word-start matching, optional price and image, optional blog posts, and restrictions on what search may return.**

[![Magento](https://img.shields.io/badge/Magento-2.4.6%20–%202.4.6--p15%20tested-EE672F?logo=magento&logoColor=white)](#requirements)
[![PHP](https://img.shields.io/badge/PHP-8.1%20–%208.4-777BB4?logo=php&logoColor=white)](#requirements)
[![License: MIT](https://img.shields.io/badge/License-MIT-2ea44f)](LICENSE)
![Languages](https://img.shields.io/badge/i18n-en%20·%20ro%20·%20fr%20·%20de%20·%20it-0a7bbb)

[What it does](#what-it-does) · [Requirements](#requirements) · [Install](#install) · [Configuration](#configuration)

<br>

<a href="media/readme/suggestions.png"><img src="media/readme/suggestions.png" alt="The suggestions window under the search box for the term oak: five products with a square picture, the name and the price per square metre or per piece, two of them with the old price struck through, a Load more button and a See all results link (demo data)" width="382"></a>

<sub>Suggestions for "oak": picture, name, price per unit of measure with the old price struck through, "Load more" and "See all results" (demo data).</sub>

</div>

---

## What it does

- **Suggestions while typing** on the storefront search box, products only, with "Load more" up to a limit you set (500 by default) and only while there is more to load, keyboard and screen-reader support. Below the minimum length nothing is requested. With the module off on a Store View, the theme's own suggestions come back.
- **Word-start matching**: "lumin" finds "Luminous". It also applies to the results page and the GraphQL `products(search:)` query, so every storefront search gives the same products.
- **Where to search, field by field**: name, SKU, description, short description, URL key, category names, the other searchable attributes and word-start matching each switch on or off, separately for the suggestions and the results page. The name always weighs ten times any other field, so the products with the term in their name come first.
- **Optional price** per box or per unit of measure (price divided by a quantity-per-box attribute), the old price struck through when discounted, and a square image.
- **Restrictions** by attribute values or by category, one for the suggestions and one for the results page, applied inside the search request so totals, pages and filter counters follow.
- **Optional blog posts** from SMCstylus_Blog, the ones linked to the matching products first.
- **Cacheable answers**: a GET request that Varnish or the full page cache keeps per Store View, term and page, and that follows the customer group and currency like a listing page.

## Requirements

- Magento Open Source / Adobe Commerce 2.4.6 or later (tested up to 2.4.6-p15; 2.4.7 and 2.4.8 checked against their source, see [Compatibility](#compatibility))
- PHP 8.1 – 8.4 (tested on 8.1 and 8.2)
- [SMCstylus_MainCore](https://github.com/smcstylus/magento2-main-core) 1.30.5 or later
- Optional: [SMCstylus_Blog](https://github.com/smcstylus/magento2-blog-on-steroids) for the blog posts
- A storefront theme built on Luma or Blank, which load their scripts with RequireJS and jQuery (tested on Porto 4.0.7, a Luma-based theme). The suggestion window extends Magento's own search box script (`Magento_Search/js/form-mini`) and is styled with LESS.
- Hyvä is not supported: it drops RequireJS, jQuery and LESS and ships its own search box, so the window would not load there. Hyvä support needs a separate compatibility module (an Alpine.js version of the window); the search, the restrictions and the endpoint would stay the same.
- Magento's native OpenSearch or Elasticsearch adapter: tested on OpenSearch 2.19 and on Elasticsearch 7.9.3. Third-party search engines such as Elasticsuite are not supported.

## Install

```bash
composer require smcstylus/module-product-search
bin/magento module:enable SMCstylus_ProductSearch
bin/magento setup:upgrade
bin/magento setup:di:compile              # production mode
bin/magento setup:static-content:deploy   # production mode
bin/magento indexer:reindex catalogsearch_fulltext
bin/magento cache:clean config layout full_page
```

<details>
<summary>Without Composer</summary>

Place the module under `app/code/SMCstylus/ProductSearch`, with Main Core installed, then run the same
commands from `module:enable` on, as the web-server user.

</details>

**First run:** the suggestions are on after installation, with no price and no restriction. Set them in
**Stores → Configuration → SMCstylus → Product Search**, for the whole shop or one Store View.

**Update:** `composer update smcstylus/module-product-search`, then `bin/magento setup:upgrade`,
`setup:di:compile` and `setup:static-content:deploy` (production mode) and `cache:clean config layout full_page`.

## Configuration

**Stores → Configuration → SMCstylus → Product Search** (every setting per Store View)

<a href="media/readme/settings.png"><img src="media/readme/settings.png" alt="The Product Search settings: General, Suggestions, Price, Suggestions restriction by attribute with five allowed product types, Results page restriction set to No restriction, and Blog (demo values)" width="900"></a>

<sub>All six groups; here the suggestions are restricted to five product types while the results page keeps every product (demo values).</sub>

| Group | Setting | Default |
| --- | --- | --- |
| General | Enabled | Yes |
| General | Minimum characters (2 to 10) | 3 |
| General | Also apply to the results page | Yes |
| Suggestions | Items per load (1 to 20) | 5 |
| Suggestions | Show "Load more", Show the image | Yes |
| Suggestions | Limit the suggestions | Yes |
| Suggestions | Maximum suggestions (200 to 10,000) | 500 |
| Suggestions | Image size (40, 56, 72, 96 px) | 56 |
| Price | Show the price | No |
| Price | Price unit: per box, or per unit of measure | Per box |
| Price | Quantity-per-box attribute, Unit label | empty |
| Suggestions: search in, Results page: search in | Name, SKU, Description, Short description, URL key, Other searchable attributes, Match the beginning of words | Yes |
| Suggestions: search in, Results page: search in | Category names | No |
| Suggestions restriction, Results page restriction | Mode: none, by attribute, by category, with the allowed values or categories | No restriction |
| Blog | Show blog posts (needs SMCstylus_Blog enabled) | No |

A "Search in" group with every field off is refused on save. A restriction by attribute with no values, by category with no categories, or with values of two attributes is refused on save. A price per unit of measure needs the quantity-per-box attribute.

The suggestions come in the order of the results page: relevance, and products that are out of stock last when Magento shows them.

### Good to know

- **A new restriction attribute needs a reindex.** The first time an attribute is used by a restriction, the module marks the Catalog Search index invalid. Until it is rebuilt, a restriction by that attribute matches no product, so what it restricts shows no results (never unrestricted ones). With the Magento cron running, the job `indexer_reindex_all_invalid` rebuilds it within about a minute; otherwise run `bin/magento indexer:reindex catalogsearch_fulltext`.
- **Locked or scripted settings.** When the settings are locked in `env.php` or `config.php`, or written without the admin Save (a script, a direct database write), the attribute may not be indexed and the restriction by it may not be applied. Run `bin/magento indexer:reindex catalogsearch_fulltext`, then `bin/magento cache:clean config`.
- **How "Search in" works.** With the module applied, it replaces Magento's match on the whole searchable text by one match per field switched on, the name weighing ten times any other field (Magento's own attribute search weights are not used then). Where the module does not apply (switched off, or "Also apply to the results page" set to No), the search stays native. The fields read when the search requests are built: a newly searchable attribute counts after `bin/magento cache:clean config`.
- **Category names need a reindex.** Magento does not make category names searchable; the module indexes them in a field of its own, only on the Store Views that switch "Category names" on (for the suggestions or the results page). Saving that switch in the admin marks the Catalog Search index invalid; until the reindex, the category names find nothing. On those Store Views the names also join Magento's native searchable text.
- **Caches after a settings change.** When the settings are saved in the admin, the cached suggestion answers are purged automatically (a cache tag of the module, purged from the built-in page cache and from Varnish). The minimum length, labels and image size are part of every page, so Magento also marks the Page Cache as invalid: refresh it in System > Cache Management when it asks, so pages pick up the new display settings. Settings written without the admin Save (a script, a direct database write) purge nothing: run `bin/magento cache:clean full_page`.
- **Cache lifetimes.** An answer with products is kept at most one hour, an empty one (no match, or the search engine failed) at most five minutes, so a new product shows up soon.

### Known limits

- The admin checks that a "Search in" group keeps one field on only when its "Name" field is saved for the scope (not left on "Use Default"); a group with nothing to search falls back to the native search.
- The category names come from the categories a product is assigned to (not their parents), including disabled ones; a renamed category is searched under its new name after the products are reindexed.
- A restriction by attribute that is inherited at a store scope with an empty option list is inactive there.
- A very large list of attribute options makes the settings page heavy to load.
- "Load more" never goes past 10,000 results (the result window of OpenSearch and Elasticsearch), even with the limit off; it stops at the last whole page inside it.

Settings, Help and About are under **SMCstylus Tools → Product Search**, each with its own ACL resource.

## Compatibility

Run for real on Magento 2.4.6-p15 with both search engines Magento supports:

| Search engine | PHP | What ran |
| --- | --- | --- |
| OpenSearch 2.19 | 8.1 | every CLI check of the module, the suggestions window in the browser, the results page |
| Elasticsearch 7.9.3 | 8.2 (CLI) | install, reindex, the suggestions and the results page on three store views, the window in the browser (desktop and 375 px) |

The module does not talk to the engine itself: it adds clauses to Magento's search request (a `match_phrase_prefix` match with Magento's own `prefix_search` analyzer, and a term filter on an integer field it indexes), and both adapters build the engine query with the same classes.

For 2.4.7 and 2.4.8 (PHP 8.3 and 8.4) the module was checked against the source of the tags, without a test install:

- `php -l` on every PHP file with PHP 8.1, 8.3 and 8.4: no error, no deprecation.
- The classes it hooks or uses are the same in 2.4.6, 2.4.7 and 2.4.8: `Magento\CatalogSearch\Model\Search\Request\ModifierInterface` and `ModifierComposite` (the `modifiers` argument), `Magento\Framework\Search\Search::search`, `Magento\Framework\Search\Request\Cleaner`, `Magento\Search\Api\SearchInterface`, the virtual type `additionalFieldsProviderForElasticsearch` (`fieldsProviders`), `Magento\AdvancedSearch\...\AdditionalFieldsProviderInterface`, the `analyzer` option of the match query, and `Magento_Search/js/form-mini`.
- What differs in 2.4.7 and 2.4.8 does not touch the module: the quick search request there matches the name by prefix instead of every field (the module's own clauses are added on top and use the same request and query names), `Cleaner` gets a state reset method, and the `Magento\Framework\Search\Request\Cleaner` rules the module relies on (unbound match queries and term filters are dropped) are unchanged.
- The out-of-stock ordering uses `Magento\InventoryCatalogApi\Model\SortableBySaleabilityInterface` only when the Inventory modules are enabled and it answers (identical in the Inventory releases of 2.4.6 to 2.4.8); with them disabled the suggestions stay in plain relevance order.

## Uninstall

```bash
bin/magento module:disable SMCstylus_ProductSearch
composer remove smcstylus/module-product-search
bin/magento setup:upgrade
bin/magento indexer:reindex catalogsearch_fulltext
bin/magento cache:clean config layout full_page
```

Left behind: the settings under `smc_productsearch/*`. The module has no tables; the reindex removes its
`smc_ps_attr_*` fields from the search index.

## Where things are

- **SMCstylus Tools → Product Search** — Settings, Help, About
- **Stores → Configuration → SMCstylus → Product Search**
- Suggestions endpoint: `GET /smcproductsearch/suggest/index?q=<term>&type=products|posts&p=<page>`

## Links

- Repository: <https://github.com/smcstylus/magento2-product-search>
- Changelog: [CHANGELOG.md](CHANGELOG.md)
- Issues: <https://github.com/smcstylus/magento2-product-search/issues>
- Packagist: <https://packagist.org/packages/smcstylus/module-product-search>

## License

MIT. See [LICENSE](LICENSE).

© Mihai-Călin SIMION · smcstylus@gmail.com · [www.smcstylus.com](https://www.smcstylus.com) · [github.com/smcstylus](https://github.com/smcstylus)
