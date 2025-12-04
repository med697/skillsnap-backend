# 🧪 COMPLETE PAYMENT SYSTEM TESTING GUIDE

## 📋 Overview

This guide provides step-by-step testing instructions for the complete payment system. **Skip the login steps** and go directly to payment testing. Use this to verify all payment endpoints work correctly.

## 🚀 Quick Start Testing (Skip Login Steps)

### **Prerequisites**
- Laravel server running on `http://127.0.0.1:8000`
- Sample users already created (run `php artisan db:seed --class=SampleUsersSeeder`)
- Postman or similar API testing tool

### **Test Users Available**
- **Worker**: `worker@skillsnap.io` / `password123`
- **Client**: `client@skillsnap.io` / `password123`
- **Admin**: `admin@skillsnap.io` / `password123`

## 🔄 Complete Payment Flow Testing

### **Step 1: Worker Stripe Connect Setup**

#### **1.1 Check Worker Stripe Connect Status**
```http
GET http://127.0.0.1:8000/api/stripe/connect/status
Authorization: Bearer {worker_token}
```

**Expected Response (200)**:
```json
{
    "message": "No Stripe Connect account found",
    "data": {
        "has_account": false,
        "status": "not_connected"
    }
}
```

**Action**: Worker needs to connect with Stripe

---

#### **1.2 Create Stripe Connect Account**
```http
POST http://127.0.0.1:8000/api/stripe/connect
Authorization: Bearer {worker_token}
Content-Type: application/json
```

**Request Body**: None required

**Expected Response (200)**:
```json
{
    "message": "Stripe Connect onboarding initiated",
    "data": {
        "account_id": "acct_mock_123456789",
        "onboarding_url": "http://localhost:8000/stripe/onboarding/complete?account_id=acct_mock_123456789&status=success",
        "requirements": {},
        "note": "Redirect worker to onboarding_url to complete setup"
    }
}
```

**Action**: Store `account_id` and `onboarding_url` for next steps

---

#### **1.3 Verify Stripe Connect Status (Should Now Show Connected)**
```http
GET http://127.0.0.1:8000/api/stripe/connect/status
Authorization: Bearer {worker_token}
```

**Expected Response (200)**:
```json
{
    "message": "Stripe Connect account status retrieved",
    "data": {
        "has_account": true,
        "account_id": "acct_mock_123456789",
        "charges_enabled": true,
        "payouts_enabled": true,
        "requirements": {},
        "status": "connected"
    }
}
```

**Action**: Worker is now connected and can receive payments

---

### **Step 2: Create Work Agreement (Client)**

#### **2.1 Create Work Agreement**
```http
POST http://127.0.0.1:8000/api/work-agreements
Authorization: Bearer {client_token}
Content-Type: application/json
```

**Request Body**:
```json
{
    "job_title": "Website Development Test",
    "job_description": "Create a modern website for payment testing",
    "start_date": "2025-08-15",
    "end_date": "2025-08-30",
    "total_price": 500.00,
    "worker_id": {worker_id_from_step_1}
}
```

**Expected Response (200)**:
```json
{
    "message": "Work agreement created successfully",
    "data": {
        "id": 13,
        "status": "pending_worker_acceptance",
        "total_price": 500.00,
        "worker_id": 37,
        "client_id": 36
    }
}
```

**Action**: Store `agreement_id` for next steps

---

#### **2.2 Worker Accepts Agreement**
```http
POST http://127.0.0.1:8000/api/work-agreements/{agreement_id}/accept
Authorization: Bearer {worker_token}
Content-Type: application/json
```

**Request Body**: `{}`

**Expected Response (200)**:
```json
{
    "message": "Agreement accepted successfully",
    "data": {
        "id": 13,
        "status": "pending_client_action",
        "worker_signed_at": "2025-08-14T00:00:00.000000Z"
    }
    }
}
```

**Action**: Agreement is now ready for client payment

---

### **Step 3: Payment Intent Creation & Funding**

