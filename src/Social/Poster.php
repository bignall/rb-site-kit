<?php
/**
 * Automatic social posts: when a post or item is published, and once a day from a rotation of
 * older posts and reviewed Recommendation Shelf items. Sends to Bluesky and Mastodon directly, and to a
 * webhook (Zapier, Make, n8n) for the other networks.
 *
 * Nothing is posted until "Post automatically" is ticked in Settings → Site Kit → Social posting.
 *
 * @package RBSiteKit
 */

declare(strict_types=1);

namespace RBSiteKit\Social;

use RBSiteKit\Settings;
use RBSiteKit\Vendor\Bignall\WPFoundation\Content\Rotation;
use RBSiteKit\Vendor\Bignall\WPFoundation\Http\Webhook;
use RBSiteKit\Vendor\Bignall\WPFoundation\Schedule\DailyJob;

final class Poster {

	/** When a post or item was last shared (Unix time). */
	public const SHARED = '_rbsk_shared_at';

	public const LOG      = 'rbsk_social_log';
	public const NEW_HOOK = 'rbsk_social_new';
	public const SECRET   = 'rbsk_webhook_secret';
	public const DAILY    = 'rbsk_social_daily';

	/** Only posts published within this many days are shared on publish (not old imports). */
	private const FRESH_DAYS = 2;

	private static ?DailyJob $job = null;

	public static function job(): DailyJob {
		if ( null === self::$job ) {
			self::$job = new DailyJob(
				self::DAILY,
				static fn (): string => (string) Settings::get( 'social_time' ),
				array( self::class, 'daily' )
			);
		}
		return self::$job;
	}

	public static function init(): void {
		add_action( 'transition_post_status', array( self::class, 'onTransition' ), 10, 3 );
		add_action( self::NEW_HOOK, array( self::class, 'shareNew' ) );
		if ( self::enabled() && Settings::get( 'social_daily' ) ) {
			self::job()->register();
		}
	}

	public static function enabled(): bool {
		return (bool) Settings::get( 'social_enabled' );
	}

	/** @return list<string> Post types shared when published and in the daily rotation. */
	public static function postTypes(): array {
		return array_values( array_filter( (array) Settings::get( 'social_post_types' ), 'post_type_exists' ) );
	}

	/**
	 * A post or item was just published: share it a minute later (so its meta and photo are
	 * saved first).
	 *
	 * @param string   $new  New status.
	 * @param string   $old  Old status.
	 * @param \WP_Post $post Post.
	 */
	public static function onTransition( string $new, string $old, \WP_Post $post ): void {
		if ( 'publish' !== $new || 'publish' === $old || ! self::enabled() || ! Settings::get( 'social_new' ) ) {
			return;
		}
		$types = self::postTypes();
		if ( Settings::get( 'social_items' ) ) {
			$types = array_merge( $types, Message::ITEM_TYPES );
		}
		if ( ! in_array( $post->post_type, $types, true ) || '' !== $post->post_password ) {
			return;
		}
		if ( strtotime( $post->post_date_gmt . ' UTC' ) < time() - self::FRESH_DAYS * DAY_IN_SECONDS ) {
			return;
		}
		if ( ! wp_next_scheduled( self::NEW_HOOK, array( $post->ID ) ) ) {
			wp_schedule_single_event( time() + MINUTE_IN_SECONDS, self::NEW_HOOK, array( $post->ID ) );
		}
	}

	/**
	 * Share a newly published post or item, unless it was shared in the last day.
	 *
	 * @param int $id Post ID.
	 */
	public static function shareNew( int $id ): void {
		if ( (int) get_post_meta( $id, self::SHARED, true ) > time() - DAY_IN_SECONDS ) {
			return;
		}
		self::share( $id, 'new' );
	}

	/**
	 * The daily post: the next post or item from the rotation.
	 *
	 * @param string $day Day it runs for.
	 */
	public static function daily( string $day = '' ): void {
		$id = self::next();
		if ( null !== $id ) {
			self::share( $id, 'daily' );
		} else {
			self::log( 0, 'daily', array(), __( 'Nothing to post today: everything was shared recently.', 'rb-site-kit' ) );
		}
	}

	/**
	 * What the daily post would share next, or null.
	 */
	public static function next(): ?int {
		$candidates = array();
		$types      = self::postTypes();
		if ( $types ) {
			$candidates = get_posts(
				array(
					'post_type'      => $types,
					'post_status'    => 'publish',
					'has_password'   => false,
					'posts_per_page' => 200,
					'orderby'        => 'date',
					'order'          => 'DESC',
					'fields'         => 'ids',
				)
			);
		}
		$social = Message::itemSocial();
		if ( Settings::get( 'social_items' ) && null !== $social ) {
			$candidates = array_merge( $candidates, $social::readyItems() );
		}
		$candidates = array_values( array_unique( array_map( 'intval', $candidates ) ) );
		$last       = array();
		foreach ( $candidates as $id ) {
			$last[ $id ] = (int) get_post_meta( $id, self::SHARED, true );
		}
		/**
		 * The posts and items the daily post may pick from, in order of preference.
		 *
		 * @param list<int> $candidates IDs.
		 */
		$candidates = (array) apply_filters( 'rbsk_social_candidates', $candidates );
		return Rotation::pick( array_map( 'intval', $candidates ), $last, max( 1, (int) Settings::get( 'social_avoid_days' ) ) );
	}

