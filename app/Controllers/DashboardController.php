<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\ForbiddenException;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Services\DashboardService;

final class DashboardController
{
    private const VIEWS = [
        'general_member' => 'dashboard/general_member',
        'committee_head' => 'dashboard/committee_head',
        'execomm' => 'dashboard/execomm',
        'msw_member' => 'dashboard/msw_member',
        'msw_head' => 'dashboard/msw_head',
        'president' => 'dashboard/president',
        'admin' => 'dashboard/admin',
    ];

    public function index(Request $request): Response
    {
        $user = current_user();
        $view = self::VIEWS[$user['role_slug']] ?? throw new ForbiddenException('dashboard');

        // The page greets the person; what the page is for stays in the browser tab and the line above the greeting.
        $hour = (int) date('G');
        $greeting = ($hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening')) . ', ' . $user['first_name'];

        return Response::html(View::render($view, ['user' => $user, 'greeting' => $greeting, 'breadcrumbs' => [['label' => 'Home', 'url' => route('dashboard')], ['label' => 'Dashboard']], 'dash' => (new DashboardService())->forPeriod((int) $request->queryText('period'))->forCurrentUser($user)], 'layouts/dashboard'));
    }

    /** All Modules, for dashboard.view_all. */
    public function overview(Request $request): Response
    {
        return Response::html(View::render('dashboard/overview', [
            'dash' => (new DashboardService())->forPeriod((int) $request->queryText('period'))->overview(),
            'breadcrumbs' => [['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'All Modules']],
        ], 'layouts/dashboard'));
    }
}
