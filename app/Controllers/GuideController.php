<?php

namespace App\Controllers;

class GuideController extends BaseController
{
    public function index()
    {
        return view('help/guide', [
            'title' => 'User guide',
            'user' => $this->currentUser(),
        ]);
    }
}