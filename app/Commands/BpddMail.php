<?php

namespace App\Commands;

use App\Libraries\Mailer;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * php spark bpdd:mail [--limit=50]
 */
class BpddMail extends BaseCommand
{
    protected $group = 'BPDD';
    protected $name = 'bpdd:mail';
    protected $description = 'Attempt delivery of queued BPDD notification emails.';
    protected $options = ['--limit' => 'Maximum messages to process (default 50).'];

    public function run(array $params)
    {
        $limit = (int) ($params['limit'] ?? 50);
        $counts = (new Mailer())->process($limit > 0 ? $limit : 50);
        CLI::write('Sent: ' . $counts['sent'] . ' · still queued: ' . $counts['queued'] . ' · failed: ' . $counts['failed']);

        return EXIT_SUCCESS;
    }
}
