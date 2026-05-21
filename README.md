# WP Travel Engine - UPAY Payment Gateway

UPAY (UnionBank) Payment Gateway integration for WP Travel Engine on DiwaTravel.com.ph.

## Description

This plugin integrates the UPAY payment gateway (UnionBank Philippines) with WP Travel Engine, allowing customers to pay for tour bookings using:

- GCash
- UnionBank Online Banking
- PayGate
- Other UPAY-supported payment methods

## Features

- ✅ Seamless checkout integration with WP Travel Engine
- ✅ Real-time webhook notifications from UPAY
- ✅ Automatic booking status updates on payment success
- ✅ Support for multiple payment methods (GCash, UB Online, PayGate)
- ✅ Test mode for development and testing
- ✅ Comprehensive logging for debugging
- ✅ Secure payment processing

## Requirements

- **WordPress:** 5.9 or higher
- **PHP:** 7.4 or higher
- **WP Travel Engine:** 6.7.0 or higher (with Cart v4+)
- **UPAY Account:** Active UPAY merchant account

## Installation

1. Upload the plugin folder to `/wp-content/plugins/wptravelengine-upay-payment/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to **WP Travel Engine → Settings → Payment Gateways → UPAY**
4. Configure your UPAY settings (see Configuration section)

## Configuration

### UPAY Settings

Navigate to: **WP Travel Engine → Settings → Payment Gateways → UPAY**

**Required Settings:**

1. **Enable UPAY Payment Gateway** - Toggle to activate
2. **Gateway Label** - Display name for customers (e.g., "UPAY - GCash, Credit Card")
3. **Merchant ID** - Your UPAY Merchant ID
4. **API Key** - Your UPAY API Key
5. **Test Mode** - Enable for testing, disable for live payments

**Webhook Configuration:**

Copy your webhook URL and configure it in your UPAY merchant dashboard:

```
https://diwatravel.com.ph/wp-json/wte-upay/v1/webhook
```

**Important:** This webhook URL must be configured in your UPAY account for automatic payment status updates to work.

## Webhook Integration

The webhook endpoint receives payment notifications from UPAY and automatically updates booking status.

### Webhook URL

```
https://diwatravel.com.ph/wp-json/wte-upay/v1/webhook
```

### Expected Webhook Format

UPAY sends POST requests with this JSON structure:

```json
{
  "amount": "12500.00",
  "email": "customer@email.com",
  "mobileNumber": "09171234567",
  "paymentMethod": "Gcash",
  "status": "S",
  "transactionNumber": "8839712304261113490",
  "referenceNumber": "1234-5678-1732176000"
}
```

**Status Codes:**
- `S` = Success (booking marked as "Booked")
- `F` = Failed (booking remains "Pending")

For complete webhook documentation, see: [UPAY_WEBHOOK_INTEGRATION.md](UPAY_WEBHOOK_INTEGRATION.md)

## How It Works

1. **Customer initiates checkout** on DiwaTravel.com.ph
2. **Plugin creates payment** record in WordPress
3. **Customer redirected to UPAY** for payment
4. **Customer completes payment** using GCash, credit card, etc.
5. **UPAY sends webhook** to WordPress with payment status
6. **Plugin updates booking** status automatically
7. **Customer redirected back** to confirmation page
8. **Confirmation email sent** automatically

## Payment Flow

```
Customer → Checkout → UPAY Payment Page → Payment Success
                ↓                              ↓
         WP Travel Engine ← Webhook ← UPAY System
                ↓
         Booking Status: "Booked"
         Payment Status: "Paid"
                ↓
         Confirmation Email Sent
```

## Testing

### Test Mode Setup

1. Enable **Test Mode** in UPAY settings
2. Use UPAY Sandbox credentials
3. Configure webhook URL in UPAY Sandbox dashboard
4. Test payments using UPAY test accounts

### Test Webhook

You can test the webhook endpoint using curl:

```bash
curl -X POST https://diwatravel.com.ph/wp-json/wte-upay/v1/webhook \
  -H "Content-Type: application/json" \
  -d '{
    "amount": "1000.00",
    "email": "test@example.com",
    "mobileNumber": "09171234567",
    "paymentMethod": "Gcash",
    "status": "S",
    "transactionNumber": "TEST123456789",
    "referenceNumber": "test-reference-123"
  }'
```

## Troubleshooting

### Booking Status Not Updating

**Problem:** Payment successful but booking status remains "Pending"

**Solutions:**
1. Check webhook URL is configured correctly in UPAY dashboard
2. Verify webhook endpoint is accessible: `https://diwatravel.com.ph/wp-json/wte-upay/v1/webhook`
3. Check WordPress error logs for webhook errors
4. Verify UPAY is sending the correct `referenceNumber` format

### Webhook Errors

**Problem:** UPAY reports webhook errors (500, 400, etc.)

**Solutions:**
1. Enable WordPress debug logging
2. Check `/wp-content/debug.log` for error messages
3. Verify all required fields are present in webhook payload
4. Test webhook endpoint manually using curl
5. Contact support with error logs

### Payment Redirects

**Problem:** Customer not redirected after payment

**Solutions:**
1. Check "Thank You Page" is configured in WP Travel Engine settings
2. Verify success URL in UPAY configuration
3. Check for JavaScript errors in browser console

## Logging

The plugin logs important events for debugging:

- Webhook received
- Payment status updated
- Booking status changed
- Errors and validation failures

**Enable logging:**

```php
// In wp-config.php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', false);
```

**View logs:**
```
/wp-content/debug.log
```

**Search logs for UPAY events:**
```bash
grep "UPAY" /wp-content/debug.log
```

## Security

- All API keys are stored securely in WordPress database
- Webhook validates all incoming data
- Reference numbers are matched to prevent fraud
- Payment amounts are verified against booking totals
- All transactions are logged for audit trail

## Support

**Website:** diwatravel.com.ph  
**Email:** rv8820@gmail.com  
**Plugin Version:** 1.0.0  
**Documentation:** [UPAY_WEBHOOK_INTEGRATION.md](UPAY_WEBHOOK_INTEGRATION.md)

## Changelog

### Version 1.0.0 (2026-05-21)
- Initial release
- UPAY payment gateway integration
- Webhook support for real-time status updates
- Test mode support
- Multiple payment methods (GCash, UB Online, PayGate)

## License

GPL-2.0+

## Credits

Developed for DiwaTravel.com.ph  
Based on WP Travel Engine Payment Gateway framework
