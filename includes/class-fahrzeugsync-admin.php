<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fahrzeugsync_Admin {
	const PAGE  = Fahrzeugsync_Status::PAGE;
	const NONCE = Fahrzeugsync_Status::NONCE;

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_fahrzeugsync', array( 'Fahrzeugsync_Admin_Actions', 'handle' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_notices', array( 'Fahrzeugsync_Admin_Notices', 'global_notice' ) );

		add_action( 'wp_ajax_fahrzeugsync_test', array( 'Fahrzeugsync_Admin_Ajax', 'ajax_test' ) );
		add_action( 'wp_ajax_fahrzeugsync_sync', array( 'Fahrzeugsync_Admin_Ajax', 'ajax_sync' ) );
		add_action( 'wp_ajax_fahrzeugsync_dismiss', array( 'Fahrzeugsync_Admin_Ajax', 'ajax_dismiss' ) );
		add_action( 'wp_ajax_fahrzeugsync_style_preview', array( 'Fahrzeugsync_Admin_Ajax', 'ajax_style_preview' ) );

		add_filter( 'plugin_action_links_' . plugin_basename( FAHRZEUGSYNC_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function menu() {
		add_submenu_page(
			'edit.php?post_type=' . FAHRZEUGSYNC_CPT,
			'fahrzeugsync',
			__( 'Sync Settings', 'fahrzeugsync' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * @param array $links
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift(
			$links,
			sprintf(
				'<a href="%s">%s</a>',
				esc_url( Fahrzeugsync_Status::settings_url() ),
				esc_html__( 'Settings', 'fahrzeugsync' )
			)
		);

		$links[] = sprintf(
			'<a href="%s">%s</a>',
			esc_url( Fahrzeugsync_Status::action_url( 'check-update' ) ),
			esc_html__( 'Check for updates', 'fahrzeugsync' )
		);

		return $links;
	}

	/** @return bool */
	public static function on_page() {
		return isset( $_GET['page'] ) && self::PAGE === $_GET['page']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a screen check, not a state change.
	}

	public static function assets() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}

		wp_enqueue_style( 'fahrzeugsync-admin', FAHRZEUGSYNC_URL . 'assets/admin.css', array(), FAHRZEUGSYNC_VERSION );
		wp_enqueue_script( 'fahrzeugsync-admin', FAHRZEUGSYNC_URL . 'assets/admin.js', array(), FAHRZEUGSYNC_VERSION, true );
		wp_localize_script(
			'fahrzeugsync-admin',
			'fahrzeugsyncAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => current_user_can( 'manage_options' ) ? wp_create_nonce( self::NONCE ) : '',
				'i18n'    => array(
					'testing'    => __( 'Testing the connection…', 'fahrzeugsync' ),
					'starting'   => __( 'Starting…', 'fahrzeugsync' ),
					/* translators: 1: vehicles processed so far, 2: total to process. */
					'progress'   => __( '%1$d of %2$d vehicles processed', 'fahrzeugsync' ),
					'done'       => __( 'Sync finished.', 'fahrzeugsync' ),
					'failed'     => __( 'The request failed. The browser could not reach WordPress.', 'fahrzeugsync' ),
					/* translators: %1$d: HTTP status code. */
					'unexpected' => __( 'WordPress returned an unexpected response (HTTP %1$d). Your session may have expired; please reload the page and try again.', 'fahrzeugsync' ),
					/* translators: %1$d: number of vehicles still to be imported. */
					'unfinished' => __( '%1$d vehicles are still pending. The scheduled runs will continue processing.', 'fahrzeugsync' ),
				),
			)
		);

		if ( current_user_can( 'manage_options' ) ) {
			self::design_assets();
		}
	}

	private static function design_assets() {
		if ( ! self::on_page() || 'design' !== self::current_tab() ) {
			return;
		}

		$palette = Fahrzeugsync_Style::theme_palette();

		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'fahrzeugsync-preview', FAHRZEUGSYNC_URL . 'assets/fahrzeugsync.css', array(), FAHRZEUGSYNC_VERSION );
		wp_enqueue_script( 'fahrzeugsync-design', FAHRZEUGSYNC_URL . 'assets/admin-design.js', array( 'wp-color-picker' ), FAHRZEUGSYNC_VERSION, true );
		wp_localize_script(
			'fahrzeugsync-design',
			'fahrzeugsyncDesign',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( self::NONCE ),
				'palette' => $palette ? $palette : true,
			)
		);
	}

	/** @return array<string,string> */
	public static function tabs() {
		return array(
			'overview'  => __( 'Overview', 'fahrzeugsync' ),
			'settings'  => __( 'Settings', 'fahrzeugsync' ),
			'design'    => __( 'Design', 'fahrzeugsync' ),
			'enquiries' => __( 'Enquiries', 'fahrzeugsync' ),
			'embed'     => __( 'Embedding', 'fahrzeugsync' ),
			'tools'     => __( 'Tools & system', 'fahrzeugsync' ),
		);
	}

	/** @return array<string, string[]> */
	public static function forms() {
		return array(
			'settings'  => Fahrzeugsync_Tab_Settings::fields(),
			'design'    => Fahrzeugsync_Tab_Design::fields(),
			'enquiries' => Fahrzeugsync_Tab_Enquiries::fields(),
			'embed'     => Fahrzeugsync_Tab_Embed::fields(),
		);
	}

	/** @return string */
	private static function current_tab() {
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- navigation only.

		return array_key_exists( $tab, self::tabs() ) ? $tab : 'overview';
	}

	public static function render() {
		$status = Fahrzeugsync_Status::get();
		$tab    = self::current_tab();
		$new    = Fahrzeugsync_Leads::count_new();
		?>
		<div class="wrap fahrzeugsync-wrap">
			<h1><?php echo esc_html__( 'fahrzeugsync', 'fahrzeugsync' ); ?></h1>

			<?php Fahrzeugsync_Admin_Notices::render_notices(); ?>

			<nav class="nav-tab-wrapper wp-clearfix" aria-label="<?php esc_attr_e( 'Settings sections', 'fahrzeugsync' ); ?>">
				<?php foreach ( self::tabs() as $key => $label ) : ?>
					<a class="nav-tab <?php echo $key === $tab ? 'nav-tab-active' : ''; ?>"
						href="<?php echo esc_url( Fahrzeugsync_Status::settings_url( $key ) ); ?>">
						<?php echo esc_html( $label ); ?>
						<?php if ( 'enquiries' === $key && $new ) : ?>
							<span class="fahrzeugsync-tab-count"><?php echo esc_html( number_format_i18n( $new ) ); ?></span>
						<?php endif; ?>
					</a>
				<?php endforeach; ?>
			</nav>

			<div class="fahrzeugsync-tab-body">
				<?php
				if ( 'settings' === $tab ) {
					Fahrzeugsync_Tab_Settings::render( $status );
				} elseif ( 'design' === $tab ) {
					Fahrzeugsync_Tab_Design::render();
				} elseif ( 'enquiries' === $tab ) {
					Fahrzeugsync_Tab_Enquiries::render();
				} elseif ( 'embed' === $tab ) {
					Fahrzeugsync_Tab_Embed::render();
				} elseif ( 'tools' === $tab ) {
					Fahrzeugsync_Tab_Tools::render( $status );
				} else {
					Fahrzeugsync_Tab_Overview::render( $status );
				}
				?>
			</div>
		</div>
		<?php
	}
}
