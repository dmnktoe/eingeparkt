# Website

[← README](../README.md)

<picture>
<source media="(max-width: 600px) and (prefers-color-scheme: dark)" srcset="screenshots/overview-phone-dark.jpg">
<source media="(max-width: 600px)" srcset="screenshots/overview-phone.jpg">
<source media="(prefers-color-scheme: dark)" srcset="screenshots/overview-dark.jpg">
<img src="screenshots/overview.jpg" alt="The vehicle overview as a parking lot: three cars in their bays, the fourth bay free again (illustration)" width="860">
</picture>

- [Pages](#pages)
- [Consumption and emissions](#consumption-and-emissions)
- [Gallery and sharing](#gallery-and-sharing)
- [Price badges](#price-badges)
- [Filtering](#filtering)
- [Shortcodes](#shortcodes)
- [Blocks](#blocks)
- [Styling](#styling)
- [Templates](#templates)
- [Logos and emission stickers](#logos-and-emission-stickers)
- [Search engines and social media](#search-engines-and-social-media)
- [Google vehicle ads](#google-vehicle-ads)
- [FacetWP](#facetwp)

## Pages

These pages exist as soon as the first vehicles are imported:

| Address | Shows |
|---|---|
| `/fahrzeuge/` | all vehicles, with filters |
| `/fahrzeuge/audi-a4-avant/` | one vehicle: photos, key facts, equipment, enquiry form, similar vehicles |
| the address of a sold vehicle | the overview with a note that the vehicle is gone |

You can change `/fahrzeuge/` under *Settings → Website → Address*. Old links are
not redirected.

**Similar vehicles** are of the same make first, then close in price (within 30
percent). You can switch them off under *Settings → Website*.

## Consumption and emissions

The vehicle page shows consumption, CO₂ emissions and CO₂ class in the form the
German Pkw-EnVKV has required since 2024, using the WLTP values entered at
mobile.de:

- **Petrol, diesel, gas:** combined consumption, the four WLTP phases, CO₂
  emissions and CO₂ class
- **Electric:** power consumption, range and CO₂ class
- **Plug-in hybrid:** weighted values, values with a discharged battery,
  electric range and both CO₂ classes

Energy costs, CO₂ costs and vehicle tax follow if the dealer entered them, then
the required note on the DAT guide. The most important values are also on every
card in the overview.

Missing values are left out. A vehicle without any has no such section, so
check at mobile.de that they are entered.

## Gallery and sharing

A click on a photo opens it full screen, with arrows, thumbnails and swiping.

Below the price are share buttons for WhatsApp, Facebook, e-mail and *Copy
link*. They are plain links and load nothing from other services. You can switch
them off under *Settings → Website*.

## Price badges

You can switch each of them off under *Settings → Website → Price signals*.

- **Price rating:** the rating mobile.de gives a price. Only *very good*, *good*
  and *fair* are shown, not *increased* or *high*.
- **Price reduced:** shown for 30 days after a price goes down, with the old
  price struck through.
- **Just arrived:** shown for the first seven days on mobile.de.

The struck-through price is the lowest of the 30 days before the reduction, as
§ 11 of the German Price Indication Ordinance (PAngV) requires. The plugin
therefore needs to have known the vehicle for 30 days. On a new site, the first
reductions appear after a month. If the price goes up again or the vehicle was
offline in between, the badge disappears.

If you use a page cache that does not notice updated posts, such as a CDN, let it
keep pages for a day at most. Otherwise badges stay longer than they should.

For developers: `WMDS_Vehicle::signals()`, `price_rating()` and
`previous_price()` return the values, and the [hooks](hooks.md) change which
badges are shown and for how long.

## Filtering

`/fahrzeuge/` has the filters built in. On other pages, use the block or the
shortcode:

```text
[vehicle-filter]
[vehicle-filter layout="sidebar" facets="make,price,fuel"]
[vehicles filters="yes" pagination="yes" posts_per_page="12"]
```

Visitors can filter by vehicle category, body type, make, model, condition, fuel,
transmission, colour, price rating, price, mileage, power and first
registration. They can also search, and sort by price, mileage, first
registration, power or newest.

- Only filters that offer a choice are shown. A dealer who sells only cars sees no
  vehicle category.
- Every option shows how many vehicles it finds. Options without a match are
  greyed out.
- The list updates without reloading the page. On a phone, the filters open full
  screen.
- The filters are part of the address, so a filtered list can be linked and
  bookmarked.
- Without JavaScript, the filters work as an ordinary form.

`[vehicle-count]` shows how many vehicles match, `[vehicle-count filtered="no"]`
how many there are in total.

## Shortcodes

| Shortcode | Shows |
|---|---|
| `[vehicles]` | a list or grid of vehicles |
| `[vehicle-filter]` | the filters |
| `[vehicle-count]` | the number of vehicles |
| `[vehicle-enquiry]` | the [enquiry form](enquiries.md) |
| `[vehicle-logo make="BMW" width="40"]` | the logo of a make |
| `[emission-sticker width="40"]` | the emission sticker of the current vehicle |

Options for `[vehicles]`:

| Option | Does |
|---|---|
| `posts_per_page` | how many vehicles |
| `orderby`, `order`, `meta_key` | the order |
| `columns` | 2, 3 or 4 |
| `layout` | `grid` or `list` |
| `pagination` | `yes` for page links |
| `filters` | `yes` for the filters above the list |
| `heading` | `h2`, `h3` or `h4` for the titles |
| any [vehicle field](sync.md#data-contract) | only vehicles with this value |

```text
[vehicles posts_per_page="6" orderby="date" order="DESC"]
[vehicles make="Audi" fuel="Diesel" interior_type="Teilleder"]
[vehicles make="BMW" filters="yes"]
```

The last one starts with BMW selected, and visitors can filter further.

## Blocks

In the block inserter under **eingeparkt**: *Vehicles*, *Vehicle filter*,
*Vehicle count* and *Vehicle enquiry*. They do the same as the shortcodes, with
the options in the sidebar.

## Styling

The font and text colour come from your theme. The rest you set in the plugin.

### The Design tab

*Vehicles → Sync Settings → Design* has a live preview:

| Setting | Changes |
|---|---|
| **Colour scheme** | light or dark; choose dark if your theme has a dark background |
| **Primary colour** | buttons, chosen filters, the price slider |
| **Text on the primary colour** | if empty, black or white, whichever is easier to read |
| **Cards and fields** | background of cards, filters, price box and form fields |
| **Borders** | outlines of cards and fields |
| **Corners** | from square to strongly rounded |

An empty colour keeps the default. If your theme has a colour palette, its
colours are offered too. With a page cache, clear it after saving.

### In CSS

```css
.wmds-scope {
	--wmds-accent: #c8102e;     /* buttons, active filters, slider */
	--wmds-on-accent: #fff;     /* text on the accent */
	--wmds-radius: 6px;         /* cards; -md and -sm for controls */
	--wmds-line: #d8d8d8;       /* borders */
	--wmds-surface: #fafafa;    /* cards and controls */
	--wmds-sticky-top: 7rem;    /* where the price box sticks below a fixed header */
}
```

If the Design tab wins over your CSS, use a more specific selector than
`.wmds-scope`. The class `wmds-dark` on a wrapper makes only that section dark.
The plugin does not follow the visitor's own dark mode, because your theme may
not either.

## Templates

To change the HTML, copy a file from the plugin's `templates/` folder into
`eingeparkt/` in your theme, preferably a child theme, and edit it there.

| File | Rendered for |
|---|---|
| `single-fahrzeuge.php` | the detail page |
| `archive-fahrzeuge.php` | the vehicle archive |
| `vehicle-list.php` | `[vehicles]` |
| `parts/vehicle-card.php` | one card, used by the last two |
| `parts/vehicle-gallery.php` | the photos on the detail page |
| `parts/vehicle-energy.php` | consumption, emissions, CO₂ class and costs on the detail page |
| `parts/share-buttons.php` | the share buttons on the detail page |
| `parts/price-rating.php` | the mobile.de price rating under a price; reads `$args['vehicle']` |
| `parts/filter-bar.php` | the filter components |
| `parts/enquiry-form.php` | the enquiry form |
| `parts/similar-vehicles.php` | similar vehicles at the end of the detail page |

- `parts/vehicle-card.php` reads `$args['heading']` (`h2` to `h4`) and
  `$args['warnings']`.
- `parts/filter-bar.php` gets everything from `WMDS_Facets`.
- Open a page template with `WMDS_Templates::header()` and close it with
  `WMDS_Templates::footer()`, not `get_header()` and `get_footer()`. Block themes
  have no `header.php`.
- If your theme needs its own container around the content, add it with
  `wmds_theme_wrapper`. Salient's is built in.

## Logos and emission stickers

The logos of the makes come from `wp-content/uploads/wmds-logos/`. For 32 makes,
from Abarth to Volvo, unpack `make-logos.zip` from the
[latest release](https://github.com/dmnktoe/eingeparkt/releases/latest) into that
folder. To add one, put a file named after the make there, for example `Tesla.png`.
Upper and lower case do not matter, and `VW` also finds `Volkswagen`.

The green, yellow and red emission stickers are included. The shortcode picks the
right one for the vehicle; `sticker="EMISSIONSSTICKER_GREEN"` sets it by hand.
In a template, `WMDS_Stickers::url()` and `$vehicle->emission_sticker_url()`
return the file.

## Search engines and social media

Every vehicle page describes the vehicle, price and dealer as structured data
(JSON-LD, `Car` and `Offer`), and the overview lists its vehicles as an
`ItemList`. Missing values are left out.

Shared links show the photo, title and price. If Yoast, Rank Math, SEOPress,
AIOSEO or The SEO Framework is active, that plugin handles this part.

## Google vehicle ads

Google can show your vehicles in Search with picture and price. For this the
plugin offers a feed for **Google Merchant Center**:

1. Switch it on under *Sync Settings → Embedding* and enter the
   store code from your Google Business Profile.
2. Copy the feed address shown there.
3. Add it in Merchant Center as a primary data source for vehicle ads, fetched
   daily.

In Germany and the rest of Europe vehicle ads are an open beta. Ask Google to
enable them for your account.

Below the address, a checklist shows which vehicles lack something:

- Without picture, price, make, model, year, mileage or colour, a vehicle is
  left out.
- Without a VIN, or without a CO₂ class on a new car, it is listed with a
  hint.

Only passenger cars are listed. The address contains a key because the feed
includes vehicle identification numbers, so do not publish it. *New feed address*
makes the old one stop working. If Google rejects a vehicle, Merchant Center
says why under *Products → Needs attention*. Developers can change a line with
`wmds_merchant_row`, for example for a store code per branch.

## FacetWP

You do not need FacetWP. If your site already uses it, the vehicle fields are in
its source list under **mobile.de**, the sort orders are available, and each
vehicle is indexed again after an import. You can switch the indexing off under
*Embedding*.
