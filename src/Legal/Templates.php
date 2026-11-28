<?php
/**
 * Starting drafts for the legal pages, filled in from the Legal settings. They're plain-language
 * templates to read and change, not legal advice.
 *
 * @package RBSiteKit
 */

declare(strict_types=1);

namespace RBSiteKit\Legal;

use RBSiteKit\Settings;

final class Templates {

	/**
	 * The pages: key => title and default slug. Titles are translated, so call this after init.
	 *
	 * @return array<string, array{title: string, slug: string}>
	 */
	public static function pages(): array {
		return array(
			'privacy'       => array( 'title' => __( 'Privacy Policy', 'rb-site-kit' ), 'slug' => 'privacy-policy' ),
			'terms'         => array( 'title' => __( 'Terms of Use', 'rb-site-kit' ), 'slug' => 'terms' ),
			'affiliate'     => array( 'title' => __( 'Affiliate Disclosure', 'rb-site-kit' ), 'slug' => 'affiliate-disclosure' ),
			'accessibility' => array( 'title' => __( 'Accessibility Statement', 'rb-site-kit' ), 'slug' => 'accessibility' ),
		);
	}

	/**
	 * Block markup for a page.
	 *
	 * @param string $key Page key.
	 */
	public static function content( string $key ): string {
		$blocks = match ( $key ) {
			'privacy'       => self::privacy(),
			'terms'         => self::terms(),
			'affiliate'     => self::affiliate(),
			'accessibility' => self::accessibility(),
			default         => array(),
		};
		$blocks[] = self::p(
			/* translators: %s: date. */
			sprintf( __( 'Last updated %s.', 'rb-site-kit' ), wp_date( (string) get_option( 'date_format' ) ) )
		);
		/**
		 * The blocks of a legal page's starting draft.
		 *
		 * @param list<string> $blocks Block markup, one block per item.
		 * @param string       $key    privacy, terms, affiliate or accessibility.
		 */
		$blocks = (array) apply_filters( 'rbsk_legal_template', $blocks, $key );
		return implode( "\n\n", $blocks );
	}

	/** @return list<string> */
	private static function privacy(): array {
		$s        = self::facts();
		$out      = array();
		$out[]    = self::p( sprintf( '%s (%s) is run by %s%s. This page explains what information the site collects, why, and what you can do about it.', $s['site'], $s['url'], $s['owner'], $s['business'] ) );
		$out[]    = self::h( 'The short version' );
		$out[]    = self::ul(
			array_filter(
				array(
					'I collect as little as I can, and I never sell your information.',
					'' !== $s['list'] ? sprintf( 'If you join my mailing list, your name and email are kept in %s so I can send you emails. Every email has an unsubscribe link.', $s['list'] ) : '',
					'You can ask me to show you or delete what I have about you.',
				)
			)
		);
		$out[] = self::h( 'What I collect and why' );
		if ( '' !== $s['list'] ) {
			$out[] = self::h( 'Mailing list', 3 );
			$out[] = self::p( sprintf( 'When you sign up, I ask for your email address and, if you like, your name. They are kept in %s, which I use to send my emails. It records whether emails are opened and which links are clicked. I use this to send you what you signed up for and to see what readers find useful.', $s['list'] ) );
		}
		if ( $s['comments'] ) {
			$out[] = self::h( 'Comments', 3 );
			$out[] = self::p( 'When you leave a comment, the site stores your name, email address, website (if you give one), the comment itself, your IP address and your browser\'s user agent, to help spot spam. Your email address is never shown publicly. An anonymised string made from your email may be sent to the Gravatar service to show your profile picture, if you have one.' );
		}
		$out[] = self::h( 'Emails and messages you send me', 3 );
		$out[] = self::p( 'If you email me or use a contact form, I keep your message and your contact details so I can reply.' );
		if ( '' !== $s['payments'] ) {
			$out[] = self::h( 'Support payments', 3 );
			$out[] = self::p( sprintf( 'Support payments and tips are handled by %s. I receive your name, email address and the amount, but never your card or bank details. Their privacy policies cover what they collect.', $s['payments'] ) );
		}
		$out[] = self::h( 'Visits to the site', 3 );
		$out[] = '' !== $s['analytics']
			? self::p( sprintf( 'I use %s to see how many people visit and which pages they read. It records things like the pages viewed, the site you came from, your browser and device, and your approximate location.', $s['analytics'] ) )
			: self::p( 'I don\'t use analytics or advertising tools that follow you around the web.' );
		$out[] = self::p( 'Like any website, the site\'s host and security services see your IP address and browser details when you visit. They use them to deliver pages and block attacks, and keep server logs for a short time.' );
		$out[] = self::h( 'Cookies', 3 );
		$out[] = self::p( sprintf( 'The site uses a few cookies: WordPress sets some when you log in%s, and the services named above may set their own. You can block or delete cookies in your browser; the site still works without them.', $s['comments'] ? ' or leave a comment' : '' ) );
		if ( '' !== $s['affiliates'] || $s['amazon'] ) {
			$out[] = self::h( 'Affiliate links', 3 );
			$out[] = self::p( 'Some links are affiliate links. When you click one, the store you visit may set a cookie so it can tell that you came from this site. What happens there is covered by that store\'s privacy policy.' );
		}
		$out[] = self::h( 'Embedded content', 3 );
		$out[] = self::p( 'Posts may include videos, posts or other content from other sites. Embedded content behaves as if you had visited that site, which may collect information about you.' );
		$out[] = self::h( 'Who I share it with' );
		$out[] = self::p( 'Only the services that help run the site and send emails, as described above, and only what they need. I don\'t sell, rent or trade your information. I would share it if the law required me to.' );
		$out[] = self::h( 'How long I keep it' );
		$out[] = self::p( 'Mailing list details are kept until you unsubscribe or ask me to delete them.' . ( $s['comments'] ? ' Comments are kept as long as they are on the site.' : '' ) . ' Messages are kept as long as I need them to help you.' );
		$out[] = self::h( 'Your choices' );
		$out[] = self::ul(
			array(
				'Unsubscribe at any time with the link at the bottom of every email.',
				'Ask for a copy of the information I have about you, or ask me to correct or delete it.',
				'Depending on where you live (for example California, other US states, the UK or the EU), you may have further rights. Ask, and I will help.',
			)
		);
		$out[] = self::h( 'Children' );
		$out[] = self::p( 'This site is not meant for children under 13, and I don\'t knowingly collect information from them.' );
		$out[] = self::h( 'Changes and questions' );
		$out[] = self::p( 'If this policy changes, I will update this page and the date below. ' . $s['contact_sentence'] );
		return $out;
	}

