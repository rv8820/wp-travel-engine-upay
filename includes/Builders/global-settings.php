<?php
/**
 * UPAY Payment Gateway - Global Settings Configuration
 *
 * @package WTE_UPAY
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Get webhook URL for display
$webhook_url = add_query_arg(
    array(
        'wte-upay-webhook' => '1',
        'payment_key'      => '{payment_key}',
    ),
    home_url( '/' )
);

return array(
    'title'  => __( 'UPAY', 'wptravelengine-upay-payment' ),
    'order'  => 10,
    'id'     => 'upay_payment',
    'fields' => array(

        // Enable UPAY Payment Gateway
        array(
            'field_type' => 'TOGGLE',
            'name'       => 'upay_enable',
            'label'      => __( 'Enable UPAY Payment Gateway', 'wptravelengine-upay-payment' ),
            'default'    => false,
            'help'       => __( 'Enable this to activate UPAY as a payment option for your customers.', 'wptravelengine-upay-payment' ),
        ),

        // Gateway Label
        array(
            'field_type'  => 'TEXT',
            'name'        => 'upay.gateway_label',
            'label'       => __( 'Gateway Label', 'wptravelengine-upay-payment' ),
            'placeholder' => __( 'UPAY Payment Gateway', 'wptravelengine-upay-payment' ),
            'default'     => __( 'UPAY', 'wptravelengine-upay-payment' ),
            'help'        => __( 'This is the name shown to customers at checkout.', 'wptravelengine-upay-payment' ),
        ),

        // Description
        array(
            'field_type'  => 'TEXTAREA',
            'name'        => 'upay.description',
            'label'       => __( 'Description', 'wptravelengine-upay-payment' ),
            'placeholder' => __( 'Pay securely using UPAY', 'wptravelengine-upay-payment' ),
            'default'     => __( 'Secure payment processing through UPAY Payment Gateway. Accept credit cards, debit cards, QRPh, and UPAY Wallet.', 'wptravelengine-upay-payment' ),
            'help'        => __( 'Additional description shown to customers during checkout.', 'wptravelengine-upay-payment' ),
        ),

        // Instructions
        array(
            'field_type'  => 'TEXTAREA',
            'name'        => 'upay.instruction',
            'label'       => __( 'Instructions', 'wptravelengine-upay-payment' ),
            'placeholder' => __( 'You will be redirected to UPAY...', 'wptravelengine-upay-payment' ),
            'default'     => __( 'You will be redirected to UPAY to complete your payment securely. You can pay using credit/debit cards, QRPh, UPAY Wallet, and other payment methods.', 'wptravelengine-upay-payment' ),
            'help'        => __( 'Instructions displayed at checkout before payment.', 'wptravelengine-upay-payment' ),
        ),

        // Webhook URL Instructions
        array(
            'field_type' => 'ALERT',
            'type'       => 'info',
            'name'       => 'upay_webhook_instructions',
            'content'    => sprintf(
                __( 'Configure this webhook URL in your UPAY Manager account to receive payment notifications: %s', 'wptravelengine-upay-payment' ),
                '<br><code>' . esc_html( $webhook_url ) . '</code>'
            ),
        ),

        // Webhook URL (Copy)
        array(
            'field_type' => 'COPY_CODE',
            'label'      => __( 'Webhook URL', 'wptravelengine-upay-payment' ),
            'code'       => $webhook_url,
        ),

        // Test Mode
        array(
            'field_type' => 'TOGGLE',
            'name'       => 'upay.test_mode',
            'label'      => __( 'Enable Test Mode', 'wptravelengine-upay-payment' ),
            'default'    => true,
            'help'       => __( 'Enable this to use UPAY Sandbox environment for testing. Disable for live payments.', 'wptravelengine-upay-payment' ),
        ),

        // Sandbox API Alert
        array(
            'field_type'  => 'ALERT',
            'type'        => 'warning',
            'name'        => 'upay_sandbox_alert',
            'content'     => __( '<strong>Sandbox Mode:</strong> When test mode is enabled, use your Sandbox Public API Key. Get one from <a href="https://manager-sandbox.upay.ph" target="_blank">UPAY Manager Sandbox</a>.', 'wptravelengine-upay-payment' ),
            'conditional' => array(
                'field' => 'upay.test_mode',
                'value' => true,
            ),
        ),

        // Production API Alert
        array(
            'field_type'  => 'ALERT',
            'type'        => 'danger',
            'name'        => 'upay_production_alert',
            'content'     => __( '<strong>Production Mode:</strong> You are in LIVE mode. Use your Production Public API Key. Real charges will be processed!', 'wptravelengine-upay-payment' ),
            'conditional' => array(
                'field' => 'upay.test_mode',
                'value' => false,
            ),
        ),

        // Public API Key
        array(
            'field_type'  => 'TEXT',
            'name'        => 'upay.public_key',
            'label'       => __( 'Public API Key', 'wptravelengine-upay-payment' ),
            'placeholder' => __( 'pk-...', 'wptravelengine-upay-payment' ),
            'help'        => sprintf(
                __( 'Enter your UPAY Public API Key (starts with pk-). Get your keys from %s', 'wptravelengine-upay-payment' ),
                '<a href="https://manager.upay.ph" target="_blank">UPAY Manager</a>'
            ),
        ),

        // API Key Help
        array(
            'field_type' => 'ALERT',
            'type'       => 'info',
            'name'       => 'upay_api_key_help',
            'content'    => sprintf(
                __( '<strong>How to get API Keys:</strong><br>
                    • <strong>Sandbox:</strong> Login to <a href="https://manager-sandbox.upay.ph" target="_blank">UPAY Manager Sandbox</a><br>
                    • <strong>Production:</strong> Contact UPAY at business@upay.ph or your Relationship Manager<br>
                    • Navigate to Developer → API Keys<br>
                    • Copy your Public API Key (pk-...)<br>
                    • See <a href="https://developers.upay.ph/docs/upay-checkout" target="_blank">UPAY Documentation</a> for more details.', 'wptravelengine-upay-payment' )
            ),
        ),

        // Supported Payment Methods
        array(
            'field_type' => 'ALERT',
            'type'       => 'success',
            'name'       => 'upay_payment_methods',
            'content'    => __( '<strong>Supported Payment Methods:</strong><br>
                ✓ Credit Cards (Visa, Mastercard, JCB, Amex)<br>
                ✓ Debit Cards<br>
                ✓ QRPh (InstaPay)<br>
                ✓ UPAY Wallet<br>
                ✓ Other payment channels (based on your merchant setup)', 'wptravelengine-upay-payment' ),
        ),

        // Debug Mode
        array(
            'field_type' => 'DEBUG_MODE',
            'name'       => 'debug_mode',
        ),
    ),
);
