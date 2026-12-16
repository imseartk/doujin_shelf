<?php

namespace App\Controllers;

final class DmmCatch extends TicketBrowser
{
    protected const SITE = 'DMM Catch';
    protected const SOCKET = '/run/doujin-fanza-browser/agent.sock';
    protected const URL = 'https://catch.dmm.co.jp/';
}
