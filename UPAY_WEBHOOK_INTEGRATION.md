# UPAY Payment Gateway - Webhook Integration Documentation
## WP Travel Engine Integration for DiwaTravel.com.ph

---

## Overview

This document describes the webhook endpoint that UPAY should call to notify our system when a payment is completed. This integration allows real-time payment status updates for booking transactions on **diwatravel.com.ph**.

---

## Webhook Endpoint

**URL:** `https://diwatravel.com.ph/wp-json/wte-upay/v1/webhook`

**Method:** `POST`

**Content-Type:** `application/json`

**Authentication:** None required (webhook validates transaction data internally)

---

## Request Format

UPAY should send a POST request to our webhook endpoint with the following JSON payload when a payment transaction is completed (success or failure).

### Request Parameters

| Parameter Name | Mandatory | Type | Description | Sample Value |
|---|---|---|---|---|
| amount | Yes | String | Total amount paid | "10.00" |
| email | Yes | String | Customer email address | "customer@email.com" |
| mobileNumber | Yes | String | Customer mobile number | "09171234567" |
| paymentMethod | Yes | String | Payment method used | "Gcash", "UB Online", "Paygate" |
| status | Yes | String | Transaction status | "S" = Success, "F" = Failed |
| transactionNumber | Yes | String | UPAY-generated transaction ID | "8839712304261113490" |
| referenceNumber | Yes | String | Booking reference number provided by DiwaTravel | "{booking_id}-{payment_id}-{timestamp}" |

### Sample Request

```json
{
  "amount": "12500.00",
  "email": "traveler@example.com",
  "mobileNumber": "09171234567",
  "paymentMethod": "Gcash",
  "status": "S",
  "transactionNumber": "8839712304261113490",
  "referenceNumber": "1234-5678-1732176000"
}
```

### cURL Example

```bash
curl --location 'https://diwatravel.com.ph/wp-json/wte-upay/v1/webhook' \
--header 'Content-Type: application/json' \
--data-raw '{
  "amount": "12500.00",
  "email": "traveler@example.com",
  "mobileNumber": "09171234567",
  "paymentMethod": "Gcash",
  "status": "S",
  "transactionNumber": "8839712304261113490",
  "referenceNumber": "1234-5678-1732176000"
}'
```

---

## Response Format

Our webhook will respond with a JSON object indicating whether the webhook was processed successfully.

### Success Response (HTTP 200)

When the webhook is received and processed successfully:

```json
{
  "success": true,
  "message": "Payment status updated successfully",
  "booking_id": 1234,
  "payment_id": 5678,
  "upay_transaction_id": "8839712304261113490"
}
```

### Test Webhook Response (HTTP 200)

When receiving test webhooks (with non-existent reference numbers):

```json
{
  "success": true,
  "message": "Webhook received but payment not found (likely a test webhook)",
  "transaction_id": "8839712304261113490"
}
```

### Error Response (HTTP 400/500)

When there's an error processing the webhook:

```json
{
  "success": false,
  "message": "Error description here"
}
```

---

## Reference Number Format

The `referenceNumber` parameter is crucial for matching payments to bookings. DiwaTravel generates reference numbers in the following format:

**Format:** `{booking_id}-{payment_id}-{timestamp}`

**Example:** `1234-5678-1732176000`

Where:
- `booking_id` = WordPress booking post ID
- `payment_id` = WordPress payment post ID  
- `timestamp` = Unix timestamp when payment was initiated

**Important:** UPAY must return this exact reference number in the webhook payload so we can match it to the correct booking.

---

## Payment Status Mapping

| UPAY Status Code | Description | Action in WP Travel Engine |
|---|---|---|
| S | Success | Update booking status to "Booked", payment status to "Paid" |
| F | Failed | Log failure, keep booking in "Pending" status |

---

## Webhook Processing Flow

When UPAY sends a webhook notification:

1. **Validate Request Data**
   - Check all required fields are present
   - Validate status is "S" or "F"

2. **Find Payment Record**
   - Parse `referenceNumber` to extract payment_id
   - Look up payment in WordPress database

3. **Verify Transaction**
   - Match payment amount with webhook amount
   - Store UPAY transaction number

4. **Update Booking Status** (if status = "S")
   - Change booking status from "Pending" to "Booked"
   - Update payment status to "Paid"
   - Store payment method and UPAY transaction ID
   - Trigger booking confirmation email

5. **Return Response**
   - Return HTTP 200 with success JSON
   - Log transaction details for auditing

---

## Security & Validation

- All webhook requests are validated for required fields
- Reference numbers must match the expected format
- Payment amounts are verified against booking records
- All webhook activity is logged for security auditing
- Invalid or malformed requests return HTTP 400

---

## Testing

### Test Mode Endpoint

The same endpoint works for both test and production:
- **URL:** `https://diwatravel.com.ph/wp-json/wte-upay/v1/webhook`

### Testing Checklist

- ✅ Send successful payment webhook (status = "S")
- ✅ Send failed payment webhook (status = "F")
- ✅ Verify response is HTTP 200
- ✅ Verify response JSON contains `"success": true`
- ✅ Test with invalid reference number (should return success but log as test)
- ✅ Test with missing required fields (should return HTTP 400)

---

## Technical Notes

### Implementation Details

- **Platform:** WordPress 5.9+
- **Framework:** WP Travel Engine 6.7.0+
- **Webhook Handler:** REST API endpoint (`/wp-json/wte-upay/v1/webhook`)
- **Response Time:** < 2 seconds typical
- **Timeout:** 30 seconds maximum

### Error Handling

- Missing required fields → HTTP 400 Bad Request
- Invalid reference number → HTTP 200 (logged as test webhook)
- Database error → HTTP 500 Internal Server Error
- All errors are logged with transaction details

### Retry Policy

If UPAY doesn't receive HTTP 200 response:
- Recommended: Retry up to 3 times with exponential backoff
- Retry intervals: 1 minute, 5 minutes, 15 minutes

---

## Contact & Support

For technical questions or webhook integration issues:

**Website:** diwatravel.com.ph  
**Technical Contact:** rv8820@gmail.com  
**Plugin:** WP Travel Engine - UPAY Payment Gateway v1.0.0

---

## Revision History

| Version | Date | Changes |
|---|---|---|
| 1.0 | 2026-05-21 | Initial webhook specification |

---

**END OF DOCUMENT**
