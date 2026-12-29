<div align="center">

# eingeparkt

**Shows a car dealer's mobile.de vehicles on their own WordPress site.**

[![Release](https://img.shields.io/github/v/release/dmnktoe/eingeparkt?label=release&style=flat-square&color=000)](https://github.com/dmnktoe/eingeparkt/releases/latest)
[![CI](https://img.shields.io/github/actions/workflow/status/dmnktoe/eingeparkt/ci.yml?branch=main&label=CI&style=flat-square)](https://github.com/dmnktoe/eingeparkt/actions/workflows/ci.yml)
[![WordPress](https://img.shields.io/badge/WordPress-5.8%2B-000?style=flat-square)](https://wordpress.org/)
[![PHP](https://img.shields.io/badge/PHP-7.0%2B-000?style=flat-square)](https://www.php.net/)
[![License](https://img.shields.io/badge/license-GPL--2.0--or--later-000?style=flat-square)](https://www.gnu.org/licenses/gpl-2.0.html)

[Project page](https://dmnktoe.github.io/eingeparkt/) ·
[Download](https://github.com/dmnktoe/eingeparkt/releases/latest) ·
[Changelog](CHANGELOG.md) ·
[Documentation](#documentation)

<br>

<picture>
<source media="(max-width: 600px) and (prefers-color-scheme: dark)" srcset="docs/screenshots/cover-phone-dark.jpg">
<source media="(max-width: 600px)" srcset="docs/screenshots/cover-phone.jpg">
<source media="(prefers-color-scheme: dark)" srcset="docs/screenshots/cover-dark.jpg">
<img src="docs/screenshots/cover.jpg" alt="The eingeparkt wordmark with a parking sign for the p, above three cars in parking bays" width="860">
</picture>

</div>

<br>

eingeparkt is a WordPress plugin. It copies a dealer's vehicles from mobile.de
into WordPress and keeps them up to date: new vehicles appear, changes are
taken over, sold ones disappear. It works with any theme.

## Installation

1. Download `eingeparkt.zip` from the [latest release](https://github.com/dmnktoe/eingeparkt/releases/latest).
2. In WordPress, go to *Plugins → Add New → Upload Plugin*, choose the file and activate it.
3. Go to *Vehicles → Overview & settings → Settings* and enter the API username, password and seller ID from mobile.de.
4. Open the *Overview* tab and click *Import vehicles*.

That's it. The vehicles are at `/fahrzeuge/` on your site. With a
[licence key](docs/licence.md), updates arrive in WordPress like those of any
other plugin.

If another mobile.de plugin is active, deactivate it first.

## Requirements

- WordPress 5.8 or newer, PHP 7.0 or newer
- Access to the mobile.de Search API, which mobile.de sets up for the dealer

The *Help & technical* tab checks the server and tests the connection.

## Features

**[Always up to date](docs/sync.md)**
- **Automatic sync.** Every 5 minutes to once a day, as you choose.
- **Sold vehicles disappear.** Their old address leads to the overview instead of an error page.
- **Safe.** If mobile.de is down or sends nothing, your vehicles stay. If the sync stops, you can get an e-mail.

<p align="center"><picture>
<source media="(max-width: 600px) and (prefers-color-scheme: dark)" srcset="docs/screenshots/sync-phone-dark.jpg">
<source media="(max-width: 600px)" srcset="docs/screenshots/sync-phone.jpg">
<source media="(prefers-color-scheme: dark)" srcset="docs/screenshots/sync-dark.jpg">
<img src="docs/screenshots/sync.jpg" alt="One car, half on mobile.de and half on your site, with the same price on both sides (illustration)" width="860">
</picture></p>

**[Vehicle overview and vehicle pages](docs/website.md)**
- **Filters.** Make, model, price, mileage, fuel and more, each with the number of matching vehicles.
- **Vehicle page.** Photos, key facts, equipment, consumption and CO₂ class, similar vehicles and share buttons.
- **Price badges.** mobile.de price rating, reduced prices and new arrivals.
- **Your look.** Choose colours, corners and a light or dark scheme in the settings.
- **Found on Google.** Structured data for search engines and a feed for Google vehicle ads.

<p align="center"><picture>
<source media="(max-width: 600px) and (prefers-color-scheme: dark)" srcset="docs/screenshots/vehicle-phone-dark.jpg">
<source media="(max-width: 600px)" srcset="docs/screenshots/vehicle-phone.jpg">
<source media="(prefers-color-scheme: dark)" srcset="docs/screenshots/vehicle-dark.jpg">
<img src="docs/screenshots/vehicle.jpg" alt="A vehicle page: photo, price, key facts, CO₂ class and enquiry button (illustration)" width="860">
</picture></p>

**[Enquiries](docs/enquiries.md)**
- **A form on every vehicle page.** Enquiries arrive by e-mail and are also saved in WordPress.
- **Spam protection without a captcha.** Visitors have no puzzle to solve.
- **Contact Form 7.** Works with your existing form too.

<p align="center"><picture>
<source media="(max-width: 600px) and (prefers-color-scheme: dark)" srcset="docs/screenshots/enquiries-phone-dark.jpg">
<source media="(max-width: 600px)" srcset="docs/screenshots/enquiries-phone.jpg">
<source media="(prefers-color-scheme: dark)" srcset="docs/screenshots/enquiries-dark.jpg">
<img src="docs/screenshots/enquiries.jpg" alt="The enquiry form with its unnoticed spam check, and the stored enquiries (illustration)" width="860">
</picture></p>

**[Everything at a glance](docs/admin.md)**
- **Status in the admin bar.** You see right away whether the sync is running.
- **German included.** The plugin comes in English and German.

<p align="center"><picture>
<source media="(max-width: 600px) and (prefers-color-scheme: dark)" srcset="docs/screenshots/admin-phone-dark.jpg">
<source media="(max-width: 600px)" srcset="docs/screenshots/admin-phone.jpg">
<source media="(prefers-color-scheme: dark)" srcset="docs/screenshots/admin-dark.jpg">
<img src="docs/screenshots/admin.jpg" alt="The WordPress admin bar says the vehicles are up to date, above a car on the site (illustration)" width="860">
</picture></p>

## Blocks and shortcodes

To show vehicles on other pages, add a block from the *eingeparkt* group or use
a shortcode:

| Shortcode | Shows |
|---|---|
| `[vehicles]` | a list of vehicles |
| `[vehicle-filter]` | the filters |
| `[vehicle-count]` | the number of vehicles |
| `[vehicle-enquiry]` | the enquiry form |

For example, six Audis: `[vehicles make="Audi" posts_per_page="6"]`.
All options are in the [website docs](docs/website.md#shortcodes).

## Documentation

| | |
|---|---|
| [Sync](docs/sync.md) | how vehicles are updated, cron job, e-mail alerts, WP-CLI |
| [Website](docs/website.md) | pages, filters, shortcodes, blocks, design, templates |
| [Enquiries](docs/enquiries.md) | the form, spam, Contact Form 7, mail delivery |
| [Admin](docs/admin.md) | the settings and where to find what |
| [Licence](docs/licence.md) | the licence key and automatic updates |
| [Hooks](docs/hooks.md) | filters and actions for developers |
| [Development](docs/development.md) | code, tests, translations, releases |

## License

[GPL-2.0-or-later](https://www.gnu.org/licenses/gpl-2.0.html) ·
made by [yl33ly](https://yl33ly.dev)

<sub>Not affiliated with mobile.de.</sub>
