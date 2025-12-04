# 🔍 STRIPE PAYMENT SYSTEM DEBUG & TESTING GUIDE

## 📋 Overview

This guide explains how the Stripe payment system works, how to debug payment issues, and how to verify that funds are properly transferred to worker accounts.

## 🔄 How the Payment System Works

### **Payment Flow Architecture**

1. **Client creates payment intent** → Money goes to YOUR platform account (not worker)
2. **Payment confirmed** → Funds held in escrow in YOUR account
3. **Work completed** → Client releases payment via `transferEscrowToWorker()`
4. **Transfer created** → Money moves from YOUR account to worker's connected account

### **Key Points**

- **NO immediate transfer** when payment intent is created
- **Escrow held in platform account** until work completion
- **Manual transfer** happens when client releases payment
- **Worker must have Stripe Connect account** before any payments

## 🚨 Common Issues & Solutions

### **Issue 1: Money Not Appearing in Worker Account**

**Problem**: Client pays successfully, but worker doesn't see money in their Stripe account.

**Root Cause**: Using `transfer_data[destination]` in PaymentIntent (immediate transfer) instead of holding funds in escrow.

**Solution**: 
- Remove `transfer_data` from PaymentIntent creation
- Use `transferEscrowToWorker()` method after work completion
- Funds stay in platform account until manually transferred

### **Issue 2: Application Fee Errors**

**Problem**: "Can only apply application_fee_amount when using transfer_data or OAuth key"

**Root Cause**: `application_fee_amount` requires either:
- `transfer_data[destination]` (immediate transfer), OR
- OAuth key for connected account

**Solution**: 
- For escrow: Remove `application_fee_amount` from PaymentIntent
- Calculate platform fee manually and track in database
- Apply fee when transferring to worker

### **Issue 3: Worker Cannot Receive Payments**

**Problem**: "Worker must set up Stripe Connect account"

**Root Cause**: Worker hasn't completed Stripe Connect onboarding.

**Solution**:
- Worker must call `/api/stripe/connect`
- Complete Stripe onboarding (bank details, identity)
- Verify account status with `/api/stripe/connect/status`

## 🧪 Testing the Payment System

### **Step 1: Verify Worker Stripe Connect Setup**

```bash
# Check if worker has Stripe account
GET /api/stripe/connect/status
Authorization: Bearer {worker_token}

# Expected: Worker not connected
{
    "has_account": false,
    "status": "not_connected"
}
```

```bash
# Create Stripe Connect account
POST /api/stripe/connect
Authorization: Bearer {worker_token}

# Expected: Account created with onboarding URL
{
    "account_id": "acct_mock_123456789",
    "onboarding_url": "http://localhost:8000/stripe/onboarding/complete?..."
}
```

```bash
# Verify connection status
GET /api/stripe/connect/status
Authorization: Bearer {worker_token}

# Expected: Worker now connected
{
    "has_account": true,
    "status": "connected"
}
```

### **Step 2: Create and Fund Agreement**

```bash
# Create work agreement
POST /api/work-agreements
Authorization: Bearer {client_token}
{
    "job_title": "Test Payment",
    "total_price": 100.00,
    "worker_id": {worker_id}
}

# Worker accepts agreement
POST /api/work-agreements/{id}/accept
Authorization: Bearer {worker_token}

# Create payment intent
POST /api/payments/create-intent
Authorization: Bearer {client_token}
{
    "agreement_id": {id}
}
```

### **Step 3: Verify Payment Intent Creation**

**Check Database**:
```sql
SELECT 
    id,
    escrow_amount,
    platform_fee_amount,
    worker_payout_amount,
    payment_intent_id,
    payment_status
FROM work_agreements 
WHERE id = {agreement_id};
```

**Expected Results**:
- `escrow_amount`: 105.00 (100 + 5% fee)
- `platform_fee_amount`: 5.00 (5% of 100)
- `worker_payout_amount`: 100.00
- `payment_intent_id`: pi_mock_...
- `payment_status`: pending

### **Step 4: Confirm Payment and Release Funds**

```bash
# Confirm payment (simulate frontend payment)
POST /api/payments/confirm
Authorization: Bearer {client_token}
{
    "agreement_id": {id},
    "payment_intent_id": "{payment_intent_id}"
}

# Release payment to worker
POST /api/payments/release
Authorization: Bearer {client_token}
{
    "agreement_id": {id}
}
```

## 🔍 Debugging Payment Issues

### **Check Laravel Logs**

```bash
# View payment-related logs
tail -f storage/logs/laravel.log | grep -i "payment\|stripe\|transfer"
```

**Look for these log entries**:
1. `Creating payment intent for agreement`
2. `Payment intent created successfully`
3. `Stripe transfer created successfully`

### **Verify Stripe Dashboard**

**In YOUR Stripe Dashboard**:
1. Go to **Payments** → Find the payment intent
2. Check **Amount** and **Status**
3. Verify **Application Fee** is correct
4. **NO destination** should be shown (for escrow)

