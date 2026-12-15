<?php
/**
 * Plugin Name: MiMe MCP Test Fixtures
 * Description: Authenticated disposable-site fixtures; never distributed.
 * Version: 1.0.0
 * Author: MiMe
 * License: GPL-2.0-or-later
 *
 * @package MiMe\WPSimpleEvents\Tests\Mcp
 */

declare(strict_types=1);

use MiMe\WPSimpleEvents\Access\EventCapabilities;
use MiMe\WPSimpleEvents\Abilities\AiAbilities;
use MiMe\WPSimpleEvents\Abilities\AiAccess;
use MiMe\WPSimpleEvents\Abilities\AiRequestStore;
use MiMe\WPSimpleEvents\Content\EventMeta;
use MiMe\WPSimpleEvents\Lifecycle\Uninstaller;

if ( ! defined( 'ABSPATH' ) || ! defined( 'WPSE_MCP_TEST_TOKEN' ) || 'local' !== wp_get_environment_type() ) {
	return;
}

// The harness must authenticate normally; Playground's automatic administrator login
// would invalidate anonymous and limited-account security tests.
remove_action( 'init', 'playground_auto_login', 1 );
remove_action( 'init', 'playground_auto_login_redirect_target', 1 );

/**
 * Require the random per-run fixture secret, independent of application credentials.
 *
 * @param WP_REST_Request $request Fixture request.
 */
function wpse_mcp_fixture_permission( WP_REST_Request $request ): bool {
	return hash_equals( (string) WPSE_MCP_TEST_TOKEN, $request->get_header( 'X-Wpse-Test' ) );
}

/**
 * Fail a deterministic integration assertion.
 *
 * @param bool   $condition Expected truth.
 * @param string $message Fixed diagnostic.
 * @throws RuntimeException When a fixture assertion fails.
 */
function wpse_mcp_expect( bool $condition, string $message ): void {
	if ( ! $condition ) {
		throw new RuntimeException( esc_html( $message ) );
	}
}

/**
 * Execute the actual registered ability, including WordPress schema and permissions.
 *
 * @param string               $action Ability suffix.
 * @param array<string, mixed> $input Tool input.
 * @return mixed
 */
function wpse_mcp_call( string $action, array $input = array() ): mixed {
	$ability = wp_get_ability( 'wpse-events/' . $action );
	wpse_mcp_expect( null !== $ability, 'Ability registration missing: ' . $action );
	return $ability->execute( $input );
}

/**
 * Make a fresh deterministic-shaped request.
 *
 * @return array<string, mixed>
 */
function wpse_mcp_input(): array {
	return array(
		'request_id'  => gmdate( 'Y-m-d' ) . ':' . wp_generate_uuid4(),
		'title'       => 'MCP fixture draft',
		'description' => 'Test description',
		'all_day'     => false,
		'start_local' => '2026-12-12T19:00',
		'timezone'    => 'Europe/Brussels',
	);
}

/**
 * Seed native event data as the disposable administrator.
 *
 * @param string $status Publication state.
 * @param int    $author Owner.
 * @param string $password Optional protected event.
 */
function wpse_mcp_seed_event( string $status, int $author, string $password = '' ): int {
	$request = new WP_REST_Request( 'POST', '/wp/v2/wpse_event' );
	$request->set_body_params(
		array(
			'status'   => $status,
			'author'   => $author,
			'password' => $password,
			'title'    => 'Fixture ' . $status,
			'meta'     => array(
				EventMeta::START_LOCAL => '2026-12-12T19:00:00',
				EventMeta::TIMEZONE    => 'Europe/Brussels',
			),
		)
	);
	$response = rest_do_request( $request );
	wpse_mcp_expect( 201 === $response->get_status(), 'Native seed event failed.' );
	return (int) $response->get_data()['id'];
}

/**
 * Run server-side permission, persistence, recovery and lifecycle cases.
 *
 * @param array<string, mixed> $fixture Stored non-secret test IDs.
 * @return array<string, mixed>
 */
