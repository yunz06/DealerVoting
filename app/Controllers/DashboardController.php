<?php

declare(strict_types=1);

namespace DealerVoting\App\Controllers;

use DealerVoting\App\Core\Auth;
use DealerVoting\App\Core\Database;
use DealerVoting\App\Core\Page;
use DealerVoting\App\Core\Response;
use DealerVoting\App\Repositories\DashboardRepository;
use DealerVoting\App\Repositories\PollRepository;
use DealerVoting\App\Services\PollService;

final class DashboardController
{
    public function index(): Response
    {
        $user = Auth::user();
        if ($user === null) {
            return new Response(Page::render('dashboard/guest', [], 'Tổng quan · Dealer Voting'));
        }
        $db = Database::connection();
        (new PollService($db))->closeExpired();
        $summary = (new DashboardRepository($db))->summary((int)$user['id'], (string)$user['role_code']);
        $polls = (new PollRepository($db))->listForUser((int)$user['id'], (string)$user['role_code'], 'OPEN');
        return new Response(Page::render('dashboard/index', ['summary' => $summary, 'polls' => $polls], 'Tổng quan · Dealer Voting'));
    }
}
