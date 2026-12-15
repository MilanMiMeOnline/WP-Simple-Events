<?php
/**
 * Optional AI event integration.
 *
 * @package MiMe\WPSimpleEvents
 */

declare(strict_types=1);

namespace MiMe\WPSimpleEvents\Abilities;

use MiMe\WPSimpleEvents\Content\EventMeta;
use MiMe\WPSimpleEvents\Content\EventPostType;
use MiMe\WPSimpleEvents\Content\EventTaxonomies;
use WP_Error;
use WP_Post;
use WP_Query;

/** Redacted, bounded event views for the authenticated pilot. */
final class AiEventReader {
	/**
	 * Only public, password-free events and editable own drafts are readable.
	 *
	 * @param WP_Post $post Candidate event.
	 */
	public function visible( WP_Post $post ): bool {
		return EventPostType::POST_TYPE === $post->post_type && '' === $post->post_password
		&& ( 'publish' === $post->post_status || ( 'draft' === $post->post_status && get_current_user_id() === (int) $post->post_author && current_user_can( 'edit_post', $post->ID ) ) );
	}

	/**
	 * Return one current allowed record, without revealing why another ID is hidden.
	 *
	 * @param int  $id Event ID.
	 * @param bool $details Include bounded plain-text description.
	 * @return array<string, mixed>|WP_Error
	 */
	public function get( int $id, bool $details = true ): array|WP_Error {
		$post = get_post( $id );
		if ( ! $post instanceof WP_Post || ! $this->visible( $post ) ) {
			return new WP_Error( 'wpse_ai_not_found', __( 'The event is unavailable to this connection.', 'mime-simple-events-calendar' ) );
		}
		$data = array(
			'id'                 => $post->ID,
			'title'              => $this->plain( $post->post_title, 200 ),
			'publication_status' => $post->post_status,
			'start_local'        => $this->meta( $id, EventMeta::START_LOCAL, 19 ),
			'end_local'          => $this->meta( $id, EventMeta::END_LOCAL, 19 ),
			'timezone'           => $this->meta( $id, EventMeta::TIMEZONE, 100 ),
			'all_day'            => (bool) get_post_meta( $id, EventMeta::ALL_DAY, true ),
			'venue'              => $this->meta( $id, EventMeta::VENUE, 200 ),
			'address'            => $this->meta( $id, EventMeta::ADDRESS, 500 ),
			'event_status'       => $this->meta( $id, EventMeta::STATUS, 20 ),
			'recurring'          => '' !== $this->meta( $id, EventMeta::RECURRENCE, 1 ),
		);
		if ( $details ) {
			if ( AiEventGuard::eligible( $post ) && ( AiAccess::permits( 'update-event' ) || AiAccess::permits( 'publish-event' ) ) ) {
				$data['version'] = AiEventGuard::version( $post );
			}
			$data['description'] = $this->plain( $post->post_content, 8000 );
		}
		if ( 'publish' === $post->post_status ) {
			$data['public_url'] = (string) get_permalink( $id );
		}
		if ( current_user_can( 'edit_post', $id ) ) {
			$data['edit_url'] = admin_url( 'post.php?post=' . $id . '&action=edit' );
		}
		return $data;
	}

	/**
	 * Query one explicit visibility scope, with no hidden totals or mixed authors.
	 *
	 * @param array<string, mixed> $input Validated input.
	 * @return array<string, mixed>
	 */
	public function search( array $input ): array {
		$scope = $input['scope'] ?? 'published';
		$limit = (int) ( $input['per_page'] ?? 10 );
		$page  = (int) ( $input['page'] ?? 1 );
		$args  = array(
			'post_type'              => EventPostType::POST_TYPE,
			'post_status'            => 'published' === $scope ? 'publish' : 'draft',
			'has_password'           => false,
			'posts_per_page'         => $limit,
			'paged'                  => $page,
			'orderby'                => 'ID',
			'order'                  => 'DESC',
			's'                      => sanitize_text_field( (string) ( $input['search'] ?? '' ) ),
			'no_found_rows'          => true,
			'ignore_sticky_posts'    => true,
			'update_post_term_cache' => false,
		);
		if ( 'own_drafts' === $scope ) {
			$args['author'] = get_current_user_id();
		}
		$query = new WP_Query( $args );
		$items = array();
		foreach ( $query->posts as $post ) {
			if ( ! $post instanceof WP_Post ) {
				continue;
			}
			$item = $this->get( $post->ID, false );
			if ( ! $item instanceof WP_Error ) {
				$items[] = $item;
			}
		}
		return array(
			'items'    => $items,
			'page'     => $page,
			'per_page' => $limit,
			'scope'    => $scope,
		);
	}

	/**
	 * Existing terms only; never disclose counts from private event relationships.
	 *
	 * @param array<string, mixed> $input Validated input.
	 * @return array<string, mixed>|WP_Error
	 */
	public function terms( array $input ): array|WP_Error {
		$taxonomy = 'category' === $input['taxonomy'] ? EventTaxonomies::CATEGORY : EventTaxonomies::TAG;
		$object   = get_taxonomy( $taxonomy );
		if ( false === $object || ! current_user_can( $object->cap->assign_terms ) ) {
			return new WP_Error( 'wpse_ai_forbidden', __( 'This connection cannot assign event terms.', 'mime-simple-events-calendar' ) );
		}
		$limit = (int) ( $input['per_page'] ?? 10 );
		$page  = (int) ( $input['page'] ?? 1 );
		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
				'number'     => $limit,
				'offset'     => ( $page - 1 ) * $limit,
				'orderby'    => 'term_id',
				'order'      => 'ASC',
				'search'     => sanitize_text_field( (string) ( $input['search'] ?? '' ) ),
			)
		);
		if ( $terms instanceof WP_Error ) {
			return new WP_Error( 'wpse_ai_terms', __( 'Event terms could not be read.', 'mime-simple-events-calendar' ) );
		}
		$items = array();
		foreach ( $terms as $term ) {
				$items[] = array(
					'id'   => $term->term_id,
					'name' => $this->plain( $term->name, 200 ),
				);
		}
		return array(
			'items'    => $items,
			'page'     => $page,
			'per_page' => $limit,
			'taxonomy' => $input['taxonomy'],
		);
	}

	/**
	 * Strip executable markup without executing content filters or shortcodes.
	 *
	 * @param string $value Stored text.
	 * @param int    $limit Character bound.
	 */
	private function plain( string $value, int $limit ): string {
		return mb_substr( wp_strip_all_tags( strip_shortcodes( $value ) ), 0, $limit );
	}

	/**
	 * Read only scalar allowlisted metadata.
	 *
	 * @param int    $id Event ID.
	 * @param string $key Fixed metadata key.
	 * @param int    $limit Character bound.
	 */
	private function meta( int $id, string $key, int $limit ): string {
		$value = get_post_meta( $id, $key, true );
		return is_scalar( $value ) ? $this->plain( (string) $value, $limit ) : '';
	}
}