function wpse_mcp_suite( array $fixture ): array {
	$passed = array();
	wp_set_current_user( 0 );
	wpse_mcp_expect( is_wp_error( wpse_mcp_call( 'get-context' ) ), 'Anonymous ability access.' );
	wp_set_current_user( $fixture['subscriber'] );
	wpse_mcp_expect( is_wp_error( wpse_mcp_call( 'get-context' ) ), 'Subscriber ability access.' );
	wp_set_current_user( $fixture['actor'] );
	wpse_mcp_expect( ! current_user_can( EventCapabilities::PUBLISH_POSTS ) && ! current_user_can( EventCapabilities::EDIT_OTHERS_POSTS ), 'Pilot has broad event rights.' );
	foreach ( array( 'private', 'protected', 'other_draft' ) as $key ) {
		wpse_mcp_expect( is_wp_error( wpse_mcp_call( 'get-event', array( 'id' => $fixture[ $key ] ) ) ), 'Hidden event leaked: ' . $key );
	}
	wpse_mcp_expect( ! is_wp_error( wpse_mcp_call( 'get-event', array( 'id' => $fixture['public'] ) ) ), 'Public event unavailable.' );
	wp_set_current_user( 1 );
	$admin = wp_get_current_user();
	$admin->add_cap( AiAccess::USE );
	foreach ( array( 'private', 'protected', 'other_draft' ) as $key ) {
		wpse_mcp_expect( is_wp_error( wpse_mcp_call( 'get-event', array( 'id' => $fixture[ $key ] ) ) ), 'Broad user rights bypassed the pilot privacy scope.' );
	}
	$admin->remove_cap( AiAccess::USE );
	wp_set_current_user( $fixture['actor'] );
	$broken_capability = static function (): never {
		throw new RuntimeException( 'Capability provider unavailable' );
	};
	add_filter( 'user_has_cap', $broken_capability );
	wpse_mcp_expect( ! AiAccess::permits( 'update-event' ) && ! AiAccess::permits( 'publish-event' ), 'Write capability provider failed open.' );
	wpse_mcp_expect( ! AiAccess::allowed( true ), 'Throwing permission provider failed open.' );
	remove_filter( 'user_has_cap', $broken_capability );
	$passed[] = 'anonymous, subscriber, object privacy and least privilege';
	foreach ( AiAbilities::ACTIONS as $action ) {
		$ability = wp_get_ability( 'wpse-events/' . $action );
		$meta    = $ability->get_meta();
		wpse_mcp_expect( false === $meta['show_in_rest'] && false === $meta['mcp']['public'] && false === $meta['public'], 'Unexpected generic exposure.' );
	}
	$passed[] = 'private ability exposure';
	foreach ( array( array( 'status' => 'publish' ), array( 'meta' => array( '_wpse_recurrence' => '{}' ) ), array( 'author' => 1 ), array( 'id' => $fixture['public'] ), array( 'title' => str_repeat( 'A', 201 ) ), array( 'all_day' => 'false' ) ) as $change ) {
		wpse_mcp_expect( is_wp_error( wpse_mcp_call( 'create-draft', array_replace( wpse_mcp_input(), $change ) ) ), 'Unsafe shape accepted: ' . array_key_first( $change ) );
	}
	foreach ( array( array( 'start_local' => '2026-03-29T02:30' ), array( 'start_local' => '2026-10-25T02:30' ), array( 'start_local' => '2026-02-30T12:00' ), array( 'end_local' => '2026-12-11T19:00' ), array( 'timezone' => 'America/New_York' ), array( 'category_ids' => array( 2147483647 ) ), array( 'featured_media_id' => $fixture['private'] ) ) as $change ) {
		wpse_mcp_expect( is_wp_error( wpse_mcp_call( 'create-draft', array_replace( wpse_mcp_input(), $change ) ) ), 'Invalid date/relationship accepted: ' . array_key_first( $change ) );
	}
	$passed[]              = 'schema, DST, timezone and relationship preflight';
	$input                 = wpse_mcp_input();
	$input['description']  = "First line\n\n[wpse_events] <script>alert(1)</script>";
	$input['category_ids'] = array( $fixture['category'] );
	$result                = wpse_mcp_call( 'create-draft', $input );
	wpse_mcp_expect( ! is_wp_error( $result ), 'Create failed: ' . ( is_wp_error( $result ) ? $result->get_error_code() : '' ) );
	$id   = $result['data']['event']['id'];
	$post = get_post( $id );
	wpse_mcp_expect( 'draft' === $post->post_status && (int) $post->post_author === $fixture['actor'], 'Wrong draft status/owner.' );
	wpse_mcp_expect( '' === get_post_meta( $id, EventMeta::END_LOCAL, true ), 'Unknown end changed.' );
	wpse_mcp_expect( '2026-12-12T19:00:00' === get_post_meta( $id, EventMeta::START_LOCAL, true ), 'Canonical start missing.' );
	wpse_mcp_expect( ! str_contains( $post->post_content, '<script>' ) && ! str_contains( $post->post_content, '[wpse_events]' ), 'Executable content saved.' );
	wpse_mcp_expect( array( $fixture['category'] ) === wp_get_object_terms( $id, 'wpse_event_category', array( 'fields' => 'ids' ) ), 'Term relationship missing.' );
	$again = wpse_mcp_call( 'create-draft', $input );
	wpse_mcp_expect( ! is_wp_error( $again ) && $again['data']['replayed'] && $id === $again['data']['event']['id'], 'Retry created another draft.' );
	$changed          = $input;
	$changed['title'] = 'Different';
	wpse_mcp_expect( is_wp_error( wpse_mcp_call( 'create-draft', $changed ) ), 'Changed input reused the same request.' );
	wp_set_current_user( $fixture['other'] );
	$other_result = wpse_mcp_call( 'create-draft', $input );
	wpse_mcp_expect( ! is_wp_error( $other_result ) && $other_result['data']['event']['id'] !== $id, 'Request identity crossed users.' );
	wpse_mcp_expect( is_wp_error( wpse_mcp_call( 'get-event', array( 'id' => $id ) ) ), 'Own draft became readable by another pilot.' );
	wp_set_current_user( $fixture['actor'] );
	$passed[]       = 'native save, unknown end, terms, safe content and replay';
	$all_day        = array_replace(
		wpse_mcp_input(),
		array(
			'all_day'     => true,
			'start_local' => '2026-12-12',
			'end_local'   => '2026-12-13',
		)
	);
	$all_day_result = wpse_mcp_call( 'create-draft', $all_day );
	wpse_mcp_expect( ! is_wp_error( $all_day_result ) && '2026-12-13' === $all_day_result['data']['event']['end_local'], 'All-day range changed.' );
	$incomplete = wpse_mcp_input();
	unset( $incomplete['start_local'] );
	wpse_mcp_expect( ! is_wp_error( wpse_mcp_call( 'create-draft', $incomplete ) ), 'Incomplete draft rejected.' );
	require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
	require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
	$filesystem = new WP_Filesystem_Direct( null );
	$upload     = wp_upload_bits( 'mime-mcp-fixture.png', null, $filesystem->get_contents( __DIR__ . '/fixture.png' ) );
	wpse_mcp_expect( false === $upload['error'], 'Media fixture upload failed.' );
	$attachment = wp_insert_attachment(
		array(
			'post_mime_type' => 'image/png',
			'post_title'     => 'Test image',
			'post_status'    => 'inherit',
			'post_parent'    => $fixture['public'],
		),
		$upload['file']
	);
	wp_update_attachment_metadata(
		$attachment,
		array(
			'width'  => 1,
			'height' => 1,
			'file'   => _wp_relative_upload_path( $upload['file'] ),
		)
	);
	$media_input                      = wpse_mcp_input();
	$media_input['featured_media_id'] = $attachment;
	$with_image                       = wpse_mcp_call( 'create-draft', $media_input );
	wpse_mcp_expect( ! is_wp_error( $with_image ) && get_post_thumbnail_id( $with_image['data']['event']['id'] ) === $attachment, 'Existing readable image was not persisted.' );
	wp_update_post(
		array(
			'ID'          => $attachment,
			'post_parent' => $fixture['private'],
		)
	);
	$media_input['request_id'] = gmdate( 'Y-m-d' ) . ':' . wp_generate_uuid4();
	wpse_mcp_expect( is_wp_error( wpse_mcp_call( 'create-draft', $media_input ) ), 'Image on protected parent was allowed.' );
	$passed[] = 'inclusive all-day and incomplete drafts';
	// Re-enter between the option lookup and its insert to exercise a real lost claim.
	$race_input = wpse_mcp_input();
	$key        = 'wpse_ai_request_' . hash( 'sha256', get_current_blog_id() . ':' . get_current_user_id() . ':' . $race_input['request_id'] );
	$winner     = null;
	$race       = function ( mixed $value ) use ( $race_input, $key, &$race, &$winner ): string {
		if ( ! str_starts_with( ltrim( $value ), 'INSERT' ) || ! str_contains( $value, "VALUES ('" . $key . "'," ) ) {
			return $value;
		}
		remove_filter( 'query', $race );
		$winner = wpse_mcp_call( 'create-draft', $race_input );
		return $value;
	};
	add_filter( 'query', $race );
	$loser = wpse_mcp_call( 'create-draft', $race_input );
	remove_filter( 'query', $race );
	wpse_mcp_expect( is_array( $winner ) && is_array( $loser ) && $loser['data']['replayed'] && $loser['data']['event']['id'] === $winner['data']['event']['id'], 'Atomic lost-claim replay failed.' );
	$passed[]      = 'interleaved real WordPress atomic claim';
	$failure_input = wpse_mcp_input();
	$failure       = static function (): void {
		throw new RuntimeException( 'fixture interrupted save' );
	};
	add_action( 'rest_after_insert_wpse_event', $failure, -90 );
	$failed = wpse_mcp_call( 'create-draft', $failure_input );
	remove_action( 'rest_after_insert_wpse_event', $failure, -90 );
	wpse_mcp_expect( is_wp_error( $failed ) && 'wpse_ai_uncertain' === $failed->get_error_code(), 'Partial write reported success.' );
	$retry = wpse_mcp_call( 'create-draft', $failure_input );
	wpse_mcp_expect( is_wp_error( $retry ) && 'wpse_ai_uncertain' === $retry->get_error_code(), 'Partial write retried automatically.' );
	$passed[] = 'process interruption and uncertain outcome retention';
	update_option( AiAccess::OPTION, false );
	wpse_mcp_expect( is_wp_error( wpse_mcp_call( 'create-draft', $input ) ), 'Disable did not block replay.' );
	update_option( AiAccess::OPTION, true );
	$actor = wp_get_current_user();
	$actor->add_cap( AiAccess::USE, false );
	wpse_mcp_expect( is_wp_error( wpse_mcp_call( 'get-event', array( 'id' => $id ) ) ), 'Revocation ignored.' );
	$actor->remove_cap( AiAccess::USE );
	$passed[] = 'disable and capability revocation';
	wp_set_current_user( 1 );
	$publish = new WP_REST_Request( 'POST', '/wp/v2/wpse_event/' . $id );
	$publish->set_param( 'status', 'publish' );
	wpse_mcp_expect( 200 === rest_do_request( $publish )->get_status() && 'publish' === get_post_status( $id ), 'Manual publication failed.' );
	wpse_mcp_expect( '' === get_post_meta( $id, EventMeta::END_LOCAL, true ), 'Publication invented an end.' );
	$passed[] = 'manual native publication preserves unknown end';
	// Expired record cleanup must not delete a recent request or a retained event.
	$store       = new AiRequestStore();
	$expired_day = (int) strtotime( gmdate( 'Y-m-d' ) . ' UTC' ) - 8 * DAY_IN_SECONDS;
	$expired_key = 'wpse_ai_request_' . hash( 'sha256', 'expired-fixture' );
	update_option( 'wpse_ai_cleanup_day', $expired_day, false );
	update_option( 'wpse_ai_slot_' . $expired_day . '_0', $expired_key, false );
	update_option(
		$expired_key,
		array(
			'state'    => 'pending',
			'event_id' => $id,
		),
		false
	);
	update_option( 'wpse_ai_lock_' . $id, $expired_key, false );
	$store->cleanup();
	wpse_mcp_expect( null === get_option( 'wpse_ai_lock_' . $id, null ) && null === get_option( $expired_key, null ) && null !== get_post( $id ), 'Retention cleanup crossed the content boundary.' );
	wp_set_current_user( $fixture['actor'] );
	$old_input               = wpse_mcp_input();
	$old_input['request_id'] = gmdate( 'Y-m-d', $expired_day ) . ':' . wp_generate_uuid4();
	wpse_mcp_expect( is_wp_error( wpse_mcp_call( 'create-draft', $old_input ) ), 'Expired identity became a new request.' );
	for ( $index = 0; $index < 50; ++$index ) {
		$store->reserve( gmdate( 'Y-m-d' ) . ':' . wp_generate_uuid4(), hash( 'sha256', 'quota fixture' ) );
	}
	$limited = wpse_mcp_call( 'create-draft', wpse_mcp_input() );
	wpse_mcp_expect( is_wp_error( $limited ) && 'wpse_ai_limit' === $limited->get_error_code(), 'Daily write quota not enforced.' );
	$known = wpse_mcp_call( 'create-draft', $input );
	wpse_mcp_expect( ! is_wp_error( $known ) && $known['data']['event']['id'] === $id, 'Quota prevented safe replay.' );
	$passed[] = 'expiry, bounded cleanup, daily quota and replay under quota';

	return array(
		'passed'   => $passed,
		'event_id' => $id,
	);
}

