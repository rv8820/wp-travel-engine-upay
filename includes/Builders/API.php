<?php
namespace WPTravelEngineUpay\Builders;

use WP_REST_Request;

/**
 * REST API Integration
 */
class API {
    /**
     * Plugin settings instance
     */
    protected $plugin_settings;

    /**
     * Constructor
     */
    public function __construct() {
        $this->init_hooks();
    }

    /**
     * Initialize hooks
     */
    private function init_hooks() {
        add_filter( 'wptravelengine_settings_api_schema', array( $this, 'add_settings_schema' ), 10, 2 );
        add_filter( 'wptravelengine_rest_prepare_settings', array( $this, 'prepare_settings' ), 10, 3 );
        add_action( 'wptravelengine_api_update_settings', array( $this, 'update_settings' ), 10, 2 );
    }

    /**
     * Add settings schema for REST API
     */
    public function add_settings_schema( array $schema, $instance ): array {
        $schema['upay'] = array(
            'description' => __( 'UPAY Payment Gateway Settings', 'wptravelengine-upay-payment' ),
            'type'        => 'object',
            'properties'  => array(
                'gateway_label' => array(
                    'type'        => 'string',
                    'description' => __( 'Gateway label displayed to users', 'wptravelengine-upay-payment' ),
                ),
                'description' => array(
                    'type'        => 'string',
                    'description' => __( 'Gateway description', 'wptravelengine-upay-payment' ),
                ),
                'instruction' => array(
                    'type'        => 'string',
                    'description' => __( 'Payment instructions', 'wptravelengine-upay-payment' ),
                ),
                'public_key' => array(
                    'type'        => 'string',
                    'description' => __( 'UPAY Public API Key', 'wptravelengine-upay-payment' ),
                ),
                'test_mode' => array(
                    'type'        => 'boolean',
                    'description' => __( 'Enable test mode', 'wptravelengine-upay-payment' ),
                    'default'     => true,
                ),
            ),
        );

        $schema['upay_enable'] = array(
            'description' => __( 'Enable UPAY Payment Gateway', 'wptravelengine-upay-payment' ),
            'type'        => 'boolean',
            'default'     => false,
        );

        return $schema;
    }

    /**
     * Prepare settings for REST response
     */
    public function prepare_settings( $settings, WP_REST_Request $request, $instance ) {
        $this->plugin_settings = $instance->plugin_settings;

        $settings['upay'] = array(
            'gateway_label' => $this->plugin_settings->get( 'upay.gateway_label', '' ),
            'description'   => $this->plugin_settings->get( 'upay.description', '' ),
            'instruction'   => $this->plugin_settings->get( 'upay.instruction', '' ),
            'public_key'    => $this->plugin_settings->get( 'upay.public_key', '' ),
            'test_mode'     => $this->plugin_settings->get( 'upay.test_mode', true ),
        );

        $settings['upay_enable'] = $this->plugin_settings->get( 'upay_enable', false );

        return $settings;
    }

    /**
     * Update settings via REST API
     */
    public function update_settings( $request, $instance ) {
        $this->plugin_settings = $instance->plugin_settings;

        // Handle upay_enable setting
        if ( isset( $request['upay_enable'] ) ) {
            $this->plugin_settings->set( 'upay_enable', (bool) $request['upay_enable'] );
        }

        // Handle upay settings group
        if ( isset( $request['upay'] ) ) {
            $upay = $request['upay'];

            if ( isset( $upay['gateway_label'] ) ) {
                $this->plugin_settings->set( 'upay.gateway_label', sanitize_text_field( $upay['gateway_label'] ) );
            }

            if ( isset( $upay['description'] ) ) {
                $this->plugin_settings->set( 'upay.description', sanitize_textarea_field( $upay['description'] ) );
            }

            if ( isset( $upay['instruction'] ) ) {
                $this->plugin_settings->set( 'upay.instruction', sanitize_textarea_field( $upay['instruction'] ) );
            }

            if ( isset( $upay['public_key'] ) ) {
                $this->plugin_settings->set( 'upay.public_key', sanitize_text_field( $upay['public_key'] ) );
            }

            if ( isset( $upay['test_mode'] ) ) {
                $this->plugin_settings->set( 'upay.test_mode', (bool) $upay['test_mode'] );
            }
        }

        $this->plugin_settings->save();
    }
}
