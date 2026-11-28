<?php
/**
 * Posts to Bluesky with an app password: the text (hashtags made clickable) and a link card for
 * the page, with its featured image.
 *
 * App passwords are made in Bluesky under Settings → Privacy and security → App passwords. They
 * can post but can't change the account's password or settings.
 *
 * @package RBSiteKit
 */

declare(strict_types=1);

namespace RBSiteKit\Social;

use RBSiteKit\Settings;

final class Bluesky {

	public const LIMIT = 300;

	private const SESSION = 'rbsk_bluesky_session';

	public static function configured(): bool {
		return '' !== self::handle() && '' !== (string) Settings::get( 'bluesky_password' );
	}

	private static function handle(): string {
		return ltrim( trim( (string) Settings::get( 'bluesky_handle' ) ), '@' );
	}

	private static function server(): string {
		$server = untrailingslashit( trim( (string) Settings::get( 'bluesky_server' ) ) );
		return '' !== $server ? $server : 'https://bsky.social';
	}

	/**
	 * Log in (or reuse a recent login).
	 *
	 * @param bool $fresh Ignore a saved login.
	 * @return array{jwt: string, did: string}|\WP_Error
	 */
	public static function session( bool $fresh = false ): array|\WP_Error {
		$saved = get_transient( self::SESSION );
		if ( ! $fresh && is_array( $saved ) && ! empty( $saved['jwt'] ) && ( $saved['handle'] ?? '' ) === self::handle() ) {
			return array(
				'jwt' => (string) $saved['jwt'],
				'did' => (string) $saved['did'],
			);
		}
		$data = self::call(
			'com.atproto.server.createSession',
			array(
				'identifier' => self::handle(),
				'password'   => (string) Settings::get( 'bluesky_password' ),
			)
		);
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		$session = array(
			'jwt'    => (string) ( $data['accessJwt'] ?? '' ),
			'did'    => (string) ( $data['did'] ?? '' ),
			'handle' => self::handle(),
		);
		if ( '' === $session['jwt'] || '' === $session['did'] ) {
			return new \WP_Error( 'rbsk_bluesky', __( 'Bluesky didn’t return a login.', 'rb-site-kit' ) );
		}
		set_transient( self::SESSION, $session, 90 * MINUTE_IN_SECONDS );
		return array(
			'jwt' => $session['jwt'],
			'did' => $session['did'],
		);
	}

	/**
	 * Check the handle and app password (logs in, posts nothing).
	 *
	 * @return array{ok: bool, message: string}
	 */
	public static function check(): array {
		$session = self::session( true );
		return is_wp_error( $session )
			? array( 'ok' => false, 'message' => $session->get_error_message() )
			/* translators: %s: Bluesky handle. */
			: array( 'ok' => true, 'message' => sprintf( __( 'Logged in to Bluesky as @%s.', 'rb-site-kit' ), self::handle() ) );
	}

	/**
	 * Post a message.
	 *
	 * @param Message $message Message.
	 * @param bool    $retried Whether this is the retry after an expired login.
	 * @return array{ok: bool, message: string, url: string}
	 */
	public static function send( Message $message, bool $retried = false ): array {
		$session = self::session();
		if ( is_wp_error( $session ) ) {
			return self::result( false, $session->get_error_message() );
		}
		// The link card carries the address, so the text doesn't need it.
		$text   = $message->text( self::LIMIT, false );
		$record = array(
			'$type'     => 'app.bsky.feed.post',
			'text'      => $text,
			'createdAt' => gmdate( 'Y-m-d\TH:i:s.000\Z' ),
			'langs'     => array( substr( (string) get_locale(), 0, 2 ) ),
		);
		$facets = self::facets( $text );
		if ( $facets ) {
			$record['facets'] = $facets;
		}
		$external = array(
			'uri'         => $message->url,
			'title'       => $message->title,
			'description' => Message::fit( $message->long, 250 ),
		);
		$thumb = self::uploadImage( $message->imageId, $session['jwt'] );
		if ( null !== $thumb ) {
			$external['thumb'] = $thumb;
		}
		$record['embed'] = array(
			'$type'    => 'app.bsky.embed.external',
			'external' => $external,
		);

		$data = self::call(
			'com.atproto.repo.createRecord',
			array(
				'repo'       => $session['did'],
				'collection' => 'app.bsky.feed.post',
				'record'     => $record,
			),
			$session['jwt']
		);
		if ( is_wp_error( $data ) && 'rbsk_bluesky_expired' === $data->get_error_code() && ! $retried ) {
			// The saved login ran out: log in again once.
			delete_transient( self::SESSION );
			return self::send( $message, true );
		}
		if ( is_wp_error( $data ) ) {
			return self::result( false, $data->get_error_message() );
		}
		$rkey = substr( (string) strrchr( (string) ( $data['uri'] ?? '' ), '/' ), 1 );
		$url  = '' !== $rkey ? 'https://bsky.app/profile/' . rawurlencode( self::handle() ) . '/post/' . rawurlencode( $rkey ) : '';
		return self::result( true, __( 'Posted to Bluesky.', 'rb-site-kit' ), $url );
	}

