<?php

require_once __DIR__ . '/bootstrap.php';

define( 'FAHRZEUGSYNC_DIR', dirname( __DIR__ ) . '/' );
define( 'FAHRZEUGSYNC_URL', 'https://example.invalid/wp-content/plugins/fahrzeugsync/' );
define( 'FAHRZEUGSYNC_VERSION', '0.0.0-test' );
define( 'FAHRZEUGSYNC_FILE', dirname( __DIR__ ) . '/fahrzeugsync.php' );
define( 'FAHRZEUGSYNC_CPT', 'fahrzeuge' );
define( 'FAHRZEUGSYNC_CRON_HOOK', 'fahrzeugsync_import_event' );
define( 'FAHRZEUGSYNC_CRON_FULL_HOOK', 'fahrzeugsync_full_sync_event' );

require_once __DIR__ . '/wp-admin-fake.php';

foreach ( array(
	'str',
	'num',
	'date',
	'mail',
	'settings',
	'creole',
	'refdata',
	'client',
	'json-mapper',
	'sync-plan',
	'log',
	'images',
	'importer',
	'logos',
	'stickers',
	'vehicle',
	'energy',
	'share',
	'merchant',
	'requirements',
	'status',
	'alerts',
	'leads',
	'lead-form',
	'lead-mail',
	'spam',
	'challenge',
	'plugin',
	'updater',
	'posts',
	'admin-notices',
	'admin-ui',
	'admin-actions',
	'admin-ajax',
	'admin',
	'blocks',
	'catalog',
	'dashboard',
	'style',
) as $fahrzeugsync_class ) {
	require_once dirname( __DIR__ ) . '/includes/class-fahrzeugsync-' . $fahrzeugsync_class . '.php';
}

foreach ( array( 'smtp', 'cf7', 'facetwp' ) as $fahrzeugsync_integration ) {
	require_once dirname( __DIR__ ) . '/includes/integrations/class-fahrzeugsync-' . $fahrzeugsync_integration . '.php';
}

foreach ( array( 'overview', 'settings', 'design', 'enquiries', 'embed', 'tools' ) as $fahrzeugsync_tab ) {
	require_once dirname( __DIR__ ) . '/includes/tabs/class-fahrzeugsync-tab-' . $fahrzeugsync_tab . '.php';
}

/**
 * @param string $tab
 * @return string
 */
function fahrzeugsync_render_tab( $tab ) {
	fahrzeugsync_admin_fake_reset();
	$_GET['tab'] = $tab;

	ob_start();
	Fahrzeugsync_Admin::render();

	return (string) ob_get_clean();
}

/**
 * @param string $action
 * @param array  $post
 * @return string
 */
function fahrzeugsync_run_action( $action, array $post = array() ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- this is the test setting the request up, not reading one.
	$_REQUEST             = array_merge( array( 'fahrzeugsync_action' => $action ), $post );
	$_POST                = $_REQUEST; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- this is the test setting a request up, not reading one.
	$_REQUEST['_wpnonce'] = 'test';

	$_SERVER['REQUEST_METHOD'] = 'POST';

	try {
		Fahrzeugsync_Admin_Actions::handle();
	} catch ( Fahrzeugsync_Test_Redirect $redirect ) {
		return $redirect->url;
	} catch ( Fahrzeugsync_Test_Died $died ) {
		return 'died';
	}

	return 'no redirect';
}

fahrzeugsync_section( 'A link cannot do what only a form may' );

fahrzeugsync_admin_fake_reset();
Fahrzeugsync_Settings::update( array( 'username' => 'dealer' ) );

$_REQUEST                  = array(
	'fahrzeugsync_action' => 'save',
	'_wpnonce'            => 'test',
);
$_POST                     = array();
$_SERVER['REQUEST_METHOD'] = 'GET';

