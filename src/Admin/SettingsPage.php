<?php
/**
 * Settings → Site Kit: Sharing, Support, Store, Legal, Social posting and General tabs, on WP Foundation's SettingsPage.
 *
 * @package RBSiteKit
 */

declare(strict_types=1);

namespace RBSiteKit\Admin;

use RBSiteKit\Legal\LegalPages;
use RBSiteKit\Legal\Templates;
use RBSiteKit\Settings;
use RBSiteKit\SupportIcons;
use RBSiteKit\Vendor\Bignall\WPFoundation\Plugin;
use RBSiteKit\Vendor\Bignall\WPFoundation\Settings\Fields;
use RBSiteKit\Vendor\Bignall\WPFoundation\Settings\SettingsPage as Page;
use RBSiteKit\Vendor\Bignall\WPFoundation\Share\ShareLinks;

final class SettingsPage {

	public const SLUG = 'rb-site-kit';

	public static function init( Plugin $plugin ): void {
		$plugin->settingsPage( self::page() );
		SocialTab::init();
	}

	public static function url( string $tab = '' ): string {
		return admin_url( 'options-general.php?page=' . self::SLUG ) . ( '' !== $tab ? '#' . $tab : '' );
	}

	public static function page(): Page {
		return ( new Page( Settings::store(), self::SLUG, __( 'RB Site Kit', 'rb-site-kit' ) ) )
			->parent( 'options-general.php', __( 'Site Kit', 'rb-site-kit' ) )
			->tab( 'rbsk-sharing', __( 'Sharing', 'rb-site-kit' ), array( self::class, 'sharingRows' ), __( 'Share links', 'rb-site-kit' ) )
			->tab( 'rbsk-support', __( 'Support', 'rb-site-kit' ), array( self::class, 'supportRows' ), __( 'Support my work', 'rb-site-kit' ) )
			->tab( 'rbsk-legal', __( 'Legal', 'rb-site-kit' ), array( self::class, 'legalRows' ), __( 'Legal pages', 'rb-site-kit' ) )
			->tab( 'rbsk-store', __( 'Store', 'rb-site-kit' ), array( self::class, 'storeRows' ), __( 'FluentCart buttons', 'rb-site-kit' ) )
			->tab( 'rbsk-social', __( 'Social posting', 'rb-site-kit' ), array( SocialTab::class, 'rows' ), __( 'Automatic social posts', 'rb-site-kit' ) )
			->tab( 'rbsk-general', __( 'General', 'rb-site-kit' ), array( self::class, 'generalRows' ) )
			->after(
				static function (): void {
					self::legalForm();
					SocialTab::form();
				}
			);
	}

