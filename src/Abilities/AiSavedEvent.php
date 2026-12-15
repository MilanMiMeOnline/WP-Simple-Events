<?php
/**
 * Verify event writes before acknowledging success.
 *
 * @package MiMe\WPSimpleEvents
 */

declare(strict_types=1);

namespace MiMe\WPSimpleEvents\Abilities;

use MiMe\WPSimpleEvents\Content\EventPostType;
use MiMe\WPSimpleEvents\Content\EventTaxonomies;
use WP_Post;

/** Compare submitted fields against the persisted WordPress event. */
final class AiSavedEvent {
	/**
	 * Verify every submitted field and the expected owner and status.
	 *
	 * @param int                  $id Saved event ID.
	 * @param array<string, mixed> $payload Native request fields.
	 * @param string               $status Expected post status.
	 */
	public static function verify( int $id, array $payload, string $status ): bool {
		$post = get_post( $id );
		if ( ! $post instanceof WP_Post || EventPostType::POST_TYPE !== $post->post_type || $status !== $post->post_status || '' !== $post->post_password
		|| get_current_user_id() !== (int) $post->post_author || ( isset( $payload['title'] ) && $post->post_title !== $payload['title'] ) || ( isset( $payload['content'] ) && $post->post_content !== $payload['content'] ) ) {
			return false;
		}
		$meta = $payload['meta'] ?? array();
		if ( ! is_array( $meta ) ) {
			return false;
		}
		foreach ( $meta as $key => $value ) {
			$stored = get_post_meta( $id, (string) $key, true );
			if ( is_bool( $value ) ? (bool) $stored !== $value : (string) $stored !== $value ) {
				return false;
			}
		}
		foreach ( array( EventTaxonomies::CATEGORY, EventTaxonomies::TAG ) as $taxonomy ) {
			if ( ! isset( $payload[ $taxonomy ] ) ) {
				continue;
			}
			$ids = wp_get_object_terms( $id, $taxonomy, array( 'fields' => 'ids' ) );
			if ( ! is_array( $ids ) ) {
				return false;
			}
			sort( $ids, SORT_NUMERIC );
			if ( $ids !== $payload[ $taxonomy ] ) {
				return false;
			}
		}
		if ( ! isset( $payload['featured_media'] ) && 'draft' !== ( $payload['status'] ?? '' ) ) {
			return true;
		}
		return get_post_thumbnail_id( $id ) === ( $payload['featured_media'] ?? 0 );
	}
}
