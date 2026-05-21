<?php
namespace WPTravelEngineUpay;

/**
 * Admin Settings Page
 * Traditional WordPress settings page for UPAY configuration
 */
class AdminSettings {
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
        add_action( 'admin_menu', array( $this, 'add_admin_menu' ), 100 );
        add_action( 'admin_init', array( $this, 'handle_form_submission' ) );
        add_action( 'admin_notices', array( $this, 'show_notices' ) );
    }

    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_submenu_page(
            'edit.php?post_type=booking',
            __( 'UnionBank UPAY Payment Settings', 'wptravelengine-upay-payment' ),
            __( 'UnionBank UPAY Payment', 'wptravelengine-upay-payment' ),
            'manage_options',
            'wte-upay-settings',
            array( $this, 'render_settings_page' )
        );
    }

    /**
     * Handle form submission
     */
    public function handle_form_submission() {
        // Check if our form was submitted
        if ( ! isset( $_POST['wte_upay_save_settings'] ) ) {
            return;
        }

        // Verify nonce
        if ( ! isset( $_POST['wte_upay_nonce'] ) || ! wp_verify_nonce( $_POST['wte_upay_nonce'], 'wte_upay_settings' ) ) {
            return;
        }

        // Check user permissions
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        // Get WP Travel Engine settings object
        $settings = wptravelengine_settings();

        // Save upay_enable
        $upay_enable = isset( $_POST['upay_enable'] ) ? true : false;
        $settings->set( 'upay_enable', $upay_enable );

        // Save gateway label
        if ( isset( $_POST['gateway_label'] ) ) {
            $settings->set( 'upay.gateway_label', sanitize_text_field( $_POST['gateway_label'] ) );
        }

        // Save description
        if ( isset( $_POST['description'] ) ) {
            $settings->set( 'upay.description', sanitize_textarea_field( $_POST['description'] ) );
        }

        // Save instruction
        if ( isset( $_POST['instruction'] ) ) {
            $settings->set( 'upay.instruction', sanitize_textarea_field( $_POST['instruction'] ) );
        }

        // Save public key
        if ( isset( $_POST['public_key'] ) ) {
            $settings->set( 'upay.public_key', sanitize_text_field( $_POST['public_key'] ) );
        }

        // Save test mode
        $test_mode = isset( $_POST['test_mode'] ) ? true : false;
        $settings->set( 'upay.test_mode', $test_mode );

        // Save all settings
        $settings->save();

        // Set transient for success message
        set_transient( 'wte_upay_settings_saved', true, 30 );

        // Redirect to avoid form resubmission
        wp_redirect( add_query_arg( 'settings-updated', 'true', wp_get_referer() ) );
        exit;
    }

    /**
     * Show admin notices
     */
    public function show_notices() {
        if ( get_transient( 'wte_upay_settings_saved' ) ) {
            ?>
            <div class="notice notice-success is-dismissible">
                <p><?php _e( 'UPAY Payment settings saved successfully!', 'wptravelengine-upay-payment' ); ?></p>
            </div>
            <?php
            delete_transient( 'wte_upay_settings_saved' );
        }
    }

    /**
     * Render settings page
     */
    public function render_settings_page() {
        // Get current settings
        $settings = wptravelengine_settings()->get();
        $upay_enable = $settings['upay_enable'] ?? false;
        $gateway_label = $settings['upay']['gateway_label'] ?? 'UPAY';
        $description = $settings['upay']['description'] ?? '';
        $instruction = $settings['upay']['instruction'] ?? '';
        $public_key = $settings['upay']['public_key'] ?? '';
        $test_mode = $settings['upay']['test_mode'] ?? true;

        // Webhook URL - REST API endpoint
        $webhook_url = rest_url( 'wte-upay/v1/webhook' );

        ?>
        <div class="wrap">
            <h1><?php _e( 'UPAY Payment Gateway Settings', 'wptravelengine-upay-payment' ); ?></h1>

            <form method="post" action="">
                <?php wp_nonce_field( 'wte_upay_settings', 'wte_upay_nonce' ); ?>
                <input type="hidden" name="wte_upay_save_settings" value="1">

                <table class="form-table">
                    <!-- Enable/Disable -->
                    <tr>
                        <th scope="row">
                            <label for="upay_enable"><?php _e( 'Enable UPAY Payment Gateway', 'wptravelengine-upay-payment' ); ?></label>
                        </th>
                        <td>
                            <label>
                                <input type="checkbox" name="upay_enable" id="upay_enable" value="1" <?php checked( $upay_enable, true ); ?>>
                                <?php _e( 'Enable UPAY as a payment option', 'wptravelengine-upay-payment' ); ?>
                            </label>
                        </td>
                    </tr>

                    <!-- Gateway Label -->
                    <tr>
                        <th scope="row">
                            <label for="gateway_label"><?php _e( 'Gateway Label', 'wptravelengine-upay-payment' ); ?></label>
                        </th>
                        <td>
                            <input type="text" name="gateway_label" id="gateway_label" value="<?php echo esc_attr( $gateway_label ); ?>" class="regular-text">
                            <p class="description"><?php _e( 'This is the name shown to customers at checkout.', 'wptravelengine-upay-payment' ); ?></p>
                        </td>
                    </tr>

                    <!-- Description -->
                    <tr>
                        <th scope="row">
                            <label for="description"><?php _e( 'Description', 'wptravelengine-upay-payment' ); ?></label>
                        </th>
                        <td>
                            <textarea name="description" id="description" rows="3" class="large-text"><?php echo esc_textarea( $description ); ?></textarea>
                            <p class="description"><?php _e( 'Additional description shown to customers during checkout.', 'wptravelengine-upay-payment' ); ?></p>
                        </td>
                    </tr>

                    <!-- Instructions -->
                    <tr>
                        <th scope="row">
                            <label for="instruction"><?php _e( 'Instructions', 'wptravelengine-upay-payment' ); ?></label>
                        </th>
                        <td>
                            <textarea name="instruction" id="instruction" rows="3" class="large-text"><?php echo esc_textarea( $instruction ); ?></textarea>
                            <p class="description"><?php _e( 'Instructions displayed at checkout before payment.', 'wptravelengine-upay-payment' ); ?></p>
                        </td>
                    </tr>

                    <!-- Test Mode -->
                    <tr>
                        <th scope="row">
                            <label for="test_mode"><?php _e( 'Test Mode', 'wptravelengine-upay-payment' ); ?></label>
                        </th>
                        <td>
                            <label>
                                <input type="checkbox" name="test_mode" id="test_mode" value="1" <?php checked( $test_mode, true ); ?>>
                                <?php _e( 'Enable test mode (use Sandbox environment)', 'wptravelengine-upay-payment' ); ?>
                            </label>
                            <p class="description">
                                <?php if ( $test_mode ) : ?>
                                    <strong style="color: #d63638;"><?php _e( 'Sandbox Mode:', 'wptravelengine-upay-payment' ); ?></strong>
                                    <?php _e( 'Use your Sandbox Public API Key from', 'wptravelengine-upay-payment' ); ?>
                                    <a href="https://manager-sandbox.upay.ph" target="_blank">UPAY Manager Sandbox</a>
                                <?php else : ?>
                                    <strong style="color: #d63638;"><?php _e( 'Production Mode:', 'wptravelengine-upay-payment' ); ?></strong>
                                    <?php _e( 'Real charges will be processed!', 'wptravelengine-upay-payment' ); ?>
                                <?php endif; ?>
                            </p>
                        </td>
                    </tr>

                    <!-- Public API Key -->
                    <tr>
                        <th scope="row">
                            <label for="public_key"><?php _e( 'Public API Key', 'wptravelengine-upay-payment' ); ?></label>
                        </th>
                        <td>
                            <input type="text" name="public_key" id="public_key" value="<?php echo esc_attr( $public_key ); ?>" class="large-text" placeholder="pk-...">
                            <p class="description">
                                <?php _e( 'Enter your UPAY Public API Key (starts with pk-). Get your keys from', 'wptravelengine-upay-payment' ); ?>
                                <a href="https://manager.upay.ph" target="_blank">UPAY Manager</a>
                            </p>
                        </td>
                    </tr>

                    <!-- Webhook URL -->
                    <tr>
                        <th scope="row">
                            <label><?php _e( 'Webhook URL', 'wptravelengine-upay-payment' ); ?></label>
                        </th>
                        <td>
                            <input type="text" value="<?php echo esc_attr( $webhook_url ); ?>" class="large-text" readonly onclick="this.select();">
                            <p class="description">
                                <?php _e( 'Configure this URL in your UPAY Manager account to receive payment notifications.', 'wptravelengine-upay-payment' ); ?>
                            </p>
                        </td>
                    </tr>
                </table>

                <!-- Info Boxes -->
                <div style="background: #f0f6fc; border-left: 4px solid #2271b1; padding: 12px; margin: 20px 0;">
                    <h3 style="margin-top: 0;"><?php _e( 'How to get API Keys', 'wptravelengine-upay-payment' ); ?></h3>
                    <ul>
                        <li><strong><?php _e( 'Sandbox:', 'wptravelengine-upay-payment' ); ?></strong> <?php _e( 'Login to', 'wptravelengine-upay-payment' ); ?> <a href="https://manager-sandbox.upay.ph" target="_blank">UPAY Manager Sandbox</a></li>
                        <li><strong><?php _e( 'Production:', 'wptravelengine-upay-payment' ); ?></strong> <?php _e( 'Contact UPAY at business@upay.ph or your Relationship Manager', 'wptravelengine-upay-payment' ); ?></li>
                        <li><?php _e( 'Navigate to Developer → API Keys', 'wptravelengine-upay-payment' ); ?></li>
                        <li><?php _e( 'Copy your Public API Key (pk-...)', 'wptravelengine-upay-payment' ); ?></li>
                        <li><?php _e( 'See', 'wptravelengine-upay-payment' ); ?> <a href="https://developers.upay.ph/docs/upay-checkout" target="_blank"><?php _e( 'UPAY Documentation', 'wptravelengine-upay-payment' ); ?></a></li>
                    </ul>
                </div>

                <div style="background: #ecf7ed; border-left: 4px solid #46b450; padding: 12px; margin: 20px 0;">
                    <h3 style="margin-top: 0;"><?php _e( 'Supported Payment Methods', 'wptravelengine-upay-payment' ); ?></h3>
                    <ul>
                        <li>✓ <?php _e( 'Credit Cards (Visa, Mastercard, JCB, Amex)', 'wptravelengine-upay-payment' ); ?></li>
                        <li>✓ <?php _e( 'Debit Cards', 'wptravelengine-upay-payment' ); ?></li>
                        <li>✓ <?php _e( 'QRPh (InstaPay)', 'wptravelengine-upay-payment' ); ?></li>
                        <li>✓ <?php _e( 'UPAY Wallet', 'wptravelengine-upay-payment' ); ?></li>
                        <li>✓ <?php _e( 'Other payment channels (based on your merchant setup)', 'wptravelengine-upay-payment' ); ?></li>
                    </ul>
                </div>

                <?php submit_button( __( 'Save UPAY Settings', 'wptravelengine-upay-payment' ) ); ?>
            </form>
        </div>

        <style>
            .wrap h1 {
                margin-bottom: 20px;
            }
            .form-table th {
                width: 200px;
            }
        </style>
        <?php
    }
}