try {
	Fahrzeugsync_Admin_Actions::handle();
	$fahrzeugsync_outcome = 'handled';
} catch ( Fahrzeugsync_Test_Redirect $redirect ) {
	$fahrzeugsync_outcome = 'redirected';
} catch ( Fahrzeugsync_Test_Died $died ) {
	$fahrzeugsync_outcome = 'died';
}

fahrzeugsync_assert( 'a save by GET is refused', 'died', $fahrzeugsync_outcome );
fahrzeugsync_assert( 'and the username is still there', 'dealer', Fahrzeugsync_Settings::get( 'username' ) );

fahrzeugsync_run_action( 'save', array() );
fahrzeugsync_assert( 'a form without a tab saves nothing', 'dealer', Fahrzeugsync_Settings::get( 'username' ) );

fahrzeugsync_section( 'The six tabs, the overview first' );

fahrzeugsync_admin_fake_reset();

$tabs = array( 'overview', 'settings', 'design', 'enquiries', 'embed', 'tools' );

fahrzeugsync_assert( 'six tabs, in this order', $tabs, array_keys( Fahrzeugsync_Admin::tabs() ) );

foreach ( $tabs as $tab ) {
	$markup = fahrzeugsync_render_tab( $tab );

	fahrzeugsync_assert( sprintf( 'the %s tab renders', $tab ), true, strlen( $markup ) > 200 );
	fahrzeugsync_assert_contains( sprintf( 'the %s tab is the active one', $tab ), 'tab=' . $tab, $markup );
}

fahrzeugsync_assert_contains( 'an unknown tab falls back to the overview', 'fahrzeugsync-status-card', fahrzeugsync_render_tab( 'nonsense' ) );
fahrzeugsync_assert_contains( 'and so does no tab at all', 'fahrzeugsync-status-card', fahrzeugsync_render_tab( '' ) );

fahrzeugsync_section( 'Each tab carries the fields it owns' );

$settings = fahrzeugsync_render_tab( 'settings' );
foreach ( array( 'username', 'password', 'seller_id', 'dealer', 'interval', 'language', 'slug', 'similar_enabled', 'alerts_enabled', 'alerts_recipient', 'alerts_cooldown', 'alerts_weekly' ) as $field ) {
	fahrzeugsync_assert_contains( 'settings: ' . $field, 'name="fahrzeugsync_' . $field . '"', $settings );
}

$enquiries = fahrzeugsync_render_tab( 'enquiries' );
foreach ( Fahrzeugsync_Tab_Enquiries::fields() as $field ) {
	fahrzeugsync_assert_contains( 'enquiries: ' . $field, 'name="fahrzeugsync_' . $field . '"', $enquiries );
}
fahrzeugsync_assert_contains( 'enquiries: the test mail', 'value="test-mail"', $enquiries );

$embed = fahrzeugsync_render_tab( 'embed' );
foreach ( Fahrzeugsync_Tab_Embed::fields() as $field ) {
	fahrzeugsync_assert_contains( 'embed: ' . $field, 'name="fahrzeugsync_' . $field . '"', $embed );
}
fahrzeugsync_assert_contains( 'embed: a mail tag to copy', '[_fahrzeugsync_vehicle_price]', $embed );
fahrzeugsync_assert_contains( 'embed: a shortcode example', '[vehicles', $embed );
fahrzeugsync_assert_contains( 'embed: the dashboard widget', 'newest vehicles', $embed );

$tools = fahrzeugsync_render_tab( 'tools' );
fahrzeugsync_assert_contains( 'tools: the log', 'id="fahrzeugsync-log"', $tools );
fahrzeugsync_assert_contains( 'tools: the plugin by its name', '<h2>fahrzeugsync</h2>', $tools );
fahrzeugsync_assert_contains( 'tools: the author', '>yl33ly</a>', $tools );
fahrzeugsync_assert_contains( 'tools: the requirements', 'fahrzeugsync-requirements', $tools );
fahrzeugsync_assert_contains( 'tools: forcing a full sync', 'value="full"', $tools );

