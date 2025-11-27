<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class TestEmailCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:email {email}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test email sending configuration';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $email = $this->argument('email');
        
        $this->info('Testing email configuration...');
        $this->line('');
        
        // Check mail configuration
        $mailer = config('mail.default');
        $this->info("Mail Driver: {$mailer}");
        
        if ($mailer === 'log') {
            $this->warn('⚠️  WARNING: Mail driver is set to "log". Emails will NOT be sent to real addresses!');
            $this->line('');
            $this->info('To send real emails, update your .env file:');
            $this->line('MAIL_MAILER=smtp');
            $this->line('MAIL_HOST=smtp.gmail.com');
            $this->line('MAIL_PORT=587');
            $this->line('MAIL_USERNAME=your-email@gmail.com');
            $this->line('MAIL_PASSWORD=your-app-password');
            $this->line('MAIL_ENCRYPTION=tls');
            $this->line('');
            $this->info('Then run: php artisan config:clear');
            return 1;
        }
        
        if ($mailer === 'array') {
            $this->warn('⚠️  WARNING: Mail driver is set to "array". Emails will NOT be sent to real addresses!');
            return 1;
        }
        
        $this->info("SMTP Host: " . config('mail.mailers.smtp.host'));
        $this->info("SMTP Port: " . config('mail.mailers.smtp.port'));
        $this->info("From Address: " . config('mail.from.address'));
        $this->info("From Name: " . config('mail.from.name'));
        $this->line('');
        
        try {
            $this->info("Sending test email to: {$email}");
            
            Mail::raw('This is a test email from your Laravel application. If you receive this, your email configuration is working correctly!', function ($message) use ($email) {
                $message->to($email)
                        ->subject('Test Email - ' . config('app.name'));
            });
            
            $this->info('✅ Test email sent successfully!');
            $this->line('');
            $this->info("Please check {$email} inbox (and spam folder) for the test email.");
            $this->info('If you don\'t receive it, check storage/logs/laravel.log for errors.');
            
            Log::info('Test email sent', [
                'to' => $email,
                'mailer' => $mailer,
            ]);
            
            return 0;
        } catch (\Exception $e) {
            $this->error('❌ Failed to send email!');
            $this->error('Error: ' . $e->getMessage());
            $this->line('');
            $this->info('Check storage/logs/laravel.log for detailed error information.');
            
            Log::error('Test email failed', [
                'to' => $email,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return 1;
        }
    }
}
