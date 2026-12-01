<?php
/**
 * CAPH0139 — turn /allergic-rhinitis-chart/ back into a tracked PDF redirect,
 * now pointing at the 2026 NAC Allergic Rhinitis Treatments Chart.
 *
 * Replaces the 2025/2026 landing page, whose content is cleared. The PDF URL
 * is read from the 2026 resource.
 *
 * Idempotent: re-sets the template, redirect URL and empty content on every run.
 */

defined( 'ABSPATH' ) || exit;

return [
	'description' => 'Point /allergic-rhinitis-chart/ straight at the 2026 NAC treatments chart PDF.',

	'up' => function (): string {
		$page = get_page_by_path( 'allergic-rhinitis-chart', OBJECT, 'page' );
		if ( ! $page ) {
			throw new \RuntimeException( 'Page allergic-rhinitis-chart not found.' );
		}

		$resource = get_page_by_path( '2026-national-asthma-council-allergic-rhinitis-treatments-chart', OBJECT, 'resources' );
		if ( ! $resource ) {
			throw new \RuntimeException( '2026 chart resource not found.' );
		}

		$pdf_url = wp_get_attachment_url( (int) get_post_meta( $resource->ID, 'download', true ) );
		if ( ! $pdf_url ) {
			throw new \RuntimeException( "Resource {$resource->ID} has no resolvable download attachment." );
		}

		update_post_meta( $page->ID, '_wp_page_template', 'template-pdf-redirect.php' );
		update_post_meta( $page->ID, '_pdf_redirect_url', $pdf_url );

		if ( '' !== $page->post_content ) {
			$updated = wp_update_post( [ 'ID' => $page->ID, 'post_content' => '' ], true );
			if ( is_wp_error( $updated ) ) {
				throw new \RuntimeException( 'Clearing landing page content failed: ' . $updated->get_error_message() );
			}
		}

		clean_post_cache( $page->ID );

		return "Redirect page {$page->ID} -> {$pdf_url}";
	},
];
