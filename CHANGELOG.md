# Changelog

All notable changes to this module are documented in this file.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [1.2.1] - 2026-12-09

### Changed

- Author identity and contact details (name Mihai-Călin SIMION, smcstylus@gmail.com, www.smcstylus.com); single author.

## [1.2.0] - 2026-12-08

First public release, under the MIT licence. Needs SMCstylus Main Core 1.30.5 or later.

### Added
- Product-only suggestions while typing in the storefront search box: a square image (optional, preset
  sizes), the name and optionally the price, per box or per unit of measure, with the old price struck
  through when discounted. "Load more" inside the window, offered only while there is more to load and up
  to a limit you set (200 to 10,000 items for one term, default 500), a "See all results" button, keyboard
  navigation and screen-reader roles, nothing requested below the minimum length (2 to 10 characters,
  default 3).
- Word-start matching ("lumin" finds "Luminous") for the suggestions, the results page, the advanced
  search and GraphQL `products(search:)`.
- Two separate restrictions, by attribute values or by category: one for the suggestions, one for the
  results page (or the same one, with "Also apply to the results page"), applied inside the search
  request so totals, pages and filter counters follow.
- "Search in" settings for the suggestions and for the results page, each field Yes or No: name, SKU,
  description, short description, URL key, category names (indexed by the module), the other searchable
  attributes, and matching the beginning of words. The name weighs ten times any other field.
- Optional blog posts below the products, from SMCstylus_Blog, the posts linked to the matching products
  first.
- Cacheable GET answers (Varnish or the built-in page cache) with the cache tags of the products and posts
  shown; saving the settings purges them.
- Settings per Store View, Help and About pages, translations in English, Romanian, French, German and
  Italian.
- Tested on Magento 2.4.6-p15 with OpenSearch 2.19 and with Elasticsearch 7.9.3.
