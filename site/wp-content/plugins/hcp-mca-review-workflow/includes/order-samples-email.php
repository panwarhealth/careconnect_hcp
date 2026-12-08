<?php
/**
 * Order Samples (form 55): the fulfilment email body.
 *
 * Formidable does not evaluate [if] conditions in email messages, so the
 * email action's message is the placeholder HCP_ORDER_SAMPLES_EMAIL_TAG and
 * this filter renders the order from the entry. Brand rows come from the
 * samples field's own options (value + image), named via
 * hcp_order_samples_brand_names().
 *
 * Logos are embedded in the email (cid: images) rather than linked, because
 * Outlook blocks linked images from senders not on the Safe Senders list.
 */

defined( 'ABSPATH' ) || exit;

const HCP_ORDER_SAMPLES_EMAIL_TAG = '[hcp_sample_order_email]';

add_filter( 'frm_email_message', 'hcp_order_samples_email_message', 20, 2 );

function hcp_order_samples_email_message( $message, $atts ) {
	if ( ! is_string( $message ) || false === strpos( $message, HCP_ORDER_SAMPLES_EMAIL_TAG ) ) {
		return $message;
	}
	$entry = $atts['entry'] ?? null;
	if ( ! is_object( $entry ) || empty( $entry->id ) ) {
		return $message;
	}
	if ( empty( $entry->metas ) ) {
		$entry = FrmEntry::getOne( (int) $entry->id, true );
	}
	hcp_order_samples_embeds( true );
	$html   = hcp_order_samples_email_html( $entry );
	$embeds = hcp_order_samples_embeds();
	if ( $embeds ) {
		$attach = static function ( $phpmailer ) use ( $embeds, &$attach ) {
			remove_action( 'phpmailer_init', $attach );
			foreach ( $embeds as $cid => $path ) {
				$phpmailer->addEmbeddedImage( $path, $cid, basename( $path ) );
			}
		};
		add_action( 'phpmailer_init', $attach );
	}
	return $html;
}

/**
 * Collects the images to embed in the email being built.
 *
 * @param bool $reset Start a new email.
 * @return array cid => absolute file path.
 */
function hcp_order_samples_embeds( bool $reset = false, string $cid = '', string $path = '' ): array {
	static $embeds = [];
	if ( $reset ) {
		$embeds = [];
	}
	if ( '' !== $cid ) {
		$embeds[ $cid ] = $path;
	}
	return $embeds;
}

/**
 * Image source for an attachment: a cid: reference to an embedded copy when
 * the file is on disk, otherwise its URL.
 */
function hcp_order_samples_image_src( int $attachment_id, string $size = 'full' ): string {
	if ( $attachment_id <= 0 ) {
		return '';
	}
	$path = get_attached_file( $attachment_id );
	if ( $path && 'full' !== $size ) {
		$meta = wp_get_attachment_metadata( $attachment_id );
		$file = $meta['sizes'][ $size ]['file'] ?? '';
		$path = $file ? trailingslashit( dirname( $path ) ) . $file : $path;
	}
	if ( $path && is_readable( $path ) ) {
		$cid = 'hcp-img-' . $attachment_id . '-' . sanitize_key( $size );
		hcp_order_samples_embeds( false, $cid, $path );
		return 'cid:' . $cid;
	}
	return (string) wp_get_attachment_image_url( $attachment_id, $size );
}

/** Option value of the samples field => brand name. Values not listed are already brand names. */
function hcp_order_samples_brand_names(): array {
	return [
		'Nasal & Sinus Health' => 'FESS',
		'Rehydration'          => 'Hydralyte',
		'Paediatric Health'    => 'Little',
		'Rectal Health'        => 'Rectogesic',
		'Women’s Health'       => 'Aci-Jel',
	];
}

