# Changelog

## 1.0.2

### Changed

- Works with Infrangible AI Visibility 1.2 as well as 1.1.

## 1.0.1

### Fixed

- The conversion rate of the report was always written in English (for example "2.5 %"), next to the revenue in the
  format of the admin locale. It now has the format of the admin locale as well (for example "2,5 %" in German).

## 1.0.0

### Added

- Report Reports > Marketing > AI Traffic: visits, orders, conversion rate and revenue of visitors from ChatGPT,
  Perplexity, Copilot, Gemini and Claude, and the requests of the AI crawlers by page type, for 7 to 365 days and per
  store view.
- A script on the storefront recognizes visitors from AI assistants by referrer or `utm_source` and remembers the
  assistant in the session; their orders get the assistant in the column `ai_source`, shown in the order view and as
  filterable column of the order grid.
- AI crawlers from the list of Infrangible AI Visibility are counted before Magento's built-in page cache. The setting
  "Count Crawlers behind Varnish" (off by default) makes the generated VCL send AI crawlers past the Varnish cache, so
  that they are counted there as well.
- Translations into 24 locales, unit tests, README.
