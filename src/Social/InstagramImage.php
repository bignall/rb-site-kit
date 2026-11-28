<?php
/**
 * A JPEG copy of a featured image in a shape Instagram accepts (4:5 portrait to 1.91:1
 * landscape, at most 1080 pixels wide). Instagram only takes JPEG. Images already in range are
 * only converted and resized; others are trimmed from the middle.
 *
 * The copy is saved once in uploads/rb-site-kit/ and reused until the image changes.
 *
 * @package RBSiteKit
 */

declare(strict_types=1);

namespace RBSiteKit\Social;

final class InstagramImage {

	private const META    = '_rbsk_instagram_jpeg';
	private const MIN     = 0.8;   // 4:5.
	private const MAX     = 1.91;  // 1.91:1.
	private const WIDTH   = 1080;
	private const QUALITY = 86;

	/**
	 * The JPEG's address, or '' when one can't be made.
	 *
	 * @param int $attachment_id Image.
	 * @return array{url: string, width: int, height: int}|null
	 */
	public static function for( int $attachment_id ): ?array {
		$file = $attachment_id ? get_attached_file( $attachment_id ) : '';
		if ( ! $file || ! file_exists( $file ) ) {
			return null;
		}
		$key   = md5( $file . '|' . (string) filemtime( $file ) . '|v1' );
		$saved = get_post_meta( $attachment_id, self::META, true );
		if ( is_array( $saved ) && ( $saved['key'] ?? '' ) === $key && ! empty( $saved['path'] ) && file_exists( (string) $saved['path'] ) ) {
			return array(
				'url'    => (string) $saved['url'],
				'width'  => (int) $saved['width'],
				'height' => (int) $saved['height'],
			);
		}

		$editor = wp_get_image_editor( $file );
		if ( is_wp_error( $editor ) ) {
			return null;
		}
		$size = $editor->get_size();
		$w    = (int) ( $size['width'] ?? 0 );
		$h    = (int) ( $size['height'] ?? 0 );
		if ( $w < 200 || $h < 200 ) {
			return null;
		}
		$ratio = $w / $h;
		if ( $ratio > self::MAX ) {
			$new = (int) floor( $h * self::MAX );
			$editor->crop( (int) floor( ( $w - $new ) / 2 ), 0, $new, $h );
			$w = $new;
		} elseif ( $ratio < self::MIN ) {
			$new = (int) floor( $w / self::MIN );
			$editor->crop( 0, (int) floor( ( $h - $new ) / 2 ), $w, $new );
			$h = $new;
		}
		if ( $w > self::WIDTH ) {
			$editor->resize( self::WIDTH, null );
		}
		$editor->set_quality( self::QUALITY );

		$uploads = wp_upload_dir();
		$dir     = trailingslashit( $uploads['basedir'] ) . 'rb-site-kit';
		if ( ! wp_mkdir_p( $dir ) ) {
			return null;
		}
		$name  = 'instagram-' . $attachment_id . '-' . substr( $key, 0, 10 ) . '.jpg';
		$saved = $editor->save( trailingslashit( $dir ) . $name, 'image/jpeg' );
		if ( is_wp_error( $saved ) || empty( $saved['path'] ) ) {
			return null;
		}
		$old = get_post_meta( $attachment_id, self::META, true );
		if ( is_array( $old ) && ! empty( $old['path'] ) && $old['path'] !== $saved['path'] ) {
			wp_delete_file( (string) $old['path'] );
		}
		$result = array(
			'key'    => $key,
			'path'   => (string) $saved['path'],
			'url'    => trailingslashit( $uploads['baseurl'] ) . 'rb-site-kit/' . $name,
			'width'  => (int) $saved['width'],
			'height' => (int) $saved['height'],
		);
		update_post_meta( $attachment_id, self::META, $result );
		return array(
			'url'    => $result['url'],
			'width'  => $result['width'],
			'height' => $result['height'],
		);
	}
}
