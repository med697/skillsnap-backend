# Gmail SMTP Setup Guide

## Prerequisites

✅ **Yes, you're ready to test!** The notification system is fully implemented and ready to work with Gmail SMTP.

## Important: Real Email Addresses Required

**YES, users MUST have real email addresses** to receive emails when using Gmail SMTP. Here's why:

1. **Gmail validates recipient addresses** - It won't send to fake/invalid emails
2. **Email delivery requires real mailboxes** - Fake emails bounce back
3. **For testing** - Use real Gmail addresses you control

## Gmail SMTP Configuration

### Step 1: Enable 2-Factor Authentication
1. Go to https://myaccount.google.com/security
2. Enable "2-Step Verification" if not already enabled

### Step 2: Generate App Password
1. Go to https://myaccount.google.com/apppasswords
2. Select "Mail" as the app
3. Select "Other (Custom name)" as device
4. Enter "SkillSnap" as the name
5. Click "Generate"
6. **Copy the 16-character password** (you'll need this for `.env`)

### Step 3: Configure `.env` File

Update your `.env` file with these settings:

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your-email@gmail.com
MAIL_PASSWORD=your-16-character-app-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="your-email@gmail.com"
MAIL_FROM_NAME="SkillSnap"
```

**Important Notes:**
- `MAIL_USERNAME` = Your Gmail address (the one you generated the app password for)
- `MAIL_PASSWORD` = The 16-character app password (NOT your regular Gmail password)
- `MAIL_FROM_ADDRESS` = Should match your Gmail address (or you can use a different format like `noreply@yourdomain.com` if you have a custom domain)

### Step 4: Clear Config Cache

After updating `.env`, run:

```bash
php artisan config:clear
php artisan cache:clear
```

## Testing Email Notifications

### Test Users Setup

For testing, you have two options:

#### Option 1: Use Real Gmail Addresses (Recommended)
1. Create test users with real Gmail addresses:
   - `test-worker@gmail.com`
   - `test-client@gmail.com`
2. Use these emails when registering test users
3. Emails will be delivered to these Gmail inboxes

#### Option 2: Use Your Own Email for Testing
1. Use your Gmail address for both test users
2. All emails will come to your inbox
3. Good for initial testing

### Test Scenarios

1. **Create Work Agreement:**
   - Client creates agreement → Worker receives email

2. **Accept/Decline Agreement:**
   - Worker accepts → Client receives email
   - Worker declines → Client receives email

3. **Fund Agreement:**
   - Client funds → Worker receives email

4. **Start Work:**
   - Worker starts → Client receives email

5. **Submit Proof:**
   - Worker submits proof → Client receives email

6. **Complete Work:**
   - Client confirms → Both receive completion emails

7. **Job Application:**
   - Worker applies → Client receives email
   - Client accepts → Worker receives email
   - Client rejects → Worker receives email

## Common Issues & Solutions

### Issue 1: "Authentication Failed"
**Solution:**
- Make sure you're using an **App Password**, not your regular Gmail password
- Verify 2-Factor Authentication is enabled
- Check that the 16-character password is copied correctly (no spaces)

### Issue 2: "Connection Timeout"
**Solution:**
- Check firewall settings
- Verify port 587 is not blocked
- Try port 465 with `MAIL_ENCRYPTION=ssl` instead

### Issue 3: "Emails Not Received"
**Solution:**
- Check spam/junk folder
- Verify recipient email addresses are valid
- Check Gmail's "All Mail" folder
- Review `storage/logs/laravel.log` for errors

### Issue 4: "Invalid Email Address"
**Solution:**
- Gmail requires real, valid email addresses
- Fake emails (like `test@example.com`) won't work
- Use real Gmail addresses for testing

## Gmail Sending Limits

Be aware of Gmail's sending limits:
- **Free Gmail:** 500 emails per day
- **Google Workspace:** 2,000 emails per day

For production, consider:
- SendGrid (100 emails/day free, then paid)
- Mailgun (5,000 emails/month free)
- AWS SES (Very affordable, pay as you go)

## Production Recommendations

For production, consider:

1. **Use a professional email service:**
   - SendGrid (easy setup, good free tier)
   - Mailgun (developer-friendly)
   - AWS SES (cost-effective for scale)

2. **Use a custom domain:**
   - Better deliverability
   - More professional appearance
   - Better spam scores

3. **Set up SPF/DKIM records:**
   - Improves email deliverability
   - Reduces spam classification

## Quick Test Command

You can test your email configuration with this artisan command:

```bash
php artisan tinker
```

Then run:
```php
use Illuminate\Support\Facades\Mail;
use App\Models\User;

$user = User::find(1); // Use a real user with real email
$user->notify(new \App\Notifications\WorkAgreementCreatedNotification(
    \App\Models\WorkAgreement::first()
));
```

Check the user's email inbox to verify the email was sent.




