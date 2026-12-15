<?php
/**
 * Tests for uninstall retention orchestration.
 *
 * @package MiMe\WPSimpleEvents\Tests\Unit
 */

declare(strict_types=1);

namespace MiMe\WPSimpleEvents\Tests\Unit;

use MiMe\WPSimpleEvents\Content\EventPostType;
use MiMe\WPSimpleEvents\Lifecycle\Uninstaller;
use MiMe\WPSimpleEvents\Lifecycle\UninstallSettings;
use MiMe\WPSimpleEvents\Lifecycle\SiteDataCleaner;
use MiMe\WPSimpleEvents\Lifecycle\ScheduledMaintenance;
use MiMe\WPSimpleEvents\Tests\Support\FakeOccurrenceTable;
use MiMe\WPSimpleEvents\Tests\Support\WordPressState;
use MiMe\WPSimpleEvents\Occurrence\OccurrenceGenerationCleanupController;
use MiMe\WPSimpleEvents\Occurrence\OccurrenceIndexMigrationController;
use MiMe\WPSimpleEvents\Occurrence\OccurrenceProjectionRenewalController;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use WP_Post;

#[CoversClass( Uninstaller::class )]
#[CoversClass( ScheduledMaintenance::class )]
/**
 * Verifies the fail-safe opt-in boundary before cleanup starts.
 */
final class UninstallerTest extends TestCase {
	/**
	 * Reset deterministic WordPress storage.
	 */
	protected function setUp(): void {
		WordPressState::reset();
	}

	/**
	 * Default uninstall preserves event data and plugin options.
	 */
	public function test_preserves_everything_without_explicit_opt_in(): void {
		WordPressState::schedule_hook( OccurrenceIndexMigrationController::HOOK, time() + 30 );
		WordPressState::schedule_hook( OccurrenceGenerationCleanupController::HOOK, time() + 30 );
		WordPressState::schedule_hook( OccurrenceProjectionRenewalController::HOOK, time() + 30 );
		WordPressState::set_option( OccurrenceProjectionRenewalController::OFFSET_OPTION, 3 );
		WordPressState::set_option( 'wpse_archive_slug', 'retained-events' );
		WordPressState::set_option( 'wpse_ai_enabled', true );
		WordPressState::add_role( 'wpse_ai_assistant' );
		WordPressState::add_role( 'wpse_ai_publisher' );
		WordPressState::set_option( 'wpse_ai_edit', true );
		WordPressState::set_option( 'wpse_ai_live', true );
		WordPressState::schedule_hook( 'wpse_ai_cleanup', time() + 30 );
		WordPressState::add_post(
			new WP_Post(
				array(
					'ID'        => 30,
					'post_type' => EventPostType::POST_TYPE,
				)
			)
		);

		( new Uninstaller( cleaner: new SiteDataCleaner( new FakeOccurrenceTable() ) ) )->run();

		self::assertInstanceOf( WP_Post::class, WordPressState::post( 30 ) );
		self::assertSame( array(), WordPressState::deleted_post_ids() );
		self::assertSame( 0, WordPressState::scheduled_count( OccurrenceIndexMigrationController::HOOK ) );
		self::assertSame( 0, WordPressState::scheduled_count( OccurrenceGenerationCleanupController::HOOK ) );
		self::assertSame( 0, WordPressState::scheduled_count( OccurrenceProjectionRenewalController::HOOK ) );
		self::assertFalse( WordPressState::has_option( OccurrenceProjectionRenewalController::OFFSET_OPTION ) );
		self::assertSame( 'retained-events', WordPressState::option( 'wpse_archive_slug' ) );
		self::assertFalse( WordPressState::has_option( 'wpse_ai_enabled' ) );
		self::assertNull( WordPressState::role( 'wpse_ai_assistant' ) );
		self::assertNull( WordPressState::role( 'wpse_ai_publisher' ) );
		self::assertFalse( WordPressState::has_option( 'wpse_ai_edit' ) );
		self::assertFalse( WordPressState::has_option( 'wpse_ai_live' ) );
		self::assertSame( 0, WordPressState::scheduled_count( 'wpse_ai_cleanup' ) );
	}

	/**
	 * Explicit opt-in delegates to the destructive site cleanup.
	 */
	public function test_cleans_current_site_after_explicit_opt_in(): void {
		WordPressState::set_option( UninstallSettings::OPTION, true );
		WordPressState::add_post(
			new WP_Post(
				array(
					'ID'        => 31,
					'post_type' => EventPostType::POST_TYPE,
				)
			)
		);

		( new Uninstaller( cleaner: new SiteDataCleaner( new FakeOccurrenceTable() ) ) )->run();

		self::assertSame( array( 31 ), WordPressState::deleted_post_ids() );
		self::assertFalse( WordPressState::has_option( UninstallSettings::OPTION ) );
	}

	/**
	 * Multisite cleanup visits every batch and respects each site's opt-in.
	 */
	public function test_multisite_cleanup_is_batched_and_site_specific(): void {
		$site_ids = range( 1, 101 );
		WordPressState::configure_multisite( $site_ids );
		WordPressState::set_site_option( 1, UninstallSettings::OPTION, false );
		WordPressState::set_site_option( 101, UninstallSettings::OPTION, true );

		( new Uninstaller( cleaner: new SiteDataCleaner( new FakeOccurrenceTable() ) ) )->run();

		self::assertSame( $site_ids, WordPressState::switched_site_ids() );
		self::assertTrue( WordPressState::site_has_option( 1, UninstallSettings::OPTION ) );
		self::assertFalse( WordPressState::site_has_option( 101, UninstallSettings::OPTION ) );
		self::assertSame( 1, WordPressState::current_site_id() );
	}
}
