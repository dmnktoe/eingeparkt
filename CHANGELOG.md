# Changelog

Format based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
versioning follows [Semantic Versioning](https://semver.org/).

## [Unreleased]

### Added
- **Licence key**: the new *Licence* tab activates a key, shows until when it
  runs and on how many sites it is in use, and leads to invoices and
  cancellation at Stripe.

### Changed
- **New look in the WordPress admin**: the menu entry and the admin bar show the
  blue parking sign, and the settings, the overview and the dashboard widget
  match the look of eingeparkt.
- **Easier to understand**: the overview shows the vehicles on the website, new
  enquiries and the last update, says what to do when something is wrong, and
  has the button for it. Technical details moved to *Help & technical*, and the
  texts do without jargon.
- *Sync Settings* is now called *Overview & settings*. The tab with the settings
  of the form is called *Enquiry form*, because the enquiries themselves are
  under *Vehicles → Enquiries*.
- **Updates need a licence.** Without one, WordPress still says that a new
  version exists but does not install it. Vehicles, enquiries and everything
  else work without a key.
- The update check asks the licence server instead of GitHub. It sends the key,
  the address of the site and the plugin version.

### Fixed
- The vehicle count under *At a Glance* on the dashboard showed a light bulb as
  its icon.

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
