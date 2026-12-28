# Sync

[← README](../README.md)

<picture>
<source media="(max-width: 600px) and (prefers-color-scheme: dark)" srcset="screenshots/sync-phone-dark.jpg">
<source media="(max-width: 600px)" srcset="screenshots/sync-phone.jpg">
<source media="(prefers-color-scheme: dark)" srcset="screenshots/sync-dark.jpg">
<img src="screenshots/sync.jpg" alt="One car, half on mobile.de and half on your site, with the same price on both sides (illustration)" width="860">
</picture>

- [How it works](#how-it-works)
- [Scheduling](#scheduling)
- [Sold vehicles](#sold-vehicles)
- [When something goes wrong](#when-something-goes-wrong)
- [E-mail alerts](#e-mail-alerts)
- [WP-CLI](#wp-cli)
- [Data contract](#data-contract)
- [Known limits](#known-limits)

## How it works

Each run asks mobile.de for the vehicles that changed since the last run and
updates them in WordPress. It then compares the number of vehicles. If the
numbers differ, it reads the full list and removes what is gone. Once a day it
reads the full list anyway.

- Vehicles are saved in batches of 20. If some are left, the next batch follows
  a minute later.
- Pictures are downloaded once, up to 15 per vehicle.
- Edit vehicles at mobile.de, not in WordPress. The next change there overwrites
  what you typed here.

## Scheduling

Choose the interval under *Settings → Synchronisation*: every 5, 15 (the
default), 30 or 60 minutes, or once a day.

WordPress starts scheduled tasks only when somebody visits the site. If your
site has few visitors, set up a real cron job:

```php
// wp-config.php
define( 'DISABLE_WP_CRON', true );
```

```cron
*/15 * * * * cd /path/to/site && wp cron event run --due-now
```

A run counts as overdue when it is older than two intervals, but never before
six hours have passed.

## Sold vehicles

A vehicle that is no longer on mobile.de goes to the WordPress trash and its
pictures are deleted. Its old address leads to the overview, filtered by the
same make if there are any left, with a note that the vehicle is gone. If the
vehicle comes back, it gets its old address again.

So that no vehicle is removed by mistake, nothing is removed when

- the list from mobile.de was not read completely,
- mobile.de returned no vehicles at all, for example because of a wrong seller
  ID, or
- more than 30 percent of the vehicles would go. Up to three vehicles can
  always be removed.

Pictures left over from fahrzeugsync or wp-mobile-de-sync can be deleted under *Tools &
system → Maintenance*.

## When something goes wrong

- **mobile.de is down or reports an error:** the run stops and writes the reason
  to the log. Your vehicles stay as they are.
- **A vehicle could not be loaded:** the next run tries it again.
- **A picture could not be loaded:** it is tried in three runs, then skipped.
- **A run was killed by the server:** if the next one does not start, release the
  lock under *Tools & system*.

The log is under *Tools & system*.

## E-mail alerts

Switch them on under *Settings → Notifications about problems*. You get an
e-mail when a run fails or is overdue, and another when it works again. The
same problem is not reported again until one, six, twelve or 24 hours have
passed, as you choose.

You can also get a weekly summary. To check that your site can send mail, use
*Enquiries → Send a test mail*.

## WP-CLI

```text
wp wmds sync --full --all      full sync until nothing is left
wp wmds sync                   one run, changes only
wp wmds status                 schedule, last run, log
wp wmds test                   check the connection without writing
wp wmds flush-cache            load the mobile.de labels again
```

For several hundred vehicles, the first import is best run here: the command
line has no time limit.

## Data contract

For developers: vehicle data is stored as post meta. These names stay the same
within a major version:

- post type `fahrzeuge`; archive and vehicles under `/fahrzeuge/` (changeable)
- one meta key per vehicle property: `make`, `model`, `price_raw`, `mileage`,
  `firstRegistration` … and one for every equipment feature the feed sets
- `mobileAdId` links a post to its ad
- the price signals: `priceRating` (label), `priceRating_key` (`GOOD_PRICE` …)
  and `priceRating_badge` (the label, only for a rating worth showing);
  `creationDate` (the day the ad went online, `Y-m-d`); after a reduction
  `price_reference` / `price_reference_raw` (the lowest price of the 30 days
  before it) and `price_reduced` (its day). The prices the site has seen are
  kept in `_wmds_price_history`, apart from the keys a run rewrites; it
  starts afresh when a vehicle is removed or has no price
- consumption and emissions under their WLTP names: `emissionFuelConsumption_Combined`
  and its phases `_Inner`, `_Suburban`, `_Rural`, `_Outer`;
  `combinedPowerConsumption` and `powerConsumption_City` … `_Highway`;
  `weightedFuelConsumption`, `weightedPowerConsumption`,
  `emissionFuelConsumption_CO2`, `co2Class`, `emissionDischarged_CO2`,
  `co2Class_discharged`, `electricRange`, `electricRangeEaer`,
  `consumption_unit`; the costs as `energyCosts`, `fuelPrice`, `powerPrice`,
  `vehicleTax`, `co2Costs_low` / `_middle` / `_high` with their `co2Price_*`
- the raw mobile.de keys next to the labels where code needs them:
  `fuel_key`, `category_key`, `emissionClass_key`, and `vin`
- the same keys are FacetWP sources (`cf/make`, `cf/price_raw`, …) for a site
  that already uses it

Labels such as fuel or colour are saved with the vehicle. If you change the
label language, the change shows after the next full sync. After an update that
adds fields, all vehicles are read once more.

## Known limits

- mobile.de returns at most 2000 vehicles. With more, the log says so and
  nothing is removed.
- Use the seller ID. The dealer name from `home.mobile.de/NAME` works too, but
  mobile.de does not document it and may drop it.
- If a dealer enters no date for the general inspection, the entry for a new
  inspection (`newHuAu`) is shown instead.
