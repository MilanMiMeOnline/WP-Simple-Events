<?php
/**
 * Check ownership and detect changes between review and save.
 *
 * @package MiMe\WPSimpleEvents
 */

declare(strict_types=1);

namespace MiMe\WPSimpleEvents\Abilities;

use MiMe\WPSimpleEvents\Content\EventMeta;
use MiMe\WPSimpleEvents\Content\EventTaxonomies;
use RuntimeException;
use WP_Post;

/** The connection never inherits access to another author's events. */
final class AiEventGuard {
	/**
	 * Check the actual object, including native permissions.
	 *
	 * @param WP_Post $post Candidate event.
	 */
	public static function eligible( WP_Post $post ): bool {
		return get_current_user_id() === (int) $post->post_author
			&& ( new AiEventReader() )->visible( $post )
			&& current_user_can( 'edit_post', $post->ID )
			&& '' === get_post_meta( $post->ID, EventMeta::RECURRENCE, true )
			&& ( 'draft' === $post->post_status || AiAccess::permits( 'publish-event' ) );
	}

	/**
	 * Include same-second metadata changes, content, status, image and terms.
	 *
	 * @param WP_Post $post Event being reviewed.
	 * @throws RuntimeException When no reliable snapshot is available.
	 */
	public static function version( WP_Post $post ): string {
		$meta  = get_post_meta( $post->ID );
		$terms = wp_get_object_terms( $post->ID, array( EventTaxonomies::CATEGORY, EventTaxonomies::TAG ), array( 'fields' => 'tt_ids' ) );
		if ( ! is_array( $meta ) || ! is_array( $terms ) ) {
			throw new RuntimeException( 'Cannot read event version.' );
		}
		$meta = array_filter( $meta, static fn( string $key ): bool => str_starts_with( $key, '_wpse_' ) || in_array( $key, array( '_thumbnail_id', '_elementor_data', '_et_pb_use_builder' ), true ), ARRAY_FILTER_USE_KEY );
		ksort( $meta );
		sort( $terms, SORT_NUMERIC );
		$state = wp_json_encode( array( get_current_blog_id(), get_current_user_id(), $post->to_array(), $meta, $terms ) );
		if ( false === $state ) {
			throw new RuntimeException( 'Invalid event version.' );
		}
		return hash_hmac( 'sha256', $state, wp_salt() );
	}

	/**
	 * Read through fresh caches and respect an active WordPress editor.
	 *
	 * @param int    $id Event ID.
	 * @param string $action Tool name.
	 * @param string $version User-reviewed snapshot.
	 */
	public static function current( int $id, string $action, string $version ): bool {
		clean_post_cache( $id );
		$post = get_post( $id );
		$lock = explode( ':', (string) get_post_meta( $id, '_edit_lock', true ) );
		return $post instanceof WP_Post && AiAccess::permits( $action ) && self::eligible( $post )
			&& (int) $lock[0] <= time() - 150 && ( ! function_exists( 'wp_check_post_lock' ) || ! wp_check_post_lock( $id ) )
			&& hash_equals( self::version( $post ), $version );
	}
}
