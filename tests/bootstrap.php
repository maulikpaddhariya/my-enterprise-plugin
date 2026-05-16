<?php
/**
 * PHPUnit Bootstrap.
 *
 * This file runs BEFORE any tests execute. It sets up the testing environment.
 *
 * For Unit tests (no WordPress needed): We use Brain\Monkey to mock
 * WordPress functions like esc_html(), sanitize_text_field(), etc.
 * This lets tests run in milliseconds without a WordPress install.
 *
 * For Integration tests (WordPress needed): You'd add
 * require_once WP_TESTS_DIR . '/includes/bootstrap.php'; here.
 *
 * @package MyEnterprisePlugin\Tests
 */

declare( strict_types=1 );

// Load Composer's autoloader (loads our plugin classes AND test dependencies).
require_once dirname( __DIR__ ) . '/vendor/autoload.php';

// Define plugin constants so our classes don't crash when they reference them.
define( 'MY_EP_VERSION',     '1.0.0' );
define( 'MY_EP_FILE',        dirname( __DIR__ ) . '/my-enterprise-plugin.php' );
define( 'MY_EP_PATH',        dirname( __DIR__ ) . '/' );
define( 'MY_EP_URL',         'https://example.com/wp-content/plugins/my-enterprise-plugin/' );
define( 'MY_EP_BASENAME',    'my-enterprise-plugin/my-enterprise-plugin.php' );
define( 'MY_EP_ASSETS_URL',  MY_EP_URL  . 'assets/dist/' );
define( 'MY_EP_ASSETS_PATH', MY_EP_PATH . 'assets/dist/' );
define( 'MINUTE_IN_SECONDS', 60 );
define( 'ABSPATH',           '/tmp/wordpress/' );