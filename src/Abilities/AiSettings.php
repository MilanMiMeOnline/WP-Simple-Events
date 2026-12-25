<?php
/**
 * Optional AI event integration.
 *
 * @package MiMe\WPSimpleEvents
 */

declare(strict_types=1);

namespace MiMe\WPSimpleEvents\Abilities;

/** Native opt-in controls; no credentials or automatic external connection. */
final class AiSettings {
	/** Register through the existing settings group and nonce-protected form. */
	public function register(): void {
		add_action( 'admin_init', array( $this, 'settings' ) );
	}

	/** Add the opt-in field to Events > Settings. */
	public function settings(): void {
		add_settings_section( 'wpse_ai', __( 'AI assistance via MCP', 'mime-simple-events-calendar' ), array( $this, 'description' ), 'wpse-settings' );
		$fields = array(
			AiAccess::OPTION => array( __( 'Enable AI draft assistance', 'mime-simple-events-calendar' ), __( 'Your assistant can find public events, create one-off drafts and read them back. Leave publishing off to review each draft in WordPress.', 'mime-simple-events-calendar' ) ),
			AiAccess::EDIT   => array( __( 'Allow editing', 'mime-simple-events-calendar' ), __( 'Let your assistant change its own drafts. To update a one-off event that is already public, the account also needs publishing access.', 'mime-simple-events-calendar' ) ),
			AiAccess::LIVE   => array( __( 'Allow publishing', 'mime-simple-events-calendar' ), __( 'The MiMe AI event publisher role can publish its own one-off drafts. Once your AI client confirms, the event or edit goes live immediately. WordPress shows no further approval screen. This role can also publish outside MCP.', 'mime-simple-events-calendar' ) ),
		);
		foreach ( $fields as $key => $field ) {
			register_setting(
				'wpse_settings',
				$key,
				array(
					'type'              => 'boolean',
					'default'           => false,
					'sanitize_callback' => static fn( mixed $value ): bool => in_array( $value, array( true, 1, '1' ), true ),
					'show_in_rest'      => false,
				)
			);
			add_settings_field(
				$key,
				$field[0],
				array( $this, 'field' ),
				'wpse-settings',
				'wpse_ai',
				array(
					'label_for' => $key,
					'help'      => $field[1],
				)
			);
		}
	}

	/** Explain setup and the data boundary without requesting credentials. */
	public function description(): void {
		if ( is_multisite() ) {
			echo '<p>' . esc_html__( 'AI assistance is unavailable on multisite. You can still manage events in WordPress.', 'mime-simple-events-calendar' ) . '</p>';
			return;
		}
		echo '<p>' . esc_html__( 'To get started, select Enable AI draft assistance and save your changes. Under Users, create a separate account with the MiMe AI draft assistant role. Use its Application Password to connect your AI client. Never use an administrator account.', 'mime-simple-events-calendar' ) . '</p>';
		echo '<p>' . esc_html__( 'Your AI client may share event details and draft text with its provider. Turning off draft assistance blocks all MiMe AI actions. To disconnect the account, revoke its Application Password under Users and review its WordPress role.', 'mime-simple-events-calendar' ) . '</p>';
		if ( ! AiAbilities::adapter_available() ) {
			$message = defined( 'WP_MCP_VERSION' )
				? __( 'This WordPress MCP Adapter version is not supported. Check for a MiMe update. AI assistance is unavailable, but your calendar still works.', 'mime-simple-events-calendar' )
				: __( 'To connect an AI assistant, install and activate the official WordPress MCP Adapter plugin. Your calendar works without it.', 'mime-simple-events-calendar' );
			echo '<p>' . esc_html( $message ) . '</p>';
			/* translators: %s: comma-separated list of supported adapter versions. */
			echo '<p>' . esc_html( sprintf( __( 'Supported versions: %s.', 'mime-simple-events-calendar' ), implode( ', ', AiAbilities::ADAPTER_VERSIONS ) ) ) . '</p>';
			return;
		}
		/* translators: %s: active adapter version. */
		echo '<p>' . esc_html( sprintf( __( 'WordPress MCP Adapter %s is active.', 'mime-simple-events-calendar' ), constant( 'WP_MCP_VERSION' ) ) ) . '</p>';
		if ( AiAccess::enabled() ) {
			echo '<p>' . esc_html__( 'Connection address:', 'mime-simple-events-calendar' ) . ' <code>' . esc_html( rest_url( 'wpse-mcp/v1/events' ) ) . '</code></p>';
		}
	}

	/**
	 * Render an opt-in and its associated explanation.
	 *
	 * @param array{label_for:string, help:string} $args Registered field.
	 */
	public function field( array $args ): void {
		$key = $args['label_for'];
		echo '<input type="hidden" name="' . esc_attr( $key ) . '" value="0">';
		echo '<input type="checkbox" id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" aria-describedby="' . esc_attr( $key ) . '-help" value="1" ' . checked( AiAccess::selected( $key ), true, false ) . disabled( is_multisite(), true, false ) . '>';
		echo '<p class="description" id="' . esc_attr( $key ) . '-help">' . esc_html( $args['help'] ) . '</p>';
	}
}
