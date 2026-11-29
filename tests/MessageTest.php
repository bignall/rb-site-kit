<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use RBSiteKit\Social\Bluesky;
use RBSiteKit\Social\Message;

final class MessageTest extends TestCase {

	private function message( string $short, array $tags = array( '#books', '#servicedogs' ), string $disclosure = '' ): Message {
		return new Message( 'item', 5, 'Atomic Habits', 'https://example.com/where-to-buy/atomic-habits/', $short, $short . ' More.', $tags, '', 0, $disclosure );
	}

	public function test_short_text_fits_with_link_and_tags(): void {
		$m    = $this->message( 'A book about small habits.', array( '#books', '#habits' ), '#ad: I may earn a commission.' );
		$text = $m->text( 300, false );
		$this->assertStringContainsString( 'A book about small habits.', $text );
		$this->assertStringContainsString( '#ad: I may earn a commission.', $text );
		$this->assertStringContainsString( '#books #habits', $text );
		$this->assertStringNotContainsString( 'https://', $text );
		$this->assertStringEndsWith( 'https://example.com/where-to-buy/atomic-habits/', $m->text( 500 ) );
	}

	public function test_long_body_is_cut_to_the_limit(): void {
		$m    = $this->message( str_repeat( 'Habits build slowly over many quiet days. ', 20 ), array( '#books' ), '#ad' );
		$text = $m->text( 280 );
		// The link counts as 23 on X and Mastodon.
		$counted = Message::length( str_replace( 'https://example.com/where-to-buy/atomic-habits/', str_repeat( 'x', 23 ), $text ) );
		$this->assertLessThanOrEqual( 280, $counted );
		$this->assertStringContainsString( '…', $text );
		$this->assertStringContainsString( '#ad', $text );
	}

	public function test_bluesky_facets_use_byte_offsets(): void {
		$text   = "Café dogs 🐕 #servicedogs and #books";
		$facets = Bluesky::facets( $text );
		$this->assertCount( 2, $facets );
		$first = $facets[0]['index'];
		$this->assertSame( '#servicedogs', substr( $text, $first['byteStart'], $first['byteEnd'] - $first['byteStart'] ) );
		$this->assertSame( 'servicedogs', $facets[0]['features'][0]['tag'] );
	}

	public function test_tag_word(): void {
		$this->assertSame( 'ServiceDogs', Message::tagWord( 'service dogs' ) );
		$this->assertSame( 'Café', Message::tagWord( 'café' ) );
	}

	public function test_bluesky_handle(): void {
		$this->assertSame( 'bignall.bsky.social', \RBSiteKit\Settings::blueskyHandle( '@Bignall' ) );
		$this->assertSame( 'rosinabignall.com', \RBSiteKit\Settings::blueskyHandle( 'rosinabignall.com' ) );
		$this->assertSame( 'me@example.com', \RBSiteKit\Settings::blueskyHandle( 'me@example.com' ) );
		$this->assertSame( 'name', \RBSiteKit\Settings::blueskyHandle( 'name', 'https://pds.example.com' ) );
	}

	public function test_little_text_escapes_linkedin_reserved_characters(): void {
		$this->assertSame( 'Habits \\(book\\) \\#ad \\@me a\\_b', Message::littleText( 'Habits (book) #ad @me a_b' ) );
	}
}
