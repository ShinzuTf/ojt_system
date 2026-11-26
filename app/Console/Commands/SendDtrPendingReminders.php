<?php

namespace App\Console\Commands;

use App\Services\DtrMailService;
use Illuminate\Console\Command;

class SendDtrPendingReminders extends Command
{
    protected $signature = 'dtr:send-reminders';
    protected $description = 'Send reminder emails via PHPMailer for DTR entries pending approval for 30+ minutes';

    public function handle()
    {
        $this->info('Scanning for pending DTRs (30+ minutes)...');
        $sent = DtrMailService::checkAndSendPendingReminders();
        $this->info("Completed. Sent {$sent} reminder email(s) to company coordinators.");
        return Command::SUCCESS;
    }
}
