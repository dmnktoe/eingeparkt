<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fahrzeugsync_Dashboard {
	const WIDGET = 'fahrzeugsync_latest_vehicles';
	const OPTION = 'fahrzeugsync_dashboard';

	const MIN_ITEMS = 1;
	const MAX_ITEMS = 20;

	public static function init() {
		add_action( 'wp_dashboard_setup', array( __CLASS__, 'register' ) );
		add_filter( 'dashboard_glance_items', array( __CLASS__, 'glance' ) );
	}

	public static function register() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}

		wp_add_dashboard_widget(
			self::WIDGET,
			__( 'fahrzeugsync — newest vehicles', 'fahrzeugsync' ),
			array( __CLASS__, 'render' ),
			array( __CLASS__, 'configure' )
		);
	}

	/** @return array{count:int,orderby:string} */
	public static function options() {
		$stored = get_option( self::OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();

		$count = isset( $stored['count'] ) ? (int) $stored['count'] : 5;
		$count = max( self::MIN_ITEMS, min( self::MAX_ITEMS, $count ) );

		$orderby = isset( $stored['orderby'] ) ? (string) $stored['orderby'] : 'date';
		if ( ! array_key_exists( $orderby, self::orders() ) ) {
			$orderby = 'date';
		}

		return array(
			'count'   => $count,
			'orderby' => $orderby,
		);
	}

	/** @return array<string,string> */
	private static function orders() {
		return array(
			'date'     => __( 'Newest import first', 'fahrzeugsync' ),
			'modified' => __( 'Most recently changed first', 'fahrzeugsync' ),
			'price'    => __( 'Most expensive first', 'fahrzeugsync' ),
		);
	}

	public static function configure() {
		if ( current_user_can( 'manage_options' ) && isset( $_POST[ self::WIDGET ] ) && is_array( $_POST[ self::WIDGET ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- wp_dashboard_setup verifies the dashboard nonce before calling the control callback.
			$submitted = wp_unslash( $_POST[ self::WIDGET ] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- both members are sanitised below.

			update_option(
				self::OPTION,
				array(
					'count'   => isset( $submitted['count'] ) ? (int) $submitted['count'] : 5,
					'orderby' => isset( $submitted['orderby'] ) ? sanitize_key( $submitted['orderby'] ) : 'date',
				),
				false
			);
		}

		$options = self::options();
		?>
		<p>
			<label for="fahrzeugsync-widget-count"><?php esc_html_e( 'Number of vehicles', 'fahrzeugsync' ); ?></label>
			<input type="number" class="small-text" id="fahrzeugsync-widget-count"
				name="<?php echo esc_attr( self::WIDGET ); ?>[count]"
				min="<?php echo esc_attr( self::MIN_ITEMS ); ?>"
				max="<?php echo esc_attr( self::MAX_ITEMS ); ?>"
				value="<?php echo esc_attr( $options['count'] ); ?>">
		</p>
		<p>
			<label for="fahrzeugsync-widget-orderby"><?php esc_html_e( 'Sort by', 'fahrzeugsync' ); ?></label>
			<select id="fahrzeugsync-widget-orderby" name="<?php echo esc_attr( self::WIDGET ); ?>[orderby]">
				<?php foreach ( self::orders() as $key => $label ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $options['orderby'], $key ); ?>>
						<?php echo esc_html( $label ); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</p>
		<div class="fahrzeugsync-widget-guide">
			<p class="description">
				<?php esc_html_e( 'On the site: blocks under fahrzeugsync, or shortcodes such as [vehicles] and [vehicle-filter].', 'fahrzeugsync' ); ?>
			</p>
			<?php if ( current_user_can( 'manage_options' ) ) : ?>
				<p>
					<a href="<?php echo esc_url( Fahrzeugsync_Status::settings_url( 'embed' ) ); ?>">
						<?php esc_html_e( 'Usage guide', 'fahrzeugsync' ); ?>
					</a>
				</p>
			<?php endif; ?>
		</div>
		<?php
	}

	public static function render() {
		$options = self::options();

		self::render_status();

		$vehicles = self::query( $options['count'], $options['orderby'] );

		if ( ! $vehicles ) {
			echo '<p class="fahrzeugsync-widget-empty">' . esc_html__( 'No vehicles yet.', 'fahrzeugsync' ) . '</p>';
			self::render_footer();
			return;
		}

		echo '<ul class="fahrzeugsync-widget-list">';
		foreach ( $vehicles as $post_id ) {
			self::render_item( (int) $post_id );
		}
		echo '</ul>';

		self::render_footer();
	}

	private static function render_status() {
		$status = Fahrzeugsync_Status::get();

		printf(
			'<p class="fahrzeugsync-widget-status fahrzeugsync-sev-bg-%s"><span class="fahrzeugsync-bar-dot fahrzeugsync-sev-%s" aria-hidden="true"></span> <strong>%s</strong>',
			esc_attr( $status['severity'] ),
			esc_attr( $status['severity'] ),
			esc_html( $status['label'] )
		);

		if ( $status['last_ts'] ) {
			printf(
				' <span class="fahrzeugsync-muted" title="%s">',
				esc_attr( Fahrzeugsync_Status::local_time( $status['last_ts'] ) )
			);
			printf(
				/* translators: %s: how long ago the last run was, e.g. "12 mins ago". */
				esc_html__( 'last run %s', 'fahrzeugsync' ),
				esc_html( Fahrzeugsync_Status::relative_time( $status['last_ts'] ) )
			);
			echo '</span>';
		}

		echo '</p>';

		if ( current_user_can( 'manage_options' ) && Fahrzeugsync_Status::is_actionable( $status['level'] ) ) {
			printf(
				'<p class="fahrzeugsync-widget-hint">%s <a href="%s">%s</a></p>',
				esc_html( $status['explanation'] ),
				esc_url( Fahrzeugsync_Status::settings_url( 'overview' ) ),
				esc_html__( 'Open sync settings', 'fahrzeugsync' )
			);
		}
	}

	/**
	 * @param int    $count
	 * @param string $orderby
	 * @return int[]
	 */
	private static function query( $count, $orderby ) {
		$args = array(
			'post_type'              => FAHRZEUGSYNC_CPT,
			'post_status'            => 'publish',
			'posts_per_page'         => $count,
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
			'order'                  => 'DESC',
		);

		if ( 'price' === $orderby ) {
			$args['meta_key'] = 'price_raw'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- an admin widget capped at 20 rows.
			$args['orderby']  = 'meta_value_num';
		} else {
			$args['orderby'] = $orderby;
		}

		return get_posts( $args );
	}

	/** @param int $post_id */
	private static function render_item( $post_id ) {
		$vehicle = new Fahrzeugsync_Vehicle( $post_id );
		$edit    = get_edit_post_link( $post_id );

		$facts = array_filter(
			array(
				$vehicle->price(),
				$vehicle->mileage(),
				$vehicle->first_registration(),
				$vehicle->get( 'fuel' ),
			)
		);

		echo '<li class="fahrzeugsync-widget-item">';

		echo '<span class="fahrzeugsync-widget-thumb">';
		if ( has_post_thumbnail( $post_id ) ) {
			echo get_the_post_thumbnail( $post_id, array( 80, 60 ), array( 'loading' => 'lazy' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress builds and escapes the tag.
		} else {
			echo '<span class="fahrzeugsync-widget-thumb-empty dashicons dashicons-car" aria-hidden="true"></span>';
		}
		echo '</span>';

		echo '<span class="fahrzeugsync-widget-body">';
		printf(
			'<a class="fahrzeugsync-widget-title" href="%s">%s</a>',
			esc_url( $edit ? $edit : get_permalink( $post_id ) ),
			esc_html( get_the_title( $post_id ) )
		);
		if ( $facts ) {
			echo '<span class="fahrzeugsync-widget-facts">' . esc_html( implode( ' · ', $facts ) ) . '</span>';
		}
		echo '</span>';

		echo '</li>';
	}

	private static function render_footer() {
		echo '<p class="fahrzeugsync-widget-footer">';

		printf(
			'<a href="%s">%s</a>',
			esc_url( Fahrzeugsync_Status::list_url() ),
			esc_html__( 'All vehicles', 'fahrzeugsync' )
		);

		if ( current_user_can( 'manage_options' ) ) {
			printf(
				' <span class="fahrzeugsync-muted">|</span> <a href="%s">%s</a>',
				esc_url( Fahrzeugsync_Status::settings_url() ),
				esc_html__( 'Sync settings', 'fahrzeugsync' )
			);
			printf(
				' <span class="fahrzeugsync-muted">|</span> <a href="%s">%s</a>',
				esc_url( Fahrzeugsync_Status::settings_url( 'embed' ) ),
				esc_html__( 'Blocks & shortcodes', 'fahrzeugsync' )
			);
		}

		echo '</p>';
	}

	/**
	 * @param string[] $items
	 * @return string[]
	 */
	public static function glance( $items ) {
		$count = Fahrzeugsync_Status::count();

		$text = sprintf(
			/* translators: %s: number of vehicles, already formatted. */
			_n( '%s Vehicle', '%s Vehicles', $count, 'fahrzeugsync' ),
			number_format_i18n( $count )
		);

		$items[] = current_user_can( 'edit_posts' )
			? sprintf( '<a class="fahrzeugsync-glance" href="%s">%s</a>', esc_url( Fahrzeugsync_Status::list_url() ), esc_html( $text ) )
			: sprintf( '<span class="fahrzeugsync-glance">%s</span>', esc_html( $text ) );

		return $items;
	}
}
