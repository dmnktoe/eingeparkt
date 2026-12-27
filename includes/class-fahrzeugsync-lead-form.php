<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fahrzeugsync_Lead_Form {
	const NONCE  = 'fahrzeugsync_enquiry';
	const ACTION = 'fahrzeugsync_enquiry';
	const SCRIPT = 'fahrzeugsync-enquiry';

	const STATE = 'fahrzeugsync_lead_form_';
	const RATE  = 'fahrzeugsync_lead_rate_';

	const STATE_TTL = 900;
	const RATE_TTL  = 3600;
	const RATE_MAX  = 5;

	const MIN_SECONDS = 3;

	const MAX_MESSAGE = 5000;
	const MIN_MESSAGE = 10;
	const MAX_FIELD   = 100;
	const MAX_PHONE   = 40;

	public static function init() {
		add_shortcode( 'vehicle-enquiry', array( __CLASS__, 'shortcode' ) );

		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle' ) );
		add_action( 'admin_post_nopriv_' . self::ACTION, array( __CLASS__, 'handle' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_on_vehicle' ) );
	}

	/**
	 * @param array $data
	 * @param bool  $consent_required
	 * @return array<string, string>
	 */
	public static function validate( array $data, $consent_required = false ) {
		$errors = array();

		$name = isset( $data['name'] ) ? trim( (string) $data['name'] ) : '';
		if ( '' === $name ) {
			$errors['name'] = __( 'Please tell us your name.', 'fahrzeugsync' );
		} elseif ( self::length( $name ) > self::MAX_FIELD ) {
			$errors['name'] = __( 'That name is too long.', 'fahrzeugsync' );
		}

		$email = isset( $data['email'] ) ? trim( (string) $data['email'] ) : '';
		if ( '' === $email ) {
			$errors['email'] = __( 'Please enter an e-mail address so that we can reply.', 'fahrzeugsync' );
		} elseif ( ! is_email( $email ) ) {
			$errors['email'] = __( 'Please enter a valid e-mail address.', 'fahrzeugsync' );
		}

		$phone = isset( $data['phone'] ) ? trim( (string) $data['phone'] ) : '';
		if ( '' !== $phone && ( self::length( $phone ) > self::MAX_PHONE || ! preg_match( '/^[0-9 +()\/-]+$/', $phone ) ) ) {
			$errors['phone'] = __( 'Please enter a valid phone number.', 'fahrzeugsync' );
		}

		$message = isset( $data['message'] ) ? trim( (string) $data['message'] ) : '';
		if ( '' === $message ) {
			$errors['message'] = __( 'Please enter a message.', 'fahrzeugsync' );
		} elseif ( self::length( $message ) < self::MIN_MESSAGE ) {
			$errors['message'] = __( 'Please enter a more detailed message.', 'fahrzeugsync' );
		} elseif ( self::length( $message ) > self::MAX_MESSAGE ) {
			$errors['message'] = __( 'That message is too long.', 'fahrzeugsync' );
		}

		if ( $consent_required && empty( $data['consent'] ) ) {
			$errors['consent'] = __( 'Please agree to the privacy notice.', 'fahrzeugsync' );
		}

		return $errors;
	}

	/**
	 * @param array $data
	 * @param int   $now
	 * @return bool
	 */
	public static function is_spam( array $data, $now ) {
		if ( '' !== trim( (string) ( isset( $data['website'] ) ? $data['website'] : '' ) ) ) {
			return true;
		}

		$opened = isset( $data['opened'] ) ? (int) $data['opened'] : 0;

		if ( $opened <= 0 || $opened > $now ) {
			return true;
		}

		return ( $now - $opened ) < self::MIN_SECONDS;
	}

	/**
	 * @param int $sent
	 * @return bool
	 */
	public static function over_limit( $sent ) {
		return (int) $sent >= self::RATE_MAX;
	}

	public static function handle() {
		$posted = self::read_request();

		$referer = wp_get_referer();
		$back    = $referer ? $referer : home_url( '/' );

		if ( is_user_logged_in() && ! wp_verify_nonce( isset( $_POST['_wpnonce'] ) ? sanitize_key( wp_unslash( $_POST['_wpnonce'] ) ) : '', self::NONCE ) ) {
			self::refuse( $back, 'expired' );
		}

		if ( ! Fahrzeugsync_Leads::enabled() ) {
			self::refuse( $back, 'off' );
		}

		if ( self::is_spam( $posted, time() ) ) {
			self::refuse( $back, 'quick' );
		}

		$key  = self::RATE . md5( self::client_ip() );
		$sent = (int) get_transient( $key );
		if ( self::over_limit( $sent ) ) {
			self::refuse( $back, 'limit' );
		}

		if ( Fahrzeugsync_Challenge::enabled() && ! Fahrzeugsync_Challenge::accept( $posted['pow'] ) ) {
			self::refuse( $back, 'check' );
		}

		$consent_required = ( '' !== Fahrzeugsync_Leads::consent_text() );

		$errors = self::validate( $posted, $consent_required );
		if ( $errors ) {
			self::bounce( $back, $errors, $posted );
		}

		$post_id = isset( $posted['vehicle'] ) ? (int) $posted['vehicle'] : 0;
		$vehicle = null;

		if ( $post_id && FAHRZEUGSYNC_CPT === get_post_type( $post_id ) && 'publish' === get_post_status( $post_id ) ) {
			$vehicle = new Fahrzeugsync_Vehicle( $post_id );
		} else {
			$post_id = 0;
		}

		$context = Fahrzeugsync_Leads::context( $post_id, $vehicle );
		$site    = wp_specialchars_decode( (string) get_option( 'blogname' ), ENT_QUOTES );

		$spam   = Fahrzeugsync_Spam::check( $posted );
		$stored = Fahrzeugsync_Leads::store( $posted, $post_id, $context );
		$done   = add_query_arg( 'fahrzeugsync_enquiry', 'sent', $context['url'] ? $context['url'] : $back ) . '#fahrzeugsync-enquiry';

		if ( '' !== $spam ) {
			if ( $stored ) {
				Fahrzeugsync_Leads::set_status( $stored, Fahrzeugsync_Leads::SPAM );
				update_post_meta( $stored, Fahrzeugsync_Leads::META_SPAM, wp_slash( $spam ) );
				update_post_meta( $stored, '_fahrzeugsync_delivery', __( 'Not sent: recognised as spam', 'fahrzeugsync' ) );
			}

			Fahrzeugsync_Leads::purge_spam();
			set_transient( $key, $sent + 1, self::RATE_TTL );

			wp_safe_redirect( $done );
			exit;
		}

		$tried  = time();
		$mailed = Fahrzeugsync_Lead_Mail::send( $posted, $context, $site, $vehicle );

		if ( $stored ) {
			update_post_meta( $stored, '_fahrzeugsync_delivery', wp_slash( Fahrzeugsync_Lead_Mail::delivery_note( $mailed, Fahrzeugsync_Lead_Mail::recipients( $vehicle ), Fahrzeugsync_Smtp::failure(), $tried ) ) );
			update_post_meta( $stored, Fahrzeugsync_Leads::META_MAILED, $mailed ? '1' : '0' );
		}

		if ( ! $stored && ! $mailed ) {
			self::bounce( $back, array( 'form' => __( 'Unfortunately, the enquiry could not be sent. Please contact us by phone.', 'fahrzeugsync' ) ), $posted );
		}

		set_transient( $key, $sent + 1, self::RATE_TTL );

		wp_safe_redirect( $done );
		exit;
	}

	public static function enqueue() {
		if ( ! Fahrzeugsync_Leads::enabled() || ! Fahrzeugsync_Challenge::enabled() ) {
			return;
		}

		if ( ! wp_script_is( self::SCRIPT, 'registered' ) ) {
			wp_register_script( self::SCRIPT, FAHRZEUGSYNC_URL . 'assets/enquiry.js', array(), FAHRZEUGSYNC_VERSION, true );
			wp_add_inline_script( self::SCRIPT, 'var fahrzeugsyncEnquiry = ' . wp_json_encode( array( 'challenge' => Fahrzeugsync_Challenge::url() ) ) . ';', 'before' );
		}

		wp_enqueue_script( self::SCRIPT );
	}

	public static function enqueue_on_vehicle() {
		if ( is_singular( FAHRZEUGSYNC_CPT ) ) {
			self::enqueue();
		}
	}

	/** @return array<string, string> */
	private static function read_request() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- the nonce is checked in handle() before anything is done with this.
		return array(
			'name'    => isset( $_POST['fahrzeugsync_name'] ) ? Fahrzeugsync_Str::cut( sanitize_text_field( wp_unslash( $_POST['fahrzeugsync_name'] ) ), self::MAX_FIELD ) : '',
			'email'   => isset( $_POST['fahrzeugsync_email'] ) ? Fahrzeugsync_Str::cut( sanitize_email( wp_unslash( $_POST['fahrzeugsync_email'] ) ), self::MAX_FIELD ) : '',
			'phone'   => isset( $_POST['fahrzeugsync_phone'] ) ? Fahrzeugsync_Str::cut( sanitize_text_field( wp_unslash( $_POST['fahrzeugsync_phone'] ) ), self::MAX_PHONE ) : '',
			'message' => isset( $_POST['fahrzeugsync_message'] ) ? Fahrzeugsync_Str::cut( sanitize_textarea_field( wp_unslash( $_POST['fahrzeugsync_message'] ) ), self::MAX_MESSAGE + 1 ) : '',
			'consent' => isset( $_POST['fahrzeugsync_consent'] ) ? '1' : '',
			'website' => isset( $_POST['fahrzeugsync_website'] ) ? sanitize_text_field( wp_unslash( $_POST['fahrzeugsync_website'] ) ) : '',
			'opened'  => isset( $_POST['fahrzeugsync_opened'] ) ? absint( wp_unslash( $_POST['fahrzeugsync_opened'] ) ) : 0,
			'vehicle' => isset( $_POST['fahrzeugsync_vehicle'] ) ? absint( wp_unslash( $_POST['fahrzeugsync_vehicle'] ) ) : 0,
			'pow'     => isset( $_POST['fahrzeugsync_pow'] ) ? substr( preg_replace( '~[^A-Za-z0-9+/=]~', '', (string) wp_unslash( $_POST['fahrzeugsync_pow'] ) ), 0, 2000 ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- reduced to the base64 alphabet right here.
		);
		// phpcs:enable WordPress.Security.NonceVerification.Missing
	}

	/**
	 * @param string $url
	 * @param array  $errors
	 * @param array  $values
	 */
	private static function bounce( $url, array $errors, array $values ) {
		unset( $values['website'], $values['opened'], $values['pow'] );

		$token = strtolower( wp_generate_password( 16, false ) );

		set_transient(
			self::STATE . $token,
			array(
				'errors' => $errors,
				'values' => $values,
			),
			self::STATE_TTL
		);

		wp_safe_redirect( add_query_arg( 'fahrzeugsync_enquiry', $token, $url ) . '#fahrzeugsync-enquiry' );
		exit;
	}

	/**
	 * @param string $url
	 * @param string $reason
	 */
	private static function refuse( $url, $reason ) {
		wp_safe_redirect( add_query_arg( 'fahrzeugsync_enquiry', $reason, $url ) . '#fahrzeugsync-enquiry' );
		exit;
	}

	/** @return array<string, string> */
	private static function refusals() {
		return array(
			'expired' => __( 'The form has expired. Please send it again.', 'fahrzeugsync' ),
			'off'     => __( 'Enquiries are switched off.', 'fahrzeugsync' ),
			'quick'   => __( 'The form was submitted too quickly. Please try again.', 'fahrzeugsync' ),
			'limit'   => __( 'Several enquiries have already been sent. Please try again later.', 'fahrzeugsync' ),
			'check'   => __( 'The security check did not succeed. Please send the enquiry again; JavaScript has to be enabled for it. Alternatively, call us.', 'fahrzeugsync' ),
		);
	}

	/** @return array{errors:array,values:array,sent:bool} */
	public static function state() {
		$empty = array(
			'errors' => array(),
			'values' => array(),
			'sent'   => false,
		);

		$token = isset( $_GET['fahrzeugsync_enquiry'] ) ? sanitize_key( wp_unslash( $_GET['fahrzeugsync_enquiry'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reads back a redirect of our own, and the token is a lookup key.
		if ( '' === $token ) {
			return $empty;
		}

		if ( 'sent' === $token ) {
			$empty['sent'] = true;

			return $empty;
		}

		$refusals = self::refusals();
		if ( isset( $refusals[ $token ] ) ) {
			$empty['errors'] = array( 'form' => $refusals[ $token ] );

			return $empty;
		}

		$state = get_transient( self::STATE . $token );
		if ( ! is_array( $state ) ) {
			return $empty;
		}

		delete_transient( self::STATE . $token );

		return array(
			'errors' => isset( $state['errors'] ) ? (array) $state['errors'] : array(),
			'values' => isset( $state['values'] ) ? (array) $state['values'] : array(),
			'sent'   => false,
		);
	}

	/**
	 * @param array $atts
	 * @return string
	 */
	public static function shortcode( $atts = array() ) {
		$atts = shortcode_atts(
			array(
				'vehicle' => 0,
				'heading' => '',
			),
			is_array( $atts ) ? $atts : array(),
			'vehicle-enquiry'
		);

		if ( ! Fahrzeugsync_Leads::enabled() ) {
			return '';
		}

		Fahrzeugsync_Templates::maybe_enqueue( true );
		self::enqueue();

		ob_start();
		Fahrzeugsync_Templates::render(
			'parts/enquiry-form.php',
			array(
				'vehicle_id' => (int) $atts['vehicle'] ? (int) $atts['vehicle'] : (int) get_the_ID(),
				'heading'    => (string) $atts['heading'],
			)
		);

		return ob_get_clean();
	}

	/**
	 * @param string $value
	 * @return int
	 */
	private static function length( $value ) {
		return Fahrzeugsync_Str::length( $value );
	}

	/** @return string */
	public static function client_ip() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';

		/** @param string $ip */
		$ip = (string) apply_filters( 'fahrzeugsync_client_ip', $ip );

		return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '0.0.0.0';
	}
}
