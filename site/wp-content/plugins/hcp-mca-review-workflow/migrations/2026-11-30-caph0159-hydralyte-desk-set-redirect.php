<?php
/**
 * CAPH0159 Hydralyte Princeton Desk Set: reserve /hydralyte-desk-set/ for
 * the jotter QR code.
 *
 * The leave-behind PDF is not final yet, so the page is created as a draft
 * on the PDF redirect template with no redirect URL. Drafts 404 for the
 * public. When the PDF lands, a follow-up migration sets _pdf_redirect_url
 * and publishes the page.
 *
 * Idempotent: an existing page is left untouched.
 */

defined( 'ABSPATH' ) || exit;

return [
	'description' => 'Reserve /hydralyte-desk-set/ as a draft PDF redirect page for the CAPH0159 desk set QR code.',

	'up' => function (): string {
		$slug = 'hydralyte-desk-set';

		$existing = get_page_by_path( $slug, OBJECT, 'page' );
		if ( $existing ) {
			return "Page '{$slug}' already exists (ID {$existing->ID}, {$existing->post_status}), skipping.";
		}

		$page_id = wp_insert_post(
			[
				'post_title'   => 'Hydralyte Desk Set',
				'post_name'    => $slug,
				'post_status'  => 'draft',
				'post_type'    => 'page',
				'post_content' => '',
			],
			true
		);

		if ( is_wp_error( $page_id ) ) {
			throw new \RuntimeException( "wp_insert_post failed for '{$slug}': " . $page_id->get_error_message() );
		}

		update_post_meta( $page_id, '_wp_page_template', 'template-pdf-redirect.php' );

		return "Created draft '{$slug}' (ID {$page_id}).";
	},
];
