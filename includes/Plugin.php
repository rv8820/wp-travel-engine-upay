<?php
namespace WPTravelEngineUpay;

use WPTravelEngineUpay\Builders\API;
use WPTravelEngineUpay\AdminSettings;

/**
 * Main Plugin Class
 */
class Plugin {
    /**
     * Singleton instance
     */
    protected static $instance = null;

    /**
     * Get singleton instance
     */
    public static function instance() {
        if ( is_null( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        $this->init_hooks();
        $this->init_api();
        $this->init_admin();
        $this->init_webhooks();
    }

    /**
     * Initialize hooks
     */
    private function init_hooks() {
        // Load text domain for translations
        add_action( 'init', array( $this, 'load_textdomain' ) );

        // Add settings tab to WP Travel Engine
        add_filter( 'wptravelengine_settings:tabs:payments', array( $this, 'add_global_settings' ) );

        // Register payment gateway
        add_action( 'wptravelengine_registering_payment_gateways', array( $this, 'register_payment_gateway' ) );

        // Add gateway to REST API list
        add_filter( 'wptravelengine_rest_payment_gateways', array( $this, 'upay_gateway_list' ), 10, 2 );
    }

    /**
     * Initialize REST API integration
     */
    private function init_api() {
        new API();
    }

    /**
     * Initialize admin settings page
     */
    private function init_admin() {
        if ( is_admin() ) {
            AdminSettings::instance();
        }
    }

    /**
     * Initialize webhook handler
     */
    private function init_webhooks() {
        WebhookHandler::init();
    }

    /**
     * Load plugin text domain
     */
    public function load_textdomain() {
        load_plugin_textdomain(
            'wptravelengine-upay-payment',
            false,
            WPTRAVELENGINE_UPAY_BASE_NAME . '/languages'
        );
    }

    /**
     * Add global settings tab
     */
    public function add_global_settings( $settings ) {
        $settings['upay_payment'] = require_once WPTRAVELENGINE_UPAY_ABSPATH . 'includes/Builders/global-settings.php';
        return $settings;
    }

    /**
     * Register payment gateway with WP Travel Engine
     */
    public function register_payment_gateway( $gateways ) {
        $gateways['upay'] = new Payment();
        return $gateways;
    }

    /**
     * Add gateway to REST API payment gateways list
     */
    public function upay_gateway_list( $gateways, $plugin_settings ) {
        $gateways[] = array(
            'id'     => 'upay_enable',
            'name'   => __( 'UPAY', 'wptravelengine-upay-payment' ),
            'enable' => wptravelengine_toggled( $plugin_settings->get( 'upay_enable' ) ),
            'icon'   => plugin_dir_url( WPTRAVELENGINE_UPAY_FILE_PATH ) . 'src/images/upay.png',
        );
        return $gateways;
    }
}