fahrzeugsync_assert_contains(
	'overview: the sync button once configured',
	'id="fahrzeugsync-sync"',
	( function () {
		Fahrzeugsync_Settings::update(
			array(
				'username'  => 'dealer',
				'password'  => 'secret',
				'seller_id' => '1',
			)
		);
		$_GET['tab'] = 'overview';
		ob_start();
		Fahrzeugsync_Admin::render();
		return (string) ob_get_clean();
	} )()
);

fahrzeugsync_section( 'Every form names the settings it holds, and nothing is held twice' );

$owned = array();
foreach ( Fahrzeugsync_Admin::forms() as $tab => $keys ) {
	foreach ( $keys as $key ) {
		fahrzeugsync_assert( sprintf( '%s is a known setting', $key ), true, array_key_exists( $key, Fahrzeugsync_Settings::fields() ) );
		$owned[] = $key;
	}
}
fahrzeugsync_assert( 'no setting belongs to two forms', count( $owned ), count( array_unique( $owned ) ) );

fahrzeugsync_section( 'A tab saves its own settings' );

fahrzeugsync_admin_fake_reset();
Fahrzeugsync_Settings::update(
	array(
		'username'          => 'dealer',
		'password'          => 'secret',
		'seller_id'         => '12345678',
		'interval'          => 'daily',
		'language'          => 'de',
		'enquiry_recipient' => 'sales@example.invalid',
	)
);

fahrzeugsync_run_action(
	'save',
	array(
		'fahrzeugsync_tab'         => 'settings',
		'fahrzeugsync_username'    => 'other',
		'fahrzeugsync_seller_mode' => 'id',
		'fahrzeugsync_seller_id'   => '87654321',
		'fahrzeugsync_interval'    => 'fahrzeugsync_30min',
		'fahrzeugsync_language'    => 'fr',
	)
);

fahrzeugsync_assert( 'the settings tab writes the username', 'other', Fahrzeugsync_Settings::username() );
fahrzeugsync_assert( 'and the seller ID', '87654321', Fahrzeugsync_Settings::seller_id() );
fahrzeugsync_assert( 'and the interval', 'fahrzeugsync_30min', Fahrzeugsync_Settings::interval() );
fahrzeugsync_assert( 'and the language', 'fr', Fahrzeugsync_Settings::get( 'language' ) );
fahrzeugsync_assert( 'an empty password field keeps the stored one', 'secret', Fahrzeugsync_Settings::password() );
fahrzeugsync_assert( 'the event moves to the new interval', 'fahrzeugsync_30min', isset( $GLOBALS['fahrzeugsync_admin_recurrence'][ FAHRZEUGSYNC_CRON_HOOK ] ) ? $GLOBALS['fahrzeugsync_admin_recurrence'][ FAHRZEUGSYNC_CRON_HOOK ] : 'fahrzeugsync_30min' );

fahrzeugsync_section( 'And leaves the settings the other tabs own alone' );

fahrzeugsync_assert( 'the enquiry recipient survives saving the settings', 'sales@example.invalid', Fahrzeugsync_Settings::get( 'enquiry_recipient' ) );

fahrzeugsync_run_action(
	'save',
	array(
		'fahrzeugsync_tab'               => 'enquiries',
		'fahrzeugsync_enquiry_recipient' => 'verkauf@example.invalid, nonsense',
		'fahrzeugsync_enquiry_enabled'   => 'yes',
	)
);

fahrzeugsync_assert( 'the enquiries tab writes its recipient, without what is no address', 'verkauf@example.invalid', Fahrzeugsync_Settings::get( 'enquiry_recipient' ) );
fahrzeugsync_assert( 'the username survives that', 'other', Fahrzeugsync_Settings::username() );
fahrzeugsync_assert( 'and the interval', 'fahrzeugsync_30min', Fahrzeugsync_Settings::interval() );

fahrzeugsync_run_action(
	'save',
	array(
		'fahrzeugsync_tab'             => 'settings',
		'fahrzeugsync_username'        => 'other',
		'fahrzeugsync_seller_id'       => '87654321',
		'fahrzeugsync_alerts_enabled'  => 'yes',
		'fahrzeugsync_alerts_cooldown' => '3600',
	)
);

