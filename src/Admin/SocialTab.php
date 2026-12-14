<?php
/**
 * Settings → Site Kit → Social posting: networks, when to post, a preview of the next daily post,
 * the buttons (check, test, post now) and the log.
 *
 * @package RBSiteKit
 */

declare(strict_types=1);

namespace RBSiteKit\Admin;

use RBSiteKit\App;
use RBSiteKit\Social\Bluesky;
use RBSiteKit\Social\Mastodon;
use RBSiteKit\Social\Message;
use RBSiteKit\Social\Poster;
use RBSiteKit\Vendor\Bignall\WPFoundation\Settings\Fields;

final class SocialTab {

	public const ACTION = 'rbsk_social';
	public const FORM   = 'rbsk-social-form';

	public static function init(): void {
		add_action( 'admin_post_' . self::ACTION, array( self::class, 'handle' ) );
	}

	public static function rows( Fields $f ): void {
		$store = $f->settings();
		$f->html(
			'',
			static function (): void {
				echo '<p>' . esc_html__( 'Share new posts when you publish them, and one post or Recommendation Shelf item each day. Items are posted only when their social posts are reviewed, always link to the item’s page on this site, and carry your disclosure. Bluesky and Mastodon are posted to directly; for Facebook, Instagram, LinkedIn, Pinterest or X, use a webhook with Zapier, Make or n8n.', 'rb-site-kit' ) . '</p>';
			}
		);
		$f->checkbox( 'social_enabled', __( 'Post automatically', 'rb-site-kit' ), __( 'Turn on automatic posting', 'rb-site-kit' ), esc_html__( 'Off until you tick this, so you can set up and check the networks first.', 'rb-site-kit' ) );
		$f->checkbox( 'social_new', __( 'New posts', 'rb-site-kit' ), __( 'Share posts and items when they’re published', 'rb-site-kit' ), esc_html__( 'About a minute after publishing. Only posts published in the last two days, so importing old posts doesn’t flood your feeds.', 'rb-site-kit' ) );
		$f->checkbox( 'social_daily', __( 'Daily post', 'rb-site-kit' ), __( 'Share one post or item each day', 'rb-site-kit' ) );
		$f->time( 'social_time', __( 'Daily post at', 'rb-site-kit' ), esc_html( sprintf( /* translators: %s: timezone. */ __( 'In the site’s timezone (%s). It goes out with the first visit after this time.', 'rb-site-kit' ), wp_timezone_string() ) ) );
		self::postTypeBoxes( $f );
		if ( post_type_exists( 'bignall_rs_item' ) || post_type_exists( 'wtb_item' ) ) {
			$f->checkbox( 'social_items', __( 'Recommendation Shelf items', 'rb-site-kit' ), __( 'Include items whose social posts are reviewed', 'rb-site-kit' ) );
		}
		$f->number( 'social_avoid_days', __( 'Don’t repeat for', 'rb-site-kit' ), min: 1, max: 365, after: __( 'days', 'rb-site-kit' ) );
		$f->text( 'social_disclosure', __( 'Item disclosure', 'rb-site-kit' ), esc_html__( 'Added to every post about a Recommendation Shelf item. Keep it short and clear, for example “#ad: I may earn a commission from this link.”', 'rb-site-kit' ), class: 'large-text' );

		$f->heading( 'Bluesky', esc_html__( 'Make an app password in Bluesky under Settings → Privacy and security → App passwords. It can post, but can’t change your account.', 'rb-site-kit' ) );
		$f->text( 'bluesky_handle', __( 'Handle', 'rb-site-kit' ), placeholder: 'you.bsky.social', guard: true );
		$f->secret( 'bluesky_password', __( 'App password', 'rb-site-kit' ), placeholder: 'xxxx-xxxx-xxxx-xxxx' );
		$f->html(
			'',
			static function () use ( $store ): void {
				self::button( 'check_bluesky', __( 'Check Bluesky (posts nothing)', 'rb-site-kit' ), '' === (string) $store->get( 'bluesky_handle' ) );
			}
		);

		$f->heading( 'Mastodon', esc_html__( 'On your Mastodon server: Preferences → Development → New application, with only the “write:statuses” scope. Copy “Your access token”.', 'rb-site-kit' ) );
		$f->text( 'mastodon_server', __( 'Server', 'rb-site-kit' ), esc_html__( 'mastodon.social unless your account is on another server.', 'rb-site-kit' ), placeholder: 'https://mastodon.social', type: 'url' );
		$f->secret( 'mastodon_token', __( 'Access token', 'rb-site-kit' ) );
		$f->html(
			'',
			static function () use ( $store ): void {
				self::button( 'check_mastodon', __( 'Check Mastodon (posts nothing)', 'rb-site-kit' ), '' === (string) $store->get( 'mastodon_token' ) );
			}
		);

		$f->heading( __( 'Other networks (webhook)', 'rb-site-kit' ), esc_html__( 'Paste a webhook address from Zapier, Make or n8n. Each post is sent there as JSON: title, url, text (fits X), threads_text, long_text (Facebook), linkedin_text (LinkedIn’s escaped format), instagram_text and instagram_image_url (a JPEG Instagram accepts), pinterest_title and pinterest_description, image_url, hashtags, disclosure, type (post or item), reason, test and site. Leave Bluesky and Mastodon out of the automation: they’re posted directly.', 'rb-site-kit' ) );
		$f->text( 'webhook_url', __( 'Webhook address', 'rb-site-kit' ), placeholder: 'https://hooks.zapier.com/…', type: 'url', class: 'large-text' );
		$f->html(
			__( 'Signing secret', 'rb-site-kit' ),
			static function () use ( $store ): void {
				echo '<code>' . esc_html( Poster::secret() ) . '</code>';
				echo '<p class="description">' . esc_html__( 'Each request has an X-RBSK-Signature header: sha256= followed by the HMAC-SHA256 of the body with this secret, if your automation wants to check it.', 'rb-site-kit' ) . '</p>';
				echo '<p>';
				self::button( 'test_webhook', __( 'Send a test to the webhook', 'rb-site-kit' ), '' === (string) $store->get( 'webhook_url' ) );
				echo '</p><p class="description">' . esc_html__( 'Marked "test": true, so your automation can skip posting it.', 'rb-site-kit' ) . '</p>';
			}
		);

		$f->heading( __( 'Next daily post', 'rb-site-kit' ) );
		$f->html( __( 'Preview', 'rb-site-kit' ), array( self::class, 'preview' ) );
		$f->html( __( 'Recent posts', 'rb-site-kit' ), array( self::class, 'history' ) );
	}

