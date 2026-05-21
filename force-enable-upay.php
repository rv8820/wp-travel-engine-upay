<?php
/**
 * Force Enable UPAY Payment Gateway
 *
 * This script manually enables UPAY in the database
 * Access: yoursite.com/wp-content/plugins/wp-travel-engine-upay-.../force-enable-upay.php
 */

// Load WordPress
require_once('../../../wp-load.php');

// Check admin
if (!current_user_can('manage_options')) {
    die('Access denied');
}

header('Content-Type: text/plain; charset=utf-8');

echo "=== Force Enable UPAY Payment Gateway ===\n\n";

// Get WP Travel Engine settings
if (!function_exists('wptravelengine_settings')) {
    die("ERROR: wptravelengine_settings() function not found!\n");
}

$settings = wptravelengine_settings();

// Enable UPAY
echo "1. Enabling upay_enable setting...\n";
$settings->set('upay_enable', true);

// Set some default values for UPAY settings
echo "2. Setting default UPAY configuration...\n";
$settings->set('upay.gateway_label', 'UPAY');
$settings->set('upay.description', 'Secure payment processing through UPAY Payment Gateway');
$settings->set('upay.test_mode', true);

// Save settings
echo "3. Saving settings...\n";
$settings->save();

// Verify
echo "4. Verifying settings...\n";
$verify_enable = $settings->get('upay_enable');
$verify_label = $settings->get('upay.gateway_label');

echo "\n--- Results ---\n";
echo "upay_enable: " . var_export($verify_enable, true) . "\n";
echo "upay.gateway_label: " . var_export($verify_label, true) . "\n";

if ($verify_enable === true) {
    echo "\n✓ SUCCESS! UPAY is now enabled in the database.\n";
    echo "\nNext steps:\n";
    echo "1. Go to WP Travel Engine > Settings > Payments\n";
    echo "2. Refresh the page (Ctrl+R or F5)\n";
    echo "3. Check if UPAY tab appears in the sidebar\n";
    echo "4. Try clearing browser cache if needed\n";
} else {
    echo "\n✗ FAILED to enable UPAY\n";
}

echo "\n=== Done ===\n";
