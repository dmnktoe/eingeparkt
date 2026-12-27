# Hooks

[← README](../README.md)

Every filter and action the plugin offers. All names start with `fahrzeugsync_`.

## Filters

| Filter | Arguments | Use it to |
|---|---|---|
| `fahrzeugsync_slug` | `string $slug` | change the address of the archive and the vehicles (default `fahrzeuge`) |
| `fahrzeugsync_template` | `string $path, string $file` | point a template at a different file |
| `fahrzeugsync_theme_wrapper` | `array( $open, $close )` | wrap a page in the content container a classic theme expects |
| `fahrzeugsync_enqueue_styles` | `bool $enqueue` | switch off the bundled stylesheet |
| `fahrzeugsync_archive_per_page` | `int $per_page` | vehicles per archive page (default 12) |
| `fahrzeugsync_facets` | `array $facets` | add, remove or reorder the filter components; `icons` names the meta key whose value picks a facet's icon (`class_key`, `category_key`); `logos` shows the manufacturer logo of the chosen value in a dropdown (`make`) |
| `fahrzeugsync_facet_sorts` | `array $sorts` | change the sort orders on offer |
| `fahrzeugsync_price_rating_badges` | `string[] $keys` | choose which mobile.de price ratings are shown and filtered (default `VERY_GOOD_PRICE`, `GOOD_PRICE`, `REASONABLE_PRICE`); applied at import, so a change takes effect with the next full sync |
| `fahrzeugsync_price_reduced_days` | `int $days, int $post_id` | how long a price reduction is shown (default 30) |
| `fahrzeugsync_new_vehicle_days` | `int $days, int $post_id` | how long a vehicle counts as just arrived (default 7) |
| `fahrzeugsync_vehicle_signals` | `array $signals, int $post_id` | add, remove or reorder the badges of a vehicle; each is `array( 'label', 'type' )` and `type` becomes the class `fahrzeugsync-badge--<type>` |
| `fahrzeugsync_logo_url` | `string $url, string $make` | point a make at a different logo |
| `fahrzeugsync_emission_sticker_url` | `string $url, string $sticker` | point a sticker at a different file |
| `fahrzeugsync_jsonld` | `array $schema, array $data` | change the structured data before it is printed |
| `fahrzeugsync_social_meta` | `array $meta, array $data` | change the `og:` and `twitter:` tags |
| `fahrzeugsync_seo_output` | `bool $default, string $what` | switch `jsonld` or `social` output on or off |
| `fahrzeugsync_enquiry_recipients` | `string[] $to` | decide where an enquiry is sent |
| `fahrzeugsync_alert_recipients` | `string[] $to` | decide who is told when the sync stops |
| `fahrzeugsync_client_ip` | `string $ip` | read the visitor's address from a proxy header, for the enquiry rate limit |
| `fahrzeugsync_spam_words` | `string[] $words` | the words that mark an enquiry as spam |
| `fahrzeugsync_enquiry_spam` | `string $reason, array $data` | decide whether an enquiry is spam: a reason for yes, `''` for no |
| `fahrzeugsync_share_links` | `array $links, int $post_id, string $url, string $title` | add, remove or reorder the share buttons; each link is `array( 'label', 'url', 'icon' )` |
| `fahrzeugsync_merchant_row` | `array $row, int $post_id` | change a vehicle's line in the Google vehicle ads feed (column => value) |
| `fahrzeugsync_force_update_check` | `bool $forced` | make the next update check skip its cache |

## Actions

| Action | Arguments | Fires |
|---|---|---|
| `fahrzeugsync_run_finished` | `array $record` | when a run has ended and the lock is released — completed, stopped early or aborted (`error` is set then) |
| `fahrzeugsync_vehicle_stored` | `int $post_id, string $ad_id, string $mode` | after one vehicle is completely written — post, meta and images, which `save_post` cannot promise; `$mode` is `created` or `updated` |
| `fahrzeugsync_mail_sent` | `string\|string[] $to, string $subject` | after the plugin handed a message to `wp_mail()` and it was accepted |

## Examples

Show the price box of a vehicle page below a 100px fixed header, and use the
dealer's brand colour:

```css
.fahrzeugsync-scope {
	--fahrzeugsync-accent: #c8102e;
	--fahrzeugsync-sticky-top: 7rem;
}
```

Send enquiries about vans to a second address:

```php
add_filter( 'fahrzeugsync_enquiry_recipients', function ( $to ) {
	$vehicle = isset( $_POST['fahrzeugsync_vehicle'] ) ? (int) $_POST['fahrzeugsync_vehicle'] : 0;

	if ( $vehicle && 'Van' === get_post_meta( $vehicle, 'class_key', true ) ) {
		$to[] = 'transporter@example.com';
	}

	return $to;
} );
```

Post to a chat whenever a run ends with an error:

```php
add_action( 'fahrzeugsync_run_finished', function ( $record ) {
	if ( ! empty( $record['error'] ) ) {
		wp_remote_post( 'https://chat.example.com/hook', array(
			'body' => array( 'text' => 'Vehicle sync failed: ' . $record['error'] ),
		) );
	}
} );
```
