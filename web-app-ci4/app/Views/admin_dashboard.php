<?php
$dashboardPage = $dashboard_page ?? 'vents';
$pageLabels = ['vents' => 'Vents', 'incidents' => 'Incidents', 'sessions' => 'Sessions', 'alerts' => 'Alerts', 'analytics' => 'Analytics'];
$pageDescriptions = [
    'vents' => 'Review student wellness entries and follow up on students who need support.',
    'incidents' => 'Review, verify, and follow up on bullying incident reports.',
    'sessions' => 'Review pending counseling requests and open the student’s case to arrange a session.',
    'alerts' => 'Review notification attempts and their recorded messages.',
    'analytics' => 'Review Safe Space trends and export school activity summaries.',
];
?>
<!DOCTYPE html>
<html lang="en" style="scroll-behavior:smooth">

<head>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="<?= base_url('images/logo.png?v=3') ?>">
    <link rel="shortcut icon" type="image/png" href="<?= base_url('images/logo.png?v=3') ?>">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StudentShield - <?= session()->get('role') == 2 ? 'Super Admin' : 'Counselor' ?> — <?= esc($dashboardPage === 'vents' ? 'Student wellness' : $pageLabels[$dashboardPage]) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <?= view('partials/school_brand', ['studentPalette' => true]) ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"
            integrity="sha384-vtXRMe3mGCbOeY7l30aIg8H9p3GdeSe4IFlP6G8JMa7o7lXvnz3GFKzPxzJdPfGK"
            crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'Inter', 'system-ui', 'sans-serif'],
                        heading: ['Plus Jakarta Sans', 'Inter', 'system-ui', 'sans-serif'],
                        display: ['Fraunces', 'Georgia', 'serif']
                    },
                    colors: {
                        white: '#FFFEFC',
                        black: '#17231C',
                        gray: {
                            50: '#F6F5F0',
                            100: '#ECEFEA',
                            200: '#DCE4DE',
                            300: '#C2D0C6',
                            400: '#7B8F83',
                            500: '#5A6D62',
                            600: '#43544A',
                            700: '#314238',
                            800: '#24332A',
                            900: '#17231C',
                        },
                        red: {
                            50: '#FDF1F0',
                            100: '#FCE3E1',
                            200: '#F1C4C1',
                            500: '#C4322B',
                            600: '#B42318',
                            700: '#9A211B',
                        },
                        primary: StudentShieldBrand.primary,
                        gold: { DEFAULT: '#C8961E', light: '#E9C358', bright: '#FBF1CF', dark: '#9B7112' },
                        calm: { 50: '#ECF7F0', 100: '#D6EFE0', 200: '#BFE2CC', 600: '#1B6B3D' }
                    }
                }
            }
        }
    </script>
    <style>
        /* Responsive scaling for smaller monitors/laptops */
        @media (max-width: 1440px) {
            html {
                font-size: 15px;
            }
        }

        @media (max-width: 1280px) {
            html {
                font-size: 14px;
            }
        }

        @media (max-width: 1024px) {
            html {
                font-size: 13px;
            }
        }

        @media (max-width: 768px) {
            html {
                font-size: 16px;
            }
        }

        /* Reset for mobile */

        html, body {
            overflow-x: hidden;
            max-width: 100vw;
            width: 100%;
        }

        body {
            /* Keep horizontal clipping from creating a scroll container around the sticky header. */
            overflow-x: clip;
            background-color: var(--ss-canvas, #F6F5F0);
            background-image: none;
        }

        .glass-header {
            background: linear-gradient(160deg, #164128 0%, #0F2E1C 100%);
            border-bottom: 3px solid var(--ss-gold, #C8961E);
            box-shadow: 0 4px 20px -4px rgba(14, 43, 26, 0.35);
        }

        .dashboard-card {
            background: var(--ss-surface, #FFFEFC);
            border: 1px solid var(--ss-border, #DCE4DE);
            border-radius: 16px;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
            box-shadow: 0 1px 3px rgba(18, 54, 33, 0.04), 0 10px 28px -20px rgba(18, 54, 33, 0.16);
        }

        .dashboard-card:hover {
            border-color: var(--ss-border-strong, #C2D0C6);
        }

        #reportingRestrictionsButton {
            anchor-name: --reporting-restrictions;
        }

        #reportingRestrictions {
            position: fixed;
            inset: 1rem 1rem auto auto;
            margin: 0;
            width: min(28rem, calc(100vw - 3rem));
            max-height: min(24rem, calc(100dvh - 2rem));
            overflow-y: auto;
        }

        @supports (position-area: bottom span-left) {
            #reportingRestrictions {
                position-anchor: --reporting-restrictions;
                position-area: bottom span-left;
                position-try-fallbacks: flip-block;
                inset: auto;
                margin-block: .375rem;
            }
        }

        @supports not selector(:popover-open) {
            #section-incidents { overflow: visible; }
            #section-incidents > .section-header { position: relative; }
            #reportingRestrictions { display: none; position: absolute; inset: 100% 1rem auto auto; z-index: 60; }
            #reportingRestrictions.is-open { display: block; }
        }

        .section-header {
            background: var(--ss-surface, #FFFEFC);
            color: var(--ss-ink, #17231C);
            padding: 18px 22px;
            border-bottom: 1px solid var(--ss-border, #DCE4DE);
            border-left: 0;
        }

        .stat-card {
            background: var(--ss-surface, #FFFEFC);
            border: 1px solid var(--ss-border, #DCE4DE);
            border-radius: 14px;
            padding: 18px 20px;
            transition: border-color 0.18s ease, box-shadow 0.18s ease;
            box-shadow: 0 1px 3px rgba(18, 54, 33, 0.04);
        }

        .stat-card:hover {
            border-color: var(--ss-border-strong, #C2D0C6);
            box-shadow: 0 10px 24px -14px rgba(18, 54, 33, 0.2);
        }

        .stat-card.gold-accent,
        .stat-card.green-accent {
            border-left-width: 1px;
        }

        h1,
        h2,
        h3,
        h4,
        h5,
        h6 {
            font-family: var(--ss-font-sans, 'Plus Jakarta Sans', 'Inter', system-ui, sans-serif);
        }

        /* Custom Scrollbar */
        .custom-scrollbar::-webkit-scrollbar {
            width: 5px;
            height: 5px;
        }

        .custom-scrollbar::-webkit-scrollbar-track {
            background: #f5f7f5;
            border-radius: 10px;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #c8dac8;
            border-radius: 10px;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
            background: #235D3A;
        }

        /* Entry animations */
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(12px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }

            to {
                opacity: 1;
            }
        }

        .animate-slide-up {
            animation: slideUp 0.5s ease-out forwards;
        }

        .animate-fade-in {
            animation: fadeIn 0.4s ease-out forwards;
        }

        .live-dot {
            box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
            animation: pulse-live 2s infinite;
        }

        @keyframes pulse-live {
            0% {
                transform: scale(0.95);
                box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
            }

            70% {
                transform: scale(1);
                box-shadow: 0 0 0 8px rgba(16, 185, 129, 0);
            }

            100% {
                transform: scale(0.95);
                box-shadow: 0 0 0 0 rgba(16, 185, 129, 0);
            }
        }

        .thead-green {
            background: #F1F5F2;
            color: #2D4A38;
        }

        .thead-green th {
            color: #2D4A38;
            font-weight: 600;
            letter-spacing: 0.01em;
            font-size: 0.75rem;
        }

        /* Row highlight animation for new entries */
        @keyframes newRow {
            0% {
                background-color: rgba(242, 195, 0, 0.12);
            }

            100% {
                background-color: transparent;
            }
        }

        .footer-bar {
            background: linear-gradient(160deg, #2F754A 0%, #235D3A 60%, #19452B 100%);
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.75rem;
            padding: 12px 0;
            text-align: center;
            letter-spacing: 0.03em;
        }


        /* ═══════════════════════════════════════
           UNIFIED STICKY DASHBOARD HEADER & NAV
        ═══════════════════════════════════════ */
        #dashboardHeader {
            position: sticky;
            top: 0;
            z-index: 40;
            width: 100%;
            max-width: 100vw;
            box-shadow: 0 4px 18px -4px rgba(7, 88, 38, 0.20);
        }

        #dashboardHeader.is-scrolled #navContainer {
            padding-top: 0.35rem;
            padding-bottom: 0.35rem;
        }

        #dashboardHeader.is-scrolled .dash-logo-img {
            height: 2rem;
            width: 2rem;
        }

        .section-nav-strip {
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border-bottom: 2px solid rgba(11, 94, 46, 0.12);
            border-top: 1px solid rgba(255, 255, 255, 0.20);
            box-shadow: 0 2px 8px -2px rgba(0, 0, 0, 0.04);
            width: 100%;
            max-width: 100vw;
            overflow: hidden;
        }

        .section-tabs-scroller {
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 6px 2px;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: none;
            width: 100%;
            min-width: 0;
            flex: 1 1 0%;
        }
        .section-tabs-scroller::-webkit-scrollbar {
            display: none;
        }

        .dash-tab {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 11px;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            color: #4b6354;
            text-decoration: none;
            white-space: nowrap;
            flex-shrink: 0;
            background: transparent;
            border: 1px solid transparent;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }

        @media (min-width: 640px) {
            .dash-tab {
                gap: 6px;
                padding: 6px 13px;
                font-size: 0.78rem;
            }
        }

        .dash-tab:hover {
            color: #235D3A;
            background: rgba(11, 94, 46, 0.08);
            border-color: rgba(11, 94, 46, 0.15);
        }

        .dash-tab.is-active {
            color: #ffffff !important;
            background: linear-gradient(135deg, #2F754A 0%, #19452B 100%) !important;
            border-color: #19452B !important;
            font-weight: 700;
            box-shadow: 0 2px 8px -1px rgba(7, 88, 38, 0.35);
        }

        .dash-tab.is-active .tab-icon {
            color: #FACC15 !important;
        }

        .tab-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 18px;
            height: 18px;
            padding: 0 5px;
            border-radius: 9999px;
            background: #EAB308;
            color: #083318;
            font-size: 10px;
            font-weight: 800;
            box-shadow: 0 1px 3px rgba(0,0,0,0.15);
        }

        .dash-tab.is-active .tab-badge {
            background: #FACC15;
            color: #19452B;
        }

        .tab-badge.hidden {
            display: none;
        }

        html {
            scroll-behavior: smooth;
        }

        [id^="section-"] {
            scroll-margin-top: 130px;
        }

        /* Collapsed table rows — show first 5, hide the rest until expanded */
        .tbl-row-hidden {
            display: none;
        }

        .show-all-row {
            cursor: pointer;
        }

        /* Mobile Card Tables */
        @media (max-width: 768px) {

            .mobile-card-table,
            .mobile-card-table thead,
            .mobile-card-table tbody,
            .mobile-card-table th,
            .mobile-card-table td,
            .mobile-card-table tr {
                display: block;
                width: 100%;
            }

            .mobile-card-table thead {
                display: none;
            }

            .mobile-card-table tr {
                margin-bottom: 1rem;
                background: #fff;
                border-radius: 12px;
                border: 1px solid #e5ebe5;
                box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.02);
                overflow: hidden;
            }

            .mobile-card-table td {
                border-bottom: 1px dashed #f3f4f6;
                padding: 12px 16px !important;
                display: flex;
                flex-direction: column;
                gap: 4px;
                text-align: left !important;
            }

            .mobile-card-table td:last-child {
                border-bottom: none;
                background: #f8faf6;
            }

            .mobile-card-table td::before {
                content: attr(data-label);
                font-size: 0.65rem;
                text-transform: uppercase;
                letter-spacing: 0.05em;
                font-weight: 800;
                color: #9ca3af;
            }
        }

        .staff-header-action { min-width: 44px; min-height: 44px; justify-content: center; }
        .school-staff-page #meetingDropdown {
            position: fixed; left: 12px; right: 12px; top: 72px;
            width: auto; max-width: calc(100vw - 24px); background: #FBFDFB;
            color: #212825; border: 1px solid #CFD9D4; border-radius: 16px;
            box-shadow: 0 16px 48px rgba(10, 28, 17, .18); overflow: hidden; z-index: 50;
        }
        .meeting-dropdown-heading { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 16px; border-bottom: 1px solid #E6EBE8; }
        .meeting-dropdown-heading h2 { font-size: 16px; line-height: 24px; font-weight: 700; }
        .meeting-close { width: 44px; height: 44px; flex: 0 0 44px; border-radius: 8px; font-size: 24px; color: #61756B; }
        .school-staff-page #meetingDropdown a:hover, .school-staff-page #meetingDropdown button:hover { background: #F4F7F5; }
        .meeting-empty { padding: 28px 20px; text-align: center; color: #61756B; font-size: 14px; line-height: 22px; }
        .meeting-empty-icon { display: flex; align-items: center; justify-content: center; width: 40px; height: 40px; margin: 0 auto 10px; border-radius: 50%; background: #E6EBE8; color: #235D3A; font-size: 18px; }
        .meeting-dropdown-footer { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; padding: 12px 16px; border-top: 1px solid #E6EBE8; font-size: 12px; line-height: 18px; color: #61756B; }
        .meeting-dropdown-footer a { color: #235D3A; font-weight: 600; padding: 6px 0; }
        @media (min-width: 640px) {
            .school-staff-page #meetingDropdown { position: absolute; left: auto; right: 0; top: calc(100% + 12px); width: 384px; }
        }
        /* Stretch Alert Delivery Monitor to fill desktop height while scrolling rows inside its container. */
        @media (min-width: 769px) {
            body.staff-layout.staff-alerts-page {
                height: 100vh;
                height: 100dvh;
                min-height: 560px;
            }
            body.staff-layout.staff-alerts-page > header#dashboardHeader,
            body.staff-layout.staff-alerts-page > footer.footer-bar {
                flex-shrink: 0;
            }
            body.staff-layout.staff-alerts-page #staffMain {
                flex: 1 1 0%;
                min-height: 0;
                display: flex;
                flex-direction: column;
            }
            body.staff-layout.staff-alerts-page #staffMain > .staff-page-intro {
                flex-shrink: 0;
            }
            body.staff-layout.staff-alerts-page #section-alerts {
                flex: 1 1 0%;
                min-height: 0;
                display: flex;
                flex-direction: column;
            }
            body.staff-layout.staff-alerts-page #section-alerts > .section-header {
                flex-shrink: 0;
            }
            body.staff-layout.staff-alerts-page #section-alerts > .alerts-table-scroll {
                flex: 1 1 0%;
                min-height: 0;
                overflow-x: auto;
                overflow-y: auto;
            }
        }
    </style>
    <link rel="stylesheet" href="<?= base_url('css/staff-layout.css?v=' . filemtime(FCPATH . 'css/staff-layout.css')) ?>">
<?= view('partials/ui_polish') ?>
</head>

<body class="school-staff-page staff-layout<?= $dashboardPage === 'alerts' ? ' staff-alerts-page' : '' ?> font-sans antialiased text-gray-800 min-h-screen flex flex-col relative">

    <?= view('partials/staff_navigation', [
        'staffPage' => $dashboardPage,
        'staffPageLabel' => $pageLabels[$dashboardPage],
        'showSessionRequests' => true,
        'pending_meetings_count' => $pending_meetings_count ?? 0,
    ]) ?>

    <!-- Main Content -->
    <main id="staffMain" class="staff-main container mx-auto px-3 sm:px-6 max-w-full flex-1 animate-fade-in pt-4 sm:pt-6">

        <?php $dashSuccess = session()->getFlashdata('message') ?? session()->getFlashdata('success'); ?>
        <?php $dashError = session()->getFlashdata('error'); ?>
        <?php if ($dashSuccess): ?>
        <div role="status" class="mb-5 flex items-start justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900 shadow-sm">
            <div class="flex items-start gap-2.5">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                <span><?= esc($dashSuccess) ?></span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" aria-label="Dismiss notification" class="text-emerald-700 hover:text-emerald-950 font-bold leading-none px-1 cursor-pointer bg-transparent border-0">&times;</button>
        </div>
        <?php endif; ?>
        <?php if ($dashError): ?>
        <div role="alert" class="mb-5 flex items-start justify-between gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-900 shadow-sm">
            <div class="flex items-start gap-2.5">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-red-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                <span><?= esc($dashError) ?></span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" aria-label="Dismiss error" class="text-red-700 hover:text-red-950 font-bold leading-none px-1 cursor-pointer bg-transparent border-0">&times;</button>
        </div>
        <?php endif; ?>

        <!-- Welcome Metric Row -->
        <div class="staff-page-intro mb-8 flex flex-col md:flex-row justify-between items-start md:items-center gap-4 animate-slide-up"
            style="animation-delay: 0.1s">
            <div>
                <h2 class="text-xl sm:text-2xl font-bold text-[#235D3A] flex items-center gap-2">
                    <svg class="w-6 h-6 text-[#F2C300]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                    </svg>
                    <?= esc($dashboardPage === 'vents' ? 'Student wellness' : $pageLabels[$dashboardPage]) ?>
                </h2>
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 mt-1">
                    <p class="text-gray-600 text-xs sm:text-sm"><?= esc($pageDescriptions[$dashboardPage]) ?></p>

                </div>
            </div>
            <?php if (in_array($dashboardPage, ['vents', 'analytics'], true)): ?>
            <div class="staff-metrics <?= $dashboardPage === 'vents' ? 'staff-metrics-compact' : '' ?> grid grid-cols-2 sm:grid-cols-3 gap-3.5 w-full md:w-auto">
                <div class="stat-card green-accent flex items-center gap-3.5 p-4 sm:p-5">
                    <div class="h-11 w-11 rounded-xl bg-[#F1F4EF] border border-[#DCE4DE] flex items-center justify-center flex-shrink-0">
                        <svg class="w-5 h-5 text-[#1B4D30]" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </div>
                    <div class="flex flex-col min-w-0">
                        <span
                            class="text-xs text-[#43544A] font-semibold uppercase tracking-normal truncate">Vent entries</span>
                        <span class="text-2xl sm:text-3xl font-extrabold text-[#17231C] leading-tight tabular-nums"
                            id="stat-total">--</span>
                    </div>
                </div>
                <div class="stat-card gold-accent flex items-center gap-3.5 p-4 sm:p-5">
                    <div class="h-11 w-11 rounded-xl bg-[#FBE6E4] border border-[#F1C4C1] flex items-center justify-center flex-shrink-0">
                        <svg class="w-5 h-5 text-[#C4322B]" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>
                    <div class="flex flex-col min-w-0">
                        <span
                            class="text-xs text-[#43544A] font-semibold uppercase tracking-normal truncate">Critical</span>
                        <span class="text-2xl sm:text-3xl font-extrabold text-[#C4322B] leading-tight tabular-nums"
                            id="stat-critical">--</span>
                    </div>
                </div>
                <?php if ($dashboardPage === 'vents'): ?>
                <div class="stat-card green-accent flex items-center gap-3.5 p-4 sm:p-5">
                    <div class="h-11 w-11 rounded-xl bg-[#F1F4EF] border border-[#DCE4DE] flex items-center justify-center flex-shrink-0">
                        <svg class="w-5 h-5 text-[#1B4D30]" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div class="flex flex-col min-w-0">
                        <span class="text-xs text-[#43544A] font-semibold uppercase tracking-normal truncate">Approved StudentShield Accounts</span>
                        <span class="text-2xl sm:text-3xl font-extrabold text-[#1B4D30] leading-tight tabular-nums"
                            id="stat-enrolled"><?= number_format($total_enrolled ?? 0) ?></span>
                    </div>
                </div>
                <?php endif; ?>
                <?php if ($dashboardPage === 'analytics'): ?>
                <a href="<?= base_url('admin/sessions') ?>"
                    class="stat-card flex items-center gap-3.5 p-4 sm:p-5 col-span-2 sm:col-span-1 transition-all no-underline">
                    <div class="h-11 w-11 rounded-xl bg-[#ECF7F0] border border-[#BFE2CC] flex items-center justify-center flex-shrink-0">
                        <svg class="w-5 h-5 text-[#1B6B3D]" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                        </svg>
                    </div>
                    <div class="flex flex-col min-w-0">
                        <span
                            class="text-xs text-[#43544A] font-semibold uppercase tracking-normal truncate">Session requests</span>
                        <span class="text-2xl sm:text-3xl font-extrabold text-[#1B6B3D] leading-tight tabular-nums"
                            id="stat-sessions"><?= esc($pending_meetings_count ?? 0) ?></span>
                    </div>
                </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Live Feed Table -->
        <?php if ($dashboardPage === 'vents'): ?>
        <div id="section-vents" class="dashboard-card overflow-hidden animate-slide-up flex flex-col"
            style="animation-delay: 0.2s">
            <div class="queue-heading flex items-center justify-between flex-wrap gap-2">
                <h3>Entries</h3>
                <span id="ventsUrgentSummary" class="staff-urgent-summary hidden" role="status"></span>
            </div>
            <!-- Table Container -->
            <div class="overflow-x-auto custom-scrollbar flex flex-col">
                <div
                    class="staff-filter-bar px-6 py-2 flex justify-between items-center bg-white border-b border-gray-100 flex-wrap gap-2">
                    <div class="flex items-center gap-2 flex-1 min-w-[200px] max-w-sm relative">
                        <svg class="w-4 h-4 text-[#5A6D62] absolute left-3" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <input type="text" id="searchVents" aria-label="Search entries, names, or risk levels" placeholder="Search entries, names, or risk levels..."
                            class="w-full pl-9 pr-4 py-1.5 text-sm border border-[#C2D0C6] rounded-lg outline-none focus:border-[#1B4D30] focus:ring-2 focus:ring-[#1B4D30]/15 transition-all">
                    </div>
                    <div class="staff-filter-controls flex items-center gap-2 flex-wrap">
                        <select id="sortVents" data-quick-options aria-label="Sort entries"
                            class="text-sm px-3 py-1.5 border border-gray-200 rounded-lg outline-none focus:border-[#235D3A] bg-white text-gray-700 font-medium">
                            <option value="urgent" selected>Most Urgent First</option>
                            <option value="newest">Newest First</option>
                        </select>
                        <select id="filterStatusVents" data-quick-options aria-label="Filter entry status"
                            class="text-sm px-3 py-1.5 border border-gray-200 rounded-lg outline-none focus:border-[#235D3A]">
                            <option value="all">All current</option>
                            <option value="unresolved">Action Required</option>
                            <option value="resolved">Resolved</option>
                            <option value="archived">Archived</option>
                        </select>
                        <input type="date" id="filterDateVents" aria-label="Filter entry date"
                            class="text-sm px-3 py-1.5 border border-gray-200 rounded-lg outline-none focus:border-[#235D3A] text-gray-600">
                        <select id="filterRiskVents" aria-label="Risk level">
                            <option value="all">All risk levels</option>
                            <option value="CRITICAL">Critical</option>
                            <option value="HIGH">High</option>
                            <option value="MEDIUM">Medium</option>
                            <option value="LOW">Low</option>
                        </select>
                        <select id="filterWaitingVents" aria-label="Waiting days (open entries)">
                            <option value="all">Any waiting time</option>
                            <option value="1">1 day or more</option>
                            <option value="3">3 days or more</option>
                            <option value="7">7 days or more</option>
                        </select>
                    </div>
                    <button type="button" onclick="submitBulkDeleteVents()"
                        class="text-xs font-bold text-[#235D3A] bg-[#235D3A]/5 hover:bg-[#235D3A]/10 px-4 py-2 rounded-lg border border-[#235D3A]/20 transition-colors shadow-sm delete-btn-vents hidden">
                        📦 Archive Selected
                    </button>
                    <span id="feedUpdatedAt" class="staff-feed-updated text-xs text-gray-500" role="status">Loading entries…</span>
                </div>
                <table class="staff-vents-table w-full text-left border-collapse mobile-card-table">
                    <thead>
                        <tr class="thead-green text-xs uppercase tracking-wider">
                            <th class="px-4 py-4 w-10 text-center"><input type="checkbox" id="selectAllVents" aria-label="Select all entries"
                                    class="rounded border-white/40 text-[#F2C300]"></th>
                            <th class="px-6 py-4">Student</th>
                            <th class="px-6 py-4 w-1/3">Entry preview</th>
                            <th class="px-6 py-4 text-center" title="Rule-adjusted screening severity indicator (1-100%, not calibrated clinical probability)">Screening score</th>
                            <th class="px-6 py-4 text-center">Risk level</th>
                            <th class="px-6 py-4">Timestamp</th>
                            <th class="px-6 py-4 text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody id="ventsTableBody" class="divide-y divide-gray-100">
                        <!-- Populated by AJAX -->
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-gray-500">
                                <svg class="animate-spin h-8 w-8 mx-auto mb-4 text-[#235D3A]"
                                    xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                        stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor"
                                        d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                                    </path>
                                </svg>
                                <p>Initiating secure connection to StudentShield Core...</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <p id="ventsNoFilterMatches" role="status" class="px-6 py-8 text-center text-sm text-gray-600" hidden>No entries match your filters.</p>
            </div>
        </div>

        <!-- Bullying Incidents Table -->
        <?php endif; ?>

        <?php if ($dashboardPage === 'incidents'): ?>
        <div id="section-incidents" class="dashboard-card overflow-hidden animate-slide-up flex flex-col"
            style="animation-delay: 0.3s">
            <div class="section-header flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-lg font-bold flex items-center gap-3">
                    <svg class="h-5 w-5 text-[#E04B3F]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    Bullying Incident Reports
                </h2>
                <button id="reportingRestrictionsButton" type="button" popovertarget="reportingRestrictions"
                    class="ml-auto inline-flex items-center gap-2 min-h-[44px] rounded-lg border border-[#235D3A]/30 px-3 text-sm font-semibold text-[#235D3A] hover:bg-emerald-50">
                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="5" y="11" width="14" height="10" rx="2" />
                        <path d="M8 11V7a4 4 0 1 1 8 0v4" />
                    </svg>
                    <span>Reporting restrictions<span id="reportingRestrictionsCount"></span></span>
                </button>
                <section id="reportingRestrictions" popover tabindex="-1" aria-labelledby="reportingRestrictionsTitle"
                    class="rounded-xl border border-[#235D3A]/20 bg-white px-4 py-3 text-gray-900 shadow-lg">
                    <h3 id="reportingRestrictionsTitle" class="text-sm font-bold">Reporting restrictions</h3>
                    <p class="mt-1 text-xs text-gray-600">Restore reporting after Guidance Office follow-up. Students can still use Safe Space.</p>
                    <p id="reportingRestrictionsStatus" class="mt-3 text-sm text-gray-600" role="status">Loading restricted students…</p>
                    <ul id="restrictedStudentsList" class="mt-3 divide-y divide-gray-100"></ul>
                    <template id="restrictedStudentTemplate">
                        <li class="flex flex-wrap items-center justify-between gap-3 py-2">
                            <div class="min-w-0">
                                <button type="button" data-student-name class="block break-words text-left text-sm font-semibold text-[#235D3A] hover:underline"></button>
                                <span data-strike-count class="block text-xs text-gray-600"></span>
                            </div>
                            <form method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="locked" value="0">
                                <button type="submit" class="min-h-[40px] rounded-lg border border-emerald-200 bg-emerald-50 px-3 text-xs font-semibold text-emerald-900 hover:bg-emerald-100">Restore reporting</button>
                            </form>
                        </li>
                    </template>
                </section>
            </div>

            <div class="overflow-x-auto custom-scrollbar flex flex-col">
                <div
                    class="staff-filter-bar px-6 py-2 flex justify-between items-center bg-white border-b border-gray-100 flex-wrap gap-2">
                    <div class="flex items-center gap-2 flex-1 min-w-[200px] max-w-sm relative">
                        <svg class="w-4 h-4 text-[#5A6D62] absolute left-3" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <input type="text" id="searchIncidents"
                            placeholder="Search reporters, accused, or descriptions..."
                            class="w-full pl-9 pr-4 py-1.5 text-sm border border-[#C2D0C6] rounded-lg outline-none focus:border-[#1B4D30] focus:ring-2 focus:ring-[#1B4D30]/15 transition-all">
                    </div>
                    <div class="staff-filter-controls flex items-center gap-2 flex-wrap">
                        <select id="filterStatusIncidents" aria-label="Filter incident status"
                            class="text-sm px-3 py-1.5 border border-gray-200 rounded-lg outline-none focus:border-[#E04B3F]">
                            <option value="all">All Statuses</option>
                            <option value="unresolved">Action Required</option>
                            <option value="resolved">Resolved</option>
                            <option value="rejected">Unverified or false</option>
                            <option value="archived">Archived Records</option>
                        </select>
                        <input type="date" id="filterDateIncidents" aria-label="Filter incident date"
                            class="text-sm px-3 py-1.5 border border-gray-200 rounded-lg outline-none focus:border-[#E04B3F] text-gray-600">
                    </div>
                    <button type="button" onclick="submitBulkDeleteIncidents()"
                        class="text-xs font-bold text-[#235D3A] bg-[#235D3A]/5 hover:bg-[#235D3A]/10 px-4 py-2 rounded-lg border border-[#235D3A]/20 transition-colors shadow-sm delete-btn-incidents hidden">
                        📦 Archive Selected
                    </button>
                </div>
                <table class="w-full text-left border-collapse mobile-card-table">
                    <thead>
                        <tr class="thead-green text-xs uppercase tracking-wider">
                            <th class="px-3 py-3.5 w-10 text-center"><input type="checkbox" id="selectAllIncidents"
                                    class="rounded border-white/40 text-[#F2C300]"></th>
                            <th class="px-3 py-3.5 xl:px-4 whitespace-nowrap">Date</th>
                            <th class="px-3 py-3.5 xl:px-4">Reporter</th>
                            <th class="px-3 py-3.5 xl:px-4">Person named</th>
                            <th class="px-3 py-3.5 xl:px-4 whitespace-nowrap">Type</th>
                            <th class="px-3 py-3.5 xl:px-4 min-w-[160px] max-w-[240px]">Description</th>
                            <th class="px-3 py-3.5 xl:px-4 text-center whitespace-nowrap">Status</th>
                            <th class="px-3 py-3.5 xl:px-4 text-center min-w-[150px]">Action</th>
                        </tr>
                    </thead>
                    <tbody id="incidentsTableBody" class="divide-y divide-gray-100">
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-gray-500">
                                <p>Loading reports...</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <p id="incidentsNoFilterMatches" hidden class="px-6 py-8 text-center text-sm text-gray-500">No incident reports match the selected filters.</p>
            </div>
        </div>

        <!-- Session Requests (Counseling / Meeting) Section -->
        <?php endif; ?>

        <?php if ($dashboardPage === 'sessions'): ?>
        <div id="section-sessions" class="dashboard-card overflow-hidden animate-slide-up flex flex-col"
            style="animation-delay: 0.35s">
            <div class="section-header flex justify-between items-center sm:flex-row flex-col gap-3">
                <div>
                    <h2 class="text-lg font-bold flex items-center gap-3">
                        <svg class="h-5 w-5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                        </svg>
                        Pending Counseling Session Requests
                    </h2>
                    <p class="text-xs text-gray-500 mt-0.5">Students requesting 1-on-1 counselor meetings or virtual
                        sessions</p>
                </div>
                <div class="flex items-center gap-3 shrink-0">
                    <span id="sessionSectionCountBadge"
                        class="px-3 py-1 rounded-full text-xs font-bold bg-[#dcfce7] text-[#235D3A] border border-[#bbf7d0] shrink-0 whitespace-nowrap">
                        <?= esc($pending_meetings_count ?? 0) ?> Pending
                    </span>
                </div>
            </div>

            <!-- Content Area: Responsive Card Grid / List -->
            <div class="p-4 sm:p-6" id="dashboardSessionContainer">
                <div id="dashboardSessionEmpty"
                    class="<?= ($pending_meetings_count ?? 0) > 0 ? 'hidden' : '' ?> py-8 text-center text-gray-500">
                    <svg class="w-10 h-10 mx-auto text-gray-300 mb-2" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <p class="text-sm font-semibold text-[#17231C]">No pending session requests at this time.</p>
                    <p class="text-xs text-[#5A6D62] mt-1">When students request a session from their portal, it will
                        appear here in real-time.</p>
                </div>
                <div id="dashboardSessionList"
                    class="<?= ($pending_meetings_count ?? 0) > 0 ? '' : 'hidden' ?> grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <!-- Populated dynamically via JS fetchMeetings() -->
                </div>
            </div>
        </div>

        <!-- Alert Logs Monitor -->
        <?php endif; ?>

        <?php if ($dashboardPage === 'alerts'): ?>
        <div id="section-alerts" class="dashboard-card overflow-hidden animate-slide-up flex flex-col"
            style="animation-delay: 0.4s">
            <div class="section-header flex justify-between items-center sm:flex-row flex-col gap-4">
                <h2 class="text-lg font-bold flex items-center gap-3">
                    <svg class="h-5 w-5 text-[#2A5DB0]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    </svg>
                    Alert Delivery Monitor
                </h2>
                <div class="flex items-center gap-2 bg-[#EFF5FC] px-3 py-1.5 rounded-full border border-[#C3D7F2] shrink-0 whitespace-nowrap">
                    <span class="w-2 h-2 rounded-full bg-[#2558A8] live-dot"></span>
                    <span class="text-xs font-bold text-[#1F4B91] tracking-wide">System Log</span>
                </div>
            </div>

            <div class="alerts-table-scroll overflow-x-auto overflow-y-auto custom-scrollbar bg-white">
                <table class="w-full text-left border-collapse relative mobile-card-table">
                    <thead class="sticky top-0 thead-green z-10">
                        <tr class="text-xs uppercase tracking-wider">
                            <th class="px-6 py-4">Timestamp</th>
                            <th class="px-6 py-4">Method</th>
                            <th class="px-6 py-4">Recipient</th>
                            <th class="px-6 py-4 w-1/2">Payload / Message</th>
                        </tr>
                    </thead>
                    <tbody id="alertsTableBody" class="divide-y divide-gray-100">
                        <tr>
                            <td colspan="4" class="px-6 py-12 text-center text-gray-500">
                                <p>Loading delivery logs...</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="mt-auto shrink-0 px-4 sm:px-6 py-3 bg-[#f8faf9] border-t border-gray-100 flex flex-wrap items-center justify-between gap-2 text-xs text-gray-500">
                <span id="alertsCountText">Loading delivery logs...</span>
                <span>Latest 50 recorded logs</span>
            </div>
        </div>

        <!-- Analytics Charts (below actionable records) -->
        <?php endif; ?>

        <?php if ($dashboardPage === 'analytics'): ?>
        <?php
        $exportToday = \App\Libraries\ManilaTime::now('Y-m-d');
        $activityFilters = $school_activity['filters'] ?? \App\Libraries\SchoolAnalytics::filters(['period' => 'last7']);
        $activityMetrics = $school_activity['metrics'] ?? [];
        ?>
        <?php if ($activityMetrics): ?>
        <section class="dashboard-card p-5 sm:p-6 mb-6" aria-labelledby="counselorPopulationTitle">
            <h2 id="counselorPopulationTitle" class="text-base font-semibold text-[#235D3A]">School-wide student counts</h2>
            <dl class="mt-3 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-sm">
                <?php foreach (['jhs_population' => 'Total JHS Enrollment', 'enrolled' => 'Approved StudentShield Accounts', 'registered_overall' => 'Total Registrations', 'active_overall' => 'Active Student Accounts'] as $metric => $label): ?>
                <div class="stat-card p-3.5"><dt class="text-gray-600"><?= esc($label) ?></dt><dd class="text-xl font-bold text-[#235D3A]"><?= number_format($activityMetrics[$metric]) ?></dd></div>
                <?php endforeach; ?>
            </dl>
        </section>
        <?php endif; ?>
        <section class="dashboard-card p-5 sm:p-6 mb-6" aria-labelledby="counselorExportTitle">
            <h2 id="counselorExportTitle" class="text-base font-semibold text-[#235D3A]">Export Excel summary</h2>
            <p class="text-sm text-gray-600 mt-1 mb-4">Download counts and trends for all matching Safe Space entries and bullying reports in your selected period.</p>
            <form method="get" action="<?= esc(base_url('admin/analytics'), 'attr') ?>" aria-label="Excel report dates" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
                <input type="hidden" name="period" value="custom">
                <label class="text-sm text-gray-700">Start date
                    <input type="date" name="start" value="<?= esc($activityFilters['start'], 'attr') ?>" max="<?= esc($exportToday, 'attr') ?>" required class="block w-full mt-1.5 h-[44px] min-h-[44px] rounded-lg border border-gray-300 px-3 py-2 bg-white text-sm">
                </label>
                <label class="text-sm text-gray-700">End date
                    <input type="date" name="end" value="<?= esc($activityFilters['end'], 'attr') ?>" max="<?= esc($exportToday, 'attr') ?>" required class="block w-full mt-1.5 h-[44px] min-h-[44px] rounded-lg border border-gray-300 px-3 py-2 bg-white text-sm">
                </label>
                <label class="text-sm text-gray-700">Event type
                    <select name="category" class="block w-full mt-1.5 h-[44px] min-h-[44px] rounded-lg border border-gray-300 px-3 py-2 bg-white text-sm">
                        <option value="all">All event types</option>
                        <option value="Safe Space" <?= $activityFilters['category'] === 'Safe Space' ? 'selected' : '' ?>>Safe Space</option>
                        <option value="Bullying" <?= $activityFilters['category'] === 'Bullying' ? 'selected' : '' ?>>Bullying reports</option>
                    </select>
                </label>
                <div class="flex flex-wrap gap-2">
                    <button type="submit" class="min-h-[44px] rounded-lg border border-[#235D3A] px-3 text-sm font-semibold text-[#235D3A]">Apply</button>
                    <button type="submit" formaction="<?= esc(base_url('admin/reports/export'), 'attr') ?>" class="min-h-[44px] rounded-lg bg-[#235D3A] px-3 text-sm font-semibold text-white">Export Excel</button>
                </div>
            </form>
            <?php if ($activityMetrics): ?>
            <dl class="mt-4 flex flex-wrap gap-x-6 gap-y-2 text-sm">
                <?php foreach (['vents' => 'Vent submissions', 'bullying' => 'Bullying reports', 'events' => 'Combined submissions'] as $metric => $label): ?>
                <div><dt class="text-gray-600"><?= esc($label) ?></dt><dd class="font-bold text-[#235D3A]"><?= number_format($activityMetrics[$metric]) ?></dd></div>
                <?php endforeach; ?>
            </dl>
            <?php endif; ?>
        </section>
        <p class="text-sm text-gray-600 mb-3">Charts show up to 500 recent active Safe Space entries.</p>
        <div id="section-charts" class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6 mb-2 animate-slide-up"
            style="animation-delay: 0.5s">
            <div class="dashboard-card p-4 sm:p-6">
                <div class="flex justify-between items-center mb-4 sm:mb-6">
                    <h2 class="text-base font-semibold text-[#235D3A] flex items-center gap-2">
                        <svg class="h-5 w-5 text-[#F2C300]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z" />
                        </svg>
                        Risk Distribution
                    </h2>
                </div>
                <div class="relative h-64 w-full">
                    <canvas id="riskPieChart"></canvas>
                </div>
            </div>
            <div class="dashboard-card p-4 sm:p-6">
                <div class="flex justify-between items-center mb-4 sm:mb-6">
                    <h2 class="text-base font-semibold text-[#235D3A] flex items-center gap-2">
                        <svg class="h-5 w-5 text-[#F2C300]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z" />
                        </svg>
                        Last 7 Days Volume
                    </h2>
                </div>
                <div class="relative min-h-[245px] sm:min-h-[256px] w-full">
                    <div id="ventsBarChart"></div>
                </div>
            </div>
        </div>

        <?= view('partials/risk_level_guide') ?>
        <?php endif; ?>

    </main>

    <!-- Universal Detail Modal -->
    <div id="detailModal" class="fixed inset-0 hidden items-center justify-center p-4 sm:p-6" style="z-index: 99999;" role="dialog" aria-modal="true" aria-label="Entry Details">
        <div class="absolute inset-0 bg-[#0E2418]/45 backdrop-blur-md transition-opacity" id="detailBackdrop"
            onclick="closeDetailModal()"></div>
        <div id="detailModalCard"
            class="bg-[#FFFEFC] max-w-2xl w-[96%] rounded-2xl shadow-[0_24px_75px_-16px_rgba(14,43,26,0.38)] relative z-10 flex flex-col max-h-[90dvh] border border-[#DCE4DE] overflow-hidden">
            <div class="px-5 sm:px-7 py-4 sm:py-5 bg-[#F6F5F0]/85 border-b border-[#DCE4DE] flex justify-between items-start gap-4 shrink-0">
                <div class="min-w-0">
                    <div id="modalBadge"
                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold tracking-wide mb-2 border">
                    </div>
                    <h2 id="modalTitle" class="text-xl sm:text-2xl font-display font-semibold text-[#17231C] tracking-tight" style="font-family: var(--ss-font-display, 'Fraunces', Georgia, serif);">
                        Report Details</h2>
                </div>
                <button type="button" onclick="closeDetailModal()" aria-label="Close entry details"
                    class="text-[#43544A] hover:text-[#17231C] transition-colors p-2 bg-[#FFFEFC] hover:bg-[#ECEFEA] border border-[#DCE4DE] rounded-xl min-w-[40px] min-h-[40px] flex items-center justify-center shrink-0 cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12">
                        </path>
                    </svg>
                </button>
            </div>

            <div class="p-5 sm:p-7 flex flex-col min-h-0 flex-1 overflow-y-auto custom-scrollbar">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-5 pb-5 border-b border-[#DCE4DE] shrink-0">
                    <div class="rounded-xl bg-[#F1F4EF] border border-[#DCE4DE] px-3.5 py-2.5">
                        <p class="text-xs font-semibold text-[#5A6D62] mb-0.5">Involved Party / Sender</p>
                        <p id="modalSender" class="text-sm font-semibold text-[#17231C] whitespace-pre-line">--</p>
                    </div>
                    <div class="rounded-xl bg-[#F1F4EF] border border-[#DCE4DE] px-3.5 py-2.5">
                        <p class="text-xs font-semibold text-[#5A6D62] mb-0.5">Timestamp</p>
                        <p id="modalTime" class="text-sm font-semibold text-[#17231C] tabular-nums">--</p>
                    </div>
                </div>

                <div class="shrink-0 pb-2">
                    <p class="text-xs font-bold text-[#1B4D30] uppercase tracking-wider mb-2">Full Context Payload</p>
                    <div id="modalContent"
                        class="text-[15px] sm:text-base leading-[1.75] text-[#17231C] bg-[#F6F5F0]/75 border border-[#DCE4DE] p-4 sm:p-6 rounded-xl whitespace-pre-wrap font-normal">
                        --
                    </div>
                    <div id="modalEvidenceContainer" class="mt-4 hidden">
                        <p class="text-xs font-bold text-[#1B4D30] uppercase tracking-wider mb-2">Attached Evidence</p>

                        <div id="evidencePreviewArea"
                            class="mt-2 mb-3 bg-[#F1F4EF] rounded-xl overflow-hidden flex justify-center items-center border border-[#DCE4DE]">
                            <img id="evidenceImagePreview" src="" alt="Evidence"
                                class="hidden max-w-full max-h-[250px] object-contain" />
                            <video id="evidenceVideoPreview" src="" controls
                                class="hidden max-w-full max-h-[250px]"></video>
                        </div>

                        <a id="modalEvidenceLink" href="#" target="_blank"
                            class="inline-flex items-center gap-2 px-4 py-2 min-h-[42px] bg-[#EFF5FC] hover:bg-[#DFECFA] text-[#1F4B91] rounded-xl border border-[#C3D7F2] transition-colors font-semibold text-sm w-full justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
                            </svg>
                            Open in New Tab
                        </a>
                    </div>
                </div>
            </div>

            <div class="px-5 sm:px-7 py-4 bg-[#F6F5F0]/80 border-t border-[#DCE4DE] flex justify-end shrink-0">
                <button type="button" onclick="closeDetailModal()"
                    class="w-full sm:w-auto min-h-[42px] px-6 py-2.5 bg-[#1B4D30] hover:bg-[#123621] text-white text-sm font-semibold rounded-xl transition-colors shadow-sm cursor-pointer">Confirm
                    & Close</button>
            </div>
        </div>
    </div>

    <template id="screeningSeverityLegend">
        <ul role="list" aria-label="Screening severity ranges" class="flex flex-wrap gap-x-4 gap-y-2 mt-2 text-xs text-[#435e51]">
            <?php foreach (\App\Libraries\VentRiskAnalyzer::BANDS as $level => [$minimum, $maximum]): ?>
                <li class="flex items-center gap-1.5 whitespace-nowrap">
                    <span class="risk-key <?= esc(strtolower($level), 'attr') ?>" aria-hidden="true"></span>
                    <span class="font-semibold"><?= esc(ucfirst(strtolower($level))) ?></span>
                    <span class="tabular-nums"><?= $minimum ?>–<?= $maximum ?>%</span>
                </li>
            <?php endforeach; ?>
        </ul>
    </template>

    <!-- Footer -->
    <footer class="footer-bar mt-auto">
        <div class="container mx-auto px-6">
            <span>© <?= date('Y') ?> StudentShield — St. Vincent Blessed School of Manila</span>
            <span class="mx-2">·</span>
            <span>Intelligent Student Wellness Platform</span>
        </div>
    </footer>

    <!-- AJAX Logic & Chart Rendering -->
    <script>
        const API_URL = "<?= base_url('admin/api/vents') ?>";
        let pieChart, barChart;
        let previousVentsDataString = "";
        let isFirstLoadVents = true;

        // Enable jQuery AJAX caching to rely on browser cache if Etags match
        $.ajaxSetup({ cache: true });

        // Set modern defaults for Chart.js
        Chart.defaults.font.family = "'Plus Jakarta Sans', 'Inter', system-ui, sans-serif";
        Chart.defaults.color = '#43544A';
        Chart.defaults.plugins.tooltip.backgroundColor = 'rgba(18, 54, 33, 0.94)';
        Chart.defaults.plugins.tooltip.padding = 12;
        Chart.defaults.plugins.tooltip.cornerRadius = 10;

        const pieCtx = document.getElementById('riskPieChart')?.getContext('2d');
        const pieConfig = {
            type: 'doughnut',
            data: {
                labels: ['Critical', 'High', 'Medium', 'Low'],
                datasets: [{
                    data: [0, 0, 0, 0],
                    backgroundColor: ['#C4322B', '#D97706', '#2558A8', '#1B6B3D'],
                    borderWidth: 0,
                    hoverOffset: 4
                }]
            },
            options: {
                maintainAspectRatio: false,
                cutout: '70%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            usePointStyle: true, padding: window.innerWidth < 480 ? 12 : 20, font: { size: window.innerWidth < 480 ? 11 : 13 },
                            generateLabels(chart) {
                                const counts = chart.data.datasets[0].data;
                                return Chart.overrides.doughnut.plugins.legend.labels.generateLabels(chart)
                                    .map(item => ({ ...item, text: item.text + ' · ' + (counts[item.index] || 0) }));
                            }
                        }
                    }
                }
            },
            plugins: [{
                id: 'centerTotal',
                afterDraw(chart) {
                    const area = chart.chartArea;
                    if (!area) return;
                    const total = chart.data.datasets[0].data.reduce((sum, n) => sum + (Number(n) || 0), 0);
                    const x = (area.left + area.right) / 2, y = (area.top + area.bottom) / 2, c = chart.ctx;
                    c.save();
                    c.textAlign = 'center'; c.textBaseline = 'middle';
                    c.fillStyle = '#17231C'; c.font = '800 30px "Plus Jakarta Sans", Inter, sans-serif';
                    c.fillText(String(total), x, y - 8);
                    c.fillStyle = '#5A6D62'; c.font = '600 13px "Plus Jakarta Sans", Inter, sans-serif';
                    c.fillText(total === 1 ? 'entry' : 'entries', x, y + 18);
                    c.restore();
                }
            }]
        };
        if (pieCtx) pieChart = new Chart(pieCtx, pieConfig);

        const barCtx = document.querySelector("#ventsBarChart");

        const barConfig = {
            series: [{
                name: 'Vents Processed',
                data: [0, 0, 0, 0, 0, 0, 0]
            }],
            chart: {
                type: 'area',
                height: 250,
                toolbar: { show: false },
                fontFamily: "'Plus Jakarta Sans', 'Inter', system-ui, sans-serif",
                animations: { enabled: true, easing: 'easeinout', speed: 700 }
            },
            colors: ['#1B4D30'],
            fill: {
                type: 'gradient',
                gradient: { shadeIntensity: 1, gradientToColors: ['#2F855A'], opacityFrom: 0.32, opacityTo: 0.04, stops: [0, 95, 100] }
            },
            dataLabels: { enabled: false },
            stroke: { curve: 'straight', width: 3 },
            markers: { size: 5, strokeWidth: 2, strokeColors: '#ffffff', hover: { size: 7 } },
            tooltip: { enabled: true, shared: false, intersect: false, y: { formatter: value => value + (value === 1 ? ' entry' : ' entries') } },
            xaxis: {
                categories: ['6d', '5d', '4d', '3d', '2d', '1d', 'Today'],
                axisBorder: { show: false },
                axisTicks: { show: false }
            },
            yaxis: { show: true, min: 0, forceNiceScale: true, decimalsInFloat: 0, title: { text: 'Entries' }, labels: { formatter: value => Number.isInteger(value) ? String(value) : '' } },
            grid: {
                borderColor: 'rgba(0,0,0,0.05)',
                strokeDashArray: 4,
                yaxis: { lines: { show: true } }
            },
            responsive: [{
                breakpoint: 480,
                options: {
                    chart: { height: 225 },
                    yaxis: { title: { text: undefined } },
                    xaxis: { labels: { style: { fontSize: '10px' } } }
                }
            }]
        };

        let areaChart = barCtx ? new ApexCharts(barCtx, barConfig) : null;
        if (areaChart) areaChart.render();

        let cachedDateLabels = null;

        function updateCharts(data) {
            let critical = 0, high = 0, medium = 0, low = 0;
            let criticalPending = 0;

            data.forEach(v => {
                if (v.risk_level === 'CRITICAL') {
                    critical++;
                    if (!isVentResolvedStatus(v.status)) criticalPending++;
                }
                else if (v.risk_level === 'HIGH') high++;
                else if (v.risk_level === 'MEDIUM') medium++;
                else low++;
            });

            $('#stat-total').text(data.length);
            $('#stat-critical').text(criticalPending);

            // Update Pie Chart seamlessly without destroying
            if (pieChart) {
                pieChart.data.datasets[0].data = [critical, high, medium, low];
                pieChart.canvas.setAttribute('role', 'img');
                pieChart.canvas.setAttribute('aria-label', `Risk distribution: Critical ${critical}, High ${high}, Medium ${medium}, Low ${low}. Total ${critical + high + medium + low} entries.`);
                pieChart.update('none');
            }
            if (!areaChart) return; // Update without full animation redraw

            // Compute exact Manila (UTC+8) 7-day calendar buckets cleanly regardless of browser timezone.
            const manilaTodayIso = formatPHIsoDate(new Date());
            const manilaTodayMidnight = parsePHDate(manilaTodayIso);
            const msPerDay = 1000 * 60 * 60 * 24;

            if (!cachedDateLabels) {
                cachedDateLabels = [];
                for (let i = 6; i >= 0; i--) {
                    const bucketDate = new Date(manilaTodayMidnight.getTime() - i * msPerDay);
                    cachedDateLabels.push(formatPHDate(bucketDate, { month: 'short', day: 'numeric' }));
                }
                areaChart.updateOptions({ xaxis: { categories: cachedDateLabels } });
            }

            let daysData = [0, 0, 0, 0, 0, 0, 0];
            data.forEach(v => {
                const vMidnight = parsePHDate(formatPHIsoDate(v.created_at));
                const diffDays = Math.round((manilaTodayMidnight.getTime() - vMidnight.getTime()) / msPerDay);
                if (diffDays <= 6 && diffDays >= 0) {
                    daysData[6 - diffDays]++;
                }
            });

            areaChart.updateSeries([{ data: daysData }]);
        }

        function escapeHtml(unsafe) {
            return (unsafe || '').toString()
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;");
        }

        let ventsRequestVersion = 0;
        let ventsRequest;
        let incidentsRequestVersion = 0;
        let showArchivedVents = false;
        let showArchivedIncidents = false;

        function toggleVentsView(isArchived) {
            showArchivedVents = isArchived;
            previousVentsDataString = "";
            window.latestVentsData = [];
            document.getElementById('ventsTableBody').replaceChildren();
            document.getElementById('ventsNoFilterMatches').hidden = true;
            document.getElementById('selectAllVents').checked = false;
            document.getElementById('feedUpdatedAt').textContent = 'Loading entries…';
            updateVentsUrgentSummary([]);
            toggleDeleteBtn('.vent-checkbox', '.delete-btn-vents');
            fetchLiveVents();

            let form = document.getElementById('bulkDeleteVentsForm');
            let btn = document.querySelector('.delete-btn-vents');
            if (!btn) return;
            if (isArchived) {
                form.action = "<?= base_url('admin/vent/restore-multiple') ?>";
                btn.innerHTML = "⟲ Restore Selected";
                btn.className = "text-xs font-bold text-blue-700 bg-blue-50 hover:bg-blue-100 px-4 py-2 rounded-lg border border-blue-200 transition-colors shadow-sm delete-btn-vents " + (btn.classList.contains('hidden') ? 'hidden' : '');
            } else {
                form.action = "<?= base_url('admin/vent/delete-multiple') ?>";
                btn.innerHTML = "📦 Archive Selected";
                btn.className = "text-xs font-bold text-[#235D3A] bg-[#235D3A]/5 hover:bg-[#235D3A]/10 px-4 py-2 rounded-lg border border-[#235D3A]/20 transition-colors shadow-sm delete-btn-vents " + (btn.classList.contains('hidden') ? 'hidden' : '');
            }
        }

        function toggleIncidentsView(isArchived) {
            showArchivedIncidents = isArchived;
            previousIncidentsDataString = "";
            const selectAll = document.getElementById('selectAllIncidents');
            if (selectAll) selectAll.checked = false;
            document.querySelectorAll('.incident-checkbox:checked').forEach(cb => { cb.checked = false; });
            toggleDeleteBtn('.incident-checkbox', '.delete-btn-incidents');
            fetchLiveIncidents();

            let form = document.getElementById('bulkDeleteIncidentsForm');
            let btn = document.querySelector('.delete-btn-incidents');
            if (!btn || !form) return;
            if (isArchived) {
                form.action = "<?= base_url('admin/incident/restore-multiple') ?>";
                btn.innerHTML = "⟲ Restore Selected";
                btn.className = "text-xs font-bold text-blue-700 bg-blue-50 hover:bg-blue-100 px-4 py-2 rounded-lg border border-blue-200 transition-colors shadow-sm delete-btn-incidents " + (btn.classList.contains('hidden') ? 'hidden' : '');
            } else {
                form.action = "<?= base_url('admin/incident/delete-multiple') ?>";
                btn.innerHTML = "📦 Archive Selected";
                btn.className = "text-xs font-bold text-[#235D3A] bg-[#235D3A]/5 hover:bg-[#235D3A]/10 px-4 py-2 rounded-lg border border-[#235D3A]/20 transition-colors shadow-sm delete-btn-incidents " + (btn.classList.contains('hidden') ? 'hidden' : '');
            }
        }

        function refreshTable(tbodyId, html) {
            const tbody = document.getElementById(tbodyId);
            if (!tbody) return;
            const selected = new Set([...tbody.querySelectorAll('input[type="checkbox"]:checked')].map(input => input.value));
            const open = new Set([...tbody.querySelectorAll('tr[data-entry-id]')].flatMap(row => [...row.querySelectorAll('details')].map((detail, index) => detail.open ? row.dataset.entryId + ':' + index : null).filter(Boolean)));
            tbody.innerHTML = html;
            tbody.querySelectorAll('input[type="checkbox"]').forEach(input => { input.checked = selected.has(input.value); });
            tbody.querySelectorAll('tr[data-entry-id]').forEach(row => row.querySelectorAll('details').forEach((detail, index) => { detail.open = open.has(row.dataset.entryId + ':' + index); }));
        }

        const VENT_RISK_PRIORITY = { CRITICAL: 4, HIGH: 3, MEDIUM: 2, LOW: 1 };
        window.latestVentsData = [];

        function getVentsSortMode() {
            const select = document.getElementById('sortVents');
            return (select && select.value === 'newest') ? 'newest' : 'urgent';
        }

        function openVentResolution(id) {
            const dialog = document.getElementById('ventResolutionDialog');
            const vent = window.ventsDataMap[id];
            if (!dialog || !vent) return;
            const form = dialog.querySelector('form');
            form.reset();
            form.action = <?= json_encode(site_url('admin/vent/resolve') . '/') ?> + id;
            dialog.showModal();
        }

        function isVentResolvedStatus(status) {
            return status === 'Resolved' || status === 'Reviewed';
        }

        function sortVentsList(entries, sortMode) {
            const list = Array.isArray(entries) ? [...entries] : [];
            if (sortMode === 'newest') {
                return list.sort((a, b) => {
                    const timeDiff = parsePHDate(b.created_at).getTime() - parsePHDate(a.created_at).getTime();
                    return timeDiff !== 0 ? timeDiff : (Number(b.id) || 0) - (Number(a.id) || 0);
                });
            }
            return list.sort((a, b) => {
                const resA = isVentResolvedStatus(a.status) ? 1 : 0;
                const resB = isVentResolvedStatus(b.status) ? 1 : 0;
                if (resA !== resB) return resA - resB;

                const rankA = VENT_RISK_PRIORITY[(a.risk_level || '').toUpperCase()] || 0;
                const rankB = VENT_RISK_PRIORITY[(b.risk_level || '').toUpperCase()] || 0;
                if (rankA !== rankB) return rankB - rankA;

                if (resA === 0) {
                    const escA = (a.trajectory || '').toUpperCase() === 'ESCALATING' ? 1 : 0;
                    const escB = (b.trajectory || '').toUpperCase() === 'ESCALATING' ? 1 : 0;
                    if (escA !== escB) return escB - escA;

                    // Oldest waiting unresolved entry first within the same urgency tier.
                    const waitDiff = parsePHDate(a.created_at).getTime() - parsePHDate(b.created_at).getTime();
                    if (waitDiff !== 0) return waitDiff;
                } else {
                    const recentDiff = parsePHDate(b.created_at).getTime() - parsePHDate(a.created_at).getTime();
                    if (recentDiff !== 0) return recentDiff;
                }

                const scoreDiff = (parseFloat(b.risk_percent) || 0) - (parseFloat(a.risk_percent) || 0);
                if (scoreDiff !== 0) return scoreDiff;
                return (Number(b.id) || 0) - (Number(a.id) || 0);
            });
        }

        function formatVentElapsed(dateValue, nowMs = Date.now()) {
            const dateObj = dateValue instanceof Date ? dateValue : parsePHDate(dateValue);
            const diffSec = Math.max(0, Math.floor((nowMs - dateObj.getTime()) / 1000));
            if (diffSec < 60) return 'Just now';
            const mins = Math.floor(diffSec / 60);
            if (mins < 60) return `${mins}m`;
            const hours = Math.floor(mins / 60);
            const remMins = mins % 60;
            if (hours < 6 && remMins > 0) return `${hours}h ${remMins}m`;
            if (hours < 24) return `${hours}h`;
            const days = Math.floor(hours / 24);
            const remHours = hours % 24;
            if (days < 2 && remHours > 0) return `${days}d ${remHours}h`;
            return `${days}d`;
        }

        function formatVentElapsedCaption(dateValue, isResolved, nowMs = Date.now()) {
            const elapsed = formatVentElapsed(dateValue, nowMs);
            if (elapsed === 'Just now') {
                return isResolved ? 'Submitted just now' : 'Waiting · just now';
            }
            return isResolved ? `Submitted ${elapsed} ago` : `Waiting ${elapsed}`;
        }

        function getVentUrgencyCue(riskLevel, isResolved, trajectory) {
            if (isResolved) {
                return { label: '✓ Reviewed', cls: 'text-[#1B6B3D] font-medium' };
            }
            const level = (riskLevel || '').toUpperCase();
            if (level === 'CRITICAL') {
                return { label: 'Immediate review', cls: 'text-[#A62620] font-semibold' };
            }
            if (level === 'HIGH') {
                return { label: 'Priority check-in', cls: 'text-[#9A4D09] font-semibold' };
            }
            if (level === 'MEDIUM' && (trajectory || '').toUpperCase() === 'ESCALATING') {
                return { label: 'Escalating · Follow up', cls: 'text-[#9A4D09] font-semibold' };
            }
            if (level === 'MEDIUM') {
                return { label: 'Standard review', cls: 'text-[#1F4B91] font-medium' };
            }
            return { label: 'Routine', cls: 'text-[#5A6D62]' };
        }

        function refreshVentElapsedLabels() {
            const nowMs = Date.now();
            document.querySelectorAll('[data-vent-elapsed]').forEach(el => {
                const createdAt = el.getAttribute('data-created-at');
                const isResolved = el.getAttribute('data-resolved') === '1';
                if (createdAt) {
                    el.textContent = formatVentElapsedCaption(createdAt, isResolved, nowMs);
                }
            });
        }

        function updateVentsUrgentSummary(data) {
            const summaryEl = document.getElementById('ventsUrgentSummary');
            if (!summaryEl) return;
            if (showArchivedVents || !Array.isArray(data) || data.length === 0) {
                summaryEl.classList.add('hidden');
                summaryEl.textContent = '';
                return;
            }
            let criticalOpen = 0;
            let highOpen = 0;
            data.forEach(vent => {
                if (isVentResolvedStatus(vent.status)) return;
                const level = (vent.risk_level || '').toUpperCase();
                if (level === 'CRITICAL') criticalOpen++;
                else if (level === 'HIGH') highOpen++;
            });
            const parts = [];
            if (criticalOpen > 0) parts.push(`${criticalOpen} critical`);
            if (highOpen > 0) parts.push(`${highOpen} high`);
            if (parts.length === 0) {
                summaryEl.classList.add('hidden');
                summaryEl.textContent = '';
                return;
            }
            summaryEl.textContent = `${parts.join(' · ')} awaiting review`;
            summaryEl.classList.remove('hidden');
            summaryEl.dataset.severity = criticalOpen > 0 ? 'critical' : 'high';
        }

        function renderVentsTable(data) {
            const tbody = document.getElementById('ventsTableBody');
            if (!tbody) return;

            const sortedData = sortVentsList(data, getVentsSortMode());
            let html = '';
            window.ventsDataMap = {};
            const nowMs = Date.now();

            if (sortedData.length === 0) {
                html = `<tr><td colspan="7" class="px-6 py-8 text-center text-gray-600">No entries found yet.</td></tr>`;
            } else {
                sortedData.forEach((vent, index) => {
                    window.ventsDataMap[vent.id] = vent;
                    const splitPreview = typeof splitVentFollowUp === 'function'
                        ? splitVentFollowUp(vent.raw_text)
                        : { mainText: vent.raw_text || '', followUpText: '' };
                    const previewSource = splitPreview.mainText || vent.raw_text || '';
                    let textSnippet = previewSource.length > 55 ? previewSource.substring(0, 55) + '...' : previewSource;
                    const selectedFeelings = typeof parseStudentEmotions === 'function'
                        ? parseStudentEmotions(vent.emotions)
                        : (vent.emotions ? String(vent.emotions).split(',').map(s => s.trim()).filter(Boolean) : []);
                    const previewMeta = [];
                    if (selectedFeelings.length > 0) {
                        previewMeta.push(`${selectedFeelings.length} ${selectedFeelings.length === 1 ? 'feeling' : 'feelings'}`);
                    }
                    if (splitPreview.followUpText) {
                        previewMeta.push('Follow-up added');
                    }
                    if (vent.screening && vent.screening.phq9_item9_positive) {
                        previewMeta.push('Item 9: Prompt review');
                    }
                    if (vent.screening && vent.screening.guardian_alert_held) {
                        previewMeta.push('Guardian SMS held');
                    }

                    let bgColor = 'bg-[#FFFEFC]';
                    let badgeClass = 'staff-risk-pill staff-risk-pill--low';

                    // Threat logic (Canonical clinical color-coded triage with crisp 4px left stripe)
                    if (vent.risk_level === 'CRITICAL') {
                        bgColor = 'bg-[#FFFEFC] hover:bg-[#F7FAF8] border-l-4 border-l-[#C4322B] relative';
                        badgeClass = 'staff-risk-pill staff-risk-pill--critical';
                    } else if (vent.risk_level === 'HIGH') {
                        bgColor = 'bg-[#FFFEFC] hover:bg-[#F7FAF8] border-l-4 border-l-[#B85D0C] relative';
                        badgeClass = 'staff-risk-pill staff-risk-pill--high';
                    } else if (vent.risk_level === 'MEDIUM') {
                        bgColor = 'bg-[#FFFEFC] hover:bg-[#F7FAF8] border-l-4 border-l-[#2558A8]';
                        badgeClass = 'staff-risk-pill staff-risk-pill--medium';
                    } else {
                        bgColor = 'bg-[#FFFEFC] hover:bg-[#F7FAF8] border-l-4 border-l-[#1B6B3D]';
                        badgeClass = 'staff-risk-pill staff-risk-pill--low';
                    }

                    // Status formatting
                    const isResolved = isVentResolvedStatus(vent.status);
                    const statusColor = isResolved ? 'text-[#165932] bg-[#ECF7F0] border border-[#BFE2CC]' : 'text-[#43544A] bg-[#F1F4EF] border border-[#DCE4DE]';
                    const urgencyCue = getVentUrgencyCue(vent.risk_level, isResolved, vent.trajectory);

                    // Formatting dates with day name for Philippine context
                    const dateObj = parsePHDate(vent.created_at);
                    const timeStr = formatPHDate(dateObj, { hour: '2-digit', minute: '2-digit' });
                    const dayName = formatPHDate(dateObj, { weekday: 'short' });
                    const dateStr = formatPHDate(dateObj, { month: 'short', day: 'numeric' });
                    const elapsedCaption = formatVentElapsedCaption(dateObj, isResolved, nowMs);
                    const elapsedClass = isResolved
                        ? 'text-[#5A6D62]'
                        : (vent.risk_level === 'CRITICAL'
                            ? 'text-[#A62620] font-semibold'
                            : (vent.risk_level === 'HIGH' ? 'text-[#9A4D09] font-semibold' : 'text-[#5A6D62]'));

                    // Animation delay for new loads
                    const animDelay = isFirstLoadVents ? `style="animation-delay: ${index * 0.05}s"` : '';
                    const animClass = isFirstLoadVents ? 'animate-slide-up opacity-0' : '';

                    const contactDetails = `                                        ${vent.adviser_name ? `<span class="text-xs text-[#43544A] font-semibold block mb-1">Adviser: <span class="font-normal text-[#43544A]">${escapeHtml(vent.adviser_name)}</span></span>` : ''}
                                        ${vent.parent_phone ? `<span class="text-xs text-[#5A6D62] block pt-1 border-t border-[#DCE4DE] mt-1">📞 ${escapeHtml(vent.parent_phone)}</span>` : ''}
                                        ${vent.parent_email ? `<span class="text-xs text-[#5A6D62] block">✉️ ${escapeHtml(vent.parent_email)}</span>` : ''}`;

                    const rawDate = formatPHIsoDate(dateObj);
                    const ventStatus = isResolved ? "resolved" : "unresolved";
                    const studentName = String(vent.name || 'Unknown');
                    const studentInitial = studentName.charAt(0).toUpperCase() || '?';
                    html += `<tr data-entry-id="${vent.id}" data-status="${ventStatus}" data-date="${rawDate}" data-risk="${escapeHtml(vent.risk_level)}" data-submitted-ms="${dateObj.getTime()}" class="transition-colors duration-150 ${bgColor} ${animClass}" ${animDelay}>
                            <td data-label="Select" class="px-4 py-4 whitespace-nowrap text-center relative z-10">
                                <label class="staff-entry-select"><input type="checkbox" name="vent_ids[]" value="${vent.id}" aria-label="Select entry by ${escapeHtml(studentName)}" class="vent-checkbox rounded border-gray-300 text-primary h-4 w-4"></label>
                            </td>
                            <td data-label="Student" class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center cursor-pointer group" onclick="event.stopPropagation(); openStudentProfile(${vent.user_id})">
                                    <div class="h-8 w-8 rounded-full bg-[#ECF7F0] border border-[#C2D0C6] flex items-center justify-center text-[#1B4D30] font-bold text-xs mr-3 group-hover:bg-[#1B4D30] group-hover:text-white group-hover:border-[#1B4D30] transition-colors">
                                        ${escapeHtml(studentInitial)}
                                    </div>
                                    <div>
                                        <span class="staff-student-name text-sm font-semibold text-[#17231C] block group-hover:text-[#1B4D30] transition-colors hover:underline">${escapeHtml(studentName)}</span>
                                        ${vent.section ? `<span class="text-xs text-[#43544A] font-medium block mt-0.5">Section: <span class="font-normal text-[#5A6D62]">${escapeHtml(vent.section)}</span></span>` : ''}
                                        ${vent.student_id ? `<span class="staff-student-number">${escapeHtml(vent.student_id)}</span>` : ''}
                                        ${contactDetails.trim() ? `<details class="staff-student-details" onclick="event.stopPropagation()"><summary>Student details</summary><div>${contactDetails}</div></details>` : ''}
                                    </div>
                                </div>
                            </td>
                            <td data-label="NLP Extract" class="px-6 py-4 cursor-pointer group" onclick="openVentModal(${vent.id})">
                                <p class="text-sm text-[#314238] line-clamp-2">"${escapeHtml(textSnippet)}"</p>
                                ${previewMeta.length > 0 ? `<p class="text-xs text-[#43544A] font-medium mt-1">${escapeHtml(previewMeta.join(' · '))}</p>` : ''}
                            </td>
                            <td data-label="Risk Indicator" class="px-6 py-4 whitespace-nowrap text-center">
                                ${(() => {
                                    let s = vent.risk_percent;
                                    let s_float = parseFloat(s);

                                    // Fallback UI mapping for legacy database records (decimals)
                                    if (Math.abs(s_float) <= 1 && s_float !== 0 && s.toString().indexOf('.') !== -1) {
                                        // Legacy: -1 was bad, 1 was good
                                        // Convert to new Threat Percentage where 100 is bad, 1 is good
                                        s = Math.round(((1.0 - s_float) / 2.0) * 99) + 1;
                                    } else {
                                        s = Math.round(s_float);
                                    }

                                    // Align score pill styling with canonical clinical risk bands
                                    const level = (vent.risk_level || '').toUpperCase();
                                    let c = 'text-[#165932] bg-[#ECF7F0] border-[#BFE2CC]';
                                    if (level === 'CRITICAL' || (!level && s >= 86)) {
                                        c = 'text-[#A62620] bg-[#FDF1F0] border-[#F1C4C1]';
                                    } else if (level === 'HIGH' || (!level && s >= 61)) {
                                        c = 'text-[#9A4D09] bg-[#FEF5EB] border-[#F2D2AE]';
                                    } else if (level === 'MEDIUM' || (!level && s >= 31)) {
                                        c = 'text-[#1F4B91] bg-[#EFF5FC] border-[#C3D7F2]';
                                    }
                                    return `<span class="text-xs font-bold tabular-nums border ${c} px-2.5 py-1 rounded-lg min-w-[3.25rem] inline-block">${s}%</span>`;
                                })()}
                            </td>
                            <td data-label="Threat Level" class="px-6 py-4 whitespace-nowrap text-center">
                                <span class="${badgeClass}">
                                    ${escapeHtml(vent.risk_level)}
                                </span>
                                <span class="block text-xs mt-1 ${urgencyCue.cls}">${escapeHtml(urgencyCue.label)}</span>
                            </td>
                            <td data-label="Timestamp" class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-semibold text-gray-800">${timeStr}</div>
                                <div class="text-xs text-gray-600">${dayName}, ${dateStr}</div>
                                <div class="text-[11px] mt-0.5 ${elapsedClass}" data-vent-elapsed="1" data-created-at="${escapeHtml(vent.created_at || '')}" data-resolved="${isResolved ? '1' : '0'}">${escapeHtml(elapsedCaption)}</div>
                            </td>
                            <td data-label="Action" class="px-6 py-4 whitespace-nowrap text-center">
                                <div class="staff-action-row">
                                <button type="button" class="staff-review-button" onclick="openVentModal(${vent.id})">Review entry</button>
                                <details class="staff-entry-actions">
                                    <summary aria-label="More actions for entry by ${escapeHtml(studentName)}"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="5" cy="12" r="1.7"/><circle cx="12" cy="12" r="1.7"/><circle cx="19" cy="12" r="1.7"/></svg></summary>
                                    <div class="staff-entry-action-menu">
                                ${!vent.resolution_status && !showArchivedVents ? `
                                    <button type="button" onclick="openVentResolution(${vent.id})" class="w-full text-xs font-semibold text-primary bg-primary/10 hover:bg-primary/20 px-3 py-2 rounded-md transition-colors">
                                        ${isResolved ? 'Record outcome' : 'Close vent'}
                                    </button>
                                ` : (!showArchivedVents ? `
                                    <span class="block w-full text-center text-xs font-semibold px-3 py-2 rounded-md ${statusColor}">${escapeHtml(vent.resolution_status || 'Reviewed')}</span>
                                    <form action="<?= base_url('admin/vent/undo/') ?>${vent.id}" method="POST" class="block w-full">
                                        <?= csrf_field() ?>
                                        <button type="submit" onclick="return confirm('Undo this resolution and return the vent to pending?');" class="w-full text-center text-xs font-semibold text-amber-800 bg-amber-50 hover:bg-amber-100 border border-amber-200 px-3 py-1.5 rounded-md transition-colors">
                                            Undo
                                        </button>
                                    </form>
                                ` : '')}

                                ${showArchivedVents ? `
                                <form action="<?= base_url('admin/vent/restore/') ?>${vent.id}" method="POST" class="block w-full">
                                    <?= csrf_field() ?>
                                    <button type="submit" onclick="return confirm('Restore this vent to the active dashboard?');" class="w-full text-xs font-semibold text-blue-700 bg-blue-50 hover:bg-blue-100 px-3 py-1.5 rounded-md transition-colors">
                                        ⟲ Unarchive
                                    </button>
                                </form>
                                ` : `
                                <form action="<?= base_url('admin/vent/delete/') ?>${vent.id}" method="POST" class="block w-full">
                                    <?= csrf_field() ?>
                                    <button type="submit" onclick="return confirm('Archive this vent?');" class="w-full text-xs font-semibold text-gray-600 bg-gray-50 hover:bg-gray-100 px-3 py-1.5 rounded-md transition-colors">
                                        Archive
                                    </button>
                                </form>
                                `}
                                    </div>
                                </details>
                                </div>
                            </td>
                        </tr>`;
                });
            }

            refreshTable('ventsTableBody', html);
            updateVentsUrgentSummary(data);
            isFirstLoadVents = false;
            toggleDeleteBtn('.vent-checkbox', '.delete-btn-vents');
            applyVentsFilter();
        }

        function fetchLiveVents() {
            if (!document.getElementById('ventsTableBody') && !document.getElementById('riskPieChart')) return;
            const requestVersion = ++ventsRequestVersion;
            const archived = showArchivedVents;
            ventsRequest = $.ajax({
                url: API_URL + (archived ? "?archived=1" : ""),
                dataType: 'json',
                success: function (data) {
                    if (requestVersion !== ventsRequestVersion || archived !== showArchivedVents) return;
                    const feedStatus = document.getElementById('feedUpdatedAt');
                    if (feedStatus) feedStatus.textContent = 'Updated ' + formatPHDate(new Date(), { hour: '2-digit', minute: '2-digit' });
                    let currentDataString = JSON.stringify(data);
                    if (currentDataString === previousVentsDataString) {
                        refreshVentElapsedLabels();
                        if ($('#filterWaitingVents').is(':enabled') && Number($('#filterWaitingVents').val()) > 0) {
                            applyVentsFilter();
                        }
                        return;
                    }
                    previousVentsDataString = currentDataString;
                    window.latestVentsData = data;
                    if (!document.getElementById('ventsTableBody')) {
                        updateCharts(data);
                        return;
                    }

                    renderVentsTable(data);
                    updateCharts(data);
                },
                error: function (xhr) {
                    if (requestVersion !== ventsRequestVersion || archived !== showArchivedVents) return;
                    const feedStatus = document.getElementById('feedUpdatedAt');
                    if (feedStatus) feedStatus.textContent = xhr.status === 401 ? 'Session expired — sign in again' : 'Could not refresh entries';
                    if (xhr.status === 401) {
                        console.warn('Session expired. Please refresh and log in again.');
                    } else {
                        console.error("Vents API Error:", xhr.responseText);
                    }
                }
            });
        }

        // Incident Reports Polling
        const INCIDENTS_API_URL = "<?= base_url('admin/api/incidents') ?>";
        let previousIncidentsDataString = "";

        const restrictionsButton = document.getElementById('reportingRestrictionsButton');
        const restrictionsPanel = document.getElementById('reportingRestrictions');
        const restrictionsStatus = document.getElementById('reportingRestrictionsStatus');
        const restrictedStudentsList = document.getElementById('restrictedStudentsList');
        let previousRestrictionsDataString = "";
        const nativeRestrictionsPopover = typeof restrictionsPanel?.showPopover === 'function';

        function closeReportingRestrictions() {
            if (nativeRestrictionsPopover) {
                restrictionsPanel.hidePopover();
            } else {
                restrictionsPanel.classList.remove('is-open');
                restrictionsButton.setAttribute('aria-expanded', 'false');
            }
        }

        if (restrictionsPanel && !nativeRestrictionsPopover) {
            restrictionsButton.setAttribute('aria-controls', restrictionsPanel.id);
            restrictionsButton.setAttribute('aria-expanded', 'false');
            restrictionsButton.addEventListener('click', () => {
                const opened = restrictionsPanel.classList.toggle('is-open');
                restrictionsButton.setAttribute('aria-expanded', String(opened));
            });
            document.addEventListener('click', event => {
                if (!event.target.closest('#reportingRestrictions, #reportingRestrictionsButton, [data-restriction-shortcut]')) {
                    closeReportingRestrictions();
                }
            });
            document.addEventListener('keydown', event => {
                if (event.key === 'Escape' && restrictionsPanel.classList.contains('is-open')) {
                    closeReportingRestrictions();
                    restrictionsButton.focus();
                }
            });
        }

        function renderReportingRestrictions(students) {
            const snapshot = JSON.stringify(students);
            if (snapshot === previousRestrictionsDataString) return;
            previousRestrictionsDataString = snapshot;

            restrictionsStatus.textContent = students.length ? '' : 'No students have restricted reporting.';
            restrictionsStatus.hidden = students.length > 0;
            restrictedStudentsList.hidden = students.length === 0;
            document.getElementById('reportingRestrictionsCount').textContent = ' (' + students.length + ')';
            const template = document.getElementById('restrictedStudentTemplate');
            const focusedRow = document.activeElement.closest('[data-restricted-student]');
            const focusedId = focusedRow?.dataset.restrictedStudent;
            const focusedOnRestore = document.activeElement.type === 'submit';
            restrictedStudentsList.replaceChildren(...students.map(student => {
                const id = Number(student.id);
                const row = template.content.firstElementChild.cloneNode(true);
                const name = student.name || 'Student #' + id;
                const strikes = Number(student.strike_count);
                row.dataset.restrictedStudent = id;
                const nameButton = row.querySelector('[data-student-name]');
                nameButton.textContent = name;
                nameButton.addEventListener('click', () => {
                    closeReportingRestrictions();
                    openStudentProfile(id);
                });
                row.querySelector('[data-strike-count]').textContent =
                    strikes + (strikes === 1 ? ' active false-report strike' : ' active false-report strikes');
                const form = row.querySelector('form');
                form.action = "<?= base_url('admin/students/') ?>" + id + '/reporting-lock';
                form.addEventListener('submit', event => {
                    if (!window.confirm('Restore bullying report access for ' + name + '? This allows the student to submit bullying reports again.')) {
                        event.preventDefault();
                    }
                });
                return row;
            }));
            if (focusedId) {
                const row = restrictedStudentsList.querySelector('[data-restricted-student="' + focusedId + '"]');
                const focusTarget = row?.querySelector(focusedOnRestore ? 'button[type="submit"]' : '[data-student-name]');
                (focusTarget || restrictionsButton).focus({ preventScroll: true });
            }
        }

        document.getElementById('incidentsTableBody')?.addEventListener('click', event => {
            const shortcut = event.target.closest('[data-restriction-shortcut]');
            if (!shortcut) return;

            restrictionsButton.scrollIntoView({ block: 'nearest' });
            if (nativeRestrictionsPopover) {
                restrictionsPanel.showPopover({ source: shortcut });
            } else {
                restrictionsPanel.classList.add('is-open');
                restrictionsButton.setAttribute('aria-expanded', 'true');
            }
            const row = restrictedStudentsList.querySelector('[data-restricted-student="' + shortcut.dataset.restrictionShortcut + '"]');
            (row?.querySelector('[data-student-name]') || restrictionsPanel).focus();
        });

        function fetchLiveIncidents() {
            if (!document.getElementById('incidentsTableBody')) return;
            const requestVersion = ++incidentsRequestVersion;
            const archived = showArchivedIncidents;
            $.ajax({
                url: INCIDENTS_API_URL,
                data: { archived: archived ? '1' : '0', include_reporting_restrictions: '1' },
                dataType: 'json',
                success: function (feed) {
                    if (requestVersion !== incidentsRequestVersion || archived !== showArchivedIncidents) return;
                    renderReportingRestrictions(feed.restricted_students);
                    const data = feed.incidents;
                    let currentDataString = JSON.stringify(data);
                    if (currentDataString === previousIncidentsDataString) return;
                    previousIncidentsDataString = currentDataString;

                    let html = '';
                    window.incidentsDataMap = {};

                    if (data.length === 0) {
                        html = `<tr><td colspan="8" class="px-6 py-8 text-center text-gray-600">No incident reports available.</td></tr>`;
                    } else {
                        data.forEach((incident, index) => {
                            window.incidentsDataMap[incident.id] = incident;
                            const rawDescription = String(incident.description || '');
                            let textSnippet = rawDescription.length > 55 ? rawDescription.substring(0, 55) + '...' : rawDescription;
                            let statusBadge = '';
                            let isPending = incident.status === 'pending_review';
                            let isVerified = incident.status === 'verified';
                            let isConfirmedFalse = incident.status === 'confirmed_false';
                            let isUnverified = incident.status === 'closed_unverified';
                            let isRejected = isConfirmedFalse || isUnverified || incident.status === 'rejected_fake';
                            const rejectionLabel = isConfirmedFalse ? 'Confirmed false' : (isUnverified ? 'Closed as unverified' : 'Earlier rejection');
                            let isResolved = incident.status === 'resolved' || incident.status === 'Resolved';
                            let reporterLocked = Number(incident.reporter_is_locked) === 1;
                            let reporterStrikes = Number(incident.reporter_strike_count || 0);

                            if (isVerified) {
                                statusBadge = `<span class="staff-risk-pill staff-risk-pill--low mx-auto">Verified</span>`;
                            } else if (isRejected) {
                                statusBadge = `<span class="staff-risk-pill staff-risk-pill--critical mx-auto">${rejectionLabel}</span>`;
                            } else if (isResolved) {
                                statusBadge = `<span class="staff-risk-pill staff-risk-pill--low mx-auto">Resolved</span>`;
                            } else {
                                statusBadge = `<span class="staff-risk-pill staff-risk-pill--high mx-auto">Pending Review</span>`;
                            }

                            let reporterName = incident.name ? incident.name : 'Anonymous';
                            let perpetratorName = incident.perpetrator_name ? incident.perpetrator_name : 'Unknown';
                            let victimSubtitle = (incident.reporter_type === 'bystander' && incident.victim_name)
                                ? `<span class="text-xs text-gray-500 block mt-0.5">Targeted: ${escapeHtml(incident.victim_name)}</span>`
                                : '';
                            let lockBadges = '';
                            if (reporterLocked && incident.reporter_id) {
                                lockBadges += `<button type="button" aria-controls="reportingRestrictions" data-restriction-shortcut="${Number(incident.reporter_id)}" class="mt-1 inline-flex items-center px-2 py-1 rounded text-[11px] font-semibold bg-red-50 text-red-800 border border-red-200 hover:bg-red-100">Reporting restricted</button>`;
                            }
                            if (!reporterLocked && reporterStrikes > 0) {
                                lockBadges += `<span class="mt-1 ml-1 inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-[#FEF5EB] text-[#9A4D09] border border-[#F2D2AE]">${reporterStrikes}/3 strikes</span>`;
                            }

                            const dateObj = parsePHDate(incident.created_at);
                            const dayName = formatPHDate(dateObj, { weekday: 'short' });
                            const dateStr = dayName + ', ' + formatPHDate(dateObj, { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' });

                            let bgColor = isPending ? 'bg-[#FFFEFC] hover:bg-[#F7FAF8] border-l-4 border-l-[#B85D0C]' : (isRejected ? 'bg-[#FFFEFC] hover:bg-[#F7FAF8] border-l-4 border-l-[#C4322B]' : 'bg-[#FFFEFC] hover:bg-[#F7FAF8] border-l-4 border-l-[#1B6B3D]');

                            let evidenceBadge = incident.evidence_file ? `<span class="mt-1 inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-semibold bg-[#EFF5FC] text-[#1F4B91] border border-[#C3D7F2]">📎 Evidence Attached</span>` : '';

                            const rawDate = formatPHIsoDate(dateObj);
                            const incidentStatus = isResolved ? "resolved" : (isRejected ? "rejected" : "unresolved");
                            html += `<tr data-entry-id="${incident.id}" data-status="${incidentStatus}" data-date="${rawDate}" class="transition-colors duration-200 ${bgColor}">
                            <td data-label="Select" class="px-3 py-3.5 text-center">
                                <input type="checkbox" name="incident_ids[]" value="${incident.id}" class="incident-checkbox rounded border-gray-300 text-primary h-4 w-4">
                            </td>
                            <td data-label="Date" class="px-3 py-3.5 xl:px-4 whitespace-nowrap text-sm text-gray-600">${dateStr}</td>
                            <td data-label="Reporter" class="px-3 py-3.5 xl:px-4">
                                <div ${incident.reporter_id ? `class="cursor-pointer group" onclick="event.stopPropagation(); openStudentProfile(${Number(incident.reporter_id)})"` : ''}>
                                    <span class="text-sm font-medium text-gray-900 block ${incident.reporter_id ? 'group-hover:text-primary transition-colors hover:underline' : ''}">${escapeHtml(reporterName)}</span>
                                    ${incident.parent_phone ? `<span class="text-xs text-gray-600 block whitespace-nowrap mt-0.5">📞 ${escapeHtml(incident.parent_phone)}</span>` : ''}
                                    ${incident.parent_email ? `<span class="text-xs text-gray-600 block break-words">✉️ ${escapeHtml(incident.parent_email)}</span>` : ''}
                                </div>
                                ${lockBadges ? `<div class="flex flex-wrap items-center gap-1">${lockBadges}</div>` : ''}
                            </td>
                            <td data-label="Person named" class="px-3 py-3.5 xl:px-4 text-sm text-gray-800">
                                ${incident.bully_student_id ? `<button type="button" onclick="event.stopPropagation(); openStudentProfile(${Number(incident.bully_student_id)})" class="text-left font-medium text-gray-900 hover:text-primary hover:underline">${escapeHtml(perpetratorName)}</button>` : escapeHtml(perpetratorName)}
                                ${victimSubtitle}
                            </td>
                            <td data-label="Type" class="px-3 py-3.5 xl:px-4 text-sm text-gray-600 font-semibold">
                                ${incident.reporter_type === 'bystander' ? 'Bystander Report' : 'Bullying Report'}
                                ${evidenceBadge ? '<br>' + evidenceBadge : ''}
                            </td>
                            <td data-label="Description" class="px-3 py-3.5 xl:px-4 min-w-[160px] max-w-[240px] cursor-pointer group" onclick="openIncidentModal(${incident.id})">
                                <p class="text-sm text-gray-600 italic line-clamp-2">"${escapeHtml(textSnippet)}"</p>
                                <span class="text-xs text-[#2558A8] font-semibold mt-1 inline-block opacity-0 group-hover:opacity-100 transition-opacity">Read full ↗</span>
                            </td>
                            <td data-label="Status" class="px-3 py-3.5 xl:px-4 whitespace-nowrap text-center">${statusBadge}</td>
                            <td data-label="Action" class="px-3 py-3.5 xl:px-4 text-center">
                                <div class="flex flex-col gap-2 min-w-[150px]">
                                ${isPending && !showArchivedIncidents ? `
                                    <form action="<?= base_url('admin/incident/verify/') ?>${incident.id}" method="POST">
                                        <?= csrf_field() ?>
                                        <button type="submit" onclick="return confirm('VERIFY this report and send automated SMS & Email alerts to parents?');" class="w-full text-xs font-bold leading-snug text-white bg-primary hover:bg-primary-darker px-3 py-2 rounded-lg transition-colors shadow-sm">
                                            ✓ Verify & Alert Parents
                                        </button>
                                    </form>
                                    <form action="<?= base_url('admin/incident/reject/') ?>${incident.id}" method="POST">
                                        <?= csrf_field() ?>
                                        <button type="submit" name="outcome" value="closed_unverified" onclick="return confirm('Close this report as unverified? No strike will be added and no guardian alert will be attempted.');" class="w-full text-xs font-semibold text-gray-700 bg-gray-50 hover:bg-gray-100 px-3 py-2 rounded-lg border border-gray-300">
                                            Close as unverified
                                        </button>
                                        <button type="submit" name="outcome" value="confirmed_false" onclick="return confirm('Confirm only if your investigation established that the reporter knowingly filed a false report. This adds a strike and may notify a guardian or suspend reporting. Continue?');" class="mt-2 w-full text-xs font-semibold text-red-700 bg-red-50 hover:bg-red-100 px-3 py-2 rounded-lg border border-red-200">
                                            Confirm false report
                                        </button>
                                    </form>
                                ` : ''}
                                ${isVerified && !showArchivedIncidents ? `
                                    <form action="<?= base_url('admin/incident/resolve/') ?>${incident.id}" method="POST">
                                        <?= csrf_field() ?>
                                        <button type="submit" onclick="return confirm('Close this individual report after completing the necessary follow-up? The student will see Closed by counselor. Other reports and the overall student case will stay unchanged.');" class="w-full text-xs font-semibold text-white bg-[#235D3A] hover:bg-[#1b492d] px-3 py-2 rounded-lg min-h-[44px]">
                                            Close report
                                        </button>
                                    </form>
                                    <span class="text-xs font-semibold px-3 py-2 rounded-lg text-[#235D3A] bg-[#235D3A]/10 border border-[#235D3A]/20 flex items-center justify-center gap-1.5 w-full">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                        Alerts Sent
                                    </span>
                                    <form action="<?= base_url('admin/incident/undo/') ?>${incident.id}" method="POST">
                                        <?= csrf_field() ?>
                                        <button type="submit" onclick="return confirm('Undo verification and reset to Pending Review? (Note: alerts already sent cannot be unsent)');" class="w-full text-xs font-semibold text-[#43544A] hover:text-[#9A4D09] bg-[#F1F4EF] hover:bg-[#FEF5EB] px-2.5 py-1.5 rounded-lg transition-colors border border-[#C2D0C6] hover:border-[#F2D2AE]">
                                            ↩ Undo decision
                                        </button>
                                    </form>
                                ` : ''}
                                ${isRejected && !showArchivedIncidents ? `
                                    <span class="text-xs font-semibold px-3 py-2 rounded-lg text-[#A62620] bg-[#FDF1F0] border border-[#F1C4C1] flex items-center justify-center gap-1 w-full">
                                        ${isConfirmedFalse ? 'Strike recorded' : (isUnverified ? 'No strike or alert' : 'Earlier review outcome')}
                                    </span>
                                    <form action="<?= base_url('admin/incident/undo/') ?>${incident.id}" method="POST">
                                        <?= csrf_field() ?>
                                        <button type="submit" onclick="return confirm('Reset this report to Pending Review? Undoing a confirmed false report removes its strike and may lift an automatic reporting restriction.');" class="w-full text-xs font-semibold text-[#43544A] hover:text-[#9A4D09] bg-[#F1F4EF] hover:bg-[#FEF5EB] px-2.5 py-1.5 rounded-lg transition-colors border border-[#C2D0C6] hover:border-[#F2D2AE]">
                                            ↩ Undo decision
                                        </button>
                                    </form>
                                ` : ''}
                                ${isResolved && !showArchivedIncidents ? `
                                    <span class="text-xs font-semibold px-3 py-2 rounded-lg text-[#235D3A] bg-[#235D3A]/10 border border-[#235D3A]/20 flex items-center justify-center gap-1.5 w-full">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                        Resolved
                                    </span>
                                ` : ''}
                                <hr class="border-gray-200 my-0.5">

                                ${showArchivedIncidents ? `
                                <form action="<?= base_url('admin/incident/restore/') ?>${incident.id}" method="POST">
                                    <?= csrf_field() ?>
                                    <button type="submit" onclick="return confirm('Restore this incident report to the active dashboard?');" class="w-full text-xs font-semibold text-blue-700 bg-blue-50 hover:bg-blue-100 px-3 py-1.5 rounded-lg transition-colors">
                                        ⟲ Unarchive
                                    </button>
                                </form>
                                ` : `
                                <form action="<?= base_url('admin/incident/delete/') ?>${incident.id}" method="POST">
                                    <?= csrf_field() ?>
                                    <button type="submit" onclick="return confirm('Archive this incident report?');" class="incident-archive-btn w-full text-xs font-semibold text-gray-500 hover:text-gray-600 bg-gray-50 hover:bg-gray-100 px-3 py-1.5 rounded-lg transition-colors">
                                        Archive
                                    </button>
                                </form>
                                `}
                                </div>
                            </td>
                        </tr>`;
                        });
                    }

                    refreshTable('incidentsTableBody', html);

                    toggleDeleteBtn('.incident-checkbox', '.delete-btn-incidents');
                    applyIncidentsFilter();

                },
                error: function (xhr) {
                    if (requestVersion !== incidentsRequestVersion || archived !== showArchivedIncidents) return;
                    if (!previousRestrictionsDataString) {
                        restrictionsStatus.textContent = 'Could not load reporting restrictions. Retrying automatically.';
                    }
                    if (xhr.status === 401) {
                        console.warn('Session expired. Please refresh and log in again.');
                    } else {
                        console.error("Incidents API Error:", xhr.responseText);
                    }
                }
            });
        }

        // Alert Logs Polling
        const ALERTS_API_URL = "<?= base_url('admin/api/alerts') ?>";
        let previousAlertsDataString = "";

        /**
         * Collapse table body to `maxRows` visible rows.
         * Appends a sticky toggle row. colSpan = number of <th> columns.
         */
        function collapseRows(tbodyId, maxRows, colSpan, sectionId) {
            const tbody = document.getElementById(tbodyId);
            if (!tbody) return;
            // Remove any previous toggle rows
            tbody.querySelectorAll('.show-all-row').forEach(r => r.remove());
            tbody.querySelectorAll('tr.tbl-row-hidden').forEach(r => r.classList.remove('tbl-row-hidden'));

            const rows = Array.from(tbody.querySelectorAll('tr:not(.show-all-row)')).filter(row => !row.hidden);
            if (rows.length <= maxRows) return; // nothing to collapse

            let expanded = tbody.dataset.expanded === 'true';

            rows.forEach((r, i) => {
                if (i >= maxRows) r.classList.toggle('tbl-row-hidden', !expanded);
            });

            const toggleRow = document.createElement('tr');
            toggleRow.className = 'show-all-row bg-gray-50 hover:bg-gray-100 transition-colors';
            toggleRow.innerHTML = `<td colspan="${colSpan}" class="px-6 py-3 text-center">
                <button class="text-xs font-bold text-[#235D3A] flex items-center gap-1.5 mx-auto" id="toggle-${tbodyId}">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    ${expanded ? 'Collapse' : 'Show all ' + rows.length + ' records'}
                </button>
            </td>`;
            tbody.appendChild(toggleRow);

            toggleRow.querySelector('button').addEventListener('click', function () {
                expanded = !expanded;
                tbody.dataset.expanded = String(expanded);
                rows.forEach((r, i) => {
                    if (i >= maxRows) r.classList.toggle('tbl-row-hidden', !expanded);
                });
                this.innerHTML = expanded
                    ? `<svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/></svg> Collapse`
                    : `<svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg> Show all ${rows.length} records`;
                if (!expanded && sectionId) {
                    document.getElementById(sectionId)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        }

        function fetchAlertLogs() {
            if (!document.getElementById('alertsTableBody')) return;
            $.ajax({
                url: ALERTS_API_URL,
                cache: false,
                dataType: 'json',
                success: function (data) {
                    let currentDataString = JSON.stringify(data);
                    if (currentDataString === previousAlertsDataString) return;
                    previousAlertsDataString = currentDataString;

                    let html = '';
                    window.alertsDataMap = {};

                    if (data.length === 0) {
                        html = `<tr><td colspan="4" class="px-6 py-8 text-center text-gray-600">No automated alerts have been sent yet.</td></tr>`;
                    } else {
                        data.forEach((alert, index) => {
                            window.alertsDataMap[index] = alert;
                            let badgeClass = alert.type.includes('SMS') ? 'bg-blue-100 text-blue-700 border-blue-200' : 'bg-purple-100 text-purple-700 border-purple-200';
                            let icon = alert.type.includes('SMS') ? '📱' : '✉️';
                            let stateHtml = '';
                            if (alert.state) {
                                const isOk = alert.state === 'Queued' || alert.state === 'Sent';
                                const stateCls = isOk
                                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                    : 'bg-amber-50 text-amber-700 border-amber-200';
                                stateHtml = `<span class="ml-1.5 px-2 py-0.5 inline-flex text-[11px] leading-4 font-semibold rounded border ${stateCls}">${escapeHtml(alert.state)}</span>`;
                            }

                            const dateObj = parsePHDate(alert.timestamp);
                            const dayName = formatPHDate(dateObj, { weekday: 'short' });
                            const dateStr = dayName + ', ' + formatPHDate(dateObj, { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' });

                            html += `<tr class="transition-colors duration-200 bg-white hover:bg-gray-50">
                                <td data-label="Timestamp" class="px-6 py-4 whitespace-nowrap text-sm text-gray-600 font-medium">${dateStr}</td>
                                <td data-label="Method" class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2.5 py-1 inline-flex text-xs leading-5 font-bold rounded-md border ${badgeClass}">
                                        ${icon} ${escapeHtml(alert.type)}
                                    </span>${stateHtml}
                                </td>
                                <td data-label="Recipient" class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-gray-800">${escapeHtml(alert.recipient)}</td>
                                <td data-label="Payload / Message" class="px-6 py-4 cursor-pointer group" onclick="openAlertModal(${index})">
                                    <p class="text-sm text-gray-600 line-clamp-2 italic">"${escapeHtml(alert.message)}"</p>
                                    <span class="text-xs text-[#2558A8] font-semibold mt-1 inline-block opacity-0 group-hover:opacity-100 transition-opacity">View payload ↗</span>
                                </td>
                            </tr>`;
                        });
                    }
                    document.getElementById('alertsTableBody').innerHTML = html;
                    const countEl = document.getElementById('alertsCountText');
                    if (countEl) {
                        countEl.textContent = data.length === 0
                            ? 'No recorded notification attempts yet'
                            : `Showing ${data.length} recorded alert log${data.length === 1 ? '' : 's'}`;
                    }
                },
                error: function (xhr) {
                    console.error("Alerts API Error:", xhr.responseText);
                    const countEl = document.getElementById('alertsCountText');
                    if (countEl) {
                        countEl.textContent = 'Unable to load delivery logs';
                    }
                }
            });
        }

        function openDetailModal(type, sender, timeStr, fullText, badgeText, badgeClass) {
            document.getElementById('modalFollowUpContext')?.remove();
            document.getElementById('modalStudentFeelings')?.remove();
            document.getElementById('modalQuestionnaires')?.remove();
            document.getElementById('modalGuardianHold')?.remove();
            document.getElementById('modalClarifications')?.remove();
            document.getElementById('screeningExplanation')?.remove();
            document.getElementById('modalTitle').innerText = type;
            document.getElementById('modalSender').innerText = sender;
            document.getElementById('modalTime').innerText = timeStr;
            document.getElementById('modalContent').innerText = fullText;

            if (document.getElementById('modalEvidenceContainer')) {
                document.getElementById('modalEvidenceContainer').classList.add('hidden');
                const videoPreview = document.getElementById('evidenceVideoPreview');
                if (videoPreview) videoPreview.pause();
            }

            const badge = document.getElementById('modalBadge');
            badge.innerText = badgeText;
            badge.className = `inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold tracking-wide mb-2 border ${badgeClass}`;

            const modal = document.getElementById('detailModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');

            // Subtle pop animation
            const modalBox = document.getElementById('detailModalCard');
            modalBox?.animate([{ opacity: 0, transform: 'scale(0.97)' }, { opacity: 1, transform: 'scale(1)' }], { duration: 180, fill: 'forwards', easing: 'ease-out' });
        }

        function closeDetailModal() {
            const videoPreview = document.getElementById('evidenceVideoPreview');
            if (videoPreview) {
                try { videoPreview.pause(); } catch (e) {}
            }
            document.getElementById('detailModal').classList.add('hidden');
            document.getElementById('detailModal').classList.remove('flex');
        }

        function openVentModal(id) {
            const vent = window.ventsDataMap[id];
            if (!vent) return;
            const dateObj = parsePHDate(vent.created_at);
            const timeStr = formatPHDate(dateObj, { hour: '2-digit', minute: '2-digit' });
            const dateStr = formatPHDate(dateObj, { weekday: 'long', month: 'short', day: 'numeric' });
            const isResolved = isVentResolvedStatus(vent.status);
            const elapsedNote = formatVentElapsedCaption(dateObj, isResolved);

            let senderInfo = vent.name || 'Anonymous';
            if (vent.section) senderInfo += `\nSection: ${vent.section}`;
            if (vent.adviser_name) senderInfo += `\nAdviser: ${vent.adviser_name}`;

            const badgeClass = vent.risk_level === 'CRITICAL'
                ? 'bg-[#FDF1F0] text-[#A62620] border-[#F1C4C1]'
                : (vent.risk_level === 'HIGH'
                    ? 'bg-[#FEF5EB] text-[#9A4D09] border-[#F2D2AE]'
                    : (vent.risk_level === 'MEDIUM'
                        ? 'bg-[#EFF5FC] text-[#1F4B91] border-[#C3D7F2]'
                        : 'bg-[#ECF7F0] text-[#165932] border-[#BFE2CC]'));
            openDetailModal('Safe Space Vent Entry', senderInfo, `${dateStr} ${timeStr} · ${elapsedNote}`, vent.raw_text, `Threat Level: ${vent.risk_level}`, badgeClass);
            showScreeningExplanation(vent);
        }

        function openIncidentModal(id) {
            const inc = window.incidentsDataMap[id];
            if (!inc) return;
            const reporter = inc.name || 'Anonymous';
            const perp = inc.perpetrator_name || 'Unknown';
            const dateObj = parsePHDate(inc.created_at);
            const dateStr = formatPHDate(dateObj, { weekday: 'long', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' });
            let statusLabel = 'Pending Review';
            let badgeClass = 'bg-yellow-100 text-yellow-800 border-yellow-200';
            if (inc.status === 'resolved' || inc.status === 'Resolved') {
                statusLabel = 'Resolved';
                badgeClass = 'bg-green-100 text-green-700 border-green-200';
            } else if (inc.status === 'verified') {
                statusLabel = 'Verified';
                badgeClass = 'bg-emerald-100 text-emerald-700 border-emerald-200';
            } else if (inc.status === 'confirmed_false') {
                statusLabel = 'Confirmed false';
            } else if (inc.status === 'closed_unverified') {
                statusLabel = 'Closed as unverified';
            } else if (inc.status === 'rejected_fake') {
                statusLabel = 'Earlier rejection';
                badgeClass = 'bg-red-100 text-red-700 border-red-200';
            }
            const senderLines = [`Reporter: ${reporter}`];
            if (inc.reporter_type === 'bystander' && inc.victim_name) {
                senderLines.push(`Targeted Student: ${inc.victim_name}`);
            }
            senderLines.push(`Person Named: ${perp}`);
            if (Number(inc.reporter_is_locked) === 1) {
                senderLines.push('Reporting Status: Locked');
            }

            openDetailModal('Bullying Incident Report', senderLines.join('\n'), dateStr, inc.description || '', statusLabel, badgeClass);

            if (inc.evidence_file) {
                const evidenceContainer = document.getElementById('modalEvidenceContainer');
                const evidenceLink = document.getElementById('modalEvidenceLink');
                const imgPreview = document.getElementById('evidenceImagePreview');
                const videoPreview = document.getElementById('evidenceVideoPreview');
                const evidenceName = inc.evidence_file.split('/').pop();
                const fileUrl = '<?= base_url('admin/evidence') ?>/' + encodeURIComponent(evidenceName);

                evidenceLink.href = fileUrl;
                evidenceContainer.classList.remove('hidden');

                imgPreview.classList.add('hidden');
                videoPreview.classList.add('hidden');
                videoPreview.pause();
                videoPreview.removeAttribute('src');
                imgPreview.removeAttribute('src');

                const ext = inc.evidence_file.split('.').pop().toLowerCase();
                if (['mp4', 'mov', 'webm', 'avi', 'mkv'].includes(ext)) {
                    videoPreview.src = fileUrl;
                    videoPreview.classList.remove('hidden');
                } else {
                    imgPreview.src = fileUrl;
                    imgPreview.classList.remove('hidden');
                }
            }
        }

        function openAlertModal(index) {
            const alert = window.alertsDataMap[index];
            if (!alert) return;
            const dateObj = parsePHDate(alert.timestamp);
            const dateStr = formatPHDate(dateObj, { weekday: 'long', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' });
            const isSms = alert.type.includes('SMS');
            const badgeClass = isSms ? 'bg-blue-100 text-blue-700 border-blue-200' : 'bg-purple-100 text-purple-700 border-purple-200';
            const icon = isSms ? '📱' : '✉️';

            openDetailModal('Automated Alert Log', alert.recipient, dateStr, alert.message, `${icon} ${alert.type}`, badgeClass);
        }

        function toggleDeleteBtn(checkboxClass, btnSelector) {
            if ($(checkboxClass + ':checked').length > 0) {
                $(btnSelector).removeClass('hidden');
            } else {
                $(btnSelector).addClass('hidden');
            }
        }

        // Initialize First Fetch
        function startVentFeedPolling() {
            function refresh() {
                if (document.hidden || ventsRequest?.state() === 'pending') return;
                fetchLiveVents();
            }

            setInterval(refresh, 3000);
            document.addEventListener('visibilitychange', refresh);
        }

        $(document).ready(function () {
            function visibleVentsCheckboxes() {
                return $('#ventsTableBody tr[data-status]:not([hidden]):not(.tbl-row-hidden) .vent-checkbox');
            }
            function visibleIncidentsCheckboxes() {
                return $('#incidentsTableBody tr[data-status]:not([hidden]):not(.tbl-row-hidden) .incident-checkbox');
            }

            // Checkbox logic — scoped strictly to currently visible rows so filtered bulk actions never touch hidden entries
            $(document).on('change', '#selectAllVents', function () {
                const checked = $(this).prop('checked');
                $('.vent-checkbox').prop('checked', false);
                visibleVentsCheckboxes().prop('checked', checked);
                toggleDeleteBtn('.vent-checkbox', '.delete-btn-vents');
            });
            $(document).on('change', '.vent-checkbox', function () {
                toggleDeleteBtn('.vent-checkbox', '.delete-btn-vents');
                const visible = visibleVentsCheckboxes();
                $('#selectAllVents').prop('checked', visible.length > 0 && visible.filter(':checked').length === visible.length);
            });

            $(document).on('change', '#selectAllIncidents', function () {
                const checked = $(this).prop('checked');
                $('.incident-checkbox').prop('checked', false);
                visibleIncidentsCheckboxes().prop('checked', checked);
                toggleDeleteBtn('.incident-checkbox', '.delete-btn-incidents');
            });
            $(document).on('change', '.incident-checkbox', function () {
                toggleDeleteBtn('.incident-checkbox', '.delete-btn-incidents');
                const visible = visibleIncidentsCheckboxes();
                $('#selectAllIncidents').prop('checked', visible.length > 0 && visible.filter(':checked').length === visible.length);
            });

            const waitingFilter = $('#filterWaitingVents');
            const ventsRefinements = [
                ['filterDateVents', 'ventsFilterDate'],
                ['filterRiskVents', 'ventsFilterRisk'],
                ['filterWaitingVents', 'ventsFilterWaiting']
            ];

            function syncWaitingFilter(status) {
                waitingFilter.prop('disabled', status === 'resolved' || status === 'archived');
            }

            window.applyVentsFilter = function () {
                const searchValue = ($('#searchVents').val() || '').toLowerCase();
                const statusValue = $('#filterStatusVents').val();
                const dateValue = $('#filterDateVents').val();
                const riskValue = $('#filterRiskVents').val();
                const waitingDays = waitingFilter.prop('disabled') ? 0 : (Number(waitingFilter.val()) || 0);
                const waitingCutoff = Date.now() - waitingDays * 86400000;
                const rows = document.querySelectorAll('#ventsTableBody tr[data-status]');
                let matchCount = 0;

                rows.forEach(row => {
                    const matchesSearch = row.textContent.toLowerCase().includes(searchValue);
                    const matchesStatus = statusValue === 'all' || statusValue === 'archived' || row.dataset.status === statusValue;
                    const matchesDate = !dateValue || row.dataset.date === dateValue;
                    const matchesRisk = !riskValue || riskValue === 'all' || row.dataset.risk.toUpperCase() === riskValue;
                    const matchesWaiting = !waitingDays || (row.dataset.status === 'unresolved' && Number(row.dataset.submittedMs) <= waitingCutoff);
                    row.hidden = !(matchesSearch && matchesStatus && matchesDate && matchesRisk && matchesWaiting);
                    row.style.removeProperty('display');
                    if (row.hidden) {
                        const cb = row.querySelector('.vent-checkbox');
                        if (cb) cb.checked = false;
                    } else {
                        matchCount++;
                    }
                });
                const emptyMessage = document.getElementById('ventsNoFilterMatches');
                if (emptyMessage) emptyMessage.hidden = rows.length === 0 || matchCount > 0;
                collapseRows('ventsTableBody', 5, 7, 'section-vents');
                document.querySelectorAll('#ventsTableBody tr.tbl-row-hidden .vent-checkbox').forEach(cb => { cb.checked = false; });
                const visible = visibleVentsCheckboxes();
                $('#selectAllVents').prop('checked', visible.length > 0 && visible.filter(':checked').length === visible.length);
                toggleDeleteBtn('.vent-checkbox', '.delete-btn-vents');
            };

            window.applyIncidentsFilter = function () {
                let searchValue = ($('#searchIncidents').val() || '').toLowerCase();
                let statusValue = $('#filterStatusIncidents').val();
                let dateValue = $('#filterDateIncidents').val();
                const rows = document.querySelectorAll('#incidentsTableBody tr[data-status]');
                let matchCount = 0;

                rows.forEach(row => {
                    let matchesSearch = row.textContent.toLowerCase().indexOf(searchValue) > -1;
                    let matchesStatus = statusValue === 'all' || statusValue === 'archived' || row.getAttribute('data-status') === statusValue;
                    let matchesDate = !dateValue || row.getAttribute('data-date') === dateValue;

                    row.hidden = !(matchesSearch && matchesStatus && matchesDate);
                    row.style.removeProperty('display');
                    if (row.hidden) {
                        const cb = row.querySelector('.incident-checkbox');
                        if (cb) cb.checked = false;
                    } else {
                        matchCount++;
                    }
                });
                const emptyIncidents = document.getElementById('incidentsNoFilterMatches');
                if (emptyIncidents) emptyIncidents.hidden = rows.length === 0 || matchCount > 0;
                collapseRows('incidentsTableBody', 5, 8, 'section-incidents');
                document.querySelectorAll('#incidentsTableBody tr.tbl-row-hidden .incident-checkbox').forEach(cb => { cb.checked = false; });
                const visible = visibleIncidentsCheckboxes();
                $('#selectAllIncidents').prop('checked', visible.length > 0 && visible.filter(':checked').length === visible.length);
                toggleDeleteBtn('.incident-checkbox', '.delete-btn-incidents');
            };

            // Restore filter & sort state from localStorage if exists
            const savedVentsSort = localStorage.getItem('ventsSortOrder');
            if (savedVentsSort === 'urgent' || savedVentsSort === 'newest') {
                $('#sortVents').val(savedVentsSort);
            } else {
                $('#sortVents').val('urgent');
            }
            if (localStorage.getItem('ventsFilterStatus')) $('#filterStatusVents').val(localStorage.getItem('ventsFilterStatus'));
            ventsRefinements.forEach(([id, key]) => {
                const field = $('#' + id);
                const saved = localStorage.getItem(key);
                if (saved) field.val(saved);
                field.on('change', function () {
                    localStorage.setItem(key, this.value);
                    applyVentsFilter();
                });
            });
            syncWaitingFilter($('#filterStatusVents').val());
            document.querySelectorAll('#section-vents [data-quick-options]').forEach(select => {
                select.dispatchEvent(new Event('change', {bubbles: true}));
            });
            if (localStorage.getItem('incidentsFilterStatus')) {
                const incSelect = document.getElementById('filterStatusIncidents');
                if (incSelect) {
                    incSelect.value = localStorage.getItem('incidentsFilterStatus');
                    incSelect.dispatchEvent(new Event('change', {bubbles: true}));
                }
            }
            if (localStorage.getItem('incidentsFilterDate')) $('#filterDateIncidents').val(localStorage.getItem('incidentsFilterDate'));

            $('#sortVents').on('change', function () {
                const mode = $(this).val() === 'newest' ? 'newest' : 'urgent';
                localStorage.setItem('ventsSortOrder', mode);
                if (Array.isArray(window.latestVentsData) && window.latestVentsData.length > 0) {
                    renderVentsTable(window.latestVentsData);
                }
            });
            $('#searchVents').on('input', applyVentsFilter);
            $('#filterStatusVents').on('change', function () {
                let val = $(this).val();
                localStorage.setItem('ventsFilterStatus', val);
                syncWaitingFilter(val);

                if (val === 'archived') {
                    if (!showArchivedVents) toggleVentsView(true);
                    else applyVentsFilter();
                } else {
                    if (showArchivedVents) toggleVentsView(false);
                    else applyVentsFilter();
                }
            });

            $('#searchIncidents').on('input', applyIncidentsFilter);
            $('#filterStatusIncidents').on('change', function () {
                let val = $(this).val();
                localStorage.setItem('incidentsFilterStatus', val);

                if (val === 'archived') {
                    if (!showArchivedIncidents) toggleIncidentsView(true);
                    else applyIncidentsFilter();
                } else {
                    if (showArchivedIncidents) toggleIncidentsView(false);
                    else applyIncidentsFilter();
                }
            });
            $('#filterDateIncidents').on('change', function () {
                localStorage.setItem('incidentsFilterDate', $(this).val());
                applyIncidentsFilter();
            });

            // Fetch immediately upon load for 0-lag experience
            // If localStorage has 'archived' filter, sync bulk action form & view cleanly
            if ($('#filterStatusVents').val() === 'archived') {
                toggleVentsView(true);
            } else {
                fetchLiveVents();
            }
            if ($('#filterStatusIncidents').val() === 'archived') {
                toggleIncidentsView(true);
            } else {
                fetchLiveIncidents();
            }
            fetchAlertLogs();

            // Refresh the current page automatically; no manual pause state.
            if (document.getElementById('ventsTableBody')) {
                startVentFeedPolling();
            } else {
                setInterval(fetchLiveVents, 30000);
            }
            setInterval(fetchLiveIncidents, 30000);
            setInterval(fetchAlertLogs, 30000);


        });

        function submitBulkDeleteVents() {
            const checkboxes = document.querySelectorAll('#ventsTableBody tr[data-status]:not([hidden]):not(.tbl-row-hidden) .vent-checkbox:checked');
            if (checkboxes.length === 0) return;
            const promptText = showArchivedVents
                ? `Restore ${checkboxes.length} selected vent(s) to the active dashboard?`
                : `Archive ${checkboxes.length} selected vent(s)?`;
            if (!confirm(promptText)) return;
            const container = document.getElementById('bulkDeleteVentsInputs');
            container.replaceChildren();
            checkboxes.forEach(cb => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'vent_ids[]';
                input.value = cb.value;
                container.appendChild(input);
            });
            document.getElementById('bulkDeleteVentsForm').submit();
        }

        function submitBulkDeleteIncidents() {
            const checkboxes = document.querySelectorAll('#incidentsTableBody tr[data-status]:not([hidden]):not(.tbl-row-hidden) .incident-checkbox:checked');
            if (checkboxes.length === 0) return;
            const promptText = showArchivedIncidents
                ? `Restore ${checkboxes.length} selected incident report(s) to the active dashboard?`
                : `Archive ${checkboxes.length} selected incident report(s)?`;
            if (!confirm(promptText)) return;
            const container = document.getElementById('bulkDeleteIncidentsInputs');
            container.replaceChildren();
            checkboxes.forEach(cb => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'incident_ids[]';
                input.value = cb.value;
                container.appendChild(input);
            });
            document.getElementById('bulkDeleteIncidentsForm').submit();
        }

        /* ── Meeting Request Bell & Sessions Section ────────────────── */
        (function () {
            const POLL_INTERVAL = 15000; // 15 s
            let dropdownOpen = false;
            let lastCount = <?= (int) ($pending_meetings_count ?? 0) ?>;

            window.closeMeetingDropdown = function () {
                dropdownOpen = false;
                const dropdown = document.getElementById('meetingDropdown');
                if (dropdown) dropdown.classList.add('hidden');
                document.getElementById('meetingBellBtn')?.setAttribute('aria-expanded', 'false');
            };

            function positionMeetingDropdown() {
                const dropdown = document.getElementById('meetingDropdown');
                if (!dropdown) return;
                dropdown.style.top = window.innerWidth < 768
                    ? (document.getElementById('mainNavBar').getBoundingClientRect().bottom + 8) + 'px' : '';
            }
            window.addEventListener('resize', positionMeetingDropdown);
            window.addEventListener('scroll', () => { if (dropdownOpen) positionMeetingDropdown(); }, { passive: true });
            document.addEventListener('keydown', event => {
                if (event.key === 'Escape') window.closeMeetingDropdown();
            });

            // Toggle dropdown visibility
            window.toggleMeetingDropdown = function () {
                dropdownOpen = !dropdownOpen;
                const dropdown = document.getElementById('meetingDropdown');
                if (dropdown) dropdown.classList.toggle('hidden', !dropdownOpen);
                document.getElementById('meetingBellBtn')?.setAttribute('aria-expanded', String(dropdownOpen));
                positionMeetingDropdown();
                if (dropdownOpen) window.closeStaffNavigation?.();
                if (dropdownOpen) fetchMeetings();
            };

            // Close when clicking outside
            document.addEventListener('click', function (e) {
                const wrapper = document.getElementById('meetingNotifWrapper');
                const dropdown = document.getElementById('meetingDropdown');
                if (wrapper && !wrapper.contains(e.target) && dropdownOpen) {
                    window.closeMeetingDropdown();
                }
            });

            function timeAgo(dateStr) {
                return formatPHTimeAgo(dateStr);
            }

            function renderDropdownList(requests) {
                const list = document.getElementById('meetingRequestsList');
                const countLabel = document.getElementById('dropdownCount');
                if (countLabel) countLabel.textContent = requests.length ? requests.length + ' pending' : 'You’re all caught up';
                if (!list) return;
                if (!requests.length) {
                    list.innerHTML = '<div class="meeting-empty" id="noRequestsMsg"><span class="meeting-empty-icon" aria-hidden="true">✓</span><p>No pending requests</p></div>';
                    return;
                }
                list.innerHTML = requests.map(function (r) {
                    const name = r.student_name || 'Unknown Student';
                    const section = r.section ? ' · ' + r.section : '';
                    const sid = r.student_number ? ' (' + r.student_number + ')' : '';
                    const ago = timeAgo(r.requested_at);
                    const link = '<?= base_url('admin/case-summary/') ?>' + r.student_id;
                    return `<a href="${link}" class="flex items-start gap-3 px-4 py-3 hover:bg-gray-50 transition-colors group">
                        <span class="mt-0.5 w-8 h-8 rounded-full bg-gray-100 border border-gray-200 flex items-center justify-center flex-shrink-0 text-primary font-bold text-xs">
                            ${escapeHtml(name.charAt(0))}
                        </span>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-semibold text-gray-900 truncate group-hover:text-primary transition-colors">${escapeHtml(name)}${escapeHtml(sid)}</p>
                            <p class="text-[11px] text-gray-600">${escapeHtml(section.replace(' · ', ''))}${section ? '' : '&nbsp;'} <span class="ml-1 text-gray-500">${escapeHtml(ago)}</span></p>
                        </div>
                        <span class="text-xs text-[#1B4D30] font-semibold self-center transition-opacity flex-shrink-0">View →</span>
                    </a>`;
                }).join('');
            }

            function renderSectionCards(requests) {
                const sectionList = document.getElementById('dashboardSessionList');
                const emptySection = document.getElementById('dashboardSessionEmpty');
                const sectionBadge = document.getElementById('sessionSectionCountBadge');

                if (sectionBadge) {
                    sectionBadge.textContent = requests.length + ' Pending';
                }

                if (!sectionList || !emptySection) return;

                if (!requests.length) {
                    emptySection.classList.remove('hidden');
                    sectionList.classList.add('hidden');
                    sectionList.replaceChildren();
                    return;
                }

                emptySection.classList.add('hidden');
                sectionList.classList.remove('hidden');
                sectionList.innerHTML = requests.map(function (r) {
                    const name = r.student_name || 'Unknown Student';
                    const section = r.section ? 'Section ' + r.section : 'No Section';
                    const sid = r.student_number ? ' · ID ' + r.student_number : '';
                    const ago = timeAgo(r.requested_at);
                    const link = '<?= base_url('admin/case-summary/') ?>' + r.student_id;

                    return `<div class="bg-[#FFFEFC] rounded-xl border border-[#DCE4DE] p-4 sm:p-5 shadow-[0_1px_3px_rgba(18,54,33,0.05)] hover:border-[#C2D0C6] hover:shadow-md transition-all flex flex-col justify-between">
                        <div>
                            <div class="flex items-start gap-3">
                                <div class="w-10 h-10 rounded-xl bg-[#ECF7F0] border border-[#BFE2CC] flex items-center justify-center flex-shrink-0 text-[#1B4D30] font-bold text-sm">
                                    ${escapeHtml(name.charAt(0))}
                                </div>
                                <div class="min-w-0 flex-1">
                                    <h4 class="text-sm font-bold text-[#17231C] truncate">${escapeHtml(name)}</h4>
                                    <p class="text-xs text-[#5A6D62] truncate mt-0.5 tabular-nums">${escapeHtml(section)}${escapeHtml(sid)}</p>
                                    <div class="mt-2.5 flex items-center gap-1.5 flex-wrap">
                                        <span class="inline-flex items-center gap-1 text-xs font-semibold text-[#165932] bg-[#ECF7F0] px-2.5 py-0.5 rounded-full border border-[#BFE2CC]">
                                            ⏱ Requested ${escapeHtml(ago)}
                                        </span>
                                        <span class="inline-flex items-center text-xs font-semibold text-[#1F4B91] bg-[#EFF5FC] px-2.5 py-0.5 rounded-full border border-[#C3D7F2]">
                                            Virtual 1-on-1
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="mt-4 pt-3 border-t border-[#DCE4DE] flex flex-wrap items-center justify-between gap-2">
                            <span class="text-xs font-medium text-[#5A6D62]">Counseling Request</span>
                            <a href="${link}" class="inline-flex items-center justify-center gap-1 w-full sm:w-auto min-h-[42px] px-4 py-2 rounded-xl bg-[#1B4D30] hover:bg-[#123621] text-white text-xs font-semibold shadow-sm transition-colors">
                                View Case & Connect →
                            </a>
                        </div>
                    </div>`;
                }).join('');
            }

            function updateBadge(count) {
                const badge = document.getElementById('meetingBadge');
                const statSessions = document.getElementById('stat-sessions');
                const navBadge = document.getElementById('navSessionsBadge');

                if (badge) {
                    badge.textContent = count;
                    if (count > 0) {
                        badge.classList.remove('hidden');
                        if (count > lastCount) {
                            const btn = document.getElementById('meetingBellBtn');
                            if (btn) {
                                btn.classList.add('ring-2', 'ring-green-400/60');
                                setTimeout(() => btn.classList.remove('ring-2', 'ring-green-400/60'), 2000);
                            }
                        }
                    } else {
                        badge.classList.add('hidden');
                    }
                }

                if (statSessions) {
                    statSessions.textContent = count;
                }

                if (navBadge) {
                    navBadge.textContent = count;
                    if (count > 0) {
                        navBadge.classList.remove('hidden');
                    } else {
                        navBadge.classList.add('hidden');
                    }
                }

                lastCount = count;
            }

            function fetchMeetings() {
                fetch('<?= base_url('admin/api/pending-meetings') ?>', { credentials: 'same-origin' })
                    .then(function (res) { return res.json(); })
                    .then(function (data) {
                        if (data.status !== 'success') return;
                        updateBadge(data.count);
                        renderDropdownList(data.requests || []);
                        renderSectionCards(data.requests || []);
                        const label = document.getElementById('lastCheckedLabel');
                        if (label) label.textContent = 'Updated ' + timeAgo(new Date().toISOString());
                    })
                    .catch(function () { /* silent */ });
            }

            // Run immediately, then on interval
            fetchMeetings();
            setInterval(fetchMeetings, POLL_INTERVAL);
        })();
    </script>

    <!-- Hidden Bulk Forms -->
    <form action="<?= base_url('admin/vent/delete-multiple') ?>" method="POST" id="bulkDeleteVentsForm" class="hidden">
        <?= csrf_field() ?>
        <div id="bulkDeleteVentsInputs"></div>
    </form>
    <form action="<?= base_url('admin/incident/delete-multiple') ?>" method="POST" id="bulkDeleteIncidentsForm"
        class="hidden">
        <?= csrf_field() ?>
        <div id="bulkDeleteIncidentsInputs"></div>
    </form>
    <?= view('reports/modals/student_profile') ?>
    <?= view('partials/session_idle_modal') ?>

    <!-- ── Floating Scroll-to-Top Button ── -->
    <button id="scrollTopBtn" type="button" class="staff-scroll-top" title="Back to top" aria-label="Scroll back to top">
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none"
            stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <polyline points="18 15 12 9 6 15" />
        </svg>
    </button>
    <script>
        (function () {
            var btn = document.getElementById('scrollTopBtn');
            if (!btn) return;
            var SHOW_AT = 400;
            function update() {
                var scrolled = window.scrollY || document.documentElement.scrollTop;
                btn.classList.toggle('is-visible', scrolled > SHOW_AT);
            }
            window.addEventListener('scroll', update, { passive: true });
            update();
            btn.addEventListener('click', function () {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        })();

        // Escape key closes detail modal
        document.addEventListener('keydown', function(e) {
            if (e.key !== 'Escape') return;
            const dm = document.getElementById('detailModal');
            if (dm && !dm.classList.contains('hidden')) closeDetailModal();
        });
    </script>


    <?php if ($dashboardPage === 'vents'): ?>
    <dialog id="ventResolutionDialog" aria-labelledby="ventResolutionTitle"
        class="w-[calc(100%-2rem)] max-w-lg rounded-2xl p-0 bg-[#FFFEFC] text-[#17231C] border border-[#DCE4DE] shadow-[0_24px_75px_-16px_rgba(14,43,26,0.38)] backdrop:bg-[#0E2418]/45 backdrop:backdrop-blur-sm overflow-hidden">
        <form method="post" class="flex flex-col">
            <?= csrf_field() ?>
            <div class="flex items-center justify-between gap-3 px-6 py-4 bg-[#F6F5F0]/85 border-b border-[#DCE4DE]">
                <h2 id="ventResolutionTitle" class="text-xl font-semibold text-[#17231C]" style="font-family: var(--ss-font-display, 'Fraunces', Georgia, serif);">Close vent</h2>
                <button type="button" onclick="this.closest('dialog').close()" aria-label="Close dialog"
                    class="min-w-[38px] min-h-[38px] rounded-xl bg-[#FFFEFC] hover:bg-[#ECEFEA] border border-[#DCE4DE] text-[#43544A] hover:text-[#17231C] flex items-center justify-center transition-colors cursor-pointer">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <div class="p-6 space-y-4">
                <div>
                    <label for="ventResolution" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#43544A]">Resolution (required)</label>
                    <select id="ventResolution" name="resolution_status" required autofocus class="w-full rounded-xl border border-[#C2D0C6] bg-[#FFFEFC] px-3.5 py-2.5 text-sm text-[#17231C] focus:border-[#1B4D30] focus:ring-2 focus:ring-[#1B4D30]/15 outline-none">
                        <option value="">Choose a resolution</option>
                        <option value="Solved">Solved</option>
                        <option value="Unsolved">Unsolved</option>
                    </select>
                </div>
                <div>
                    <label for="ventStudentUpdate" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#43544A]">Update for the student (required)</label>
                    <p id="ventUpdateHint" class="mb-2 text-xs text-[#5A6D62] leading-relaxed">Describe the outcome in plain language. The student can read this in My vents. Keep private case notes in the student's case record.</p>
                    <textarea id="ventStudentUpdate" name="student_update" rows="4" maxlength="1000" required aria-describedby="ventUpdateHint"
                        class="w-full rounded-xl border border-[#C2D0C6] bg-[#FFFEFC] px-3.5 py-2.5 text-sm text-[#17231C] focus:border-[#1B4D30] focus:ring-2 focus:ring-[#1B4D30]/15 outline-none"></textarea>
                </div>
            </div>
            <div class="flex flex-wrap justify-end gap-2.5 px-6 py-4 bg-[#F6F5F0]/80 border-t border-[#DCE4DE]">
                <button type="button" onclick="this.closest('dialog').close()" class="min-h-[40px] rounded-xl border border-[#C2D0C6] bg-[#FFFEFC] hover:bg-[#ECEFEA] px-4 py-2 text-sm font-semibold text-[#43544A] transition-colors cursor-pointer">Cancel</button>
                <button type="submit" class="min-h-[40px] rounded-xl bg-[#1B4D30] hover:bg-[#123621] px-5 py-2 text-sm font-semibold text-white shadow-sm transition-colors cursor-pointer">Save resolution</button>
            </div>
        </form>
    </dialog>
    <?php endif; ?>
    <script src="<?= base_url('js/screening-explanation.js?v=' . filemtime(FCPATH . 'js/screening-explanation.js')) ?>"></script>
</body>

</html>