**In Worker's Connected Account**:
1. Go to **Connected Accounts** → Find worker's account
2. Click **View Dashboard**
3. Check **Balance** tab for incoming transfers
4. Check **Transfers** tab for transfer history

### **Test Mode vs Live Mode**

**Test Mode**:
- Use `sk_test_...` keys
- Money appears in test dashboard only
- No real bank transfers
- Perfect for development

**Live Mode**:
- Use `sk_live_...` keys
- Real money movements
- Real bank transfers
- Production use only

## 🛠️ Code Debugging

### **Payment Intent Creation**

```php
// Check what's being sent to Stripe
Log::info('Creating payment intent for agreement', [
    'agreement_id' => $agreement->id,
    'escrow_amount' => $escrowAmount,
    'platform_fee' => $platformFee,
    'worker_stripe_account' => $agreement->worker->stripe_account_id,
]);

// Verify Stripe response
Log::info('Payment intent created successfully', [
    'payment_intent_id' => $result['payment_intent_id'],
    'stripe_response' => $result
]);
```

### **Transfer to Worker**

```php
// Check transfer parameters
Log::info('Transferring escrow to worker', [
    'amount' => $agreement->worker_payout_amount,
    'worker_account' => $agreement->worker->stripe_account_id,
    'agreement_id' => $agreement->id,
]);

// Verify transfer result
Log::info('Transfer completed', [
    'transfer_id' => $result['transfer_id'],
    'status' => $result['status'],
]);
```

## 📊 Database Verification

### **Check Payment Fields**

```sql
-- Verify all payment fields are populated
SELECT 
    id,
    total_price,
    escrow_amount,
    platform_fee_amount,
    worker_payout_amount,
    payment_intent_id,
    payment_status,
    status
FROM work_agreements 
WHERE payment_intent_id IS NOT NULL;
```

### **Check User Stripe Accounts**

```sql
-- Verify workers have Stripe accounts
SELECT 
    u.id,
    u.name,
    u.email,
    u.stripe_account_id,
    u.role
FROM users u 
WHERE u.role = 'TRAVAILLEUR';
```

## 🚀 Production Checklist

### **Before Going Live**

1. **Switch from MockStripeService to StripeService**
   ```php
   // In AppServiceProvider.php
   $this->app->bind(StripeServiceInterface::class, StripeService::class);
   ```

2. **Update Environment Variables**
   ```env
   STRIPE_SECRET=sk_live_...
   STRIPE_PUBLIC=pk_live_...
   STRIPE_WEBHOOK_SECRET=whsec_...
   ```

3. **Verify Webhook Endpoint**
   - Set up webhook in Stripe dashboard
   - Point to `/api/stripe/webhook`
   - Test webhook delivery

4. **Test Complete Flow**
   - Create real Stripe Connect account
   - Process test payment
   - Verify transfer to connected account

### **Monitoring Production**

1. **Set up Stripe Dashboard Alerts**
   - Failed payments
   - Failed transfers
   - High dispute rates

2. **Monitor Laravel Logs**
   - Payment failures
   - Transfer errors
   - Webhook issues

3. **Track Key Metrics**
   - Payment success rate
   - Transfer success rate
   - Dispute resolution time

## 🎯 Success Criteria

### **✅ Payment Intent Creation**
- No `transfer_data` in PaymentIntent
- `application_fee_amount` calculated correctly
- Database fields updated properly
- Logs show successful creation

### **✅ Payment Confirmation**
- Payment status updated to "completed"
- Agreement status updated to "funded_waiting_completion"
- All timestamps recorded

### **✅ Fund Release**
- Transfer created successfully
- Worker receives funds in connected account
- Agreement marked as "completed_paid"
- Transfer logs show success

### **✅ Error Handling**
- Clear error messages for all failure scenarios
- Proper HTTP status codes
- Detailed logging for debugging
- Graceful fallbacks

## 🆘 Troubleshooting Steps

### **If Money Still Not Appearing**

1. **Check Laravel logs** for transfer creation
2. **Verify worker has Stripe Connect account**
3. **Check Stripe dashboard** for transfer records
4. **Confirm test vs live mode** settings
5. **Verify API keys** are correct
6. **Check webhook delivery** for payment events

### **If Transfer Fails**

1. **Check transfer error logs**
2. **Verify worker account status** (charges_enabled, payouts_enabled)
3. **Check platform account balance** (must have sufficient funds)
4. **Verify transfer parameters** (amount, currency, destination)
5. **Check Stripe account restrictions** or holds

## 🎉 Summary

The key to fixing the payment transfer issue is:

1. **NO immediate transfer** when creating PaymentIntent
2. **Hold funds in platform account** for escrow
3. **Manual transfer** when work is completed
4. **Proper logging** to track the entire flow
5. **Worker must complete Stripe Connect** onboarding

This approach gives you full control over when funds are released and ensures proper escrow functionality.

