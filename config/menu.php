<?php

declare(strict_types=1);

// Paths are plain strings because most of these routes arrive in later steps, and error pages must render
// even when the router failed to load. A null permission means any signed-in user.
return [
    // Six links keep the bar readable (Nov 30, 2026). The logo goes home; Publications and Track Status
    // are in the footer (partials/site_footer.php), and News, Apply and Ask for Help link to them where they are needed.
    'public' => [
        ['label' => 'About', 'url' => '/about'],
        ['label' => 'Committees', 'url' => '/committees'],
        ['label' => 'Events', 'url' => '/events'],
        ['label' => 'News', 'url' => '/news'],
        // A small menu (partials/site_header.php): the ways to join, as in the AGILE-OUS Modern Redesign.
        ['label' => 'Join', 'url' => '/positions', 'children' => [
            ['label' => 'Open positions', 'url' => '/positions', 'note' => 'Committee and publication roles'],
            ['label' => 'Apply for membership', 'url' => '/apply', 'note' => 'General membership, COR only'],
            ['label' => 'Track your application', 'url' => '/track', 'note' => 'With your tracking code'],
        ]],
        ['label' => 'Ask for Help', 'url' => '/ask-for-help'],
    ],
    // The footer's "Explore" column: what left the top bar, plus the other public pages.
    'footer' => [
        ['label' => 'Track Status', 'url' => '/track'],
        ['label' => 'Publications', 'url' => '/publications'],
        ['label' => 'Apply for membership', 'url' => '/apply'],
    ],
    // The signed-in sidebar. Three sections: the MSW workspace (daily operations, in the order the MSW works),
    // System (administration, set apart and folded by default), and Account (personal pages, at the bottom).
    // Each item shows only with its permission (sidebar_menu()); the routes check the same permission, so hiding a link
    // is never the only guard. Groups with no visible items are dropped. Two levels at most: group, then link.
    'dashboard' => [
        [
            'section' => 'workspace',
            'heading' => 'Overview',
            'items' => [
                ['label' => 'Dashboard', 'url' => '/dashboard', 'icon' => 'layout-dashboard', 'permission' => null],
                ['label' => 'All Modules', 'url' => '/dashboards', 'icon' => 'gauge', 'permission' => 'dashboard.view_all'],
            ],
        ],
        [
            'section' => 'workspace',
            'heading' => 'Membership',
            'items' => [
                ['label' => 'Members', 'url' => '/members', 'icon' => 'users', 'permission' => 'member.view'],
                // Manual mode (config/credentials.php): members request, the MSW Committee Head uploads from the template.
                ['label' => 'ID and certificate requests', 'url' => '/credentials/requests', 'icon' => 'id-card', 'permission' => 'credential.approve', 'badge' => 'credential_requests'],
                ['label' => 'My Applications', 'url' => '/my-applications', 'icon' => 'clipboard', 'permission' => 'application.submit'],
                ['label' => 'Run for office', 'url' => '/elections/candidacy', 'icon' => 'vote', 'permission' => 'candidacy.file'],
            ],
        ],
        [
            'section' => 'workspace',
            'heading' => 'Recruitment and HR',
            'items' => [
                ['label' => 'Applications', 'url' => '/applications', 'icon' => 'inbox', 'permission' => 'application.view'],
                ['label' => 'Applications to my committee', 'url' => '/applications/my-committee', 'icon' => 'clipboard-check', 'permission' => 'application.decide'],
                ['label' => 'Interviews', 'url' => '/recruitment/interviews', 'icon' => 'calendar', 'permission' => 'interview.manage'],
                ['label' => 'Appointments', 'url' => '/recruitment/appointments', 'icon' => 'badge-check', 'permission' => 'appointment.prepare'],
                ['label' => 'HR Requests', 'url' => '/recruitment/hr-requests', 'icon' => 'file', 'permission' => 'hr_request.submit'],
                ['label' => 'Vacancies', 'url' => '/recruitment/vacancies', 'icon' => 'briefcase', 'permission' => 'vacancy.manage'],
                ['label' => 'Open for application', 'url' => '/admin/open-positions', 'icon' => 'list-checks', 'permission' => 'recruitment.open_positions'],
                ['label' => 'My Committee', 'url' => '/recruitment/committee', 'icon' => 'users-round', 'permission' => 'hr_request.submit'],
            ],
        ],
        [
            'section' => 'workspace',
            'heading' => 'Student Welfare',
            'items' => [
                ['label' => 'Welfare Queue', 'url' => '/welfare', 'icon' => 'shield', 'permission' => 'welfare.view'],
                ['label' => 'Service requests', 'url' => '/service-requests', 'icon' => 'message-square', 'permission' => 'service_request.manage'],
                ['label' => 'Ask for Help', 'url' => '/welfare/new', 'icon' => 'hand-heart', 'permission' => 'welfare.submit'],
                ['label' => 'My Welfare Cases', 'url' => '/my-welfare-cases', 'icon' => 'life-buoy', 'permission' => 'welfare.submit'],
            ],
        ],
        [
            'section' => 'workspace',
            'heading' => 'Academic Eligibility',
            'items' => [
                ['label' => 'Eligibility Screening', 'url' => '/eligibility', 'icon' => 'file-check', 'permission' => 'eligibility.manage'],
                ['label' => 'MSW Head Screening', 'url' => '/eligibility/review', 'icon' => 'graduation-cap', 'permission' => 'eligibility.decide_msw_head'],
                ['label' => 'My Eligibility', 'url' => '/my-eligibility', 'icon' => 'clipboard', 'permission' => 'profile.manage_own'],
            ],
        ],
        [
            'section' => 'workspace',
            'heading' => 'Organization and Content',
            'items' => [
                ['label' => 'Content', 'url' => '/cms', 'icon' => 'megaphone', 'permission' => 'content.draft'],
                ['label' => 'Event attendance', 'url' => '/events/attendance', 'icon' => 'calendar-check', 'permission' => 'event.attendance'],
                ['label' => 'Email Drafts', 'url' => '/emails', 'icon' => 'send', 'permission' => 'email.compose'],
                ['label' => 'Email Templates', 'url' => '/email-templates', 'icon' => 'layout-template', 'permission' => 'email_template.manage'],
            ],
        ],
        [
            'section' => 'workspace',
            'heading' => 'Reports and Analytics',
            'items' => [
                ['label' => 'Reports', 'url' => '/reports', 'icon' => 'chart', 'permission' => 'report.export'],
            ],
        ],
        [
            'section' => 'system',
            'heading' => 'Administration',
            'items' => [
                ['label' => 'New accounts for approval', 'url' => '/accounts/approvals', 'icon' => 'user-check', 'permission' => 'account.approve', 'badge' => 'accounts'],
                ['label' => 'Users', 'url' => '/admin/users', 'icon' => 'user-cog', 'permission' => 'admin.users'],
                ['label' => 'Roles and permissions', 'url' => '/admin/roles', 'icon' => 'shield', 'permission' => 'admin.users'],
                ['label' => 'Candidacies', 'url' => '/admin/candidacies', 'icon' => 'vote', 'permission' => 'admin.users'],
                ['label' => 'Elected officers', 'url' => '/admin/elected-officers', 'icon' => 'award', 'permission' => 'admin.users'],
                ['label' => 'Committees and positions', 'url' => '/admin/committees', 'icon' => 'building-2', 'permission' => 'admin.settings'],
                ['label' => 'Settings', 'url' => '/admin/settings', 'icon' => 'settings', 'permission' => 'admin.settings'],
                ['label' => 'Audit log', 'url' => '/admin/audit-logs', 'icon' => 'scroll-text', 'permission' => 'audit.view'],
                ['label' => 'Document archive', 'url' => '/admin/archive', 'icon' => 'folder-archive', 'permission' => 'backup.manage'],
                ['label' => 'System health', 'url' => '/admin/system-health', 'icon' => 'activity', 'permission' => 'backup.manage'],
            ],
        ],
        [
            'section' => 'account',
            'heading' => 'Account',
            'items' => [
                ['label' => 'My Account', 'url' => '/account', 'icon' => 'user-round', 'permission' => null],
                ['label' => 'My Submissions', 'url' => '/my-submissions', 'icon' => 'folder-open', 'permission' => null],
                ['label' => 'My Requests', 'url' => '/requests', 'icon' => 'mail', 'permission' => 'service_request.submit'],
            ],
        ],
    ],
];
