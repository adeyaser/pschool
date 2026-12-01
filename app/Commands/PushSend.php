<?php

namespace App\Commands;

use App\Services\NotificationService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class PushSend extends BaseCommand
{
    protected $group       = 'PSchool';
    protected $name        = 'push:send';
    protected $description = 'Kirim antrean push notification FCM yang berstatus pending.';

    public function run(array $params): void
    {
        $count = (new NotificationService())->dispatchPending(200);
        CLI::write("Notifikasi diproses: {$count}", 'green');
    }
}
