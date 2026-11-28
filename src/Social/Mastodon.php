<?php
/**
 * Posts to Mastodon (any server) with an access token. The link at the end of the text becomes a
 * preview card.
 *
 * Make the token on your Mastodon server under Preferences → Development → New application, with
 * only the "write:statuses" scope.
 *
 * @package RBSiteKit
 */

declare(strict_types=1);

namespace RBSiteKit\Social;

use RBSiteKit\Settings;

final class Mastodon {

	public const LIMIT = 500;

	public static function configured(): bool {
		return '' !== self::server() && '' !== (string) Settings::get( 'mastodon_token' );
	}

	private static function server(): string {
		$url = trim( (string) Settings::get( 'mastodon_server' ) );
		if ( '' === $url ) {
			return '';
		}
		if ( ! preg_match( '#^https?://#', $url ) ) {
			$url = 'https://' . $url;
		}
		return untrailingslashit( $url );
	}

	/**
	 * Check the server and token (reads the account, posts nothing).
	 *
	 * @return array{ok: bool, message: string}
	 */
	public static function check(): array {
		$response = wp_remote_get(
			self::server() . '/api/v1/accounts/verify_credentials',
			array(
				'timeout' => 15,
				'headers' => array( 'Authorization' => 'Bearer ' . (string) Settings::get( 'mastodon_token' ) ),
			)
		);
		if ( is_wp_error( $response ) ) {
			/* translators: %s: error message. */
			return array( 'ok' => false, 'message' => sprintf( __( 'Couldn’t reach Mastodon: %s', 'rb-site-kit' ), $response->get_error_message() ) );
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( 200 === $code && is_array( $data ) && ! empty( $data['acct'] ) ) {
			/* translators: %s: Mastodon account. */
			return array( 'ok' => true, 'message' => sprintf( __( 'Connected to Mastodon as @%s.', 'rb-site-kit' ), (string) $data['acct'] ) );
		}
		// A token with only write:statuses can't read the account: that's fine for posting.
		if ( 403 === $code ) {
			return array( 'ok' => true, 'message' => __( 'Mastodon accepted the token (it can post, but can’t read the account, which is fine).', 'rb-site-kit' ) );
		}
		/* translators: %d: HTTP status. */
		return array( 'ok' => false, 'message' => sprintf( __( 'Mastodon refused the token (HTTP %d). Check the server address and token.', 'rb-site-kit' ), $code ) );
	}

	/**
	 * Post a message.
	 *
	 * @param Message $message Message.
	 * @return array{ok: bool, message: string, url: string}
	 */
	public static function send( Message $message ): array {
		$response = wp_remote_post(
			self::server() . '/api/v1/statuses',
			array(
				'timeout' => 20,
				'headers' => array(
					'Authorization'   => 'Bearer ' . (string) Settings::get( 'mastodon_token' ),
					'Idempotency-Key' => 'rbsk-' . $message->id . '-' . gmdate( 'Ymd' ),
				),
				'body'    => array(
					'status'     => $message->text( self::LIMIT ),
					'visibility' => 'public',
					'language'   => substr( (string) get_locale(), 0, 2 ),
				),
			)
		);
		if ( is_wp_error( $response ) ) {
			/* translators: %s: error message. */
			return array( 'ok' => false, 'message' => sprintf( __( 'Couldn’t reach Mastodon: %s', 'rb-site-kit' ), $response->get_error_message() ), 'url' => '' );
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( $code >= 200 && $code < 300 && is_array( $data ) ) {
			return array( 'ok' => true, 'message' => __( 'Posted to Mastodon.', 'rb-site-kit' ), 'url' => (string) ( $data['url'] ?? '' ) );
		}
		/* translators: 1: HTTP status, 2: Mastodon's message. */
		return array( 'ok' => false, 'message' => sprintf( __( 'Mastodon answered HTTP %1$d: %2$s', 'rb-site-kit' ), $code, is_array( $data ) ? (string) ( $data['error'] ?? '' ) : '' ), 'url' => '' );
	}
}
