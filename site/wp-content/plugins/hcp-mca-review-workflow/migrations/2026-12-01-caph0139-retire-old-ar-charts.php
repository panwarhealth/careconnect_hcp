<?php
/**
 * CAPH0139 — retire the 2021, 2022 and 2025 NAC Allergic Rhinitis Treatments
 * Charts now that the 2026 edition is live.
 *
 * 1. Article download buttons that link the 2025 PDF directly are repointed
 *    to the tracked /allergic-rhinitis-chart/ redirect (2026 PDF).
 * 2. The old chart attachments (files included) and the binned 2025 resource
 *    post are permanently deleted.
 *
 * Idempotent: replacements and deletions skip anything already done.
 */

defined( 'ABSPATH' ) || exit;

return [
	'description' => 'Repoint article links to the 2026 AR chart and delete the 2021/2022/2025 chart files.',

	'up' => function (): string {
		global $wpdb;

		$redirect = get_page_by_path( 'allergic-rhinitis-chart', OBJECT, 'page' );
		if ( ! $redirect || 'template-pdf-redirect.php' !== get_post_meta( $redirect->ID, '_wp_page_template', true ) ) {
			throw new \RuntimeException( 'allergic-rhinitis-chart is not a redirect page yet; run 2026-12-01-caph0139-allergic-rhinitis-chart-redirect-2026 first.' );
		}

		$old_pdf_path = '/wp-content/uploads/2025/05/NAC035-AR-Chart-WEB.pdf';
		$new_url      = home_url( '/allergic-rhinitis-chart/' );
		$log          = [];

		$posts = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT ID, post_content FROM {$wpdb->posts} WHERE post_type IN ('post','page') AND post_status <> 'inherit' AND post_content LIKE %s",
				'%' . $wpdb->esc_like( $old_pdf_path ) . '%'
			)
		);
		foreach ( $posts as $post ) {
			$content = preg_replace( '#https?://[^"\'\s]*' . preg_quote( $old_pdf_path, '#' ) . '#', $new_url, $post->post_content );
			if ( $content !== $post->post_content ) {
				$wpdb->update( $wpdb->posts, [ 'post_content' => $content ], [ 'ID' => $post->ID ] );
				clean_post_cache( $post->ID );
				$log[] = "post {$post->ID} repointed";
			}
		}

		$old_files = [
			410   => '2021/10/NAC-Allergic-Rhinitis-Treatments-Chart.pdf',
			60343 => '2021/08/NAC009-NAC-Allergic-Rhinitis-Treatments-Chart_A3-2022_LR_FINAL.pdf',
			73553 => '2024/07/NAC035-AR-Chart-WEB.pdf',
			73617 => '2024/07/NAC035-AR-Chart-WEB_page-0001.jpg',
			84337 => '2025/05/NAC035-AR-Chart-WEB.pdf',
		];
		foreach ( $old_files as $id => $file ) {
			if ( get_post_meta( $id, '_wp_attached_file', true ) !== $file ) {
				continue;
			}
			if ( ! wp_delete_attachment( $id, true ) ) {
				throw new \RuntimeException( "Deleting attachment {$id} failed." );
			}
			$log[] = "attachment {$id} deleted";
		}

		$resource = get_post( 167 );
		if ( $resource && 'resources' === $resource->post_type && 'trash' === $resource->post_status ) {
			wp_delete_post( 167, true );
			$log[] = 'resource 167 deleted';
		}

		return $log ? implode( '; ', $log ) : 'Nothing to do.';
	},
];
