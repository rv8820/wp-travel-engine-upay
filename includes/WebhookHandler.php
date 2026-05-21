<?php
namespace WPTravelEngineUpay;

/**
 * Webhook Handler
 * Handles incoming UPAY webhook notifications
 */
class WebhookHandler {
    /**
     * Initialize webhook handler
     */
    public static function init() {
        add_action( 'rest_api_init', array( __CLASS__, 'register_webhook_endpoint' ) );
    }

    /**
     * Register webhook REST API endpoint
     */
    public static function register_webhook_endpoint() {
        register_rest_route( 'wte-upay/v1', '/webhook', array(
            'methods'             => 'POST',
            'callback'            => array( __CLASS__, 'handle_webhook' ),
            'permission_callback' => '__return_true', // UPAY webhooks don't use WP auth
        ) );
    }

    /**
     * Handle incoming webhook
     */
    public static function handle_webhook( $request ) {
        try {
            // Log webhook for debugging
            error_log( '[UPAY Webhook] Received: ' . wp_json_encode( $request->get_json_params() ) );

            // Get webhook data
            $webhook_data = $request->get_json_params();

            if ( empty( $webhook_data ) ) {
                $webhook_data = $request->get_body_params();
            }

            // Validate required UPAY webhook fields
            $required_fields = array( 'transactionNumber', 'status', 'referenceNumber', 'amount' );
            foreach ( $required_fields as $field ) {
                if ( empty( $webhook_data[ $field ] ) ) {
                    error_log( '[UPAY Webhook] Error: Missing required field: ' . $field );
                    return new \WP_REST_Response( array(
                        'success' => false,
                        'message' => 'Invalid webhook data - missing required field: ' . $field,
                    ), 400 );
                }
            }

            // Get UPAY transaction data
            $transaction_id = sanitize_text_field( $webhook_data['transactionNumber'] );
            $status = sanitize_text_field( $webhook_data['status'] );
            $ref_number = sanitize_text_field( $webhook_data['referenceNumber'] );
            $amount = sanitize_text_field( $webhook_data['amount'] );
            $payment_method = sanitize_text_field( $webhook_data['paymentMethod'] ?? '' );
            $email = sanitize_email( $webhook_data['email'] ?? '' );
            $mobile = sanitize_text_field( $webhook_data['mobileNumber'] ?? '' );

            error_log( '[UPAY Webhook] Processing - TxnID: ' . $transaction_id . ', Status: ' . $status . ', Ref: ' . $ref_number );

            // Find payment by reference number
            $payment = self::find_payment_by_reference( $ref_number );

            if ( ! $payment ) {
                // Try finding by UPAY transaction ID as fallback
                $payment = self::find_payment_by_checkout_id( $transaction_id );
            }

            if ( ! $payment ) {
                error_log( '[UPAY Webhook] Payment not found for transaction: ' . $transaction_id );
                // Return 200 for test webhooks to acknowledge receipt
                return new \WP_REST_Response( array(
                    'result' => 'Success',
                    'success' => true,
                    'message' => 'Webhook received but payment not found (likely a test webhook)',
                    'transaction_id' => $transaction_id,
                ), 200 );
            }

            // Check if already processed
            $processed_key = 'upay_webhook_processed_' . $transaction_id;
            if ( get_transient( $processed_key ) ) {
                error_log( '[UPAY Webhook] Already processed: ' . $transaction_id );
                return new \WP_REST_Response( array(
                    'success' => true,
                    'message' => 'Webhook already processed',
                ), 200 );
            }

            // Determine payment status
            $is_successful = self::is_successful_status( $status );
            $is_pending = self::is_pending_status( $status );

            // Update payment status
            if ( $is_successful ) {
                $payment->set_status( 'publish' );
                $payment->set_meta( 'payment_status', 'completed' );
                error_log( '[UPAY Webhook] Payment marked as completed: ' . $payment->get_id() );
            } elseif ( $is_pending ) {
                $payment->set_status( 'pending' );
                $payment->set_meta( 'payment_status', 'pending' );
                error_log( '[UPAY Webhook] Payment marked as pending: ' . $payment->get_id() );
            } else {
                $payment->set_status( 'failed' );
                $payment->set_meta( 'payment_status', 'failed' );
                error_log( '[UPAY Webhook] Payment marked as failed: ' . $payment->get_id() );
            }

            // Save webhook data and payment details
            $payment->set_meta( 'upay_transaction_id', $transaction_id );
            $payment->set_meta( 'upay_payment_method', $payment_method );
            $payment->set_meta( 'upay_amount', $amount );
            $payment->set_meta( 'upay_webhook_data', $webhook_data );
            $payment->set_meta( 'upay_webhook_received_at', current_time( 'mysql' ) );
            $payment->save();

            // Mark as processed
            set_transient( $processed_key, true, HOUR_IN_SECONDS );

            // Update booking status if payment successful
            $booking_id = $payment->get_meta( 'booking_id' );
            if ( $booking_id && is_numeric( $booking_id ) && $booking_id > 0 && $is_successful ) {
                // Verify booking exists
                $booking_post = get_post( $booking_id );
                if ( $booking_post ) {
                    error_log( '[UPAY Webhook] Found booking - ID: ' . $booking_id . ', Type: ' . $booking_post->post_type );

                    // Update booking status to "Booked"
                    wp_update_post( array(
                        'ID' => $booking_id,
                        'post_status' => 'publish',
                    ) );
                    update_post_meta( $booking_id, 'wp_travel_engine_booking_status', 'booked' );
                    update_post_meta( $booking_id, 'wp_travel_engine_booking_payment_status', 'paid' );
                    error_log( '[UPAY Webhook] Booking status updated to booked: ' . $booking_id );

                    // Send booking confirmation emails
                    do_action( 'wptravelengine_after_booking_process_completed', $booking_id );
                    error_log( '[UPAY Webhook] Triggered booking confirmation for booking: ' . $booking_id );
                } else {
                    error_log( '[UPAY Webhook] Booking not found: ' . $booking_id );
                }
            }

            return new \WP_REST_Response( array(
                'result' => 'Success',
                'success' => true,
                'message' => $is_successful ? 'Payment status updated successfully' : 'Webhook processed successfully',
                'booking_id' => $booking_id ?? null,
                'payment_id' => $payment->get_id(),
                'upay_transaction_id' => $transaction_id,
            ), 200 );

        } catch ( \Exception $e ) {
            error_log( '[UPAY Webhook] Exception: ' . $e->getMessage() );
            error_log( '[UPAY Webhook] Trace: ' . $e->getTraceAsString() );

            return new \WP_REST_Response( array(
                'success' => false,
                'message' => 'Webhook processing error: ' . $e->getMessage(),
            ), 500 );
        }
    }

