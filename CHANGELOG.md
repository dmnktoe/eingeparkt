# Changelog

Format based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
versioning follows [Semantic Versioning](https://semver.org/).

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

### Coming from fahrzeugsync or wp-mobile-de-sync
- **eingeparkt replaces both, but is not offered as an update.** Back up the
  site, deactivate the old plugin, then install and activate this one.
- **Do not delete the old plugin on the *Plugins* screen**: that removes the
  settings both share. Delete its folder in `wp-content/plugins/` over FTP or the
  host's file manager, or leave it deactivated.
- Settings, credentials, vehicles, pictures, enquiries and price history are
  kept. Template overrides move to `eingeparkt/` in the theme.