#### **3.1 Create Payment Intent**
```http
POST http://127.0.0.1:8000/api/payments/create-intent
Authorization: Bearer {client_token}
Content-Type: application/json
```

**Request Body**:
```json
{
    "agreement_id": 13
}
```

**Expected Response (200)**:
```json
{
    "message": "Payment intent created successfully",
    "data": {
        "success": true,
        "payment_intent_id": "pi_mock_123456789",
        "client_secret": "pi_mock_123456789_secret_987654321",
        "amount": 525.00,
        "currency": "usd"
    }
}
```

**Important Notes**:
- `amount` includes 5% platform fee (500 + 25 = 525)
- `payment_intent_id` is stored in database
- `client_secret` used for frontend payment completion

**Database Verification**:
Check that these fields were updated in `work_agreements` table:
- `escrow_amount`: 525.00
- `platform_fee_amount`: 25.00
- `worker_payout_amount`: 500.00
- `payment_intent_id`: pi_mock_123456789
- `payment_status`: pending

---

#### **3.2 Check Payment Status**
```http
GET http://127.0.0.1:8000/api/payments/13/status
Authorization: Bearer {client_token}
```

**Expected Response (200)**:
```json
{
    "message": "Payment status retrieved",
    "data": {
        "agreement_id": 13,
        "payment_status": "pending",
        "escrow_amount": 525.00,
        "platform_fee_amount": 25.00,
        "worker_payout_amount": 500.00,
        "payment_made_at": null,
        "agreement_status": "pending_client_action"
    }
}
```

**Action**: Payment intent created but not yet confirmed

---

### **Step 4: Payment Confirmation (Simulate Frontend Payment)**

#### **4.1 Confirm Payment**
```http
POST http://127.0.0.1:8000/api/payments/confirm
Authorization: Bearer {client_token}
Content-Type: application/json
```

**Request Body**:
```json
{
    "agreement_id": 13,
    "payment_intent_id": "pi_mock_123456789"
}
```

**Expected Response (200)**:
```json
{
    "message": "Payment confirmed and escrow funded",
    "data": {
        "id": 13,
        "status": "funded_waiting_completion",
        "payment_status": "completed",
        "escrow_amount": 525.00,
        "platform_fee_amount": 25.00,
        "worker_payout_amount": 500.00,
        "payment_made_at": "2025-08-14T00:00:00.000000Z"
    }
}
```

**Database Verification**:
Check that these fields were updated:
- `payment_status`: completed
- `status`: funded_waiting_completion
- `payment_made_at`: timestamp

---

#### **4.2 Verify Final Payment Status**
```http
GET http://127.0.0.1:8000/api/payments/13/status
Authorization: Bearer {client_token}
```

**Expected Response (200)**:
```json
{
    "message": "Payment status retrieved",
    "data": {
        "agreement_id": 13,
        "payment_status": "completed",
        "escrow_amount": 525.00,
        "platform_fee_amount": 25.00,
        "worker_payout_amount": 500.00,
        "payment_made_at": "2025-08-14T00:00:00.000000Z",
        "agreement_status": "funded_waiting_completion"
    }
}
```

**Action**: Escrow is now funded and worker can start work

---

### **Step 5: Payment Release (After Work Completion)**

#### **5.1 Release Payment to Worker**
```http
POST http://127.0.0.1:8000/api/payments/release
Authorization: Bearer {client_token}
Content-Type: application/json
```

**Request Body**:
```json
{
    "agreement_id": 13
}
```

**Expected Response (200)**:
```json
{
    "message": "Payment released to worker successfully",
    "data": {
        "id": 13,
        "status": "completed_paid",
        "worker_payout_amount": 500.00,
        "work_completed_at": "2025-08-14T00:00:00.000000Z"
    }
}
```

**Database Verification**:
Check that these fields were updated:
- `status`: completed_paid
- `work_completed_at`: timestamp

---

## 🔍 Testing Error Scenarios

### **Error 1: Worker Not Connected to Stripe**
```http
POST http://127.0.0.1:8000/api/payments/create-intent
Authorization: Bearer {client_token}
Content-Type: application/json

{
    "agreement_id": 13
}
```