	/** @return list<string> */
	private static function terms(): array {
		$s     = self::facts();
		$out   = array();
		$out[] = self::p( sprintf( 'These terms apply to %s (%s), run by %s%s. By using the site, you agree to them.', $s['site'], $s['url'], $s['owner'], $s['business'] ) );
		$out[] = self::h( 'My content' );
		$out[] = self::p( sprintf( 'Unless a page says otherwise, the writing, photos and other content on this site belong to %s. You are welcome to quote a short part with a link back to the page. Please ask before copying more than that.', $s['owner'] ) );
		$out[] = self::p( 'Software and code I share, such as plugins, come with their own licence, which is stated where you download them.' );
		$out[] = self::h( 'Information, not professional advice' );
		$out[] = self::p( 'I write about my own experience. Nothing on this site is medical, legal, financial or other professional advice. Please talk to a qualified professional about your own situation.' );
		$out[] = self::h( 'Recommendations and affiliate links' );
		$out[] = self::p( 'I recommend things I use, things I have made, and things I would be willing to use myself. Some links are affiliate links, and I may earn a commission if you buy through them. See the Affiliate Disclosure for details. Prices, availability and descriptions on other sites can change, so check them there.' );
		if ( $s['comments'] ) {
			$out[] = self::h( 'Comments and things you send' );
			$out[] = self::p( 'You are responsible for what you post. Please be kind and keep to the topic. I may edit or remove comments that are abusive, off-topic, spam or that share other people\'s private information. By posting, you let me show your comment on the site.' );
		}
		$out[] = self::h( 'Links to other sites' );
		$out[] = self::p( 'I link to other sites I think are useful, but I don\'t control them and am not responsible for what they say or do.' );
		$out[] = self::h( 'No guarantees' );
		$out[] = self::p( 'I do my best to keep the site accurate and working, but it is provided as it is, without guarantees. To the extent the law allows, I am not liable for losses that come from using the site or relying on its content.' );
		$out[] = self::h( 'Changes' );
		$out[] = self::p( 'I may update these terms. The date below shows when they last changed.' );
		$out[] = self::h( 'The law that applies' );
		$out[] = self::p( sprintf( 'These terms are governed by the laws of %s.', $s['location'] ) );
		$out[] = self::h( 'Questions' );
		$out[] = self::p( $s['contact_sentence'] );
		return $out;
	}

	/** @return list<string> */
	private static function affiliate(): array {
		$s     = self::facts();
		$out   = array();
		$out[] = self::p( 'Some links on this site may earn me a small commission. Here\'s how that works.' );
		$out[] = self::h( 'What an affiliate link is' );
		$out[] = self::p( 'Some posts and pages link to books, products and services I use or recommend. Some of those links are affiliate links: if you buy through one, I may earn a small commission. It costs you nothing extra.' );
		$out[] = self::h( 'How I choose what to recommend' );
		$out[] = self::p( 'I recommend things I use, things I\'ve made, and things I haven\'t used but would be willing to use myself. A commission never decides what I recommend.' );
		if ( $s['amazon'] ) {
			$out[] = self::h( 'Amazon' );
			$out[] = self::p( 'As an Amazon Associate I earn from qualifying purchases.' );
		}
		if ( '' !== $s['affiliates'] ) {
			$out[] = self::h( 'Other programs' );
			$out[] = self::p( sprintf( 'I\'m also a member of these affiliate programs: %s.', $s['affiliates'] ) );
		}
		$out[] = self::h( 'Where you\'ll see a notice' );
		$out[] = self::p( 'Pages with affiliate links show a short note near the links, and the links are marked as sponsored for search engines. Emails and social posts that include affiliate links say so too.' );
		$out[] = self::h( 'Questions' );
		$out[] = self::p( $s['contact_sentence'] );
		return $out;
	}

