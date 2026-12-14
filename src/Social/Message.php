<?php
/**
 * What gets posted about a blog post or a Recommendation Shelf item, and the text for each network,
 * fitted to its length limit.
 *
 * Items use their reviewed social posts from Recommendation Shelf and always carry the affiliate
 * disclosure. Blog posts use their title and excerpt. Every message links to the page on this
 * site, never straight to a store.
 *
 * @package RBSiteKit
 */

declare(strict_types=1);

namespace RBSiteKit\Social;

use RBSiteKit\Settings;

final class Message {

	/**
	 * @param string       $kind       'post' or 'item'.
	 * @param int          $id         Post ID.
	 * @param string       $title      Plain title.
	 * @param string       $url        Address of the page on this site.
	 * @param string       $short      Short text (no link, no hashtags).
	 * @param string       $long       Longer text (no link, no hashtags).
	 * @param list<string> $hashtags   Hashtags, with #.
	 * @param string       $image      Image address, or ''.
	 * @param int          $imageId    Attachment ID of the image, or 0.
	 * @param string       $disclosure Disclosure to add, or ''.
	 */
	public function __construct(
		public readonly string $kind,
		public readonly int $id,
		public readonly string $title,
		public readonly string $url,
		public readonly string $short,
		public readonly string $long,
		public readonly array $hashtags,
		public readonly string $image,
		public readonly int $imageId,
		public readonly string $disclosure,
	) {}

	/**
	 * Build the message for a post or item, or null when there's nothing to post.
	 *
	 * @param int $id Post ID.
	 */
	public static function for( int $id ): ?self {
		$post = get_post( $id );
		if ( ! $post || 'publish' !== $post->post_status || '' !== $post->post_password ) {
			return null;
		}
		$title = self::plain( get_the_title( $post ) );
		$url   = (string) get_permalink( $post );
		$thumb = (int) get_post_thumbnail_id( $post );
		$image = $thumb ? (string) wp_get_attachment_image_url( $thumb, 'large' ) : '';

		if ( self::isItem( $post ) ) {
			$social = (string) self::itemSocial();
			$s      = $social::get( $id );
			if ( ! $social::isReady( $id ) ) {
				return null;
			}
			$message = new self( 'item', $id, $title, $url, $s['short'], '' !== $s['long'] ? $s['long'] : $s['short'], $s['tags'], $image, $thumb, trim( (string) Settings::get( 'social_disclosure' ) ) );
		} else {
			$excerpt = self::plain( has_excerpt( $post ) ? $post->post_excerpt : wp_trim_words( strip_shortcodes( $post->post_content ), 40, '…' ) );
			$tags    = array();
			foreach ( (array) get_the_tags( $id ) as $tag ) {
				if ( $tag instanceof \WP_Term ) {
					$tags[] = '#' . self::tagWord( $tag->name );
				}
			}
			$short   = '' !== $excerpt ? $title . "\n\n" . $excerpt : $title;
			$message = new self( 'post', $id, $title, $url, $short, $short, array_slice( array_values( array_filter( $tags, static fn ( string $t ): bool => '#' !== $t ) ), 0, 3 ), $image, $thumb, '' );
		}

		/**
		 * The message posted about a post or item.
		 *
		 * @param Message $message Message.
		 */
		$filtered = apply_filters( 'rbsk_social_message', $message );
		return $filtered instanceof self ? $filtered : $message;
	}

	/** Item post types: Recommendation Shelf's, and Where to Buy's from before it was renamed. */
	public const ITEM_TYPES = array( 'bignall_rs_item', 'wtb_item' );

	/**
	 * The class that knows an item's social posts: Recommendation Shelf's, or Where to Buy's before 0.15.0.
	 *
	 * @return class-string|null
	 */
	public static function itemSocial(): ?string {
		foreach ( array( '\\BignallRS\\Social', '\\WhereToBuy\\Social' ) as $class ) {
			if ( class_exists( $class ) ) {
				return $class;
			}
		}
		return null;
	}

	/**
	 * Whether a post is a Recommendation Shelf item (and Recommendation Shelf can tell us its social posts).
	 *
	 * @param \WP_Post $post Post.
	 */
	public static function isItem( \WP_Post $post ): bool {
		return in_array( $post->post_type, self::ITEM_TYPES, true ) && null !== self::itemSocial();
	}

	/**
	 * Text for a network with a character limit.
	 *
	 * @param int  $limit   Maximum length (graphemes).
	 * @param bool $withUrl Put the link in the text (false when the network shows a link card).
	 * @param int  $urlCost How many characters the link counts as (Mastodon and X count 23).
	 * @param bool $long    Start from the longer text.
	 */
	public function text( int $limit, bool $withUrl = true, int $urlCost = 23, bool $long = false ): string {
		$body = $long ? $this->long : $this->short;
		$tail = array();
		if ( '' !== $this->disclosure ) {
			$tail[] = $this->disclosure;
		}
		$room = $limit - ( $withUrl ? $urlCost + 2 : 0 );
		// Hashtags only while they fit after a short body.
		$tags = '';
		foreach ( $this->hashtags as $tag ) {
			$try = trim( $tags . ' ' . $tag );
			if ( self::length( implode( "\n\n", array_filter( array_merge( array( self::fit( $body, 80 ) ), $tail, array( $try ) ) ) ) ) <= $room ) {
				$tags = $try;
			}
		}
		if ( '' !== $tags ) {
			$tail[] = $tags;
		}
		$tailText = implode( "\n\n", $tail );
		$bodyRoom = $room - ( '' !== $tailText ? self::length( $tailText ) + 2 : 0 );
		$parts    = array_filter( array( self::fit( $body, max( 20, $bodyRoom ) ), $tailText ) );
		$text     = implode( "\n\n", $parts );
		return $withUrl ? $text . "\n\n" . $this->url : $text;
	}

