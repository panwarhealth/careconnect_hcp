<?php
/**
 * Plugin Name: HCP MCA Review Workflow
 * Description: Admin review + approval workflow for the Clinical Audit courses (legacy 111793 and the 2026 variant). Detects submission state, notifies the CPD rep when both audit + activity-evaluation forms are in, and wraps Maria's manual approval into a single action that fires LearnDash course completion + cert issuance.
 * Version:     0.1.0
 * Author:      Panwar Health
 * License:     GPL v2 or later
 * Text Domain: hcp-mca-review
 */

defined( 'ABSPATH' ) || exit;

define( 'HCP_MCA_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

require_once HCP_MCA_PLUGIN_DIR . 'includes/constants.php';
require_once HCP_MCA_PLUGIN_DIR . 'includes/variants.php';
require_once HCP_MCA_PLUGIN_DIR . 'includes/access-control.php';
require_once HCP_MCA_PLUGIN_DIR . 'includes/state.php';
require_once HCP_MCA_PLUGIN_DIR . 'includes/shortcodes.php';
require_once HCP_MCA_PLUGIN_DIR . 'includes/completion-guard.php';
require_once HCP_MCA_PLUGIN_DIR . 'includes/notifications.php';
require_once HCP_MCA_PLUGIN_DIR . 'includes/approval.php';
require_once HCP_MCA_PLUGIN_DIR . 'includes/frontend.php';
require_once HCP_MCA_PLUGIN_DIR . 'includes/order-samples-email.php';
require_once HCP_MCA_PLUGIN_DIR . 'includes/certificate.php';
require_once HCP_MCA_PLUGIN_DIR . 'includes/cpd-logo.php';
require_once HCP_MCA_PLUGIN_DIR . 'includes/course-access.php';
require_once HCP_MCA_PLUGIN_DIR . 'includes/migrations.php';
require_once HCP_MCA_PLUGIN_DIR . 'includes/login-as-rescue.php';
if ( is_admin() ) {
	require_once HCP_MCA_PLUGIN_DIR . 'includes/admin-access-guards.php';
	require_once HCP_MCA_PLUGIN_DIR . 'includes/admin-migrations-page.php';
	require_once HCP_MCA_PLUGIN_DIR . 'includes/admin-user-profile.php';
	require_once HCP_MCA_PLUGIN_DIR . 'includes/admin-tools-page.php';
	require_once HCP_MCA_PLUGIN_DIR . 'includes/admin-auto-membership.php';
}
