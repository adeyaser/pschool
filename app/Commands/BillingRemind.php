<?php

namespace App\Commands;

use App\Services\InvoiceService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class BillingRemind extends BaseCommand
{
    protected $group       = 'PSchool';
    protected $name        = 'billing:remind';
    protected $description = 'Tandai tagihan jatuh tempo dan kirim pengingat H-3, H-0, H+3.';

    public function run(array $params): void
    {
        $res = (new InvoiceService())->runDailyReminders();
        CLI::write("Tagihan ditandai terlambat: {$res['overdue_marked']}, pengingat dikirim: {$res['reminders_sent']}", 'green');
    }
}