	/**
	 * Data for webhooks: every text, ready for each kind of network.
	 *
	 * @return array<string, mixed>
	 */
	public function payload(): array {
		$data = array(
			'event'                 => 'rbsk_share',
			'type'                  => $this->kind,
			'id'                    => $this->id,
			'title'                 => $this->title,
			'url'                   => $this->url,
			'text'                  => $this->text( 280 ),
			'threads_text'          => $this->text( 500 ),
			'short_text'            => $this->short,
			'long_text'             => $this->text( 2000, true, 23, true ),
			'hashtags'              => $this->hashtags,
			'disclosure'            => $this->disclosure,
			'image_url'             => $this->image,
			'image_width'           => 0,
			'image_height'          => 0,
			'image_alt'             => $this->title,
			'instagram_text'        => $this->instagramText(),
			'linkedin_text'         => self::littleText( $this->text( 2900, true, 23, true ) ),
			'instagram_image_url'   => '',
			'pinterest_title'       => self::fit( $this->title, 100 ),
			'pinterest_description' => self::fit( trim( $this->long . ( '' !== $this->disclosure ? ' ' . $this->disclosure : '' ) ), 500 ),
		);
		if ( $this->imageId ) {
			$src = wp_get_attachment_image_src( $this->imageId, 'large' );
			if ( $src ) {
				$data['image_width']  = (int) $src[1];
				$data['image_height'] = (int) $src[2];
			}
			$alt = (string) get_post_meta( $this->imageId, '_wp_attachment_image_alt', true );
			if ( '' !== $alt ) {
				$data['image_alt'] = $alt;
			}
			$jpeg = InstagramImage::for( $this->imageId );
			if ( null !== $jpeg ) {
				$data['instagram_image_url'] = $jpeg['url'];
			}
		}
		return $data;
	}

	/**
	 * Text in LinkedIn's "little text" format, where | { } @ [ ] ( ) < > # * _ ~ and \ have
	 * special meanings and must be escaped with a backslash, or LinkedIn rejects the post.
	 *
	 * @param string $text Plain text.
	 */
	public static function littleText( string $text ): string {
		return (string) preg_replace( '/([\\\\|{}@\[\]()<>#*_~])/', '\\\\$1', $text );
	}

	/**
	 * An Instagram caption: links can't be clicked there, so it points to the link in the bio.
	 */
	public function instagramText(): string {
		$host  = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		$host  = (string) preg_replace( '/^www\./', '', $host );
		$parts = array( self::fit( $this->long, 1800 ) );
		if ( '' !== $this->disclosure ) {
			$parts[] = $this->disclosure;
		}
		$parts[] = 'item' === $this->kind
			/* translators: %s: site address. */
			? sprintf( __( 'Where to buy it: %s (link in bio).', 'rb-site-kit' ), $host )
			/* translators: %s: site address. */
			: sprintf( __( 'Read it at %s (link in bio).', 'rb-site-kit' ), $host );
		if ( $this->hashtags ) {
			$parts[] = implode( ' ', array_slice( $this->hashtags, 0, 10 ) );
		}
		return implode( "\n\n", $parts );
	}

	/**
	 * Shorten text to a length, at a word, with an ellipsis.
	 *
	 * @param string $text  Text.
	 * @param int    $limit Maximum length.
	 */
	public static function fit( string $text, int $limit ): string {
		$text = trim( $text );
		if ( self::length( $text ) <= $limit ) {
			return $text;
		}
		$cut   = mb_substr( $text, 0, max( 1, $limit - 1 ) );
		$space = mb_strrpos( $cut, ' ' );
		if ( false !== $space && $space > $limit * 0.6 ) {
			$cut = mb_substr( $cut, 0, $space );
		}
		return rtrim( $cut, " \t\n\r,.;:–—-" ) . '…';
	}

	/**
	 * Length as people see it (graphemes when intl is available).
	 *
	 * @param string $text Text.
	 */
	public static function length( string $text ): int {
		if ( function_exists( 'grapheme_strlen' ) ) {
			$len = grapheme_strlen( $text );
			if ( is_int( $len ) ) {
				return $len;
			}
		}
		return mb_strlen( $text );
	}

	/**
	 * Plain text from HTML.
	 *
	 * @param string $html HTML.
	 */
	public static function plain( string $html ): string {
		return trim( (string) preg_replace( '/[ \t]+/', ' ', html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' ) ) );
	}

	/**
	 * A tag name as one hashtag word: "service dogs" becomes ServiceDogs.
	 *
	 * @param string $name Tag name.
	 */
	public static function tagWord( string $name ): string {
		$words = preg_split( '/[^\p{L}\p{N}]+/u', $name ) ?: array();
		return implode( '', array_map( static fn ( string $w ): string => mb_strtoupper( mb_substr( $w, 0, 1 ) ) . mb_substr( $w, 1 ), $words ) );
	}
}