	/**
	 * Post about a post or item on every set-up network.
	 *
	 * @param int    $id     Post ID.
	 * @param string $reason new, daily or manual.
	 * @return array<string, array{ok: bool, message: string, url: string}> Results by network.
	 */
	public static function share( int $id, string $reason ): array {
		$message = Message::for( $id );
		if ( null === $message ) {
			$results = array(
				'site' => array(
					'ok'      => false,
					'message' => __( 'Nothing to post: it isn’t published, or (for items) its social posts aren’t reviewed.', 'rb-site-kit' ),
					'url'     => '',
				),
			);
			self::log( $id, $reason, $results );
			return $results;
		}
		$results = array();
		if ( Bluesky::configured() ) {
			$results['bluesky'] = Bluesky::send( $message );
		}
		if ( Mastodon::configured() ) {
			$results['mastodon'] = Mastodon::send( $message );
		}
		$hook = (string) Settings::get( 'webhook_url' );
		if ( '' !== $hook ) {
			$sent              = Webhook::send( $hook, self::webhookPayload( $message, $reason, false ), self::secret(), 'X-RBSK-Signature' );
			$results['webhook'] = array(
				'ok'      => $sent['ok'],
				'message' => $sent['message'],
				'url'     => '',
			);
		}
		if ( ! $results ) {
			$results['site'] = array(
				'ok'      => false,
				'message' => __( 'No networks are set up yet.', 'rb-site-kit' ),
				'url'     => '',
			);
		}
		if ( array_filter( array_column( $results, 'ok' ) ) ) {
			update_post_meta( $id, self::SHARED, time() );
		}
		self::log( $id, $reason, $results );
		/**
		 * After a post or item was shared.
		 *
		 * @param int                  $id      Post ID.
		 * @param string               $reason  new, daily or manual.
		 * @param array<string, mixed> $results Results by network.
		 */
		do_action( 'rbsk_social_shared', $id, $reason, $results );
		return $results;
	}

	/**
	 * Send a test to the webhook only (Bluesky and Mastodon have Check buttons that post nothing).
	 *
	 * @return array{ok: bool, code: int, message: string}
	 */
	public static function testWebhook(): array {
		$id      = self::next() ?? (int) ( get_posts( array( 'post_type' => self::postTypes() ?: 'post', 'posts_per_page' => 1, 'fields' => 'ids' ) )[0] ?? 0 );
		$message = $id ? Message::for( $id ) : null;
		if ( null === $message ) {
			return array( 'ok' => false, 'code' => 0, 'message' => __( 'Publish a post first, so there’s something to send.', 'rb-site-kit' ) );
		}
		return Webhook::send( (string) Settings::get( 'webhook_url' ), self::webhookPayload( $message, 'test', true ), self::secret(), 'X-RBSK-Signature' );
	}

	/**
	 * @param Message $message Message.
	 * @param string  $reason  new, daily, manual or test.
	 * @param bool    $test    Test (the automation should not post it).
	 * @return array<string, mixed>
	 */
	private static function webhookPayload( Message $message, string $reason, bool $test ): array {
		return array_merge(
			$message->payload(),
			array(
				'reason' => $reason,
				'test'   => $test,
				'site'   => home_url( '/' ),
			)
		);
	}

	/** The webhook signing secret, made the first time it's needed. */
	public static function secret(): string {
		$secret = (string) get_option( self::SECRET, '' );
		if ( '' === $secret ) {
			$secret = wp_generate_password( 40, false );
			update_option( self::SECRET, $secret, false );
		}
		return $secret;
	}

	/**
	 * Keep a short log for the settings page.
	 *
	 * @param int                  $id      Post ID.
	 * @param string               $reason  Why.
	 * @param array<string, mixed> $results Results by network.
	 * @param string               $note    Note instead of results.
	 */
	private static function log( int $id, string $reason, array $results, string $note = '' ): void {
		$log = get_option( self::LOG, array() );
		$log = is_array( $log ) ? $log : array();
		array_unshift(
			$log,
			array(
				'time'    => time(),
				'id'      => $id,
				'reason'  => $reason,
				'results' => $results,
				'note'    => $note,
			)
		);
		update_option( self::LOG, array_slice( $log, 0, 30 ), false );
	}

	/** @return list<array<string, mixed>> Newest first. */
	public static function history(): array {
		$log = get_option( self::LOG, array() );
		return is_array( $log ) ? array_values( $log ) : array();
	}
}