	/**
	 * Post type checkboxes (built like the other tabs' lists).
	 *
	 * @param Fields $f Fields.
	 */
	private static function postTypeBoxes( Fields $f ): void {
		$store    = $f->settings();
		$selected = (array) $store->get( 'social_post_types' );
		$f->html(
			__( 'Share', 'rb-site-kit' ),
			static function () use ( $store, $selected ): void {
				echo '<input type="hidden" name="' . esc_attr( $store->field( 'social_post_types' ) ) . '[]" value="" />';
				foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $type ) {
					if ( in_array( $type->name, array( 'attachment', 'bignall_rs_item', 'wtb_item', 'page' ), true ) ) {
						continue;
					}
					printf(
						'<span style="display:inline-block;margin-inline-end:1.5em"><label><input type="checkbox" name="%1$s[]" value="%2$s" %3$s /> %4$s</label></span>',
						esc_attr( $store->field( 'social_post_types' ) ),
						esc_attr( $type->name ),
						checked( in_array( $type->name, $selected, true ), true, false ),
						esc_html( (string) $type->labels->name )
					);
				}
			}
		);
	}

	/**
	 * A button that submits the social actions form.
	 *
	 * @param string $op       Operation.
	 * @param string $label    Text.
	 * @param bool   $disabled Disabled.
	 */
	private static function button( string $op, string $label, bool $disabled = false ): void {
		printf(
			'<button type="submit" class="button" form="%1$s" name="op" value="%2$s"%3$s>%4$s</button>',
			esc_attr( self::FORM ),
			esc_attr( $op ),
			$disabled ? ' disabled' : '',
			esc_html( $label )
		);
	}

	/** What the next daily post would say on each network. */
	public static function preview(): void {
		$id      = Poster::next();
		$message = null !== $id ? Message::for( $id ) : null;
		if ( null === $message ) {
			echo '<p class="description">' . esc_html__( 'Nothing to post yet: publish a post or review an item’s social posts.', 'rb-site-kit' ) . '</p>';
			return;
		}
		$last = (int) get_post_meta( $message->id, Poster::SHARED, true );
		printf(
			'<p><strong><a href="%1$s">%2$s</a></strong> (%3$s%4$s)</p>',
			esc_url( (string) get_edit_post_link( $message->id ) ),
			esc_html( $message->title ),
			'item' === $message->kind ? esc_html__( 'Recommendation Shelf item', 'rb-site-kit' ) : esc_html__( 'post', 'rb-site-kit' ),
			$last ? esc_html( ', ' . sprintf( /* translators: %s: date. */ __( 'last shared %s', 'rb-site-kit' ), wp_date( (string) get_option( 'date_format' ), $last ) ) ) : esc_html( ', ' . __( 'never shared', 'rb-site-kit' ) )
		);
		$versions = array(
			'Bluesky'                          => $message->text( Bluesky::LIMIT, false ) . "\n\n[" . __( 'link card:', 'rb-site-kit' ) . ' ' . $message->url . ']',
			'Mastodon'                         => $message->text( Mastodon::LIMIT ),
			__( 'X (webhook)', 'rb-site-kit' ) => $message->text( 280 ),
		);
		echo '<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(16rem,1fr));gap:1rem;max-width:60rem">';
		foreach ( $versions as $network => $text ) {
			printf(
				'<div style="border:1px solid #dcdcde;border-radius:8px;padding:.75rem;background:#fff"><strong>%1$s</strong> <span class="description">(%2$d)</span><div style="white-space:pre-wrap;margin-top:.5rem">%3$s</div></div>',
				esc_html( $network ),
				(int) Message::length( str_replace( "\n\n[" . __( 'link card:', 'rb-site-kit' ) . ' ' . $message->url . ']', '', $text ) ),
				esc_html( $text )
			);
		}
		echo '</div>';
		echo '<p>';
		self::button( 'post_next', __( 'Post this now', 'rb-site-kit' ) );
		echo ' <span class="description">' . esc_html__( 'Posts it for real, to every network set up above.', 'rb-site-kit' ) . '</span></p>';
	}

	public static function history(): void {
		$log = Poster::history();
		if ( ! $log ) {
			echo '<p class="description">' . esc_html__( 'Nothing posted yet.', 'rb-site-kit' ) . '</p>';
			return;
		}
		echo '<table class="widefat striped" style="max-width:60rem"><tbody>';
		foreach ( array_slice( $log, 0, 10 ) as $row ) {
			$parts = array();
			foreach ( (array) $row['results'] as $network => $r ) {
				$label   = esc_html( ucfirst( (string) $network ) );
				$label   = ! empty( $r['url'] ) ? '<a href="' . esc_url( (string) $r['url'] ) . '" target="_blank" rel="noopener">' . $label . '</a>' : $label;
				$parts[] = ( ! empty( $r['ok'] ) ? '✓ ' : '✗ ' ) . $label . ( empty( $r['ok'] ) ? ': ' . esc_html( (string) $r['message'] ) : '' );
			}
			$title = $row['id'] ? get_the_title( (int) $row['id'] ) : '';
			printf(
				'<tr><td style="width:9rem">%1$s</td><td style="width:5rem">%2$s</td><td>%3$s</td><td>%4$s</td></tr>',
				esc_html( wp_date( 'M j, g:i a', (int) $row['time'] ) ),
				esc_html( (string) $row['reason'] ),
				esc_html( '' !== $title ? $title : '—' ),
				$parts ? wp_kses_post( implode( '<br>', $parts ) ) : esc_html( (string) $row['note'] )
			);
		}
		echo '</tbody></table>';
	}

	/** The form the buttons belong to (printed after the settings form). */
	public static function form(): void {
		echo '<form method="post" id="' . esc_attr( self::FORM ) . '" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="' . esc_attr( self::ACTION ) . '" />';
		wp_nonce_field( self::ACTION );
		echo '</form>';
	}

	public static function handle(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'rb-site-kit' ), 403 );
		}
		check_admin_referer( self::ACTION );
		$op = isset( $_POST['op'] ) ? sanitize_key( wp_unslash( $_POST['op'] ) ) : '';
		switch ( $op ) {
			case 'check_bluesky':
				$r = Bluesky::check();
				break;
			case 'check_mastodon':
				$r = Mastodon::check();
				break;
			case 'test_webhook':
				$r = Poster::testWebhook();
				break;
			case 'post_next':
				$id = Poster::next();
				if ( null === $id ) {
					$r = array( 'ok' => false, 'message' => __( 'Nothing to post.', 'rb-site-kit' ) );
					break;
				}
				$results = Poster::share( $id, 'manual' );
				$ok      = (bool) array_filter( array_column( $results, 'ok' ) );
				$r       = array(
					'ok'      => $ok,
					'message' => implode( ' ', array_map( static fn ( string $n, array $x ): string => ucfirst( $n ) . ': ' . $x['message'], array_keys( $results ), $results ) ),
				);
				break;
			default:
				$r = array( 'ok' => false, 'message' => __( 'Unknown action.', 'rb-site-kit' ) );
		}
		$plugin = App::plugin();
		if ( null !== $plugin ) {
			$plugin->notices()->flash( $r['ok'] ? 'success' : 'error', (string) $r['message'] );
		}
		wp_safe_redirect( SettingsPage::url( 'rbsk-social' ) );
		exit;
	}
}