    /**
     * Find payment by UPAY transaction ID
     */
    private static function find_payment_by_checkout_id( $transaction_id ) {
        global $wpdb;

        $payment_id = $wpdb->get_var( $wpdb->prepare(
            "SELECT post_id FROM {$wpdb->postmeta}
            WHERE meta_key = 'upay_transaction_id'
            AND meta_value = %s
            LIMIT 1",
            $transaction_id
        ) );

        if ( $payment_id ) {
            $payment = new \WPTravelEngine\Core\Models\Post\Payment( $payment_id );
            // Validate payment exists and is valid
            if ( $payment && $payment->get_id() > 0 ) {
                return $payment;
            }
        }

        return null;
    }

    /**
     * Find payment by reference number
     */
    private static function find_payment_by_reference( $ref_number ) {
        global $wpdb;

        // Reference number format: {booking_id}-{payment_id}-{timestamp}
        // Skip if it looks like a UUID or invalid format
        if ( ! preg_match( '/^\d+-\d+-\d+$/', $ref_number ) ) {
            error_log( '[UPAY Webhook] Invalid reference number format (not numeric parts): ' . $ref_number );
            return null;
        }

        $parts = explode( '-', $ref_number );
        if ( count( $parts ) >= 2 ) {
            $payment_id = intval( $parts[1] );
            if ( $payment_id > 0 ) {
                $payment = new \WPTravelEngine\Core\Models\Post\Payment( $payment_id );
                // Validate payment exists and is valid
                if ( $payment && $payment->get_id() > 0 ) {
                    return $payment;
                }
            }
        }

        return null;
    }

    /**
     * Check if status is successful
     * UPAY uses: S = Success, F = Failed
     */
    private static function is_successful_status( $status ) {
        $successful_statuses = array(
            'S',
            'SUCCESS',
            'COMPLETED',
        );
        return in_array( strtoupper( $status ), $successful_statuses, true );
    }

    /**
     * Check if status is pending
     * UPAY primarily uses S or F, but we support pending for edge cases
     */
    private static function is_pending_status( $status ) {
        $pending_statuses = array(
            'PENDING',
            'PROCESSING',
        );
        return in_array( strtoupper( $status ), $pending_statuses, true );
    }
}