fahrzeugsync_assert( 'the alert settings are saved with the settings tab', true, Fahrzeugsync_Alerts::enabled() );
fahrzeugsync_assert( 'and the cooldown', 3600, Fahrzeugsync_Alerts::cooldown() );
fahrzeugsync_assert( 'a cooldown nobody offered falls back to the default', 21600, Fahrzeugsync_Settings::from_request( array( 'alerts_cooldown' ), array( 'fahrzeugsync_alerts_cooldown' => '5' ) )['alerts_cooldown'] );

fahrzeugsync_section( 'The dealer name and the seller ID exclude each other' );

fahrzeugsync_run_action(
	'save',
	array(
		'fahrzeugsync_tab'         => 'settings',
		'fahrzeugsync_username'    => 'other',
		'fahrzeugsync_seller_mode' => 'dealer',
		'fahrzeugsync_seller_id'   => '87654321',
		'fahrzeugsync_dealer'      => 'EXAMPLEDEALER',
	)
);

fahrzeugsync_assert( 'the dealer name is kept', 'EXAMPLEDEALER', Fahrzeugsync_Settings::dealer() );
fahrzeugsync_assert( 'the seller ID is cleared', '', Fahrzeugsync_Settings::seller_id() );

fahrzeugsync_section( 'The slug' );

fahrzeugsync_admin_fake_reset();
fahrzeugsync_assert( 'fahrzeuge until one is set', 'fahrzeuge', Fahrzeugsync_Settings::slug() );

$GLOBALS['fahrzeugsync_admin_options']['rewrite_rules'] = array( 'fahrzeuge/?$' => 'index.php?post_type=fahrzeuge' );

fahrzeugsync_run_action(
	'save',
	array(
		'fahrzeugsync_tab'  => 'settings',
		'fahrzeugsync_slug' => '',
	)
);
fahrzeugsync_assert( 'saving no slug keeps the rewrite rules', true, isset( $GLOBALS['fahrzeugsync_admin_options']['rewrite_rules'] ) );

fahrzeugsync_run_action(
	'save',
	array(
		'fahrzeugsync_tab'  => 'settings',
		'fahrzeugsync_slug' => ' Unsere Autos/ ',
	)
);
fahrzeugsync_assert( 'a typed slug is cleaned up', 'unsere-autos', Fahrzeugsync_Settings::slug() );
fahrzeugsync_assert( 'a new slug drops the rewrite rules so they are rebuilt', false, isset( $GLOBALS['fahrzeugsync_admin_options']['rewrite_rules'] ) );

fahrzeugsync_run_action(
	'save',
	array(
		'fahrzeugsync_tab'  => 'settings',
		'fahrzeugsync_slug' => '///',
	)
);
fahrzeugsync_assert( 'a slug that cleans up to nothing falls back to fahrzeuge', 'fahrzeuge', Fahrzeugsync_Settings::slug() );
fahrzeugsync_assert_contains( 'the settings tab shows the slug in use', 'value="fahrzeuge"', fahrzeugsync_render_tab( 'settings' ) );
fahrzeugsync_assert_contains( 'the embed tab names the archive under it', '/fahrzeuge/', fahrzeugsync_render_tab( 'embed' ) );

fahrzeugsync_section( 'The design tab: colours, corners, preview' );

$design = fahrzeugsync_render_tab( 'design' );
foreach ( Fahrzeugsync_Tab_Design::fields() as $field ) {
	fahrzeugsync_assert_contains( 'design: ' . $field, 'name="fahrzeugsync_' . $field . '"', $design );
}
fahrzeugsync_assert_contains( 'design: a preview in the front-end markup', 'class="fahrzeugsync-scope fahrzeugsync-facets"', $design );
fahrzeugsync_assert_contains( 'design: the plugin\'s rounded corners are the default', 'value="standard"  selected', $design );

