# Changelog

Format based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
versioning follows [Semantic Versioning](https://semver.org/).

## [Unreleased]

### Added
- **Licence key**: the new *Licence* tab activates a key, shows until when it
  runs and on how many sites it is in use, and leads to invoices and
  cancellation at Stripe.

### Changed
- **Updates need a licence.** Without one, WordPress still says that a new
  version exists but does not install it. Sync, vehicle pages, enquiries and
  every other function work without a key.
- The update check asks the licence server instead of GitHub. It sends the key,
  the address of the site and the plugin version.

## [1.0.0] – 2026-12-28

First release of eingeparkt.

### Added
- **Vehicles from mobile.de in WordPress**: new vehicles appear, changes are
  taken over, sold ones disappear.
- **Vehicle overview and vehicle pages** with filters, price badges and similar
  vehicles, in any theme.
- **Enquiries** by e-mail and in WordPress, with spam protection without a
  captcha.
- **Blocks and shortcodes** for vehicles on other pages.
- **Status in the admin bar** and an e-mail when the sync fails.
