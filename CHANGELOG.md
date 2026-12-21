# Changelog

All notable changes to `asimcreative/laravel-whatsapp-link` are documented in this file.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses [Semantic Versioning](https://semver.org/).

## [1.1.0] - 2026-12-21

### Fixed

- A trunk zero written in brackets after the country code, such as `+44 (0)7911 123456` or `+92 (0)300 1234567`, is now dropped. Before, only the brackets were removed, so the zero stayed in the number and the link pointed to a wrong number (`4407911123456`, `9203001234567`).
- `whatsapp:pk` ignored custom validation messages (passed to the validator, or a `validation.whatsapp` line in the application) and always showed the package text. Custom messages now win for both string rules, as the README says.
- The message of the `whatsapp` string rule was translated once, when the validator was first used, so it stayed in that language after the locale changed (queue workers, Octane). It now follows the current locale.
- Numbers copied from a contacts app or a web page were rejected because of characters nobody can see: direction marks around the number (`U+202A`, `U+202C`, `U+200E`), en dashes and non-breaking hyphens. They are now cleaned up before the number is checked.

### Added

- Numbers typed with Urdu or Arabic digits, such as `۰۳۰۰ ۱۲۳۴۵۶۷`, are accepted by links, the button and the validation rules.

## [1.0.1] - 2026-12-16

### Changed

- README: install instructions now add the GitHub repository as a Composer VCS repository first, because the package is not on Packagist yet.
- README: removed the Packagist version and download badges, which showed "not found".

## [1.0.0] - 2026-12-16

### Added

- `WhatsApp::link($phone, $message)` for `https://wa.me/{number}?text=...` links, with a configurable default number, share links without a number, and `/send` endpoints (`api.whatsapp.com`, `web.whatsapp.com`).
- `WhatsApp::tryLink()` that returns `null` instead of throwing for invalid numbers.
- Phone normalisation: Pakistani mobile numbers (`03XX`, `92`, `+92`, `0092`) to `92XXXXXXXXXX`, and any international number written with `+` or `00`, after stripping spaces, dashes, brackets and dots.
- RFC 3986 message encoding: UTF-8 for Urdu and emoji, `%20` for spaces, `%0A` for new lines (CRLF and CR normalised).
- Message templates in config with `:placeholder`, `:Placeholder` and `:PLACEHOLDER` replacement; `template()`, `templateLink()` and `fill()`.
- `<x-whatsapp::button />` Blade component: accessible link with an inline generic chat icon, new-tab hint for screen readers, icon-only mode with `aria-label`, slot or attribute label, optional inline styling, template support; renders nothing for an invalid number.
- `WhatsAppNumber` validation rule (with `pakistan()` / `pakistanOnly()`) and the `whatsapp` / `whatsapp:pk` string rule, with translatable messages.
- `whatsapp_link()` helper and `WhatsApp` facade.
- Support for Laravel 12 and 13 on PHP 8.2+.

[1.0.1]: https://github.com/asimcreative/laravel-whatsapp-link/releases/tag/v1.0.1
[1.0.0]: https://github.com/asimcreative/laravel-whatsapp-link/releases/tag/v1.0.0
