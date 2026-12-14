<?php

namespace App\Controllers;

final class FanzaBrowser extends TicketBrowser
{
    protected const SITE = 'FANZA';
    protected const SOCKET = '/run/doujin-fanza-browser/agent.sock';
    protected const URL = 'https://www.dmm.co.jp/kuji/';
}