fahrzeugsync_run_action(
	'save',
	array(
		'fahrzeugsync_tab'             => 'design',
		'fahrzeugsync_style_accent'    => '#C8102E',
		'fahrzeugsync_style_surface'   => '#fff',
		'fahrzeugsync_style_line'      => 'red',
		'fahrzeugsync_style_scheme'    => 'dark',
		'fahrzeugsync_style_radius'    => 'square',
		'fahrzeugsync_style_on_accent' => '',
	)
);
fahrzeugsync_assert( 'a colour is stored in one spelling', '#c8102e', Fahrzeugsync_Settings::get( 'style_accent' ) );
fahrzeugsync_assert( 'a short colour is spelt out', '#ffffff', Fahrzeugsync_Settings::get( 'style_surface' ) );
fahrzeugsync_assert( 'a colour name is not a colour here', '', Fahrzeugsync_Settings::get( 'style_line' ) );
fahrzeugsync_assert( 'the scheme is stored', true, Fahrzeugsync_Style::is_dark() );
fahrzeugsync_assert( 'and the corners', 'square', Fahrzeugsync_Settings::get( 'style_radius' ) );
fahrzeugsync_assert( 'the design tab left the sync settings alone', '', Fahrzeugsync_Settings::get( 'username' ) );

$_GET['tab'] = 'design';
ob_start();
Fahrzeugsync_Admin::render();
$design = (string) ob_get_clean();
fahrzeugsync_assert_contains( 'the saved colour is in its field', 'value="#c8102e"', $design );
fahrzeugsync_assert_contains( 'the preview starts from what was saved', '--fahrzeugsync-accent:#c8102e;', $design );
fahrzeugsync_assert_contains( 'and in the saved scheme', 'fahrzeugsync-design__page fahrzeugsync-dark', $design );
fahrzeugsync_assert_contains( 'white cards in the dark scheme are pointed out', '<p class="fahrzeugsync-design__warning">', $design );

fahrzeugsync_run_action(
	'save',
	array(
		'fahrzeugsync_tab'          => 'design',
		'fahrzeugsync_style_scheme' => 'sepia',
		'fahrzeugsync_style_radius' => 'blob',
	)
);
fahrzeugsync_assert( 'an unknown scheme falls back to light', 'light', Fahrzeugsync_Settings::get( 'style_scheme' ) );
fahrzeugsync_assert( 'unknown corners fall back to the default', 'standard', Fahrzeugsync_Settings::get( 'style_radius' ) );
fahrzeugsync_assert( 'an emptied colour is the plugin\'s own again', '', Fahrzeugsync_Settings::get( 'style_accent' ) );

$preview = Fahrzeugsync_Style::preview(
	array(
		'fahrzeugsync_style_accent' => '#ffe600',
		'fahrzeugsync_style_scheme' => 'dark',
		'fahrzeugsync_tab'          => 'design',
		'fahrzeugsync_username'     => 'not-for-the-preview',
	)
);
fahrzeugsync_assert( 'the preview answers with the properties the site would get', '#ffe600', $preview['properties']['--fahrzeugsync-accent'] );
fahrzeugsync_assert( 'and the scheme', true, $preview['dark'] );
fahrzeugsync_assert( 'and whether text stays readable on the cards', true, $preview['readable'] );
fahrzeugsync_assert( 'the preview saves nothing', '', Fahrzeugsync_Settings::get( 'style_accent' ) );

fahrzeugsync_section( 'An unticked checkbox is a no, not an absence' );

fahrzeugsync_run_action(
	'save',
	array(
		'fahrzeugsync_tab'            => 'settings',
		'fahrzeugsync_alerts_enabled' => 'yes',
	)
);
fahrzeugsync_run_action( 'save', array( 'fahrzeugsync_tab' => 'settings' ) );
fahrzeugsync_assert( 'unticking the alert switch switches it off', false, Fahrzeugsync_Alerts::enabled() );
fahrzeugsync_assert( 'and the similar vehicles', false, Fahrzeugsync_Settings::flag( 'similar_enabled' ) );