	/** @return list<string> */
	private static function accessibility(): array {
		$s     = self::facts();
		$out   = array();
		$out[] = self::p( sprintf( 'I want everyone to be able to use %s, including people who use screen readers, keyboards, magnifiers, voice control or other assistive technology.', $s['site'] ) );
		$out[] = self::h( 'What I aim for' );
		$out[] = self::p( 'I aim to meet the Web Content Accessibility Guidelines (WCAG) 2.2 at level AA.' );
		$out[] = self::h( 'What I do' );
		$out[] = self::ul(
			array(
				'Pages work with a keyboard, with a visible focus outline.',
				'Text and buttons have strong colour contrast, and text can be enlarged without breaking the layout.',
				'Images have text descriptions, and decorative images are hidden from screen readers.',
				'Headings, lists and landmarks give pages a clear structure.',
				'Animations are reduced when your device asks for reduced motion.',
			)
		);
		$out[] = self::h( 'Known limitations' );
		$out[] = self::p( 'Some older posts, PDFs and content embedded from other sites (such as videos) may not meet every guideline yet. I fix problems as I find them.' );
		$out[] = self::h( 'Tell me about a problem' );
		$out[] = self::p( 'If something on the site is hard to use, please let me know which page and what happened, and I\'ll do my best to fix it or get you the information another way. ' . $s['contact_sentence'] );
		return $out;
	}

	/**
	 * Values used in the templates, with fallbacks.
	 *
	 * @return array<string, mixed>
	 */
	private static function facts(): array {
		$business = (string) Settings::get( 'legal_business' );
		$email    = (string) Settings::get( 'legal_contact_email' );
		$page     = (string) Settings::get( 'legal_contact_url' );
		if ( '' !== $email && '' !== $page ) {
			$contact = sprintf( 'You can reach me by email at <a href="mailto:%1$s">%1$s</a> or through the <a href="%2$s">contact page</a>.', esc_html( $email ), esc_url( $page ) );
		} elseif ( '' !== $email ) {
			$contact = sprintf( 'You can reach me by email at <a href="mailto:%1$s">%1$s</a>.', esc_html( $email ) );
		} elseif ( '' !== $page ) {
			$contact = sprintf( 'You can reach me through the <a href="%s">contact page</a>.', esc_url( $page ) );
		} else {
			$contact = 'You can reach me through the contact details on this site.';
		}
		$location = (string) Settings::get( 'legal_location' );
		return array(
			'site'             => esc_html( wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES ) ),
			'url'              => esc_html( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ),
			'owner'            => esc_html( Settings::owner() ),
			'business'         => '' !== $business ? esc_html( ', through ' . $business ) : '',
			'list'             => esc_html( (string) Settings::get( 'legal_mailing_list' ) ),
			'analytics'        => esc_html( (string) Settings::get( 'legal_analytics' ) ),
			'payments'         => esc_html( (string) Settings::get( 'legal_payments' ) ),
			'affiliates'       => esc_html( (string) Settings::get( 'legal_affiliates' ) ),
			'amazon'           => (bool) Settings::get( 'legal_amazon' ),
			'comments'         => (bool) Settings::get( 'legal_comments' ),
			'location'         => esc_html( '' !== $location ? $location : 'the United States' ),
			'contact_sentence' => $contact,
		);
	}

	/**
	 * A paragraph block. The text may contain links; it is filtered with wp_kses_post().
	 *
	 * @param string $html Text.
	 */
	private static function p( string $html ): string {
		return "<!-- wp:paragraph -->\n<p>" . wp_kses_post( $html ) . "</p>\n<!-- /wp:paragraph -->";
	}

	/**
	 * A heading block.
	 *
	 * @param string $text  Heading.
	 * @param int    $level 2 or 3.
	 */
	private static function h( string $text, int $level = 2 ): string {
		$attrs = 2 === $level ? '' : ' {"level":' . $level . '}';
		return "<!-- wp:heading{$attrs} -->\n<h{$level} class=\"wp-block-heading\">" . esc_html( $text ) . "</h{$level}>\n<!-- /wp:heading -->";
	}

	/**
	 * A list block.
	 *
	 * @param array<int, string> $items Items (may contain links).
	 */
	private static function ul( array $items ): string {
		$li = '';
		foreach ( $items as $item ) {
			$li .= "<!-- wp:list-item -->\n<li>" . wp_kses_post( $item ) . "</li>\n<!-- /wp:list-item -->\n";
		}
		return "<!-- wp:list -->\n<ul class=\"wp-block-list\">" . $li . "</ul>\n<!-- /wp:list -->";
	}
}
