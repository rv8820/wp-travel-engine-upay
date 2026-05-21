<?php
/**
 * Debug Script for UPAY Gateway
 *
 * Usage: Place this file in the plugin root and access it via:
 * wp-admin/admin.php?page=debug-upay-gateway
 *
 * Or run directly from wp-content/plugins/wte-upay/debug-gateway.php
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    // If accessed directly, load WordPress
    require_once( '../../../wp-load.php' );
}

echo '<h1>WTE-UPAY Gateway Debug</h1>';

// Check if WP Travel Engine is active
echo '<h2>1. WP Travel Engine Status</h2>';
if ( class_exists( 'WP_Travel_Engine' ) ) {
    echo '✅ WP Travel Engine is active<br>';
} else {
    echo '❌ WP Travel Engine is NOT active - Plugin will not work!<br>';
}

// Check if BaseGateway class exists
echo '<h2>2. BaseGateway Class</h2>';
if ( class_exists( 'WPTravelEngine\\PaymentGateways\\BaseGateway' ) ) {
    echo '✅ BaseGateway class exists<br>';
} else {
    echo '❌ BaseGateway class NOT found - WTE version might be too old<br>';
}

// Check if our classes are loaded
echo '<h2>3. WTE-UPAY Classes</h2>';
if ( class_exists( 'WPTravelEngineUpay\Plugin' ) ) {
    echo '✅ WPTravelEngineUpay\Plugin class loaded<br>';
} else {
    echo '❌ WPTravelEngineUpay\Plugin class NOT loaded - Plugin may not be activated<br>';
}

if ( class_exists( 'WPTravelEngineUpay\Payment' ) ) {
    echo '✅ WPTravelEngineUpay\Payment class loaded<br>';
} else {
    echo '❌ WPTravelEngineUpay\Payment class NOT loaded<br>';
}

if ( class_exists( 'WPTravelEngineUpay\UpayApi' ) ) {
    echo '✅ WPTravelEngineUpay\UpayApi class loaded<br>';
} else {
    echo '❌ WPTravelEngineUpay\UpayApi class NOT loaded<br>';
}

// Check registered payment gateways
echo '<h2>4. Registered Payment Gateways</h2>';
if ( function_exists( 'wptravelengine_payment_gateways' ) ) {
    $gateways = wptravelengine_payment_gateways();
    echo 'Found ' . count( $gateways ) . ' gateways:<br>';
    echo '<ul>';
    foreach ( $gateways as $id => $gateway ) {
        $class = get_class( $gateway );
        echo "<li><strong>$id</strong>: $class</li>";
    }
    echo '</ul>';

    if ( isset( $gateways['upay'] ) ) {
        echo '✅ UPAY gateway is registered!<br>';
    } else {
        echo '❌ UPAY gateway is NOT registered<br>';
    }
} else {
    echo '❌ wptravelengine_payment_gateways() function not found<br>';
}

// Check WTE version
echo '<h2>5. WP Travel Engine Version</h2>';
if ( defined( 'WP_TRAVEL_ENGINE_VERSION' ) ) {
    echo 'Version: ' . WP_TRAVEL_ENGINE_VERSION . '<br>';
} else {
    echo 'Version: Unknown<br>';
}

// Check for errors in error log
echo '<h2>6. Recent PHP Errors</h2>';
if ( defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
    $log_file = WP_CONTENT_DIR . '/debug.log';
    if ( file_exists( $log_file ) ) {
        $log_contents = file_get_contents( $log_file );
        $lines = explode( "\n", $log_contents );
        $upay_errors = array_filter( $lines, function( $line ) {
            return strpos( $line, 'WTE-UPAY' ) !== false || strpos( $line, 'UPAY' ) !== false || strpos( $line, 'Upay' ) !== false;
        } );

        if ( ! empty( $upay_errors ) ) {
            echo '<pre>' . esc_html( implode( "\n", array_slice( $upay_errors, -20 ) ) ) . '</pre>';
        } else {
            echo 'No UPAY-related errors found<br>';
        }
    } else {
        echo 'Debug log file not found<br>';
    }
} else {
    echo 'Debug logging is not enabled. Add to wp-config.php:<br>';
    echo '<code>define( \'WP_DEBUG\', true );<br>define( \'WP_DEBUG_LOG\', true );</code><br>';
}

// Plugin file path
echo '<h2>7. Plugin File Paths</h2>';
if ( defined( 'WPTRAVELENGINE_UPAY_ABSPATH' ) ) {
    echo 'Plugin Dir: ' . WPTRAVELENGINE_UPAY_ABSPATH . '<br>';
    echo 'Exists: ' . ( file_exists( WPTRAVELENGINE_UPAY_ABSPATH ) ? '✅ Yes' : '❌ No' ) . '<br>';
} else {
    echo '❌ WPTRAVELENGINE_UPAY_ABSPATH not defined<br>';
}

// Check active plugins
echo '<h2>8. Active Plugins</h2>';
$active_plugins = get_option( 'active_plugins' );
echo '<ul>';
foreach ( $active_plugins as $plugin ) {
    echo '<li>' . esc_html( $plugin );
    if ( strpos( $plugin, 'upay' ) !== false || strpos( $plugin, 'wte' ) !== false ) {
        echo ' ⭐';
    }
    echo '</li>';
}
echo '</ul>';

// Check settings tabs
echo '<h2>9. Settings Tabs Registration</h2>';
$settings_tabs_filter = 'wptravelengine_settings:tabs:payments';
echo "Filter being used: <code>$settings_tabs_filter</code><br>";
$test_tabs = apply_filters( $settings_tabs_filter, array() );
echo 'Tabs registered: ' . count( $test_tabs ) . '<br>';
if ( ! empty( $test_tabs ) ) {
    echo '<pre>' . print_r( array_keys( $test_tabs ), true ) . '</pre>';
}

// Check if settings file exists
echo '<h2>10. Settings File</h2>';
if ( defined( 'WPTRAVELENGINE_UPAY_ABSPATH' ) ) {
    $settings_file = WPTRAVELENGINE_UPAY_ABSPATH . 'includes/Builders/global-settings.php';
    echo 'Settings file path: <code>' . esc_html( $settings_file ) . '</code><br>';
    echo 'File exists: ' . ( file_exists( $settings_file ) ? '✅ Yes' : '❌ No' ) . '<br>';
    if ( file_exists( $settings_file ) ) {
        $settings_data = include $settings_file;
        echo 'Settings data type: ' . gettype( $settings_data ) . '<br>';
        if ( is_array( $settings_data ) ) {
            echo 'Settings ID: ' . ( $settings_data['id'] ?? 'not set' ) . '<br>';
            echo 'Settings title: ' . ( $settings_data['title'] ?? 'not set' ) . '<br>';
            echo 'Number of fields: ' . ( isset( $settings_data['fields'] ) ? count( $settings_data['fields'] ) : 0 ) . '<br>';
        }
    }
} else {
    echo '❌ WPTRAVELENGINE_UPAY_ABSPATH not defined<br>';
}
