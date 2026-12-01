# Changelog

All notable changes to Account Genius for WooCommerce are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project
follows [Semantic Versioning](https://semver.org/spec/v2.0.0.html). The `== Changelog ==` section of
`readme.txt` mirrors each entry and is published with the release on MDS.

## [3.0.2] - 2026-12-01

### Added

- Option to keep the top bar of the Canvas dashboard fixed on phones.
- Choice and order of the bottom bar buttons on phones.
- Dashboard metric cards as a swipeable carousel on phones.

### Changed

- Settings screens, feature dialogs and editor panels open from links in the address bar.
- Links, buttons and selects of the panel no longer show the theme's focus outline.
- The panel components of the add-on API drop the `Ag` prefix (`ui.Card`, `ui.UiNodeRenderer`).

### Deprecated

- The `Ag` names of the add-on API components (`ui.AgCard`, `ui.AgNodeRenderer`).

### Fixed

- Password reset links from the e-mail no longer show as invalid.
- The phone top bar no longer covers the start of the page.
- The switches of the layout editor show their labels.
- The version 2 import notice goes away once the tab icons are reviewed.

## [3.0.1] - 2026-11-30

### Added

- Phone number on registration (required, optional or not asked), without Joinotify.

### Changed

- Registration phones must include the country code.
- The WhatsApp registration setting moved to General.

## [3.0.0] - 2026-11-30

### Changed

- Rebuilt on a REST API with Vue.js panels and Tailwind CSS 4.
- Requires PHP 8.1 and WordPress 6.8.
- Version 2 settings migrate automatically.
- The panel always replaces My Account.
- Canvas is the default render mode.
- Own admin menu with Settings, Tools and License screens.
- Optional modules moved to a Features screen.
- Updates delivered through MDS.
- An active version 2 license is activated on MDS automatically.
- Default primary color meets WCAG AA contrast.
- Forms and accessibility follow Modern Web Guidance.

### Added

- Canvas and Classic render modes.
- Dashboard layout for Canvas and cards layout for Classic.
- App-like phone layout with tab bar and bottom sheets.
- Navigation groups, submenus, counters, badges and visibility conditions.
- Editable URL slugs for WooCommerce tabs.
- Dashboard widgets on a grid.
- Order filters, progress, tracking, documents and invoices.
- Custom order status presentation.
- Review requests for purchased products.
- Profile page with signed-in devices and personal data requests.
- Profile pictures converted to AVIF or WebP.
- Notifications, Ctrl K search and store announcements.
- Pages built from blocks.
- WooCommerce Subscriptions views.
- Account menu in the site header.
- Login, registration and password recovery screens.
- Sign in with Google.
- Sign in and WhatsApp confirmation through Joinotify.
- Visual customizer with presets, live preview and saved versions.
- Store brand taken from the site title, tagline, logo and icon.
- Custom SVG icon uploads.
- Account Genius block for block themes.
- Encrypted card vault that fills checkout card fields.
- WPML and Polylang support for tab texts.
- Cache plugin compatibility.
- PHP and JavaScript extension APIs for add-ons.
- pt_BR and es_ES translations.

### Security

- Security headers on the customer panel.

## [2.1.3] - 2025-02-14

- Maintenance release.

## [2.1.2] - 2024-07-14

### Changed

- Optimizations.
- Updated pt_BR, en_US and es_ES translations.

### Fixed

- Bug fixes.

## [2.1.1] - 2024-07-14

### Fixed

- Bug fixes.

## [2.1.0] - 2024-07-09

### Added

- Woodmart theme compatibility.
- Astra theme compatibility.

### Changed

- Visual icon library for tab icons.
- Optimizations.

### Fixed

- Tab priority after updates.

## [2.0.0] - 2024-05-03

### Added

- CSS class setting for tabs.

### Changed

- Optimizations.

### Fixed

- Bug fixes.

## [1.8.5] - 2024-04-06

### Added

- Clube M compatibility.

### Changed

- Optimizations.

### Fixed

- Bug fixes.

## [1.8.1] - 2024-03-02

### Changed

- New license verification server.

## [1.8.0] - 2024-01-24

### Added

- Custom tabs in the customer panel.
- Option to disable native WooCommerce tabs.

### Changed

- Optimizations.

### Fixed

- Bug fixes.

## [1.6.1] - 2023-12-11

### Fixed

- Bug fixes.

## [1.6.0] - 2023-11-20

### Added

- WooCommerce HPOS compatibility.

### Changed

- Optimizations.

### Fixed

- Bug fixes.

## [1.5.0] - 2023-10-12

### Fixed

- Bug fixes.

## [1.3.0] - 2023-07-11

### Changed

- Optimizations.

### Fixed

- Bug fixes.

## [1.2.0] - 2023-07-08

### Changed

- Optimizations.

### Fixed

- Bug fixes.

## [1.1.0] - 2023-07-04

### Changed

- Optimizations.

### Fixed

- Bug fixes.

## [1.0.0] - 2023-06-29

- Initial release.

[3.0.1]: https://github.com/meumouse/wc-account-genius/compare/v3.0.0...v3.0.1
[3.0.0]: https://github.com/meumouse/wc-account-genius/compare/v2.1.3...v3
[2.1.3]: https://github.com/meumouse/wc-account-genius/compare/v2.1.2...v2.1.3
[2.1.2]: https://github.com/meumouse/wc-account-genius/compare/v2.1.1...v2.1.2
[2.1.1]: https://github.com/meumouse/wc-account-genius/compare/v2.1.0...v2.1.1
[2.1.0]: https://github.com/meumouse/wc-account-genius/compare/v2.0.0...v2.1.0
[2.0.0]: https://github.com/meumouse/wc-account-genius/compare/v1.8.5...v2.0.0
[1.8.5]: https://github.com/meumouse/wc-account-genius/compare/v1.8.1...v1.8.5
[1.8.1]: https://github.com/meumouse/wc-account-genius/compare/v1.8.0...v1.8.1
[1.8.0]: https://github.com/meumouse/wc-account-genius/compare/v1.6.1...v1.8.0
[1.6.1]: https://github.com/meumouse/wc-account-genius/compare/v1.6.0...v1.6.1