	/**
	 * Public post types, for the "show on" checkboxes.
	 *
	 * @return array<string, string> name => label.
	 */
	private static function postTypes(): array {
		$types = array();
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $type ) {
			if ( 'attachment' !== $type->name ) {
				$types[ $type->name ] = (string) $type->labels->name;
			}
		}
		return $types;
	}

	/**
	 * A row of checkboxes for a list setting.
	 *
	 * @param Fields                $f       Fields.
	 * @param string                $key     Setting.
	 * @param string                $label   Row label.
	 * @param array<string, string> $choices value => text.
	 * @param string                $description Description.
	 */
	private static function checkboxes( Fields $f, string $key, string $label, array $choices, string $description = '' ): void {
		$store    = $f->settings();
		$selected = (array) $store->get( $key );
		$f->html(
			$label,
			static function () use ( $store, $key, $choices, $selected, $description, $label ): void {
				echo '<fieldset><legend class="screen-reader-text">' . esc_html( $label ) . '</legend>';
				// An empty value so unticking everything still saves an empty list.
				echo '<input type="hidden" name="' . esc_attr( $store->field( $key ) ) . '[]" value="" />';
				foreach ( $choices as $value => $text ) {
					printf(
						'<span style="display:inline-block;margin-inline-end:1.5em"><label><input type="checkbox" name="%1$s[]" value="%2$s" %3$s /> %4$s</label></span>',
						esc_attr( $store->field( $key ) ),
						esc_attr( (string) $value ),
						checked( in_array( (string) $value, $selected, true ), true, false ),
						esc_html( $text )
					);
				}
				echo '</fieldset>';
				if ( '' !== $description ) {
					echo '<p class="description">' . wp_kses_post( $description ) . '</p>';
				}
			}
		);
	}

	public static function sharingRows( Fields $f ): void {
		$names = array();
		foreach ( ShareLinks::urls( 'https://example.com', '' ) as $key => [ $label ] ) {
			$names[ $key ] = $label;
		}
		self::checkboxes( $f, 'share_post_types', __( 'Show on', 'rb-site-kit' ), self::postTypes(), esc_html__( 'Share links are added to these on their own pages.', 'rb-site-kit' ) );
		$f->radio(
			'share_position',
			__( 'Where', 'rb-site-kit' ),
			array(
				'after'  => __( 'After the content', 'rb-site-kit' ),
				'before' => __( 'Before the content', 'rb-site-kit' ),
				'both'   => __( 'Before and after', 'rb-site-kit' ),
				'none'   => __( 'Only where I put the shortcode or block', 'rb-site-kit' ),
			),
			__( 'Templates made with Etch or another builder: use <code>[rbsk_share]</code> in the template, and choose "Only where I put the shortcode or block" so they don\'t show twice.', 'rb-site-kit' )
		);
		$f->text( 'share_label', __( 'Label', 'rb-site-kit' ), esc_html__( 'Shown before the links. Leave empty for none.', 'rb-site-kit' ) );
		self::checkboxes( $f, 'share_networks', __( 'Networks', 'rb-site-kit' ), $names, esc_html__( 'Plain links to each network\'s share page: no scripts from the networks and no tracking.', 'rb-site-kit' ) );
		$f->checkbox( 'share_icons', __( 'Look', 'rb-site-kit' ), __( 'Round icons in each network\'s colour (untick for text buttons)', 'rb-site-kit' ) );
		$f->checkbox( 'share_copy', __( 'Copy link', 'rb-site-kit' ), __( 'Show a "Copy link" button', 'rb-site-kit' ) );
		$f->checkbox( 'share_native', __( 'Phone share sheet', 'rb-site-kit' ), __( 'Show a "Share…" button on phones and browsers that have one', 'rb-site-kit' ) );
		$f->checkbox( 'share_tags', __( 'Share tags', 'rb-site-kit' ), __( 'Add Open Graph and X card tags, so shared links show the title, excerpt and featured image', 'rb-site-kit' ), esc_html__( 'Skipped automatically when an SEO plugin such as Yoast SEO or Rank Math writes its own.', 'rb-site-kit' ) );
		$f->html(
			__( 'Shortcode', 'rb-site-kit' ),
			static function (): void {
				echo '<p><code>[rbsk_share]</code> · <code>[rbsk_share networks="facebook,bluesky,email" label="Pass it on"]</code></p>';
				echo '<p class="description">' . esc_html__( 'Or add the "Share links" block.', 'rb-site-kit' ) . '</p>';
			}
		);
	}

	public static function supportRows( Fields $f ): void {
		$store = $f->settings();
		$f->text( 'support_heading', __( 'Heading', 'rb-site-kit' ) );
		$f->textarea( 'support_text', __( 'Text', 'rb-site-kit' ), rows: 3 );
		$f->html(
			__( 'Support options', 'rb-site-kit' ),
			static function () use ( $store ): void {
				$rows  = array_values( (array) $store->get( 'support_links' ) );
				$icons = array(
					''       => __( 'No icon', 'rb-site-kit' ),
					'heart'  => __( 'Heart', 'rb-site-kit' ),
					'gift'   => __( 'Gift', 'rb-site-kit' ),
					'star'   => __( 'Star', 'rb-site-kit' ),
					'link'   => __( 'Link', 'rb-site-kit' ),
					'share'  => __( 'Arrow', 'rb-site-kit' ),
				);
				echo '<table class="widefat striped" style="max-width:60rem;table-layout:fixed"><colgroup><col style="width:22%" /><col style="width:26%" /><col style="width:36%" /><col style="width:16%" /></colgroup><thead><tr><th>' . esc_html__( 'Name', 'rb-site-kit' ) . '</th><th>' . esc_html__( 'Amount', 'rb-site-kit' ) . '</th><th>' . esc_html__( 'Link', 'rb-site-kit' ) . '</th><th>' . esc_html__( 'Icon', 'rb-site-kit' ) . '</th></tr></thead><tbody>';
				for ( $i = 0; $i < Settings::SUPPORT_ROWS; $i++ ) {
					$row  = is_array( $rows[ $i ] ?? null ) ? $rows[ $i ] : array();
					$name = static fn ( string $k ): string => $store->field( 'support_links', (string) $i, $k );
					echo '<tr>';
					/* translators: %d: row number. */
					$n = sprintf( __( 'option %d', 'rb-site-kit' ), $i + 1 );
					printf( '<td><input type="text" class="regular-text" style="width:100%%" name="%s" value="%s" aria-label="%s" /></td>', esc_attr( $name( 'label' ) ), esc_attr( (string) ( $row['label'] ?? '' ) ), esc_attr( __( 'Name', 'rb-site-kit' ) . ', ' . $n ) );
					printf( '<td><input type="text" style="width:100%%" name="%s" value="%s" placeholder="%s" aria-label="%s" /></td>', esc_attr( $name( 'amount' ) ), esc_attr( (string) ( $row['amount'] ?? '' ) ), esc_attr__( '$3 a month', 'rb-site-kit' ), esc_attr( __( 'Amount', 'rb-site-kit' ) . ', ' . $n ) );
					printf( '<td><input type="url" style="width:100%%" name="%s" value="%s" placeholder="https://" aria-label="%s" /></td>', esc_attr( $name( 'url' ) ), esc_attr( (string) ( $row['url'] ?? '' ) ), esc_attr( __( 'Link', 'rb-site-kit' ) . ', ' . $n ) );
					echo '<td><select name="' . esc_attr( $name( 'icon' ) ) . '" aria-label="' . esc_attr( __( 'Icon', 'rb-site-kit' ) . ', ' . $n ) . '">';
					foreach ( $icons as $value => $text ) {
						echo '<option value="' . esc_attr( $value ) . '"' . selected( SupportIcons::normalize( (string) ( $row['icon'] ?? '' ) ), $value, false ) . '>' . esc_html( $text ) . '</option>';
					}
					echo '</select></td></tr>';
				}
				echo '</tbody></table>';
				echo '<p class="description">' . esc_html__( 'Leave a name empty to remove that option. Options without a link show as "Link coming soon" until you add one.', 'rb-site-kit' ) . '</p>';
			}
		);
		$f->checkbox( 'support_hide_empty', __( 'Options without a link', 'rb-site-kit' ), __( 'Hide them instead of showing "Link coming soon"', 'rb-site-kit' ) );
		$f->text( 'support_page_url', __( 'Support page', 'rb-site-kit' ), esc_html__( 'A page with every way to support you, linked under the buttons and in the footer links. Optional.', 'rb-site-kit' ), placeholder: 'https://', type: 'url' );
		$f->text( 'support_page_label', __( 'Support page link text', 'rb-site-kit' ) );
		$f->textarea( 'support_note', __( 'Note', 'rb-site-kit' ), esc_html__( 'Small print under the box. If payments go to a for-profit business, say they aren\'t donations.', 'rb-site-kit' ), rows: 2 );
		$f->checkbox( 'support_after', __( 'After posts', 'rb-site-kit' ), __( 'Add the support box after the content', 'rb-site-kit' ) );
		self::checkboxes( $f, 'support_post_types', __( 'Add it to', 'rb-site-kit' ), self::postTypes() );
		$f->html(
			__( 'Shortcodes', 'rb-site-kit' ),
			static function (): void {
				echo '<p><code>[rbsk_support]</code> ' . esc_html__( 'the box', 'rb-site-kit' ) . ' · <code>[rbsk_support compact="1"]</code> ' . esc_html__( 'buttons only', 'rb-site-kit' ) . ' · <code>[rbsk_support_link]</code> ' . esc_html__( 'one link to the support page', 'rb-site-kit' ) . '</p>';
				echo '<p class="description">' . esc_html__( 'Or add the "Support box" block.', 'rb-site-kit' ) . '</p>';
			}
		);
	}

	public static function legalRows( Fields $f ): void {
		$store = $f->settings();
		$f->html(
			'',
			static function (): void {
				echo '<div class="notice notice-info inline"><p>' . esc_html__( 'The plugin makes starting drafts of these pages from the details below. They are written in plain language for a personal or small-business site, but they are not legal advice: read each one, change anything that doesn\'t match what your site does, and ask a lawyer if you are unsure. Existing pages are never changed.', 'rb-site-kit' ) . '</p></div>';
			}
		);
		$f->html(
			__( 'Pages', 'rb-site-kit' ),
			static function () use ( $store ): void {
				echo '<table class="widefat striped" style="max-width:56rem"><tbody>';
				foreach ( Templates::pages() as $key => $page ) {
					$id     = LegalPages::pageId( $key );
					$status = $id ? get_post_status( $id ) : '';
					echo '<tr><th scope="row" style="width:12rem"><label for="rbsk-legal-' . esc_attr( $key ) . '">' . esc_html( $page['title'] ) . '</label></th><td>';
					wp_dropdown_pages(
						array(
							'name'              => $store->field( 'legal_pages', $key ),
							'id'                => 'rbsk-legal-' . $key,
							'selected'          => $id,
							'show_option_none'  => esc_html__( '— None yet —', 'rb-site-kit' ),
							'option_none_value' => '0',
							'post_status'       => array( 'publish', 'draft', 'pending', 'private' ),
						)
					);
					if ( $id ) {
						echo ' <span class="rbsk-status">' . esc_html( 'publish' === $status ? __( 'Published', 'rb-site-kit' ) : __( 'Not published yet, so not linked', 'rb-site-kit' ) ) . '</span>';
						echo ' · <a href="' . esc_url( (string) get_edit_post_link( $id ) ) . '">' . esc_html__( 'Edit', 'rb-site-kit' ) . '</a>';
						echo ' · <button type="submit" class="button-link" form="rbsk-legal-make" name="only" value="' . esc_attr( $key ) . '">' . esc_html__( 'Make a new draft from the template', 'rb-site-kit' ) . '</button>';
					}
					echo '</td></tr>';
				}
				echo '</tbody></table>';
				echo '<p style="margin-top:1em"><button type="submit" class="button button-secondary" form="rbsk-legal-make">' . esc_html__( 'Make draft pages for any that are missing', 'rb-site-kit' ) . '</button></p>';
				echo '<p class="description">' . esc_html__( 'Save your details below first. A page that already exists with the usual address (for example /privacy-policy/) is used instead of making a new one.', 'rb-site-kit' ) . '</p>';
			}
		);
		$f->heading( __( 'Details for the drafts', 'rb-site-kit' ), esc_html__( 'Used when the drafts are made. Changing them later doesn\'t change pages that already exist.', 'rb-site-kit' ) );
		$f->text( 'legal_owner', __( 'Your name', 'rb-site-kit' ), esc_html__( 'Who runs the site. Defaults to the site title.', 'rb-site-kit' ) );
		$f->text( 'legal_business', __( 'Business', 'rb-site-kit' ), esc_html__( 'Optional: "run by Jane Doe, through Acme LLC".', 'rb-site-kit' ) );
		$f->text( 'legal_contact_email', __( 'Contact email', 'rb-site-kit' ), type: 'email' );
		$f->text( 'legal_contact_url', __( 'Contact page', 'rb-site-kit' ), placeholder: 'https://', type: 'url' );
		$f->text( 'legal_location', __( 'Governing law', 'rb-site-kit' ), esc_html__( 'For example "the State of Oregon, USA".', 'rb-site-kit' ) );
		$f->text( 'legal_mailing_list', __( 'Mailing list service', 'rb-site-kit' ), esc_html__( 'Where your list is kept, as it should read in "kept in ___": for example "FluentCRM on my business site, rbcreativesolutions.net" or "GetResponse". Empty if you have no mailing list.', 'rb-site-kit' ) );
		$f->text( 'legal_analytics', __( 'Analytics', 'rb-site-kit' ), esc_html__( 'For example Google Analytics. Empty if you use none.', 'rb-site-kit' ) );
		$f->text( 'legal_payments', __( 'Payment services', 'rb-site-kit' ), esc_html__( 'Who handles support payments, for example "Ko-fi and Stripe". Empty for none.', 'rb-site-kit' ) );
		$f->text( 'legal_affiliates', __( 'Affiliate programs', 'rb-site-kit' ), esc_html__( 'Other than Amazon, for example "the eBay Partner Network".', 'rb-site-kit' ) );
		$f->checkbox( 'legal_amazon', __( 'Amazon Associates', 'rb-site-kit' ), __( 'I\'m an Amazon Associate (adds the required sentence)', 'rb-site-kit' ) );
		$f->checkbox( 'legal_comments', __( 'Comments', 'rb-site-kit' ), __( 'Visitors can leave comments', 'rb-site-kit' ) );
		$f->heading( __( 'Footer links', 'rb-site-kit' ), wp_kses_post( __( 'Put <code>[rbsk_legal_links]</code> or the "Legal links" block in your footer. Only published pages are linked.', 'rb-site-kit' ) ) );
		$f->checkbox( 'legal_footer_support', __( 'Support link', 'rb-site-kit' ), __( 'Add the support page to the footer links', 'rb-site-kit' ) );
		$f->checkbox( 'legal_footer_auto', __( 'No footer to edit?', 'rb-site-kit' ), __( 'Print the links at the very bottom of every page instead', 'rb-site-kit' ) );
	}

	public static function storeRows( Fields $f ): void {
		$store = $f->settings();
		$f->html(
			'',
			static function (): void {
				echo '<p>' . esc_html__( 'FluentCart\'s buy buttons say "Buy Now". Change the words for each product here, for example "Support Now" for a support subscription. The screen-reader label changes too.', 'rb-site-kit' ) . '</p>';
			}
		);
		$f->text( 'store_buy_default', __( 'All products', 'rb-site-kit' ), esc_html__( 'Used for any product without its own text below. Leave empty to keep "Buy Now".', 'rb-site-kit' ), placeholder: __( 'Buy Now', 'rb-site-kit' ) );
		$f->html(
			__( 'Each product', 'rb-site-kit' ),
			static function () use ( $store ): void {
				$products = \RBSiteKit\Store::products();
				if ( array() === $products ) {
					echo '<p class="description">' . esc_html__( 'No FluentCart products yet. Install FluentCart and add a product, then come back here.', 'rb-site-kit' ) . '</p>';
					return;
				}
				$labels  = (array) $store->get( 'store_buy_labels' );
				$default = (string) $store->get( 'store_buy_default' );
				echo '<table class="widefat striped" style="max-width:40rem"><thead><tr><th>' . esc_html__( 'Product', 'rb-site-kit' ) . '</th><th>' . esc_html__( 'Button text', 'rb-site-kit' ) . '</th></tr></thead><tbody>';
				foreach ( $products as $id => $title ) {
					$field = 'rbsk-buy-' . $id;
					printf(
						'<tr><th scope="row" style="width:45%%"><label for="%1$s">%2$s</label></th><td><input type="text" id="%1$s" style="width:100%%" name="%3$s" value="%4$s" placeholder="%5$s" /></td></tr>',
						esc_attr( $field ),
						esc_html( $title ),
						esc_attr( $store->field( 'store_buy_labels', (string) $id ) ),
						esc_attr( (string) ( $labels[ $id ] ?? '' ) ),
						esc_attr( '' !== $default ? $default : __( 'Buy Now', 'rb-site-kit' ) )
					);
				}
				echo '</tbody></table>';
				echo '<p class="description">' . esc_html__( 'Leave a box empty to use the text for all products.', 'rb-site-kit' ) . '</p>';
			}
		);
	}

	public static function generalRows( Fields $f ): void {
		$f->checkbox( 'load_styles', __( 'Styles', 'rb-site-kit' ), __( 'Use the plugin\'s styles for the support box and footer links', 'rb-site-kit' ), esc_html__( 'Untick to style the rbsk- classes yourself.', 'rb-site-kit' ) );
		$f->checkbox( 'remove_data', __( 'Uninstall', 'rb-site-kit' ), __( 'Delete these settings when the plugin is deleted', 'rb-site-kit' ), esc_html__( 'Legal pages are your content and are never deleted.', 'rb-site-kit' ) );
	}

	/** The form the legal page buttons belong to (forms can't be nested inside the settings form). */
	public static function legalForm(): void {
		echo '<form method="post" id="rbsk-legal-make" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="' . esc_attr( LegalPages::ACTION ) . '" />';
		wp_nonce_field( LegalPages::ACTION );
		echo '</form>';
	}
}