/**
 * Only the disposable local harness knows the random fixture credential.
 *
 * @param WP_REST_Request $request Fixture control.
 * @return WP_REST_Response|WP_Error
 */
function wpse_mcp_fixture_control( WP_REST_Request $request ): WP_REST_Response|WP_Error {
	try {
		wp_set_current_user( 1 );
		$action  = $request->get_param( 'action' );
		$fixture = get_option( 'wpse_mcp_test_fixture', array() );
		if ( 'seed' === $action ) {
			$admin_password = wp_generate_password( 40, false );
			wp_set_password( $admin_password, 1 );
			clean_user_cache( 1 );
			$admin_user = get_userdata( 1 );
			wpse_mcp_expect( $admin_user && wp_check_password( $admin_password, $admin_user->user_pass ) && ! wp_check_password( 'password', $admin_user->user_pass ), 'Admin credential rotation failed.' );
			update_option( 'timezone_string', 'Europe/Brussels' );
			update_option( AiAccess::OPTION, true );
			( new AiAccess() )->register_role();
			$actor      = wp_insert_user(
				array(
					'user_login' => 'mime-ai-test',
					'user_pass'  => wp_generate_password( 32 ),
					'role'       => AiAccess::ROLE,
				)
			);
			$other      = wp_insert_user(
				array(
					'user_login' => 'mime-ai-other',
					'user_pass'  => wp_generate_password( 32 ),
					'role'       => AiAccess::ROLE,
				)
			);
			$subscriber = wp_insert_user(
				array(
					'user_login' => 'mime-subscriber',
					'user_pass'  => wp_generate_password( 32 ),
					'role'       => 'subscriber',
				)
			);
			wpse_mcp_expect( is_int( $actor ) && is_int( $other ) && is_int( $subscriber ), 'Fixture users failed.' );
			$category = wp_insert_term( 'MCP category', 'wpse_event_category' );
			$fixture  = array(
				'actor'       => $actor,
				'other'       => $other,
				'subscriber'  => $subscriber,
				'category'    => (int) $category['term_id'],
				'public'      => wpse_mcp_seed_event( 'publish', 1 ),
				'private'     => wpse_mcp_seed_event( 'private', 1 ),
				'protected'   => wpse_mcp_seed_event( 'publish', 1, 'fixture' ),
				'other_draft' => wpse_mcp_seed_event( 'draft', $other ),
			);
			update_option( 'wpse_mcp_test_fixture', $fixture, false );
			$password = WP_Application_Passwords::create_new_application_password( $actor, array( 'name' => 'Disposable MCP qualification' ) );
			wpse_mcp_expect( ! is_wp_error( $password ), 'Application password unavailable.' );
			return new WP_REST_Response(
				$fixture + array(
					'admin_password' => $admin_password,
					'username'       => 'mime-ai-test',
					'password'       => $password[0],
					'password_uuid'  => $password[1]['uuid'],
				)
			);
		}

		if ( 'suite' === $action ) {
			return new WP_REST_Response( wpse_mcp_suite( $fixture ) );
		}
		if ( 'enable' === $action || 'disable' === $action ) {
			update_option( AiAccess::OPTION, 'enable' === $action );
		}
		if ( 'editing' === $action ) {
			update_option( AiAccess::EDIT, true );
			update_option( AiAccess::LIVE, true );
			wp_set_current_user( $fixture['actor'] );
			wpse_mcp_expect( AiAccess::permits( 'update-event' ) && ! AiAccess::permits( 'publish-event' ), 'Draft assistant inherited publication.' );
		}
		if ( 'publisher' === $action ) {
			$user = wp_set_current_user( $fixture['actor'] );
			$user->set_role( AiAccess::PUBLISHER );
			wpse_mcp_expect( AiAccess::permits( 'publish-event' ) && ! current_user_can( EventCapabilities::EDIT_OTHERS_POSTS ) && ! current_user_can( EventCapabilities::DELETE_POSTS ) && ! current_user_can( 'upload_files' ), 'Publisher capabilities incorrect.' );
			update_option( AiAccess::LIVE, false );
			wpse_mcp_expect( ! AiAccess::permits( 'publish-event' ), 'Disabled publication was allowed.' );
			update_option( AiAccess::LIVE, true );
			$created = wpse_mcp_call( 'create-draft', wpse_mcp_input() );
			$event   = $created['data']['event'];
			$id      = $event['id'];
			$base    = array(
				'id'               => $id,
				'expected_version' => $event['version'],
				'title'            => 'Must not save',
			);
			$request = static fn(): array => array( 'request_id' => wpse_mcp_input()['request_id'] );
			update_post_meta( $id, '_edit_lock', time() . ':1' );
			wpse_mcp_expect( is_wp_error( wpse_mcp_call( 'update-event', $base + $request() ) ), 'Editor lock ignored.' );
			delete_post_meta( $id, '_edit_lock' );
			update_post_meta( $id, EventMeta::VENUE, 'Changed by editor' );
			wpse_mcp_expect( is_wp_error( wpse_mcp_call( 'update-event', $base + $request() ) ), 'Concurrent metadata change lost.' );
			$base['expected_version'] = wpse_mcp_call( 'get-event', array( 'id' => $id ) )['data']['version'];
			$interleave               = static function ( $prepared ) use ( $id ) {
				update_post_meta( $id, EventMeta::VENUE, 'Late edit' );
				return $prepared;
			};
			add_filter( 'rest_pre_insert_wpse_event', $interleave, 99 );
			$rejected = wpse_mcp_call( 'update-event', $base + $request() );
			remove_filter( 'rest_pre_insert_wpse_event', $interleave, 99 );
			wpse_mcp_expect( is_wp_error( $rejected ) && 'Late edit' === get_post_meta( $id, EventMeta::VENUE, true ) && get_post( $id )->post_title === $event['title'], 'Late edit overwritten.' );
			wp_update_post(
				array(
					'ID'           => $id,
					'post_content' => '<!-- wp:paragraph --><p>Keep this</p><!-- /wp:paragraph -->',
				)
			);
			$base['expected_version'] = wpse_mcp_call( 'get-event', array( 'id' => $id ) )['data']['version'];
			wpse_mcp_expect( is_wp_error( wpse_mcp_call( 'update-event', $base + $request() + array( 'description' => 'Replace' ) ) ), 'Block markup overwritten.' );
			$context                                = rest_do_request( new WP_REST_Request( 'GET', '/wpse/v1/events/' . $id . '/recurrence' ) )->get_data();
			$aggregate                              = $context['aggregate'];
			$aggregate['segments'][0]['definition'] = array(
				'type'      => 'rule',
				'frequency' => 'daily',
				'interval'  => 1,
				'end'       => array(
					'mode'  => 'count',
					'count' => 3,
				),
			);
			update_post_meta( $id, EventMeta::RECURRENCE, wp_slash( wp_json_encode( $aggregate ) ) );
			wpse_mcp_expect( '' !== get_post_meta( $id, EventMeta::RECURRENCE, true ), 'Series fixture not persisted.' );
			wpse_mcp_expect( ! isset( wpse_mcp_call( 'get-event', array( 'id' => $id ) )['data']['version'] ), 'Recurring event writable.' );
			delete_post_meta( $id, EventMeta::RECURRENCE );
		}
		if ( 'reset-requests' === $action ) {
			( new AiRequestStore() )->cleanup( true );
		}
		if ( 'revoke-password' === $action ) {
			WP_Application_Passwords::delete_all_application_passwords( $fixture['actor'] );
		}
		if ( 'uninstall-retain' === $action ) {
			update_option( 'wpse_delete_data_on_uninstall', false );
			( new Uninstaller() )->run();
			wpse_mcp_expect( null !== get_post( $fixture['public'] ) && ! AiAccess::enabled() && null === get_role( AiAccess::ROLE ) && null === get_role( AiAccess::PUBLISHER ) && ! get_option( AiAccess::LIVE ) && ! get_option( AiAccess::EDIT ), 'Operational uninstall broke retention.' );
		}
		return new WP_REST_Response( array( 'ok' => true ) );
	} catch ( Throwable $error ) {
		return new WP_Error( 'wpse_mcp_test_failure', $error->getMessage(), array( 'status' => 500 ) );
	}
}

add_action(
	'rest_api_init',
	static function (): void {
		register_rest_route(
			'wpse-mcp-test/v1',
			'/control',
			array(
				'methods'             => 'POST',
				'permission_callback' => 'wpse_mcp_fixture_permission',
				'callback'            => 'wpse_mcp_fixture_control',
				'args'                => array(
					'action' => array(
						'type'     => 'string',
						'required' => true,
						'enum'     => array( 'seed', 'suite', 'editing', 'publisher', 'reset-requests', 'enable', 'disable', 'revoke-password', 'uninstall-retain' ),
					),
				),
			)
		);
	}
);
