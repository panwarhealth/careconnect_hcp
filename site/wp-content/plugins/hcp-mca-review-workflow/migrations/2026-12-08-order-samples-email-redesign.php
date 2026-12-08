<?php
/**
 * Order Samples (form 55): the fulfilment email (action 41541) is rendered by
 * includes/order-samples-email.php instead of Formidable's [default-message]
 * field dump. Reply-To becomes the customer's email; the subject names the
 * practice and suburb.
 *
 * Deploy includes/order-samples-email.php (and the plugin main file that
 * loads it) before running this.
 *
 * The previous action content is kept in the option
 * hcp_order_samples_email_backup_41541. To roll back, write that value back
 * into the post_content of action 41541.
 *
 * Idempotent.
 */

defined( 'ABSPATH' ) || exit;

return [
	'description' => 'Order Samples (form 55): redesigned order email, customer Reply-To, practice in the subject',
	'up'          => function (): string {
		global $wpdb;

		if ( ! defined( 'HCP_ORDER_SAMPLES_EMAIL_TAG' ) ) {
			throw new RuntimeException( 'Deploy includes/order-samples-email.php first, or the email would show the placeholder.' );
		}

		$action_id = 41541;
		$action    = get_post( $action_id );
		if ( ! $action || 'frm_form_actions' !== $action->post_type ) {
			throw new RuntimeException( "Action {$action_id} not found." );
		}
		$settings = json_decode( $action->post_content, true );
		if ( ! is_array( $settings ) ) {
			throw new RuntimeException( "Action {$action_id} content is not valid JSON." );
		}

		$new = [
			'email_message' => HCP_ORDER_SAMPLES_EMAIL_TAG,
			'email_subject' => 'Sample order: [1763], [1775]',
			'reply_to'      => '[1764]',
		];

		$unchanged = true;
		foreach ( $new as $k => $val ) {
			if ( ( $settings[ $k ] ?? null ) !== $val ) {
				$unchanged = false;
			}
		}
		if ( $unchanged ) {
			return 'Order email already up to date.';
		}

		$backup = get_option( 'hcp_order_samples_email_backup_41541' );
		if ( false === $backup || false === strpos( (string) $backup, '[default-message]' ) ) {
			$original = $action->post_content;
			if ( false !== strpos( $original, '[default-message]' ) ) {
				update_option( 'hcp_order_samples_email_backup_41541', $original, false );
			}
		}

		$updated = $wpdb->update(
			$wpdb->posts,
			[ 'post_content' => wp_json_encode( array_merge( $settings, $new ) ) ],
			[ 'ID' => $action_id ]
		);
		if ( false === $updated ) {
			throw new RuntimeException( "Failed to save action {$action_id}: " . $wpdb->last_error );
		}
		clean_post_cache( $action_id );
		if ( class_exists( 'FrmFormAction' ) ) {
			FrmFormAction::clear_cache();
		}

		return 'Order email redesigned; previous version saved in option hcp_order_samples_email_backup_41541.';
	},
];