**Expected Response (400)**:
```json
{
    "message": "Worker must set up Stripe Connect account before payment can be processed"
}
```

**Fix**: Complete Step 1 (Worker Stripe Connect Setup)

---

### **Error 2: Wrong User Role**
```http
POST http://127.0.0.1:8000/api/stripe/connect
Authorization: Bearer {client_token}
Content-Type: application/json
```

**Expected Response (403)**:
```json
{
    "message": "Only workers can connect with Stripe",
    "debug": {
        "user_id": 36,
        "user_role": "CLIENT"
    }
}
```

**Fix**: Use worker token instead of client token

---

### **Error 3: Invalid Agreement Status**
```http
POST http://127.0.0.1:8000/api/payments/create-intent
Authorization: Bearer {client_token}
Content-Type: application/json

{
    "agreement_id": 13
}
```

**Expected Response (400)**:
```json
{
    "message": "Agreement is not pending client action"
}
```

**Fix**: Ensure agreement status is `pending_client_action`

---

### **Error 4: Unauthorized Client**
```http
POST http://127.0.0.1:8000/api/payments/create-intent
Authorization: Bearer {different_client_token}
Content-Type: application/json

{
    "agreement_id": 13
}
```

**Expected Response (403)**:
```json
{
    "message": "Only the client can create payment intent",
    "debug": {
        "user_id": 38,
        "agreement_client_id": "36",
        "agreement_id": 13
    }
}
```

**Fix**: Use the correct client token that created the agreement

---

## 📊 Database Verification Checklist

### **After Payment Intent Creation**
- [ ] `escrow_amount` = total_price + (total_price × 0.05)
- [ ] `platform_fee_amount` = total_price × 0.05
- [ ] `worker_payout_amount` = total_price
- [ ] `payment_intent_id` = generated ID
- [ ] `payment_status` = "pending"

### **After Payment Confirmation**
- [ ] `payment_status` = "completed"
- [ ] `status` = "funded_waiting_completion"
- [ ] `payment_made_at` = timestamp

### **After Payment Release**
- [ ] `status` = "completed_paid"
- [ ] `work_completed_at` = timestamp

## 🎯 Testing Success Criteria

### **✅ Complete Flow Success**
1. **Worker connects to Stripe** → Account created, status shows "connected"
2. **Agreement created and accepted** → Status progresses correctly
3. **Payment intent created** → All amounts calculated correctly, database updated
4. **Payment confirmed** → Escrow funded, status updated
5. **Payment released** → Worker receives funds, agreement completed

### **✅ Error Handling Success**
1. **Clear error messages** for all failure scenarios
2. **Proper HTTP status codes** (400, 403, 500)
3. **Debug information** included in error responses
4. **Validation working** for all input parameters

### **✅ Database Integrity**
1. **All payment fields updated** when payment intent created
2. **Status progression** follows correct workflow
3. **Timestamps recorded** for all major events
4. **Amount calculations** accurate (including platform fees)

## 🚨 Troubleshooting Common Issues

### **Issue: Payment Intent Not Updating Database**
**Cause**: Missing database update in PaymentController
**Solution**: Ensure `payment_intent_id` and `payment_status` are updated

### **Issue: Worker Cannot Connect to Stripe**
**Cause**: Using MockStripeService in development
**Solution**: This is expected in dev mode - mock accounts work fine

### **Issue: Platform Fees Not Calculated**
**Cause**: Calculation logic in PaymentController
**Solution**: Verify 5% calculation: `total_price * 0.05`

### **Issue: Authorization Errors**
**Cause**: Token mismatch or role validation
**Solution**: Check user role and agreement ownership

## 🎉 Testing Complete!

When all tests pass:
- ✅ **Payment system is fully functional**
- ✅ **All endpoints working correctly**
- ✅ **Database updates working**
- ✅ **Error handling comprehensive**
- ✅ **Ready for frontend integration**

**Next Step**: Frontend team can now integrate with confidence using the detailed API documentation in README3.md