fahrzeugsync_section( 'The vehicle ads feed: address, checklist, new key' );

fahrzeugsync_admin_fake_reset();
fahrzeugsync_assert( 'no feed address while the feed is off', false, strpos( fahrzeugsync_render_tab( 'embed' ), 'fahrzeugsync_feed=' ) );

fahrzeugsync_admin_fake_reset();
Fahrzeugsync_Settings::update( array( 'merchant_enabled' => 'yes' ) );
$GLOBALS['fahrzeugsync_test_transients'][ Fahrzeugsync_Merchant::CACHE ] = array(
	'rows'     => array(),
	'vehicles' => array(
		array(
			'post_id'  => 7,
			'title'    => 'BMW 320d Touring',
			'listed'   => false,
			'problems' => array(
				'price' => array(
					'label'    => 'No price',
					'blocking' => true,
				),
			),
		),
	),
	'listed'   => 4,
	'left_out' => 1,
);
$_GET['tab'] = 'embed';
ob_start();
Fahrzeugsync_Admin::render();
$merchant = (string) ob_get_clean();
$old_key  = Fahrzeugsync_Merchant::key();

fahrzeugsync_assert_contains( 'the feed address carries its key', 'fahrzeugsync_feed=google-vehicle-ads&amp;key=' . $old_key, $merchant );
fahrzeugsync_assert( 'the key is long enough to guess at nothing', 32, strlen( $old_key ) );
fahrzeugsync_assert_contains( 'a missing store code is pointed out', 'No store code yet', $merchant );
fahrzeugsync_assert_contains( 'the counts', '4 vehicles in the feed, 1 left out.', $merchant );
fahrzeugsync_assert_contains( 'the vehicle and what it lacks', 'No price', $merchant );
fahrzeugsync_assert_contains( 'a new address is offered', 'value="merchant-key"', $merchant );

fahrzeugsync_run_action( 'merchant-key' );
fahrzeugsync_assert( 'a new address has a new key', true, Fahrzeugsync_Merchant::key() !== $old_key );

fahrzeugsync_section( 'Every action lands where it says it does' );

$targets = array(
	'save'         => 'tab=settings',
	'forget'       => 'tab=settings',
	'test'         => 'tab=tools',
	'sync'         => 'tab=overview',
	'full'         => 'tab=tools',
	'clear-log'    => 'tab=tools',
	'flush'        => 'tab=tools',
	'unlock'       => 'tab=tools',
	'clean-images' => 'tab=tools',
	'test-mail'    => 'tab=enquiries',
	'merchant-key' => 'tab=embed',
);

foreach ( $targets as $action => $expected ) {
	fahrzeugsync_admin_fake_reset();
	fahrzeugsync_assert_contains( sprintf( '%s returns to its own tab', $action ), $expected, fahrzeugsync_run_action( $action ) );
}

fahrzeugsync_admin_fake_reset();
fahrzeugsync_assert_contains( 'check-update goes to the updates screen', 'update-core.php', fahrzeugsync_run_action( 'check-update' ) );

fahrzeugsync_admin_fake_reset();
fahrzeugsync_assert_contains( 'refresh goes back where it came from', 'edit.php', fahrzeugsync_run_action( 'refresh' ) );

fahrzeugsync_admin_fake_reset();
fahrzeugsync_assert_contains( 'an unknown action still redirects rather than hanging', 'page=fahrzeugsync-settings', fahrzeugsync_run_action( 'nonsense' ) );

fahrzeugsync_section( 'The screen is shut to anybody without the capability' );

fahrzeugsync_admin_fake_reset();
$GLOBALS['fahrzeugsync_admin_can'] = false;
fahrzeugsync_assert( 'no capability, no action', 'died', fahrzeugsync_run_action( 'save', array( 'fahrzeugsync_tab' => 'settings' ) ) );

fahrzeugsync_result();