function hcp_order_samples_email_html( $entry ): string {
	$v = static function ( int $field_id ) use ( $entry ) {
		$raw = $entry->metas[ $field_id ] ?? '';
		return is_array( $raw ) ? $raw : trim( (string) maybe_unserialize( $raw ) );
	};
	$e = static fn( $s ) => esc_html( (string) $s );

	$protocols = array_merge( wp_allowed_protocols(), [ 'cid' ] );
	$navy  = '#0b2f4a';
	$teal  = '#009393';
	$label = 'font-weight:bold;color:' . $teal . ';';
	$row   = 'border-bottom:1px solid #eeeeee;';

	$rows = '';
	if ( false !== stripos( (string) $v( 1754 ), 'Care Package' ) ) {
		$rows .= '<tr style="' . $row . '"><td colspan="2" style="padding:12px 6px;"><b>Care Package</b><br><span style="color:#777777;">A range of product samples from the Care range.</span></td></tr>';
	}
	$chosen = (array) maybe_unserialize( $entry->metas[1756] ?? [] );
	$field  = FrmField::getOne( 1756 );
	$names  = hcp_order_samples_brand_names();
	foreach ( (array) ( $field->options ?? [] ) as $opt ) {
		$value = is_array( $opt ) ? (string) ( $opt['value'] ?? $opt['label'] ?? '' ) : (string) $opt;
		if ( '' === $value || ! in_array( $value, $chosen, true ) ) {
			continue;
		}
		$name     = $names[ $value ] ?? $value;
		$category = ( $name === $value ) ? '' : '<br><span style="color:#777777;">' . $e( $value ) . '</span>';
		$img_url  = ! empty( $opt['image'] ) ? hcp_order_samples_image_src( (int) $opt['image'] ) : '';
		$img      = $img_url ? '<img src="' . esc_url( $img_url, $protocols ) . '" width="100" alt="' . esc_attr( $name ) . '" style="display:block;border:0;">' : '';
		$rows    .= '<tr style="' . $row . '"><td width="120" style="padding:12px 6px;">' . $img . '</td><td style="padding:12px 6px;"><b>' . $e( $name ) . '</b>' . $category . '</td></tr>';
	}

	$title   = $v( 1760 );
	$name    = trim( ( 'None' === $title ? '' : $title . ' ' ) . $v( 1762 ) . ' ' . $v( 1761 ) );
	$country = $v( 1770 );
	$region  = 'Australia' === $country || '' === $country ? $v( 1773 ) : $v( 1774 );
	$town    = trim( $v( 1775 ) . ' ' . $region . ' ' . $v( 1776 ) );
	$lines   = [ $name, $v( 1763 ), $v( 1772 ), $town ];
	if ( 'New Zealand' === $country ) {
		$lines[] = 'New Zealand';
	} elseif ( 'Other Country' === $country ) {
		$lines[] = $v( 1771 );
	}
	$address = implode( '<br>', array_map( $e, array_filter( $lines, 'strlen' ) ) );

	$email   = $v( 1764 );
	$contact = array_filter( [
		$e( $v( 1765 ) ),
		'' !== $v( 1766 ) ? $e( $v( 1766 ) ) . ' (mobile)' : '',
		'' !== $email ? '<a href="mailto:' . esc_attr( $email ) . '" style="color:' . $teal . ';">' . $e( $email ) . '</a>' : '',
		'<span style="color:#777777;">' . implode( ' &middot; ', array_map( $e, array_filter( [ $v( 1767 ), $v( 1768 ) ], 'strlen' ) ) ) . '</span>',
	] );

	$note = $v( 1777 );
	$when = wp_date( 'j F Y, g:ia', strtotime( $entry->created_at . ' UTC' ) );
	$logo = hcp_order_samples_image_src( hcp_order_samples_email_logo_id(), 'medium' );

	return '<table width="100%" cellpadding="0" cellspacing="0" style="background:#f2f2f2;"><tr><td align="center" style="padding:24px 12px;">'
		. '<table width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;font-family:Arial,Helvetica,sans-serif;font-size:14px;color:#222222;line-height:1.5;">'
		. '<tr><td style="background:' . $navy . ';padding:16px 24px;">' . ( $logo ? '<img src="' . esc_url( $logo, $protocols ) . '" height="36" alt="Care Connect" style="display:block;border:0;">' : '<span style="color:#ffffff;font-size:18px;font-weight:bold;">Care Connect</span>' ) . '</td></tr>'
		. '<tr><td style="padding:22px 24px 0;"><div style="font-size:18px;font-weight:bold;">New sample order</div><div style="color:#666666;">#' . (int) $entry->id . ' &middot; ' . $e( $when ) . '</div></td></tr>'
		. '<tr><td style="padding:12px 24px 0;"><table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;border-top:1px solid #eeeeee;">' . $rows . '</table></td></tr>'
		. '<tr><td style="padding:18px 24px 0;"><table width="100%" cellpadding="0" cellspacing="0"><tr>'
		. '<td width="50%" valign="top" style="padding-right:12px;"><span style="' . $label . '">Deliver to</span><br>' . $address . '</td>'
		. '<td width="50%" valign="top"><span style="' . $label . '">Contact</span><br>' . implode( '<br>', $contact ) . '</td>'
		. '</tr></table></td></tr>'
		. ( '' !== $note ? '<tr><td style="padding:18px 24px 0;"><span style="' . $label . '">Message</span><br>' . nl2br( $e( $note ) ) . '</td></tr>' : '' )
		. '<tr><td style="padding:22px 24px 0;"></td></tr>'
		. '<tr><td style="border-top:1px solid #eeeeee;padding:12px 24px;font-size:12px;color:#888888;">Care Connect &middot; hcp.carepharma.com.au</td></tr>'
		. '</table></td></tr></table>';
}

function hcp_order_samples_email_logo_id(): int {
	global $wpdb;
	return (int) $wpdb->get_var( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'attachment' AND guid LIKE '%/HR-CARE-CONNECT-LOGO-WHITE.png' LIMIT 1" );
}