	/**
	 * Clickable hashtags (and any address) in the text. Positions are UTF-8 byte offsets.
	 *
	 * @param string $text Post text.
	 * @return list<array<string, mixed>>
	 */
	public static function facets( string $text ): array {
		$facets = array();
		if ( preg_match_all( '/(?<=^|\s)#([\p{L}\p{N}_]+)/u', $text, $m, PREG_OFFSET_CAPTURE ) ) {
			foreach ( $m[0] as $i => $match ) {
				$facets[] = array(
					'index'    => array(
						'byteStart' => $match[1],
						'byteEnd'   => $match[1] + strlen( $match[0] ),
					),
					'features' => array(
						array(
							'$type' => 'app.bsky.richtext.facet#tag',
							'tag'   => $m[1][ $i ][0],
						),
					),
				);
			}
		}
		if ( preg_match_all( '#https?://[^\s]+#u', $text, $m, PREG_OFFSET_CAPTURE ) ) {
			foreach ( $m[0] as $match ) {
				$facets[] = array(
					'index'    => array(
						'byteStart' => $match[1],
						'byteEnd'   => $match[1] + strlen( $match[0] ),
					),
					'features' => array(
						array(
							'$type' => 'app.bsky.richtext.facet#link',
							'uri'   => $match[0],
						),
					),
				);
			}
		}
		return $facets;
	}

	/**
	 * Upload the featured image for the link card (Bluesky allows up to about 1 MB).
	 *
	 * @param int    $attachment_id Image.
	 * @param string $jwt           Login.
	 * @return array<string, mixed>|null The blob, or null for none.
	 */
	private static function uploadImage( int $attachment_id, string $jwt ): ?array {
		if ( ! $attachment_id ) {
			return null;
		}
		foreach ( array( 'large', 'medium_large', 'medium' ) as $size ) {
			$file = self::imageFile( $attachment_id, $size );
			if ( null === $file || filesize( $file['path'] ) > 950000 ) {
				continue;
			}
			$response = wp_remote_post(
				self::server() . '/xrpc/com.atproto.repo.uploadBlob',
				array(
					'timeout' => 30,
					'headers' => array(
						'Authorization' => 'Bearer ' . $jwt,
						'Content-Type'  => $file['mime'],
					),
					'body'    => (string) file_get_contents( $file['path'] ), // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local upload.
				)
			);
			$data = is_wp_error( $response ) ? null : json_decode( (string) wp_remote_retrieve_body( $response ), true );
			return is_array( $data ) && isset( $data['blob'] ) && is_array( $data['blob'] ) ? $data['blob'] : null;
		}
		return null;
	}

	/**
	 * The local file for an image size.
	 *
	 * @param int    $attachment_id Image.
	 * @param string $size          Size name.
	 * @return array{path: string, mime: string}|null
	 */
	private static function imageFile( int $attachment_id, string $size ): ?array {
		$full = get_attached_file( $attachment_id );
		if ( ! $full || ! file_exists( $full ) ) {
			return null;
		}
		$path = $full;
		$meta = wp_get_attachment_metadata( $attachment_id );
		if ( is_array( $meta ) && ! empty( $meta['sizes'][ $size ]['file'] ) ) {
			$candidate = trailingslashit( dirname( $full ) ) . $meta['sizes'][ $size ]['file'];
			if ( file_exists( $candidate ) ) {
				$path = $candidate;
			}
		}
		$type = wp_check_filetype( $path );
		$mime = (string) ( $type['type'] ?? '' );
		return in_array( $mime, array( 'image/jpeg', 'image/png', 'image/webp', 'image/gif' ), true ) ? array( 'path' => $path, 'mime' => $mime ) : null;
	}

	/**
	 * Call an XRPC procedure.
	 *
	 * @param string               $method Procedure.
	 * @param array<string, mixed> $body   JSON body.
	 * @param string               $jwt    Login, or '' to log in.
	 * @return array<string, mixed>|\WP_Error
	 */
	private static function call( string $method, array $body, string $jwt = '' ): array|\WP_Error {
		$headers = array( 'Content-Type' => 'application/json' );
		if ( '' !== $jwt ) {
			$headers['Authorization'] = 'Bearer ' . $jwt;
		}
		$response = wp_remote_post(
			self::server() . '/xrpc/' . $method,
			array(
				'timeout' => 20,
				'headers' => $headers,
				'body'    => (string) wp_json_encode( $body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ),
			)
		);
		if ( is_wp_error( $response ) ) {
			/* translators: %s: error message. */
			return new \WP_Error( 'rbsk_bluesky', sprintf( __( 'Couldn’t reach Bluesky: %s', 'rb-site-kit' ), $response->get_error_message() ) );
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		$data = is_array( $data ) ? $data : array();
		if ( $code >= 200 && $code < 300 ) {
			return $data;
		}
		if ( 400 === $code && 'ExpiredToken' === ( $data['error'] ?? '' ) ) {
			return new \WP_Error( 'rbsk_bluesky_expired', 'expired' );
		}
		if ( 401 === $code && 'com.atproto.server.createSession' === $method ) {
			return new \WP_Error( 'rbsk_bluesky_login', __( 'Bluesky refused the handle or app password. Check them under Settings → Site Kit → Social posting.', 'rb-site-kit' ) );
		}
		/* translators: 1: HTTP status, 2: Bluesky's message. */
		return new \WP_Error( 'rbsk_bluesky', sprintf( __( 'Bluesky answered HTTP %1$d: %2$s', 'rb-site-kit' ), $code, (string) ( $data['message'] ?? $data['error'] ?? '' ) ) );
	}

	/** @return array{ok: bool, message: string, url: string} */
	private static function result( bool $ok, string $message, string $url = '' ): array {
		return array(
			'ok'      => $ok,
			'message' => $message,
			'url'     => $url,
		);
	}
}
