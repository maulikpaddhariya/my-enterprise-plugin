<?php
/**
 * Uninstall handler.
 *
 * WordPress calls this file automatically when a user deletes the plugin
 * from the admin. It runs ONLY on deletion, NOT on deactivation.
 *
 * IMPORTANT: We must check WP_UNINSTALL_PLUGIN — WordPress sets this constant
 * before including this file. Without the check, someone could run this file
 * directly and wipe all plugin data.
 *
 * @package MyEnterprisePlugin
 */

declare( strict_types=1 );

// Security check — bail if not called by WordPress uninstall process.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Load only what we need for cleanup (do NOT boot the full plugin).
require_once __DIR__ . '/vendor/autoload.php';

// Delegate cleanup to a dedicated class.
\MyEnterprisePlugin\Core\Uninstaller::run();