=== eingeparkt ===
Contributors: dmnktoe
Tags: car dealer, vehicles, inventory, cars, mobile.de
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.0
Stable tag: 1.1.0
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
dealer. The plugin is an independent project and not affiliated with, endorsed
by or sponsored by mobile.de. "mobile.de" is a trademark of its owner and only
names the source of the data here.

The source code is on [GitHub](https://github.com/dmnktoe/eingeparkt).

== External services ==

**mobile.de.** The plugin reads the dealer's own vehicles from mobile.de. It
cannot work without this service.

* Search API (`services.mobile.de/search-api`): on every sync, when an
  administrator tests the connection and when one vehicle is reloaded. Sent are
  the API username and password, the seller ID or dealer name, and the time of
  the last sync.
* Reference data (`services.mobile.de/refdata`): the labels for fuel, colour,
  transmission and so on, during a sync. Sent is the label language.
* Vehicle pictures: downloaded once per picture from the address mobile.de
  names, and then shown from your own site.

Nothing is sent before the API access is entered. As with every web request,
mobile.de sees the IP address of your server. No data about your visitors or
their enquiries is sent.
[Terms](https://www.mobile.de/en/service/agbIndex),
[privacy policy](https://www.mobile.de/service/privacypolicy?lang=de).

**Share buttons.** Unless switched off in the settings, vehicle pages carry
plain links to WhatsApp and Facebook. Nothing is loaded from there. Only when a
visitor clicks one does their browser open that service with the address of the
vehicle page, for WhatsApp also with its title.
WhatsApp: [terms](https://www.whatsapp.com/legal/terms-of-service),
[privacy policy](https://www.whatsapp.com/legal/privacy-policy).
Facebook: [terms](https://www.facebook.com/legal/terms),
[privacy policy](https://www.facebook.com/privacy/policy/).

== Installation ==

1. If another mobile.de plugin is active, deactivate it.
2. Install eingeparkt under **Plugins → Add New** and activate it.
3. Under **Vehicles → Sync Settings → Settings** enter the API username,
   password and seller ID from mobile.de.
4. Open the **Overview** tab and click **Sync now**.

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

= How do I show the logos of the makes? =

The logos belong to the manufacturers, so the plugin does not include any. Put
your files into `wp-content/uploads/wmds-logos/`, named after the make, e.g.
`Tesla.png`. Case and special characters do not matter. Where mobile.de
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

= 1.1.0 =
* Updates come from the WordPress plugin directory once eingeparkt is listed
  there. The plugin no longer asks GitHub for new versions.
* The logos of the makes are a separate download. Before you update, put them
  into `wp-content/uploads/wmds-logos/`, otherwise the makes are shown without a
  logo.

= 1.0.0 =
* First release of eingeparkt.
