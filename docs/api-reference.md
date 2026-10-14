# VerifyOwners LLC API Reference v1

**Base URL:** `https://verifyowners.com/api/v1`  
**Content-Type:** `application/json`  
**Authentication:** Bearer Token (JWT - tymon/jwt-auth)

---

## Table of Contents
1. [Authentication](#1-authentication)
2. [Certificate & Asset Verification](#2-certificate--asset-verification)
3. [Assets](#3-assets)
4. [Wallet](#4-wallet)
5. [Payments](#5-payments)
6. [KYC](#6-kyc)
7. [Subscriptions](#7-subscriptions)
8. [Rate Limiting](#8-rate-limiting)
9. [Error Handling](#9-error-handling)
10. [Webhooks](#10-webhooks)

---

## 1. Authentication

### POST /auth/login
Authenticate a user and receive a JWT Bearer token.

**Rate Limit:** 10 requests/minute  
**Auth:** None

**Request Body:**
```json
{
    "email": "user@verifyowners.com",
    "password": "secure_password",
    "totp_code": "123456"
}
```

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `email` | string | Yes | User's email address |
| `password` | string | Yes | User's password |
| `totp_code` | string | No | 6-digit TOTP code (required if 2FA enabled) |

**Success Response (200):**
```json
{
    "token": "1|abc123def456...",
    "token_type": "Bearer",
    "user": {
        "id": 1,
        "name": "John Doe",
        "email": "user@verifyowners.com",
        "role": "user",
        "kyc_status": "verified",
        "avatar_url": "https://ui-avatars.com/api/?name=John+Doe&..."
    }
}
```

**2FA Required Response (401):**
```json
{
    "two_factor_required": true,
    "message": "This account requires a two-factor authentication code."
}
```

**Error Response (422):**
```json
{
    "message": "The provided credentials are incorrect.",
    "errors": {
        "email": ["The provided credentials are incorrect."]
    }
}
```

---

### POST /auth/register
Create a new account and receive a JWT Bearer token. Mirrors the web
registration flow: referral handling, welcome + verification emails, audit
logging and automatic assignment of the free plan.

**Rate Limit:** 5 requests/minute  
**Auth:** None

**Request Body:**
```json
{
    "name": "John Doe",
    "username": "johndoe",
    "email": "user@verifyowners.com",
    "phone": "08012345678",
    "password": "secure_password",
    "password_confirmation": "secure_password",
    "terms": "1",
    "referral_code": "VOABC123DEF456"
}
```

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `name` | string | Yes | Full name (max 255) |
| `username` | string | Yes | Unique, 3-30 chars, lowercase letters/digits/underscores |
| `email` | string | Yes | Unique email address |
| `phone` | string | Yes | Phone number (7-20 digits, may start with +) |
| `password` | string | Yes | Minimum 8 characters |
| `password_confirmation` | string | Yes | Must match `password` |
| `terms` | any | Yes | Must be truthy (terms acceptance) |
| `referral_code` | string | No | Referral code of the referring user |

**Success Response (201):**
```json
{
    "message": "Registration successful. A verification link has been sent to your email address.",
    "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
    "token_type": "Bearer",
    "email_verification_required": true,
    "user": {
        "id": 12,
        "name": "John Doe",
        "email": "user@verifyowners.com",
        "role": "user",
        "kyc_status": null,
        "avatar_url": "https://ui-avatars.com/api/?name=John+Doe&...",
        "email_verified": false,
        "two_factor_enabled": false
    }
}
```

**Notes:**
- The token is immediately usable, but assets and gated endpoints require a
  verified email (and an active subscription).
- The free plan is assigned automatically on registration.
- See [Appendix: Token Lifetime](#appendix-authentication-flow) for token expiry.

---

### POST /auth/forgot-password
Request a password-reset email. The response is identical whether or not the
email is registered (prevents account enumeration).

**Rate Limit:** 5 requests/minute
**Auth:** None

**Request Body:**
```json
{
    "email": "user@example.com"
}
```

**Success Response (200):**
```json
{
    "message": "If that email is registered, a reset link has been sent."
}
```

**Notes:**
- The same generic 200 response is returned whether or not the email exists —
  the endpoint cannot be used to enumerate registered accounts.
- The emailed link expires after 15 minutes (see `config/auth.php`).
- The password broker additionally throttles repeat requests for the same
  email to one per 300 seconds.
- The email links to the web app (`/reset-password/{token}`); API clients may
  extract the `token` from the link and call `POST /auth/reset-password`
  directly.

---

### POST /auth/reset-password
Complete a password reset using the token from the reset email.

**Rate Limit:** 5 requests/minute
**Auth:** None

**Request Body:**
```json
{
    "token": "1a2b3c4d5e...",
    "email": "user@example.com",
    "password": "NewSecurePass123",
    "password_confirmation": "NewSecurePass123"
}
```

**Success Response (200):**
```json
{
    "message": "Password has been reset successfully. You can now sign in."
}
```

**Error Response (422) — invalid/expired token, unknown email, or throttled:**
```json
{
    "message": "Unable to reset the password. The reset link is invalid or has expired."
}
```

**Notes:**
- `password` must be at least 8 characters and match `password_confirmation`.
- Every failure reason (unknown email, invalid/expired token, throttled)
  returns the same generic 422 message — the endpoint cannot be used to
  enumerate registered accounts.
- Tokens already issued for the account remain valid until they expire;
  clients should sign in again with the new password.
- Both successful and failed attempts are recorded in the audit log
  (`password_reset_api`, `password_reset_failed_api`).

---

### POST /auth/logout
Revoke the current API token.

**Rate Limit:** 60 requests/minute  
**Auth:** Bearer Token

**Headers:**
```
Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...
```

**Success Response (200):**
```json
{
    "message": "Logged out successfully."
}
```

---

### GET /auth/me
Get the authenticated user's profile.

**Rate Limit:** 60 requests/minute  
**Auth:** Bearer Token

**Success Response (200):**
```json
{
    "id": 1,
    "name": "John Doe",
    "email": "user@verifyowners.com",
    "phone": "+2348012345678",
    "role": "user",
    "kyc_status": "verified",
    "wallet_balance": 50000.00,
    "avatar_url": "https://ui-avatars.com/api/?name=John+Doe&...",
    "referral_code": "VOABC123DEF456",
    "email_verified": true,
    "two_factor_enabled": true,
    "created_at": "2026-01-15T10:30:00.000000Z"
}
```

---

### DELETE /account
Delete the authenticated account. Destructive — the current password must be
supplied. Admin accounts cannot be deleted via the API.

**Rate Limit:** 3 requests/minute  
**Auth:** Bearer Token

**Request Body:**
```json
{
    "password": "secure_password"
}
```

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `password` | string | Yes | Current account password |

**Success Response (200):**
```json
{
    "message": "Your account has been deleted. You will no longer be able to sign in."
}
```

**Error Responses:**

| Status | Condition |
|--------|-----------|
| 403 | Admin accounts cannot be deleted from the API |
| 409 | An ownership transfer or escrow payment is still open — cancel or resolve it first |
| 422 | Password missing or incorrect |

**Notes:**
- Deletion is a soft delete — admins can restore the account from the admin panel.
- The token used for the deletion is blacklisted immediately, and the deleted
  account can no longer authenticate with any token.

---

## 2. Certificate & Asset Verification

### GET /verify/{number}
Verify a certificate by its certificate number. Public endpoint.

**Rate Limit:** 30 requests/minute  
**Auth:** None

**Path Parameters:**
| Parameter | Type | Description |
|-----------|------|-------------|
| `number` | string | Certificate number to verify |

**Success Response (200):**
```json
{
    "valid": true,
    "certificate_number": "CERT-ABC12345",
    "asset": {
        "title": "Toyota Camry 2020",
        "type": "Vehicle",
        "number": "VEH-A1B2C3D4"
    },
    "owner_name": "John Doe",
    "issued_at": "2026-03-01T00:00:00.000000Z",
    "expires_at": "2027-03-01T00:00:00.000000Z",
    "is_revoked": false
}
```

**Not Found Response (404):**
```json
{
    "valid": false,
    "message": "Certificate not found"
}
```

---

### GET /assets/verify/{number}
Verify an asset by its asset number. Public endpoint.

**Rate Limit:** 30 requests/minute  
**Auth:** None

**Path Parameters:**
| Parameter | Type | Description |
|-----------|------|-------------|
| `number` | string | Asset number (e.g. VEH-A1B2C3D4) |

**Success Response (200):**
```json
{
    "valid": true,
    "asset_number": "VEH-A1B2C3D4",
    "title": "Toyota Camry 2020",
    "type": "Vehicle",
    "status": "approved",
    "owner_name": "John Doe",
    "certificate": {
        "certificate_number": "CERT-ABC12345",
        "issued_at": "2026-03-01T00:00:00.000000Z",
        "expires_at": "2027-03-01T00:00:00.000000Z",
        "is_valid": true,
        "is_revoked": false
    }
}
```

---

## 3. Assets

### GET /assets
Get paginated list of the authenticated user's assets.

**Rate Limit:** 60 requests/minute  
**Auth:** Bearer Token

**Query Parameters:**
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `status` | string | No | Filter by status (draft, pending, in_review, approved, rejected) |
| `type` | string | No | Filter by type (land, building, vehicle, electronics) |
| `per_page` | integer | No | Items per page (1-100, default 15) |

**Success Response (200):**
```json
{
    "data": [
        {
            "id": 1,
            "asset_number": "VEH-A1B2C3D4",
            "asset_type": "vehicle",
            "type_label": "Vehicle",
            "title": "Toyota Camry 2020",
            "status": "approved",
            "status_color": "green",
            "created_at": "2026-03-01T10:00:00.000000Z",
            "approved_at": "2026-03-05T14:30:00.000000Z"
        }
    ],
    "pagination": {
        "current_page": 1,
        "last_page": 5,
        "per_page": 15,
        "total": 72
    }
}
```

---

### GET /assets/{asset}
Get detailed information about a specific asset.

**Rate Limit:** 60 requests/minute  
**Auth:** Bearer Token

**Path Parameters:**
| Parameter | Type | Description |
|-----------|------|-------------|
| `asset` | string | Asset number (route key) |

**Success Response (200):**
```json
{
    "id": 1,
    "asset_number": "VEH-A1B2C3D4",
    "asset_type": "vehicle",
    "type_label": "Vehicle",
    "title": "Toyota Camry 2020",
    "status": "approved",
    "status_color": "green",
    "created_at": "2026-03-01T10:00:00.000000Z",
    "approved_at": "2026-03-05T14:30:00.000000Z",
    "description": "Brand new Toyota Camry 2020 model",
    "estimated_value": 2500000.00,
    "currency": "NGN",
    "location_address": "123 Main St, Lagos",
    "state": "Lagos",
    "country": "Nigeria",
    "tags": ["sedan", "toyota"],
    "vehicle": {
        "make": "Toyota",
        "model": "Camry",
        "year": 2020,
        "color": "Black",
        "plate_number": "LND-123-AB",
        "vin": "1HGBH41JXMN109186"
    },
    "certificate": {
        "certificate_number": "CERT-ABC12345",
        "issued_at": "2026-03-01T00:00:00.000000Z",
        "expires_at": "2027-03-01T00:00:00.000000Z",
        "is_valid": true
    }
}
```

Type-specific details are included only for the matching asset type (vehicle, electronics, land, or building).

---

## 4. Wallet

### GET /wallet
Get wallet balance and paginated transaction history.

**Rate Limit:** 60 requests/minute  
**Auth:** Bearer Token

**Query Parameters:**
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `per_page` | integer | No | Items per page (1-100, default 20) |

**Success Response (200):**
```json
{
    "balance": 50000.00,
    "currency": "NGN",
    "transactions": {
        "data": [
            {
                "id": 1,
                "type": "credit",
                "amount": 10000.00,
                "balance_after": 50000.00,
                "description": "Wallet top-up via Paystack",
                "reference": "VO-WT-ABC123DEF4",
                "created_at": "2026-07-01T10:00:00.000000Z"
            }
        ],
        "pagination": {
            "current_page": 1,
            "last_page": 3,
            "per_page": 20,
            "total": 45
        }
    }
}
```

---

### POST /wallet/topup
Initialize a wallet top-up via Paystack.

**Rate Limit:** 60 requests/minute  
**Auth:** Bearer Token

**Request Body:**
```json
{
    "amount": 10000
}
```

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `amount` | number | Yes | Amount in NGN (min: 100, max: 10,000,000) |

**Success Response (200):**
```json
{
    "reference": "VO-WT-ABC123DEF4",
    "authorization_url": "https://checkout.paystack.com/abc123def456",
    "access_code": "abc123def456",
    "amount": 10000
}
```

Redirect the user to `authorization_url` to complete payment. After payment, verify with `GET /payments/verify/{reference}`.

---

### GET /wallet/bank-transfer
Get bank transfer details for manual wallet top-up.

**Rate Limit:** 60 requests/minute  
**Auth:** Bearer Token

**Success Response (200):**
```json
{
    "bank_name": "Guaranty Trust Bank",
    "account_name": "VerifyOwners LLC",
    "account_number": "0123456789",
    "instructions": "Transfer the exact amount and include your reference in the narration."
}
```

---

## 5. Payments

### GET /payments
Get paginated list of the authenticated user's payments.

**Rate Limit:** 60 requests/minute  
**Auth:** Bearer Token

**Query Parameters:**
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `status` | string | No | Filter: pending, success, failed, refunded |
| `gateway` | string | No | Filter: paystack, flutterwave, stripe, wallet, bank_transfer |
| `per_page` | integer | No | Items per page (1-100, default 15) |

**Success Response (200):**
```json
{
    "data": [
        {
            "id": 1,
            "reference": "VO-WT-ABC123DEF4",
            "amount": 10000.00,
            "currency": "NGN",
            "status": "success",
            "gateway": "paystack",
            "description": "Wallet top-up via Paystack",
            "created_at": "2026-07-01T10:00:00.000000Z"
        }
    ],
    "pagination": {
        "current_page": 1,
        "last_page": 2,
        "per_page": 15,
        "total": 18
    }
}
```

---

### GET /payments/{payment}
Get detailed information about a specific payment.

**Rate Limit:** 60 requests/minute  
**Auth:** Bearer Token

**Success Response (200):**
```json
{
    "id": 1,
    "reference": "VO-WT-ABC123DEF4",
    "amount": 10000.00,
    "currency": "NGN",
    "status": "success",
    "gateway": "paystack",
    "description": "Wallet top-up via Paystack",
    "gateway_reference": "1234567890",
    "created_at": "2026-07-01T10:00:00.000000Z",
    "updated_at": "2026-07-01T10:02:00.000000Z"
}
```

---

### GET /payments/verify/{reference}
Verify a payment against the payment gateway.

**Rate Limit:** 60 requests/minute  
**Auth:** Bearer Token

**Path Parameters:**
| Parameter | Type | Description |
|-----------|------|-------------|
| `reference` | string | Payment reference (e.g. VO-WT-ABC123DEF4) |

**Success Response (200):**
```json
{
    "verified": true,
    "reference": "VO-WT-ABC123DEF4",
    "amount": 10000.00,
    "status": "success"
}
```

**Not Found Response (404):**
```json
{
    "message": "Payment not found."
}
```

---

## 6. KYC

### GET /kyc
Get the authenticated user's KYC status and uploaded documents.

**Rate Limit:** 60 requests/minute  
**Auth:** Bearer Token

**Success Response (200):**
```json
{
    "kyc_status": "verified",
    "kyc_verified_at": "2026-06-15T10:00:00.000000Z",
    "documents": [
        {
            "id": 1,
            "document_type": "nin",
            "status": "approved",
            "original_name": "nin_slip.pdf",
            "file_size": 245760,
            "rejection_reason": null,
            "created_at": "2026-06-10T08:30:00.000000Z"
        }
    ]
}
```

Document types: `nin`, `bvn`, `passport`, `drivers_license`, `voters_card`, `utility_bill`

---

### POST /kyc/upload
Upload a KYC document.

**Rate Limit:** 60 requests/minute  
**Auth:** Bearer Token

**Request:** `multipart/form-data`

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `document_type` | string | Yes | nin, bvn, passport, drivers_license, voters_card, utility_bill |
| `file` | file | Yes | PDF, JPG, or PNG (max 5MB) |

**Success Response (201):**
```json
{
    "message": "Document uploaded successfully. Our team will review it within 1–3 business days."
}
```

**Validation Error (422):**
```json
{
    "message": "File content does not match an allowed type.",
    "errors": {
        "file": ["File content does not match an allowed type."]
    }
}
```

---

## 7. Subscriptions

### GET /plans
List available subscription plans. Public endpoint.

**Rate Limit:** 60 requests/minute  
**Auth:** None

**Success Response (200):**
```json
{
    "data": [
        {
            "id": 1,
            "name": "Basic Plan",
            "slug": "basic",
            "description": "For individual property owners",
            "price": 5000.00,
            "currency": "NGN",
            "duration_days": 30,
            "features": ["5 Assets", "2 Transfers/month", "Basic Support"],
            "asset_limit": 5,
            "transfer_limit": 2,
            "priority_verification": false
        },
        {
            "id": 2,
            "name": "Premium Plan",
            "slug": "premium",
            "description": "For real estate agents and businesses",
            "price": 15000.00,
            "currency": "NGN",
            "duration_days": 30,
            "features": ["50 Assets", "Unlimited Transfers", "Priority Support"],
            "asset_limit": 50,
            "transfer_limit": 0,
            "priority_verification": true
        }
    ]
}
```

---

### GET /subscription
Get the authenticated user's current subscription.

**Rate Limit:** 60 requests/minute  
**Auth:** Bearer Token

**Success Response (200) [Active]:**
```json
{
    "subscribed": true,
    "data": {
        "id": 1,
        "plan": "Premium Plan",
        "status": "active",
        "starts_at": "2026-07-01T00:00:00.000000Z",
        "ends_at": "2026-07-31T00:00:00.000000Z",
        "created_at": "2026-07-01T10:00:00.000000Z"
    }
}
```

**Success Response (200) [No Subscription]:**
```json
{
    "subscribed": false,
    "data": null
}
```

---

### POST /subscription
Initialize a subscription purchase.

**Rate Limit:** 60 requests/minute  
**Auth:** Bearer Token

**Request Body:**
```json
{
    "plan_id": 2
}
```

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `plan_id` | integer | Yes | ID of the subscription plan |

**Success Response (200):**
```json
{
    "reference": "VO-SUB-ABC123DEF4",
    "authorization_url": "https://checkout.paystack.com/abc123def456",
    "access_code": "abc123def456",
    "plan": "Premium Plan",
    "amount": 15000.00
}
```

**Conflict Response (409):**
```json
{
    "message": "You already have an active subscription.",
    "subscription": {
        "plan": "Premium Plan",
        "ends_at": "2026-07-31T00:00:00.000000Z"
    }
}
```

---

## 8. Rate Limiting

| Route Group | Limit | Window |
|------------|-------|--------|
| Public endpoints | 30 requests | 1 minute |
| Authentication (login, refresh) | 10 requests | 1 minute |
| Registration & password reset | 5 requests | 1 minute |
| Account deletion | 3 requests | 1 minute |
| Authenticated (all others) | 60 requests | 1 minute |

Rate limit headers are included in all responses:
```
X-RateLimit-Limit: 60
X-RateLimit-Remaining: 45
X-RateLimit-Reset: 1623456789
```

When exceeded:
```json
{
    "message": "Too Many Attempts.",
    "retry_after": 45
}
```
**HTTP Status:** 429 Too Many Requests

---

## 9. Error Handling

Standard error response format:

```json
{
    "message": "Error description here",
    "errors": {
        "field_name": ["Validation error message"]
    }
}
```

### HTTP Status Codes

| Code | Description |
|------|-------------|
| 200 | Success |
| 201 | Resource created |
| 400 | Bad request / validation error |
| 401 | Unauthenticated (missing/invalid token) |
| 403 | Forbidden (insufficient permissions) |
| 404 | Resource not found |
| 409 | Conflict (e.g. duplicate subscription) |
| 422 | Validation error |
| 429 | Too many requests (rate limit) |
| 502 | Upstream gateway error (e.g. Paystack failure) |
| 503 | Service temporarily unavailable |

---

## 10. Webhooks

VerifyOwners receives Paystack webhooks at:

```
POST /paystack/webhook
```

This endpoint is public (no CSRF token required). Paystack events handled:

| Event | Action |
|-------|--------|
| `charge.success` | Mark payment as success, credit wallet or activate subscription |
| `charge.failed` | Mark payment as failed |
| `subscription.create` | Log subscription creation |
| `subscription.disable` | Cancel local subscription |
| `subscription.not_renew` | Mark subscription as expired |
| `transfer.failed` | Log transfer failure |

**Security:** Webhook IPs are validated against Paystack's published whitelist, and signatures are verified using HMAC-SHA512.

---

## Appendix: Authentication Flow

### Token Lifetime

JWT access tokens are valid for **24 hours** (1440 minutes, configured via
`JWT_TTL` in the application's `.env` file; the packaged default is 60
minutes). Expired tokens return `401 Unauthorized` and must be replaced by
calling `POST /auth/refresh` with a still-valid token, or re-authenticating
via `POST /auth/login`.

### Flow Diagram

```
┌─────────┐          ┌──────────────┐          ┌──────────┐
│  Client │          │  API Server  │          │ Paystack │
└────┬────┘          └──────┬───────┘          └────┬─────┘
     │                      │                       │
     │ POST /auth/login     │                       │
     │─────────────────────>│                       │
     │                      │                       │
     │ { token, user }      │                       │
     │<─────────────────────│                       │
     │                      │                       │
     │ POST /wallet/topup   │                       │
     │ Authorization: Bearer│                       │
     │─────────────────────>│                       │
     │                      │ POST /transaction/init│
     │                      │──────────────────────>│
     │                      │                       │
     │ { authorization_url }│                       │
     │<─────────────────────│                       │
     │                      │                       │
     │ Redirect user to     │                       │
     │ Paystack checkout    │                       │
     │─────────────────────────────────────────────>│
     │                      │                       │
     │ (user pays)          │                       │
     │                      │                       │
     │ POST /paystack/webhook (charge.success)      │
     │                      │<──────────────────────│
     │                      │                       │
     │ GET /payments/verify │                       │
     │─────────────────────>│                       │
     │                      │                       │
     │ { verified: true }   │                       │
     │<─────────────────────│                       │
```

---

## Change Log

| Date | Version | Changes |
|------|---------|---------|
| 2026-07-25 | v1.0 | Initial API release |
| 2026-10-12 | v1.1 | Added `POST /auth/register` and `DELETE /account`; JWT token lifetime increased to 24 hours (`JWT_TTL=1440`) |
| 2026-10-14 | v1.2 | Added `POST /auth/forgot-password` and `POST /auth/reset-password`; password-reset audit events (`password_reset_link_requested_api`, `password_reset_api`, `password_reset_failed_api`) |

---

*For support, contact api@verifyowners.com*
