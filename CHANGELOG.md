# Changelog

Format based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
versioning follows [Semantic Versioning](https://semver.org/).

## [1.1.0] – 2026-12-28

### Changed
- **Updates come from the WordPress plugin directory** once eingeparkt is listed
  there. The plugin no longer asks GitHub for new versions; until it is listed,
  install new versions by hand.
- **The logos of the makes are a separate download**, `make-logos.zip` in the
  release. Before you update, unpack it into `wp-content/uploads/wmds-logos/`,
  otherwise the makes are shown without a logo.

### Removed
- The *Check for updates* link in the plugins list and the
  `wmds_force_update_check` filter.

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
