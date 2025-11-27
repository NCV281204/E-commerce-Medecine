# Email Configuration Guide

This guide will help you configure your Laravel application to send real emails via SMTP (Gmail).

## Quick Setup for Gmail

### Step 1: Enable 2-Step Verification
1. Go to your Google Account: https://myaccount.google.com/
2. Click **Security** → **2-Step Verification**
3. Enable 2-Step Verification if not already enabled

### Step 2: Generate App Password
1. Go to: https://myaccount.google.com/apppasswords
2. Select **Mail** as the app
3. Select **Other (Custom name)** as the device
4. Enter a name like "Laravel App"
5. Click **Generate**
6. Copy the 16-character password (you'll use this in Step 3)

### Step 3: Update `.env` File

Open your `.env` file and add/update these settings:

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your-email@gmail.com
MAIL_PASSWORD=your-16-character-app-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=your-email@gmail.com
MAIL_FROM_NAME="${APP_NAME}"
```

**Important:**
- Replace `your-email@gmail.com` with your actual Gmail address
- Replace `your-16-character-app-password` with the app password you generated in Step 2
- Use your Gmail App Password, NOT your regular Gmail password

### Step 4: Clear Configuration Cache

After updating `.env`, run:

```bash
php artisan config:clear
php artisan cache:clear
```

### Step 5: Test Email Sending

You can test if emails are working by:
1. Using the "Forgot Password" feature in your app
2. Checking `storage/logs/laravel.log` for any errors
3. Checking your Gmail inbox (and spam folder)

## Alternative Email Services

### Using Other SMTP Providers

**Outlook/Hotmail:**
```env
MAIL_HOST=smtp-mail.outlook.com
MAIL_PORT=587
MAIL_ENCRYPTION=tls
```

**Yahoo:**
```env
MAIL_HOST=smtp.mail.yahoo.com
MAIL_PORT=587
MAIL_ENCRYPTION=tls
```

**Custom SMTP:**
```env
MAIL_HOST=your-smtp-server.com
MAIL_PORT=587
MAIL_USERNAME=your-username
MAIL_PASSWORD=your-password
MAIL_ENCRYPTION=tls
```

## Troubleshooting

### Email Not Sending?

1. **Check Mail Driver:**
   ```bash
   php artisan tinker
   >>> config('mail.default')
   ```
   Should return `smtp`, not `log`

2. **Check Logs:**
   ```bash
   tail -f storage/logs/laravel.log
   ```
   Look for email-related errors

3. **Verify .env Settings:**
   - Make sure there are no spaces around `=`
   - Make sure values are not quoted (unless necessary)
   - Restart your web server after changing .env

4. **Test SMTP Connection:**
   ```bash
   php artisan tinker
   >>> Mail::raw('Test email', function($message) { $message->to('your-email@gmail.com')->subject('Test'); });
   ```

### "Please wait before retrying" Message

This is Laravel's rate limiting. Wait 60 seconds (or the configured throttle time) before trying again.

## Security Notes

- Never commit your `.env` file to version control
- Keep your App Password secure
- Consider using environment-specific mail services for production

