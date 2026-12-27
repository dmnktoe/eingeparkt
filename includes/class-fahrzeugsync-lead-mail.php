<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fahrzeugsync_Lead_Mail {

	/**
	 * @param Fahrzeugsync_Vehicle|null $vehicle
	 * @return string[]
	 */
	public static function recipients( Fahrzeugsync_Vehicle $vehicle = null ) {
		$extra = array();

		if ( $vehicle && Fahrzeugsync_Settings::flag( 'enquiry_copy_seller' ) ) {
			$extra[] = $vehicle->seller_email();
		}

		$to = Fahrzeugsync_Mail::addresses( Fahrzeugsync_Settings::get( 'enquiry_recipient' ), $extra );

		/** @param string[] $to */
		return (array) apply_filters( 'fahrzeugsync_enquiry_recipients', $to );
	}

	/**
	 * @param bool     $mailed
	 * @param string[] $to
	 * @param array    $failure
	 * @param int      $tried
	 * @return string
	 */
	public static function delivery_note( $mailed, array $to, array $failure, $tried ) {
		if ( $mailed ) {
			/* translators: %s: the addresses the enquiry was sent to. */
			return sprintf( __( 'Handed over to the mailer for %s', 'fahrzeugsync' ), implode( ', ', $to ) );
		}

		if ( ! empty( $failure['message'] ) && isset( $failure['time'] ) && (int) $failure['time'] >= (int) $tried ) {
			/* translators: %s: the error WordPress reported. */
			return sprintf( __( 'Not sent: %s', 'fahrzeugsync' ), $failure['message'] );
		}

		return __( 'Not sent', 'fahrzeugsync' );
	}

	/**
	 * @param array  $data
	 * @param array  $vehicle
	 * @param string $site
	 * @return array{subject:string,body:string}
	 */
	public static function compose( array $data, array $vehicle, $site ) {
		$title = isset( $vehicle['title'] ) ? (string) $vehicle['title'] : '';

		$subject = '' !== $title
			/* translators: 1: site name, 2: vehicle title. */
			? sprintf( __( '[%1$s] Enquiry: %2$s', 'fahrzeugsync' ), $site, $title )
			/* translators: %s: site name. */
			: sprintf( __( '[%s] Enquiry', 'fahrzeugsync' ), $site );

		$lines = array();

		if ( '' !== $title ) {
			$lines[] = __( 'Vehicle', 'fahrzeugsync' ) . ': ' . $title;
		}
		if ( ! empty( $vehicle['ad_id'] ) ) {
			$lines[] = __( 'Listing number', 'fahrzeugsync' ) . ': ' . $vehicle['ad_id'];
		}
		if ( ! empty( $vehicle['price'] ) ) {
			$lines[] = __( 'Price', 'fahrzeugsync' ) . ': ' . $vehicle['price'];
		}
		if ( ! empty( $vehicle['url'] ) ) {
			$lines[] = $vehicle['url'];
		}

		if ( $lines ) {
			$lines[] = '';
		}

		$lines[] = __( 'Name', 'fahrzeugsync' ) . ': ' . $data['name'];
		$lines[] = __( 'E-mail', 'fahrzeugsync' ) . ': ' . $data['email'];

		if ( ! empty( $data['phone'] ) ) {
			$lines[] = __( 'Phone', 'fahrzeugsync' ) . ': ' . $data['phone'];
		}

		$lines[] = '';
		$lines[] = $data['message'];

		return array(
			'subject' => $subject,
			'body'    => implode( "\n", $lines ),
		);
	}

	/**
	 * @param array  $data
	 * @param array  $vehicle
	 * @param string $site
	 * @return array{subject:string,body:string}
	 */
	public static function compose_confirmation( array $data, array $vehicle, $site ) {
		$title = isset( $vehicle['title'] ) ? (string) $vehicle['title'] : '';

		/* translators: %s: site name. */
		$subject = sprintf( __( '[%s] Confirmation of your enquiry', 'fahrzeugsync' ), $site );

		$lines = array();

		/* translators: %s: the name the enquirer gave. */
		$lines[] = sprintf( __( 'Hello %s,', 'fahrzeugsync' ), $data['name'] );
		$lines[] = '';

		$lines[] = '' !== $title
			/* translators: %s: vehicle title. */
			? sprintf( __( 'thank you for your enquiry about the %s. We will get back to you.', 'fahrzeugsync' ), $title )
			: __( 'thank you for your enquiry. We will get back to you.', 'fahrzeugsync' );

		if ( ! empty( $vehicle['url'] ) ) {
			$lines[] = '';
			$lines[] = $vehicle['url'];
		}

		$lines[] = '';
		$lines[] = $site;

		return array(
			'subject' => $subject,
			'body'    => implode( "\n", $lines ),
		);
	}

	/**
	 * @param array                     $data
	 * @param array                     $context
	 * @param string                    $site
	 * @param Fahrzeugsync_Vehicle|null $vehicle
	 * @return bool
	 */
	public static function send( array $data, array $context, $site, $vehicle ) {
		$mail = self::compose( $data, $context, $site );

		$sent = Fahrzeugsync_Mail::send(
			self::recipients( $vehicle ),
			$mail['subject'],
			$mail['body'],
			array( Fahrzeugsync_Mail::reply_to( $data['name'], $data['email'] ) )
		);

		if ( $sent && Fahrzeugsync_Settings::flag( 'enquiry_autoreply' ) ) {
			$reply = self::compose_confirmation( $data, $context, $site );
			Fahrzeugsync_Mail::send( $data['email'], $reply['subject'], $reply['body'] );
		}

		return $sent;
	}
}
