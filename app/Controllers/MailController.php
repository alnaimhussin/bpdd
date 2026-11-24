<?php

namespace App\Controllers;

use App\Libraries\Mailer;

/**
 * Administrator view of the notification outbox.
 */
class MailController extends BaseController
{
    public function index()
    {
        return view('admin/mail/index', [
            'title' => 'Mail queue',
            'user' => $this->currentUser(),
            'messages' => db_connect()->table('mail_outbox')->orderBy('id', 'DESC')->limit(100)->get()->getResultArray(),
            'configured' => (new Mailer())->configured(),
        ]);
    }

    public function resend(int $id)
    {
        $sent = (new Mailer())->deliver($id);

        return redirect()->to(site_url('admin/mail'))->with(
            $sent ? 'message' : 'error',
            $sent ? 'Message sent.' : 'The message is still queued; check the SMTP settings and the error column.'
        );
    }
}
