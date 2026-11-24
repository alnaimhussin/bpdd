<?php

namespace App\Controllers;

use App\Libraries\Mailer;
use App\Libraries\MailSettings;

/**
 * SMTP settings entered in the browser, with .env as the fallback.
 */
class MailSettingsController extends BaseController
{
    public function index()
    {
        $values = (new MailSettings())->values();
        $values['password'] = '';
        $row = (new MailSettings())->row();

        return view('admin/mail/settings', [
            'title' => 'Mail settings',
            'user' => $this->currentUser(),
            'values' => $values,
            'enabled' => $row !== null ? (bool) $row['enabled'] : (string) env('email.SMTPHost', '') !== '',
            'hasStoredPassword' => $row !== null && ! empty($row['password_enc']),
            'configured' => (new MailSettings())->enabled(),
        ]);
    }

    public function save()
    {
        $enabled = ! empty($this->request->getPost('enabled'));
        $rules = [
            'port' => 'permit_empty|is_natural_no_zero',
            'crypto' => 'permit_empty|in_list[tls,ssl,]',
            'from_email' => 'permit_empty|valid_email|max_length[190]',
            'host' => ($enabled ? 'required|' : 'permit_empty|') . 'max_length[190]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $password = trim((string) $this->request->getPost('password'));
        (new MailSettings())->save([
            'enabled' => $enabled,
            'host' => (string) $this->request->getPost('host'),
            'port' => (string) $this->request->getPost('port'),
            'username' => (string) $this->request->getPost('username'),
            'crypto' => (string) $this->request->getPost('crypto'),
            'from_email' => (string) $this->request->getPost('from_email'),
            'from_name' => (string) $this->request->getPost('from_name'),
        ], $password);

        $this->audit('save_mail_settings', 'mail_settings', null, ['enabled' => $enabled, 'host' => (string) $this->request->getPost('host')]);

        return redirect()->to(site_url('admin/mail/settings'))->with('message', 'Mail settings saved.');
    }

    public function test()
    {
        $to = trim((string) $this->request->getPost('test_to')) ?: (string) ($this->currentUser()['email'] ?? '');
        if (! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return redirect()->to(site_url('admin/mail/settings'))->with('error', 'Give a valid test recipient.');
        }
        if (! (new MailSettings())->enabled()) {
            return redirect()->to(site_url('admin/mail/settings'))->with('error', 'Enable SMTP and save the settings before sending a test.');
        }

        $sent = (new Mailer())->send($to, 'BPDD SMTP test', "This is a test message from BPDD.\n");

        return redirect()->to(site_url('admin/mail/settings'))->with(
            $sent ? 'message' : 'error',
            $sent ? 'Test message sent to ' . $to . '.' : 'The test message could not be sent; open the Mail queue to read the error.'
        );
    }
}
