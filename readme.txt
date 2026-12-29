=== eingeparkt ===
Contributors: dmnktoe
Tags: mobile.de, vehicles, dealership, facetwp, contact form 7
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.0
Stable tag: 1.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Shows a car dealer's mobile.de vehicles on their own WordPress site.

== Description ==

eingeparkt copies a dealer's vehicles from mobile.de into WordPress and keeps
them up to date: new vehicles appear, changes are taken over, sold ones
disappear. It works with any theme.

* Automatic sync, every 5 minutes to once a day
* Vehicle overview with filters at `/fahrzeuge/`
* Vehicle pages with photos, key facts, equipment, consumption and CO₂ class
* Badges for the mobile.de price rating, reduced prices and new arrivals
* Enquiry form with spam protection; enquiries are also saved in WordPress
* Colours, corners and a light or dark scheme in the settings
* Blocks and shortcodes, e.g. `[vehicles]` and `[vehicle-filter]`
* Structured data and a feed for Google vehicle ads
* Works with Contact Form 7 and FacetWP
* English and German

You need access to the mobile.de Search API, which mobile.de sets up for the
dealer. The plugin is not affiliated with mobile.de.

== Installation ==

1. If another mobile.de plugin is active, deactivate it.
2. Upload `eingeparkt.zip` under **Plugins → Add New → Upload Plugin** and
   activate it.
3. Under **Vehicles → Overview & settings → Settings** enter the API username,
   password and seller ID from mobile.de.
4. Open the **Overview** tab and click **Import vehicles**.

The vehicles are at `/fahrzeuge/`. With several hundred vehicles, the first
import is best run on the command line: `wp wmds sync --full --all`

= Scheduling =

WP-Cron is triggered by page views, not by a clock. On a low-traffic site runs
are delayed considerably as a result. Recommended:

    define( 'DISABLE_WP_CRON', true );   // wp-config.php

plus a cron job at your host calling `wp cron event run --due-now` or
`wp-cron.php` every 15 minutes.

== Frequently Asked Questions ==

= Why are no vehicles being imported? =

"Test connection" on the settings screen states the reason in plain words. The
most common causes are a wrong seller ID, the Search API not being enabled for
the account, or the schedule never being triggered.

= A vehicle shows MANUAL_GEAR instead of a readable label. =

The labels come from mobile.de's reference data and are cached. If that fetch
failed, the raw key is used as a fallback. "Re-fetch reference data" fixes it.

= A make has no logo. =

Drop your own file into `wp-content/uploads/wmds-logos/`, named after the make,
e.g. `Tesla.png`. Case and special characters do not matter. Where mobile.de
and the file disagree on the name — "VW" against "Volkswagen" — either name
finds the file.

= Can I run the plugin in another language? =

German ships with the plugin. Source strings are English and translatable
through the `eingeparkt` text domain; for another language put a further
`.mo` file into `languages/`. The reference-data labels come from mobile.de in
the language you configure.

Note that labels are resolved at import time and stored in post meta, so a
language change takes effect after the next full sync.

The consumption disclaimer on the detail page is prescribed verbatim by the
Pkw-EnVKV, so the bundled German catalogue carries the statutory wording rather
than a translation of the English source.

== Changelog ==

= 1.1.1 =
* Fixed: ticks and selected options in the settings were hard to see in older
  WordPress versions.
* Fixed: on a phone, the field for the seller ID stuck out of its box.

= 1.1.0 =
* New look in the WordPress admin, with the blue parking sign in the menu.
* Easier to understand: the overview shows vehicles, new enquiries and the last
  update, and says what to do when something is wrong.
* Sync Settings is now called Overview & settings. Technical details moved to
  Help & technical.
* Fixed: the vehicle count under At a Glance showed a light bulb as its icon.

= 1.0.0 =
* First release of eingeparkt.
