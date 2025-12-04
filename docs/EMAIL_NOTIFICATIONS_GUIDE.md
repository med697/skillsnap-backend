# Email Notifications Guide

This application now sends email notifications for important events in work agreements and job applications.

## Configured Notifications

### Work Agreement Notifications

1. **Work Agreement Created** - Sent to worker when client creates a work agreement
2. **Work Agreement Accepted** - Sent to client when worker accepts the agreement
3. **Work Agreement Declined** - Sent to client when worker declines the agreement
4. **Work Agreement Funded** - Sent to worker when client signs and funds the agreement
5. **Work Agreement Started** - Sent to client when worker starts working
6. **Proof of Work Submitted** - Sent to client when worker submits proof of work
7. **Work Agreement Completed** - Sent to both client and worker when work is completed

### Job Application Notifications

1. **Job Application Received** - Sent to client when a worker applies to their job offer
2. **Job Application Accepted** - Sent to worker when their application is accepted
3. **Job Application Rejected** - Sent to worker when their application is rejected

## Email Configuration

### For Development (Mailpit)

Mailpit is a mail testing tool that captures all emails sent by your application. It's perfect for development.

```env
MAIL_MAILER=smtp
MAIL_HOST=127.0.0.1
MAIL_PORT=1025
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_ENCRYPTION=null
MAIL_FROM_ADDRESS="noreply@skillsnap.io"
MAIL_FROM_NAME="${APP_NAME}"
```

**Note:** Make sure to:
1. Install Mailpit: `brew install mailpit` (Mac) or download from https://github.com/axllent/mailpit
2. Start Mailpit: `mailpit`
3. Access the web interface at http://localhost:8025

### For Production (SMTP)

For production, use a real SMTP server like Gmail, SendGrid, Mailgun, or AWS SES:

#### Gmail Example:
```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your-email@gmail.com
MAIL_PASSWORD=your-app-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="noreply@skillsnap.io"
MAIL_FROM_NAME="SkillSnap"
```

#### SendGrid Example:
```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.sendgrid.net
MAIL_PORT=587
MAIL_USERNAME=apikey
MAIL_PASSWORD=your-sendgrid-api-key
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="noreply@skillsnap.io"
MAIL_FROM_NAME="SkillSnap"
```

#### Mailgun Example:
```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.mailgun.org
MAIL_PORT=587
MAIL_USERNAME=your-mailgun-username
MAIL_PASSWORD=your-mailgun-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="noreply@yourdomain.com"
MAIL_FROM_NAME="SkillSnap"
```

### Important Notes

1. **MAIL_FROM_ADDRESS** should be a valid email address format:
   - ✅ Correct: `"noreply@skillsnap.io"`
   - ❌ Incorrect: `"mohamedmissaoui697.com"` (missing @ symbol)

2. **MAIL_USERNAME** and **MAIL_PASSWORD** should be strings, not `null`:
   - ✅ Correct: `MAIL_USERNAME="your-username"`
   - ❌ Incorrect: `MAIL_USERNAME=null`

3. **MAIL_ENCRYPTION** should be:
   - `tls` for port 587
   - `ssl` for port 465
   - `null` for port 25 (not recommended)

## Testing Email Notifications

### Test with Mailpit:
1. Start Mailpit: `mailpit`
2. Perform actions that trigger notifications (create agreement, accept application, etc.)
3. Check emails at http://localhost:8025

### Test with Log Driver:
For simple testing without setting up SMTP, you can use the log driver:

```env
MAIL_MAILER=log
```

This will write all emails to `storage/logs/laravel.log` instead of sending them.

## Customizing Email Templates

All notification classes are located in `app/Notifications/`. You can customize the email content by editing these files:

- `WorkAgreementCreatedNotification.php`
- `WorkAgreementAcceptedNotification.php`
- `WorkAgreementDeclinedNotification.php`
- `WorkAgreementFundedNotification.php`
- `WorkAgreementStartedNotification.php`
- `WorkAgreementProofSubmittedNotification.php`
- `WorkAgreementCompletedNotification.php`
- `JobApplicationReceivedNotification.php`
- `JobApplicationAcceptedNotification.php`
- `JobApplicationRejectedNotification.php`

### Using Markdown Templates

For more advanced email templates, you can create markdown views in `resources/views/vendor/mail/` and use them in notifications:

```php
public function toMail(object $notifiable): MailMessage
{
    return (new MailMessage)
        ->markdown('mail.work-agreement-created', [
            'agreement' => $this->agreement,
            'user' => $notifiable,
        ]);
}
```

## Queue Configuration (Optional)

For better performance, you can queue email notifications. This requires:

1. Setting up a queue driver (database, redis, etc.)
2. Making notifications implement `ShouldQueue`:

```php
class WorkAgreementCreatedNotification extends Notification implements ShouldQueue
{
    // ...
}
```

3. Running queue workers: `php artisan queue:work`

## Troubleshooting

### Emails not sending:
1. Check `.env` configuration
2. Verify SMTP credentials are correct
3. Check `storage/logs/laravel.log` for errors
4. Test with `MAIL_MAILER=log` first

### Emails going to spam:
1. Use a proper domain for `MAIL_FROM_ADDRESS`
2. Set up SPF, DKIM, and DMARC records for your domain
3. Use a reputable email service (SendGrid, Mailgun, AWS SES)

### Mailpit not working:
1. Ensure Mailpit is running: `mailpit`
2. Check if port 1025 is available
3. Try accessing http://localhost:8025 in your browser




