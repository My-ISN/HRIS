<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class ReminderCheck extends BaseCommand
{
    protected $group       = 'HRIS';
    protected $name        = 'reminder:check';
    protected $description = 'Check and send FCM push notifications for due reminders.';

    public function run(array $params)
    {
        CLI::write('Checking due reminders...', 'yellow');

        $controller = new \App\Controllers\Mobile\ReminderController();
        $res = $controller->processDueRemindersInternal();
        
        if ($res && isset($res['status']) && $res['status']) {
            CLI::write('Success: ' . $res['message'], 'green');
        } else {
            CLI::write('Result: ' . json_encode($res), 'red');
        }
    }
}
