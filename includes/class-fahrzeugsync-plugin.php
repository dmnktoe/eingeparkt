<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fahrzeugsync_Plugin {
	/** @var string */
	private static $file = '';

	/** @param string $file */
	public static function boot( $file ) {
		self::$file = $file;

		register_activation_hook( $file, array( __CLASS__, 'activate' ) );
		register_deactivation_hook( $file, array( __CLASS__, 'deactivate' ) );

		Fahrzeugsync_Updater::init();

		add_action( 'init', array( 'Fahrzeugsync_Adminbar', 'init' ) );
		Fahrzeugsync_Alerts::init();

		if ( is_admin() ) {
			add_action( 'plugins_loaded', array( 'Fahrzeugsync_Admin', 'init' ) );
			add_action( 'plugins_loaded', array( 'Fahrzeugsync_Dashboard', 'init' ) );
			add_action( 'plugins_loaded', array( 'Fahrzeugsync_Posts', 'init' ) );
		}

		add_action( 'init', array( __CLASS__, 'load_textdomain' ) );
		add_action( 'init', array( __CLASS__, 'register_post_type' ) );
		add_action( 'init', array( __CLASS__, 'maybe_ensure_schedule' ), 20 );

		add_filter( 'use_block_editor_for_post_type', array( __CLASS__, 'classic_editor' ), 10, 2 );

		add_filter( 'cron_schedules', array( __CLASS__, 'cron_schedules' ) );
		add_action( FAHRZEUGSYNC_CRON_HOOK, array( __CLASS__, 'run_import' ) );
		add_action( Fahrzeugsync_Importer::FOLLOWUP_HOOK, array( __CLASS__, 'run_import' ) );
		add_action( FAHRZEUGSYNC_CRON_FULL_HOOK, array( __CLASS__, 'force_full_sync' ) );

		Fahrzeugsync_Images::init();
		Fahrzeugsync_Templates::init();
		Fahrzeugsync_Style::init();
		Fahrzeugsync_Removed::init();
		Fahrzeugsync_Facets::init();
		Fahrzeugsync_Blocks::init();
		Fahrzeugsync_Leads::init();
		Fahrzeugsync_Lead_Form::init();
		Fahrzeugsync_Challenge::init();
		Fahrzeugsync_Seo::init();
		Fahrzeugsync_Merchant::init();
		Fahrzeugsync_Smtp::init();

		add_action( 'plugins_loaded', array( 'Fahrzeugsync_Cf7', 'init' ) );
		add_action( 'plugins_loaded', array( 'Fahrzeugsync_Facetwp', 'init' ) );

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			require_once FAHRZEUGSYNC_DIR . 'includes/class-fahrzeugsync-cli.php';
		}
	}

	public static function load_textdomain() {
		load_plugin_textdomain( 'fahrzeugsync', false, dirname( plugin_basename( self::$file ) ) . '/languages' );
	}

	public static function register_post_type() {
		register_post_type(
			FAHRZEUGSYNC_CPT,
			array(
				'labels'             => array(
					'name'          => __( 'Vehicles', 'fahrzeugsync' ),
					'singular_name' => __( 'Vehicle', 'fahrzeugsync' ),
					'menu_name'     => __( 'Vehicles', 'fahrzeugsync' ),
					'all_items'     => __( 'All Vehicles', 'fahrzeugsync' ),
					'add_new'       => __( 'Add New', 'fahrzeugsync' ),
					'add_new_item'  => __( 'Add New Vehicle', 'fahrzeugsync' ),
					'edit_item'     => __( 'Edit Vehicle', 'fahrzeugsync' ),
					'view_item'     => __( 'View Vehicle', 'fahrzeugsync' ),
					'search_items'  => __( 'Search Vehicles', 'fahrzeugsync' ),
					'not_found'     => __( 'No vehicles found', 'fahrzeugsync' ),
				),
				'public'             => true,
				'publicly_queryable' => true,
				'show_ui'            => true,
				'show_in_menu'       => true,
				'query_var'          => true,
				'rewrite'            => array(
					'slug'       => Fahrzeugsync_Settings::slug(),
					'with_front' => false,
				),
				'capability_type'    => 'post',
				'has_archive'        => true,
				'hierarchical'       => false,
				'menu_position'      => 25,
				'menu_icon'          => 'dashicons-car',
				'supports'           => array( 'title', 'editor', 'thumbnail', 'custom-fields' ),
				'show_in_rest'       => true,
			)
		);
	}

	/**
	 * @param bool   $use
	 * @param string $post_type
	 * @return bool
	 */
	public static function classic_editor( $use, $post_type ) {
		return FAHRZEUGSYNC_CPT === $post_type ? false : $use;
	}

	/**
	 * @param array $schedules
	 * @return array
	 */
	public static function cron_schedules( $schedules ) {
		foreach ( array( 5, 15, 30, 60 ) as $minutes ) {
			$key = 'fahrzeugsync_' . $minutes . 'min';
			if ( ! isset( $schedules[ $key ] ) ) {
				$schedules[ $key ] = array(
					'interval' => $minutes * 60,
					/* translators: %d: number of minutes between sync runs. */
					'display'  => sprintf( __( 'Every %d minutes (fahrzeugsync)', 'fahrzeugsync' ), $minutes ),
				);
			}
		}

		return $schedules;
	}

	public static function run_import() {
		if ( ! Fahrzeugsync_Settings::is_configured() ) {
			return;
		}

		$importer = new Fahrzeugsync_Importer();
		$importer->run();
	}

	public static function force_full_sync() {
		delete_option( Fahrzeugsync_Importer::OPT_WATERMARK );
	}

	public static function activate() {
		self::register_post_type();
		flush_rewrite_rules();

		self::ensure_schedule();
	}

	public static function deactivate() {
		wp_clear_scheduled_hook( FAHRZEUGSYNC_CRON_HOOK );
		wp_clear_scheduled_hook( Fahrzeugsync_Importer::FOLLOWUP_HOOK );
		wp_clear_scheduled_hook( FAHRZEUGSYNC_CRON_FULL_HOOK );
		Fahrzeugsync_Alerts::unschedule();
		delete_transient( Fahrzeugsync_Importer::LOCK );
		flush_rewrite_rules();
	}

	public static function ensure_schedule() {
		if ( ! wp_next_scheduled( FAHRZEUGSYNC_CRON_HOOK ) ) {
			wp_schedule_event( time() + 60, Fahrzeugsync_Settings::interval(), FAHRZEUGSYNC_CRON_HOOK );
		}
		if ( ! wp_next_scheduled( FAHRZEUGSYNC_CRON_FULL_HOOK ) ) {
			wp_schedule_event( time() + 300, 'daily', FAHRZEUGSYNC_CRON_FULL_HOOK );
		}

		Fahrzeugsync_Alerts::schedule();
	}

	public static function maybe_ensure_schedule() {
		if ( is_admin() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			self::ensure_schedule();
		}
	}

	public static function resync_schedule() {
		$wanted = Fahrzeugsync_Settings::interval();

		if ( wp_get_schedule( FAHRZEUGSYNC_CRON_HOOK ) === $wanted ) {
			return;
		}

		wp_clear_scheduled_hook( FAHRZEUGSYNC_CRON_HOOK );
		wp_schedule_event( time() + 60, $wanted, FAHRZEUGSYNC_CRON_HOOK );
	}
}
