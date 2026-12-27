<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="<?= base_url('images/logo.png?v=3') ?>">
    <link rel="shortcut icon" type="image/png" href="<?= base_url('images/logo.png?v=3') ?>">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= csrf_hash() ?>">
    <title>Case Summary Report - StudentShield</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <?= view('partials/school_brand', ['studentPalette' => true]) ?>
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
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
        body.school-staff-page {
            background-color: var(--ss-canvas, #F6F5F0);
            background-image: none;
            color: var(--ss-ink, #17231C);
            font-family: var(--ss-font-sans, 'Plus Jakarta Sans', 'Inter', system-ui, sans-serif);
        }
        body.school-staff-page .glass-header {
            background: linear-gradient(160deg, #164128 0%, #0E2B1A 100%);
            border-bottom: 3px solid var(--ss-gold, #C8961E);
            box-shadow: 0 4px 20px -6px rgba(10, 28, 17, 0.35);
        }
        body.school-staff-page .school-case-banner {
            background: linear-gradient(155deg, #164128 0%, #0E2B1A 100%);
            border-bottom: 3px solid var(--ss-gold, #C8961E);
            box-shadow: 0 12px 34px -16px rgba(10, 28, 17, 0.42);
        }
        .case-dossier-title {
            font-family: var(--ss-font-display, 'Fraunces', Georgia, serif);
            font-weight: 600;
            letter-spacing: -0.02em;
        }
        .dashboard-card {
            background: var(--ss-surface, #FFFEFC);
            border: 1px solid var(--ss-border, #DCE4DE);
            border-radius: 16px;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
            box-shadow: 0 1px 3px rgba(18, 54, 33, 0.04), 0 10px 26px -20px rgba(18, 54, 33, 0.16);
        }
        .dashboard-card:hover {
            border-color: var(--ss-border-strong, #C2D0C6);
            box-shadow: 0 4px 14px -6px rgba(18, 54, 33, 0.14);
        }
        .case-table-head th {
            background: #F1F5F2;
            color: #2D4A38;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 0.01em;
            text-transform: none;
            padding: 12px 14px;
            border-bottom: 1px solid var(--ss-border, #DCE4DE);
        }
        .case-scroll-top {
            position: fixed;
            bottom: 26px;
            right: 24px;
            z-index: 45;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 44px;
            height: 44px;
            border-radius: 50%;
            border: 1px solid rgba(200, 150, 30, 0.45);
            cursor: pointer;
            background: var(--ss-forest, #1B4D30);
            color: #FBF1CF;
            box-shadow: 0 8px 24px -6px rgba(14, 43, 26, 0.42);
            opacity: 0;
            transform: translateY(14px) scale(0.9);
            pointer-events: none;
            transition: opacity 220ms ease, transform 220ms cubic-bezier(0.22, 1, 0.36, 1), background-color 160ms ease, box-shadow 180ms ease;
        }
        .case-scroll-top.is-visible {
            opacity: 1;
            transform: translateY(0) scale(1);
            pointer-events: auto;
        }
        .case-scroll-top:hover {
            background: var(--ss-forest-deep, #123621);
            box-shadow: 0 12px 28px -6px rgba(14, 43, 26, 0.52), 0 0 0 3px rgba(200, 150, 30, 0.22);
            transform: translateY(-2px) scale(1.04);
        }
        @media print {
            body,
            body.school-staff-page {
                background: white !important;
                background-image: none !important;
                color: #17231C !important;
                font-size: 11px !important;
            }
            .no-print {
                display: none !important;
            }
            .print-only {
                display: block !important;
            }
            .print-break {
                page-break-before: always;
            }
            /* Force Grids in Print to prevent vertical stacking */
            .grid {
                display: grid !important;
            }
            .md\:grid-cols-2 {
                grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            }
            .md\:grid-cols-4 {
                grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
            }
            .dashboard-card {
                box-shadow: none !important;
                border: 1px solid #C2D0C6 !important;
                border-radius: 10px !important;
                margin-bottom: 14px !important;
                background: #FFFFFF !important;
                page-break-inside: avoid;
            }
            .print-container {
                width: 100% !important;
                max-width: 100% !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            /* Clean ink-saving editorial header for Student Banner under print */
            body.school-staff-page .school-case-banner,
            .bg-gradient-to-r {
                background: #F6F5F0 !important;
                background-image: none !important;
                color: #17231C !important;
                border: 1px solid #C2D0C6 !important;
                border-bottom: 2px solid #1B4D30 !important;
                border-radius: 10px !important;
                padding: 16px !important;
                box-shadow: none !important;
            }
            body.school-staff-page .school-case-banner *,
            .bg-gradient-to-r * {
                color: #17231C !important;
            }
            body.school-staff-page .school-case-banner .case-banner-avatar {
                background: #FFFFFF !important;
                border-color: #C2D0C6 !important;
            }
            .case-table-head th {
                background: #F1F5F2 !important;
                color: #17231C !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            /* Prevent weird half-page cuts */
            h2, h3, h4, tr, .dashboard-card {
                page-break-inside: avoid;
            }
            /* Hide skeleton loader in print */
            #skeleton-loader {
                display: none !important;
            }
            /* Hide CodeIgniter Debug Toolbar completely in print */
            #toolbarContainer,
            #debug-bar,
            #debug-icon,
            #debug-bar-container,
            .debug-bar,
            .debug-bar-container,
            [id^="debug-"] {
                display: none !important;
                visibility: hidden !important;
                height: 0 !important;
                overflow: hidden !important;
            }
        }
    </style>
<?= view('partials/ui_polish') ?>
</head>
<body class="school-staff-page font-sans antialiased text-gray-900 leading-normal">

    <!-- Header Navigation (Non-print) -->
    <header class="glass-header no-print text-white py-3.5 px-4 sm:px-6 md:px-8 flex flex-wrap justify-between items-center gap-3">
        <div class="flex items-center gap-3 min-w-0 flex-1">
            <a href="<?= esc(base_url('admin/dashboard'), 'attr') ?>" aria-label="Back to counselor workspace" class="text-white/90 hover:text-[#E9C358] transition-colors flex items-center justify-center w-9 h-9 rounded-xl bg-white/10 border border-white/15 shrink-0">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
            </a>
            <div class="flex items-center gap-3 min-w-0">
                <img src="<?= base_url('images/logo.png?v=6') ?>" alt="SVBSM Logo" class="h-9 w-9 p-0.5 bg-[#FFFEFC] rounded-full object-contain shrink-0">
                <div class="min-w-0">
                    <h1 class="font-semibold text-xs sm:text-sm tracking-wide uppercase leading-tight text-[#FFFEFC] truncate">St. Vincent Blessed School of Manila</h1>
                    <p class="text-xs text-[#E9C358] font-semibold tracking-wider mt-0.5">StudentShield · Clinical Case Dossier</p>
                </div>
            </div>
        </div>
        <div class="flex items-center gap-2.5 w-full sm:w-auto justify-end shrink-0">
            <button type="button" onclick="window.print()" class="bg-[#E9C358] hover:bg-[#D8AF3F] text-[#123621] font-bold px-4 py-2 min-h-[40px] rounded-xl text-xs transition-colors flex items-center gap-2 shadow-sm cursor-pointer whitespace-nowrap">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                </svg>
                Print / Export PDF
            </button>
            <form action="<?= base_url('logout') ?>" method="POST" class="inline">
                <?= csrf_field() ?>
                <button type="submit" class="flex items-center gap-1.5 px-3.5 py-2 min-h-[40px] bg-white/10 hover:bg-white/20 text-[#FFFEFC] rounded-xl border border-white/20 text-xs font-semibold transition-colors cursor-pointer whitespace-nowrap">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                    Sign Out
                </button>
            </form>
        </div>
    </header>

    <!-- Print-only official header -->
    <div class="hidden print:flex items-center justify-between border-b-2 border-[#1B4D30] pb-3 mb-6">
        <div class="flex items-center gap-4">
            <img src="<?= base_url('images/logo.png?v=6') ?>" alt="SVBSM Logo" class="h-14 w-14 object-contain">
            <div class="text-left">
                <h1 class="text-base font-bold uppercase text-[#17231C] tracking-wider" style="font-family: var(--ss-font-display, 'Fraunces', Georgia, serif);">St. Vincent Blessed School of Manila</h1>
                <p class="text-xs text-[#1B4D30] font-bold tracking-wider mt-0.5">STUDENTSHIELD CASE MANAGEMENT PORTAL</p>
                <p class="text-xs text-[#43544A] font-mono mt-0.5">CONFIDENTIAL STUDENT WELLNESS &amp; COUNSELING DOSSIER</p>
            </div>
        </div>
        <div class="text-right">
            <span class="text-xs font-bold text-[#A62620] border border-[#F1C4C1] bg-[#FDF1F0] px-2.5 py-0.5 rounded font-mono uppercase tracking-widest">CONFIDENTIAL</span>
            <p class="text-xs text-[#43544A] font-mono mt-1">Printed: <span class="print-date"></span></p>
        </div>
    </div>

    <!-- Main Container -->
    <main class="max-w-7xl mx-auto px-4 py-8 md:px-8 print-container">

        <!-- Skeleton Loader -->
        <div id="skeleton-loader" class="space-y-8">
            <div class="h-24 bg-white rounded-2xl border border-gray-200 animate-pulse flex items-center p-6 gap-4">
                <div class="w-12 h-12 bg-gray-200 rounded-full"></div>
                <div class="space-y-2 flex-1">
                    <div class="h-5 bg-gray-200 rounded w-1/4"></div>
                    <div class="h-4 bg-gray-200 rounded w-1/3"></div>
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                <div class="h-24 bg-white rounded-2xl border border-gray-200 animate-pulse"></div>
                <div class="h-24 bg-white rounded-2xl border border-gray-200 animate-pulse"></div>
                <div class="h-24 bg-white rounded-2xl border border-gray-200 animate-pulse"></div>
                <div class="h-24 bg-white rounded-2xl border border-gray-200 animate-pulse"></div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <div class="h-80 bg-white rounded-2xl border border-gray-200 animate-pulse"></div>
                <div class="h-80 bg-white rounded-2xl border border-gray-200 animate-pulse"></div>
            </div>
        </div>

        <!-- Real Content Container (hidden initially) -->
        <div id="report-content" class="hidden space-y-8">

            <!-- Student Profile Summary Banner -->
            <div class="school-case-banner text-white p-6 md:p-8 rounded-2xl flex flex-col lg:flex-row justify-between items-start lg:items-center gap-6">
                <div class="flex gap-4 items-center min-w-0">
                    <div class="case-banner-avatar h-16 w-16 bg-white/10 rounded-2xl flex items-center justify-center border border-[#E9C358]/45 text-2xl font-bold text-[#FBF1CF] shadow-inner shrink-0">
                        <span id="stInitials">ST</span>
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs font-semibold uppercase tracking-widest text-[#E9C358] mb-1">Student Case Dossier</p>
                        <h2 class="case-dossier-title text-2xl md:text-3xl text-[#FFFEFC] flex flex-wrap items-center gap-3">
                            <span id="stName">Name</span>
                            <span id="riskBadge" class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider">LOW RISK</span>
                            <span id="stReportingLockedBadge" class="hidden px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-[#E9C358]/20 text-[#FBF1CF] border border-[#E9C358]/45">Reporting Locked</span>
                        </h2>
                        <div class="flex flex-wrap gap-2.5 mt-3 text-xs font-medium text-[#ECF5EF]">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white/10 border border-white/15 tabular-nums">ID: <strong id="stId" class="text-white font-semibold"></strong></span>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white/10 border border-white/15">Grade &amp; Section: <strong id="stSection" class="text-white font-semibold"></strong></span>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white/10 border border-white/15">Adviser: <strong id="stAdviser" class="text-white font-semibold"></strong></span>
                        </div>
                    </div>
                </div>

                <!-- Case Actions & Session Control Panel -->
                <div class="no-print bg-white/[0.08] backdrop-blur-sm border border-white/15 p-3.5 rounded-xl flex flex-col gap-2 w-full lg:w-auto lg:min-w-[232px] shrink-0">
                    <!-- Student Pending Request Badge -->
                    <div id="pendingRequestBadge" class="hidden bg-[#E9C358]/20 border border-[#E9C358]/50 text-[#FBF1CF] text-xs font-bold px-3 py-2 rounded-lg items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" /></svg>
                        <span>Student requested a session</span>
                    </div>
                    <button type="button" id="btnStartVideoMeeting" onclick="startVideoMeeting()" class="w-full min-h-[38px] bg-[#E9C358] hover:bg-[#D8AF3F] text-[#123621] font-bold px-3.5 py-2 rounded-lg text-xs transition-colors shadow-sm flex items-center justify-center gap-1.5 cursor-pointer">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                        </svg>
                        Set up Google Meet
                    </button>
                    <button type="button" id="btnJoinGoogleMeeting" onclick="joinGoogleMeeting()" class="hidden w-full min-h-[38px] bg-[#1B6B3D] hover:bg-[#14532E] text-white font-bold px-3.5 py-2 rounded-lg text-xs transition-colors shadow-sm items-center justify-center gap-1.5 cursor-pointer">
                        Join Google Meet
                    </button>
                    <button type="button" id="btnEndVideoMeeting" onclick="endVideoMeeting()" class="hidden w-full min-h-[38px] bg-[#C4322B] hover:bg-[#A62620] text-white font-bold px-3.5 py-2 rounded-lg text-xs transition-colors shadow-sm items-center justify-center gap-1.5 cursor-pointer">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                        Close session access
                    </button>
                    <a href="<?= base_url('admin/incidents') ?>" class="w-full min-h-[38px] bg-[#FFFEFC] hover:bg-[#F1F4EF] text-[#123621] font-semibold px-3.5 py-2 rounded-lg text-xs transition-colors flex items-center justify-center text-center">Review incident reports</a>
                    <button type="button" id="btnUnlockReporting" onclick="unlockStudentReporting()" class="hidden w-full min-h-[38px] bg-[#ECF7F0] hover:bg-[#D6EFE0] text-[#123621] font-semibold px-3.5 py-2 rounded-lg text-xs transition-colors cursor-pointer">
                        Unlock incident reporting
                    </button>
                </div>
            </div>

            <!-- Guardian safety banner (shown on screen and print when registered guardian is marked unsafe) -->
            <div id="stGuardianSafetyNote" class="hidden bg-[#FEF5EB] border border-[#F2D2AE] border-l-4 border-l-[#B85D0C] text-[#6E3506] rounded-xl px-4 py-3 text-sm font-semibold"></div>

            <!-- Parent Contacts mini-info block -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="bg-[#FFFEFC] p-4 rounded-xl border border-[#DCE4DE] shadow-[0_1px_2px_rgba(18,54,33,0.04)] flex items-center gap-3.5">
                    <div class="p-2.5 bg-[#F1F4EF] border border-[#DCE4DE] rounded-xl text-[#1B4D30]">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs text-[#43544A] font-semibold">Parent/Guardian Email</p>
                        <p id="stParentEmail" class="text-sm font-semibold text-[#17231C] truncate">Loading...</p>
                    </div>
                </div>
                <div class="bg-[#FFFEFC] p-4 rounded-xl border border-[#DCE4DE] shadow-[0_1px_2px_rgba(18,54,33,0.04)] flex items-center gap-3.5">
                    <div class="p-2.5 bg-[#F1F4EF] border border-[#DCE4DE] rounded-xl text-[#1B4D30]">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs text-[#43544A] font-semibold">Parent/Guardian Phone</p>
                        <p id="stParentPhone" class="text-sm font-semibold text-[#17231C] tabular-nums">Loading...</p>
                    </div>
                </div>
            </div>

            <!-- Stats Overview Row -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-5">
                <div class="dashboard-card p-5 relative overflow-hidden">
                    <p class="text-xs text-[#43544A] font-semibold">Total Safe Space Vents</p>
                    <p id="statTotalVents" class="text-3xl font-extrabold text-[#17231C] tabular-nums mt-1.5">0</p>
                    <span class="absolute right-4 bottom-4 text-[#DCE4DE]">
                        <svg class="w-9 h-9" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" /></svg>
                    </span>
                </div>
                <div class="dashboard-card p-5 relative overflow-hidden">
                    <p class="text-xs text-[#43544A] font-semibold">Bullying Reports</p>
                    <p id="statBullyReports" class="text-3xl font-extrabold text-[#17231C] tabular-nums mt-1.5">0</p>
                    <span class="absolute right-4 bottom-4 text-[#DCE4DE]">
                        <svg class="w-9 h-9" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
                    </span>
                </div>
                <div class="dashboard-card p-5 relative overflow-hidden">
                    <p class="text-xs text-[#43544A] font-semibold">Alert Notifications Sent</p>
                    <p id="statNotifications" class="text-3xl font-extrabold text-[#17231C] tabular-nums mt-1.5">0</p>
                    <span class="absolute right-4 bottom-4 text-[#DCE4DE]">
                        <svg class="w-9 h-9" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" /></svg>
                    </span>
                </div>
                <div class="dashboard-card p-5 relative overflow-hidden">
                    <p class="text-xs text-[#43544A] font-semibold">Highest Risk Level</p>
                    <p id="statHighestRisk" class="text-3xl font-extrabold text-[#1B6B3D] mt-1.5">LOW</p>
                    <span id="statHighestRiskDate" class="text-xs text-[#5A6D62] block mt-1 tabular-nums">No recorded risk</span>
                </div>
            </div>

            <!-- Charts: Wellness Trend and Emotion Distribution -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 print-break">
                <!-- Trend Chart -->
                <div class="dashboard-card p-6 relative overflow-hidden">
                    <h3 class="text-base font-bold text-[#17231C] mb-1 flex items-center gap-2">
                        <svg class="w-5 h-5 text-[#1B4D30]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z" />
                        </svg>
                        Student Wellness Trend
                    </h3>
                    <p class="text-xs text-[#5A6D62] font-medium mb-4">Stepped risk mapping over time</p>
                    <div id="mainRiskChart" style="width: 100%; min-height: 280px; height: 280px;"></div>
                </div>

                <!-- Emotion Distribution -->
                <div class="dashboard-card p-6 relative overflow-hidden">
                    <h3 class="text-base font-bold text-[#17231C] mb-1 flex items-center gap-2">
                        <svg class="w-5 h-5 text-[#1B4D30]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        Emotion Analysis Distribution
                    </h3>
                    <p class="text-xs text-[#5A6D62] font-medium mb-4">Breakdown of emotions flagged from student entries</p>
                    <div id="emotionsChart" style="width: 100%; min-height: 280px; height: 280px;"></div>
                </div>
            </div>

            <!-- Bullying Incidents Table -->
            <div class="dashboard-card overflow-hidden print-break">
                <div class="px-5 sm:px-6 py-4 border-b border-[#DCE4DE]">
                    <h3 class="text-base font-bold text-[#17231C] flex items-center gap-2">
                        <svg class="w-5 h-5 text-[#1B4D30] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                        Bullying &amp; Harassment Incident Record
                    </h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[540px] text-left border-collapse text-sm tabular-nums">
                        <thead class="case-table-head">
                            <tr>
                                <th>Case ID</th>
                                <th>Role</th>
                                <th>Incident Details</th>
                                <th>Verification Status</th>
                                <th>Date Reported</th>
                            </tr>
                        </thead>
                        <tbody id="incidentsTableBody" class="divide-y divide-[#ECEFEA] text-[#314238]">
                            <!-- JS populated -->
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Combined Alerts & Notification Logs -->
            <div class="dashboard-card overflow-hidden">
                <div class="px-5 sm:px-6 py-4 border-b border-[#DCE4DE]">
                    <h3 class="text-base font-bold text-[#17231C] flex items-center gap-2">
                        <svg class="w-5 h-5 text-[#1B4D30] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                        Crisis Notification Logs (SMS &amp; Email alerts)
                    </h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[540px] text-left border-collapse text-sm tabular-nums">
                        <thead class="case-table-head">
                            <tr>
                                <th>Alert Type</th>
                                <th>Channel</th>
                                <th>Recipient</th>
                                <th>Delivery Status</th>
                                <th>Timestamp</th>
                            </tr>
                        </thead>
                        <tbody id="notificationsTableBody" class="divide-y divide-[#ECEFEA] text-[#314238]">
                            <!-- JS populated -->
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Case Timeline & Logs -->
            <div class="dashboard-card p-6 print-break">
                <h3 class="text-base font-bold text-[#17231C] mb-6 flex items-center gap-2">
                    <svg class="w-5 h-5 text-[#1B4D30]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    Chronological Case Event Feed
                </h3>
                <div id="chronTimeline" class="space-y-6 relative border-l-2 border-[#DCE4DE] ml-4 pl-6">
                    <!-- Timeline items go here -->
                </div>
            </div>

            <!-- Counselor Notes Section -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 print-break">
                <!-- Notes Feed -->
                <div class="dashboard-card p-6 lg:col-span-2">
                    <h3 class="text-base font-bold text-[#17231C] mb-4 flex items-center gap-2">
                        <svg class="w-5 h-5 text-[#1B4D30]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        Clinical Counselor Notes
                    </h3>
                    <div id="notesContainer" class="space-y-4 max-h-[480px] overflow-y-auto pr-2">
                        <!-- JS notes list -->
                    </div>
                </div>

                <!-- Add Note Form (hidden in print) -->
                <div class="dashboard-card p-6 no-print self-start">
                    <h3 class="text-base font-bold text-[#17231C] mb-4 flex items-center gap-2">
                        <svg class="w-5 h-5 text-[#1B4D30]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                        Counselor notes
                    </h3>
                    <form id="noteForm" onsubmit="submitNote(event)" class="space-y-4">
                        <div>
                            <label for="noteType" class="block text-xs text-[#43544A] font-semibold mb-1">Note Type</label>
                            <select id="noteType" class="w-full bg-[#FFFEFC] border border-[#C2D0C6] rounded-xl p-2.5 text-sm text-[#17231C] focus:ring-2 focus:ring-[#1B4D30]/20 focus:border-[#1B4D30] outline-none">
                                <option value="general">General note</option>
                                <option value="observation">Observation</option>
                                <option value="intervention">Action taken</option>
                                <option value="recommendation">Recommendation</option>
                                <option value="follow_up">Follow-up</option>
                            </select>
                        </div>
                        <div>
                            <label for="noteContent" class="block text-xs text-[#43544A] font-semibold mb-1">Note Content</label>
                            <textarea id="noteContent" rows="5" placeholder="Enter clinical assessment, guidance note, or meeting summary..." required class="w-full bg-[#FFFEFC] border border-[#C2D0C6] rounded-xl p-2.5 text-sm text-[#17231C] focus:ring-2 focus:ring-[#1B4D30]/20 focus:border-[#1B4D30] outline-none resize-none"></textarea>
                        </div>
                        <button type="submit" class="w-full min-h-[42px] bg-[#1B4D30] hover:bg-[#123621] text-white font-semibold py-2.5 rounded-xl transition-colors shadow-sm cursor-pointer">
                            Save note
                        </button>
                    </form>
                </div>
            </div>

            <!-- Case status changes history table -->
            <div class="dashboard-card overflow-hidden">
                <div class="px-5 sm:px-6 py-4 border-b border-[#DCE4DE]">
                    <h3 class="text-base font-bold text-[#17231C] flex items-center gap-2">
                        <svg class="w-5 h-5 text-[#1B4D30]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                        </svg>
                        Previous case status history (read-only)
                    </h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm tabular-nums">
                        <thead class="case-table-head">
                            <tr>
                                <th>Assigned Status</th>
                                <th>Counselor Remarks</th>
                                <th>Updated By</th>
                                <th>Date Changed</th>
                            </tr>
                        </thead>
                        <tbody id="statusHistoryTableBody" class="divide-y divide-[#ECEFEA] text-[#314238]">
                            <!-- JS populated -->
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

    </main>

    <!-- Print Only Confidential Footer -->
    <div class="hidden print:block fixed bottom-0 left-0 right-0 text-center text-xs text-[#43544A] font-mono border-t border-[#C2D0C6] pt-2">
        StudentShield Wellness Report • Prepared on <span class="print-date"></span> • STRICTLY CONFIDENTIAL
    </div>

    <!-- Google Meet publication dialog -->
    <div id="googleMeetModal" class="no-print fixed inset-0 z-50 hidden items-center justify-center bg-[#0E2418]/55 backdrop-blur-sm p-4">
        <div class="bg-[#FFFEFC] rounded-2xl w-full max-w-xl border border-[#DCE4DE] shadow-2xl max-h-[90vh] overflow-y-auto overflow-hidden" role="dialog" aria-modal="true" aria-label="Publish Google Meet">
            <div class="bg-[#123621] text-white px-5 py-4 border-b-2 border-[#C8961E] flex justify-between items-center">
                <h3 class="text-lg font-semibold flex items-center gap-2" style="font-family: var(--ss-font-display, 'Fraunces', Georgia, serif);">
                    <svg class="w-5 h-5 text-[#E9C358]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                    </svg>
                    Open a Google Meet session
                </h3>
                <button type="button" onclick="hideGoogleMeetDialog()" class="text-white/80 hover:text-white p-1.5 rounded-lg hover:bg-white/10 transition cursor-pointer" aria-label="Close">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>
            <form id="googleMeetForm" class="p-6 space-y-4" onsubmit="publishGoogleMeet(event)">
                <p class="text-sm text-[#43544A] leading-relaxed">Create a <a href="https://meet.google.com/" target="_blank" rel="noopener noreferrer" class="font-semibold text-[#1B4D30] underline">new Google Meet</a> using your school Workspace account. Invite only the intended student, select Restricted access, disable requests to join from uninvited people, and enable Host must join. If these controls are unavailable, do not publish the meeting.</p>
                <label class="block text-xs font-bold uppercase tracking-wider text-[#43544A]" for="googleMeetLink">Google Meet link</label>
                <input id="googleMeetLink" name="meet_link" required pattern="https://meet\.google\.com/[a-z]{3}-[a-z]{4}-[a-z]{3}" placeholder="https://meet.google.com/abc-defg-hij" class="w-full rounded-xl border border-[#C2D0C6] bg-[#FFFEFC] px-3.5 py-2.5 text-sm text-[#17231C] focus:border-[#1B4D30] focus:ring-2 focus:ring-[#1B4D30]/15 outline-none">
                <label class="flex items-start gap-2.5 text-sm text-[#17231C]">
                    <input id="googleMeetConfirmed" name="host_confirmed" type="checkbox" value="1" required class="mt-1 accent-[#1B4D30]">
                    <span>I am the meeting host and have verified these settings in Google Meet. This is a new link for this student's session.</span>
                </label>
                <p class="text-xs text-[#5A6D62]">StudentShield access lasts two hours from publication. Closing access here does not end the Google call; use End meeting for all in Google Meet too.</p>
                <p id="googleMeetError" class="hidden text-sm font-medium text-[#A62620]" role="alert"></p>
                <div class="flex justify-end gap-2.5 pt-2 border-t border-[#DCE4DE]">
                    <button type="button" onclick="hideGoogleMeetDialog()" class="rounded-xl border border-[#C2D0C6] bg-[#FFFEFC] hover:bg-[#ECEFEA] px-4 py-2 text-sm font-semibold text-[#43544A] cursor-pointer">Cancel</button>
                    <button id="publishGoogleMeetButton" type="submit" class="rounded-xl bg-[#1B4D30] hover:bg-[#123621] px-4 py-2 text-sm font-semibold text-white cursor-pointer">Publish for this student</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Scripting & AJAX Orchestration -->
    <script>
        const studentId = <?= $studentId ?>;
        const apiBaseUrl = "<?= esc(base_url('admin/api/case-summary'), 'js') ?>";
        const formBaseUrl = "<?= esc(base_url('admin/case-summary'), 'js') ?>";
        const studentsBaseUrl = "<?= esc(base_url('admin/students'), 'js') ?>";
        let wellnessChart = null;
        let emotionChart = null;
        let caseCsrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

        function escapeHtml(value) {
            return String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        async function unlockStudentReporting() {
            const btn = document.getElementById('btnUnlockReporting');
            if (!btn || btn.disabled) return;
            btn.disabled = true;
            const prevLabel = btn.textContent;
            btn.textContent = 'Unlocking...';
            try {
                const body = new FormData();
                body.set('locked', '0');
                const res = await fetch(`${studentsBaseUrl}/${studentId}/reporting-lock`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': caseCsrfToken || (document.querySelector('meta[name="csrf-token"]')?.content || '')
                    },
                    body
                });
                const data = await res.json();
                if (data.csrf) {
                    caseCsrfToken = data.csrf;
                    const meta = document.querySelector('meta[name="csrf-token"]');
                    if (meta) meta.setAttribute('content', data.csrf);
                }
                if (res.ok && data.status === 'success') {
                    document.getElementById('stReportingLockedBadge')?.classList.add('hidden');
                    btn.classList.add('hidden');
                    showCaseToast(data.message || 'Incident reporting access restored.', 'success');
                } else {
                    showCaseToast(data.error || data.message || 'Could not unlock incident reporting.', 'error');
                }
            } catch (err) {
                showCaseToast('Could not unlock incident reporting. Please try again.', 'error');
            } finally {
                btn.disabled = false;
                btn.textContent = prevLabel;
            }
        }

        function showCaseToast(message, type = 'info') {
            const existing = document.getElementById('caseToastBanner');
            if (existing) existing.remove();
            const toast = document.createElement('div');
            toast.id = 'caseToastBanner';
            toast.setAttribute('role', type === 'error' ? 'alert' : 'status');
            const palette = type === 'error'
                ? 'bg-red-600 text-white border-red-700'
                : (type === 'success' ? 'bg-emerald-700 text-white border-emerald-800' : 'bg-slate-800 text-white border-slate-900');
            toast.className = `no-print fixed bottom-6 right-6 z-50 max-w-md rounded-xl border px-4 py-3 text-sm font-semibold shadow-xl flex items-center gap-3 ${palette}`;
            const textSpan = document.createElement('span');
            textSpan.textContent = message;
            const closeBtn = document.createElement('button');
            closeBtn.type = 'button';
            closeBtn.setAttribute('aria-label', 'Dismiss notice');
            closeBtn.className = 'text-white/80 hover:text-white font-bold leading-none ml-2 cursor-pointer bg-transparent border-0';
            closeBtn.textContent = '×';
            closeBtn.onclick = () => toast.remove();
            toast.append(textSpan, closeBtn);
            document.body.appendChild(toast);
            setTimeout(() => { if (toast.isConnected) toast.remove(); }, 5000);
        }

        // Set date in print footer
        document.querySelectorAll('.print-date').forEach(el => {
            el.innerText = formatPHDate(new Date(), { year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit' }, 'en-US') + ' PHT';
        });

        // Check if student has a pending session request
        let currentHostJoinUrl = null;
        function checkPendingRequest() {
            fetch(`${apiBaseUrl}/${studentId}/meeting/pending`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(r => r.json())
            .then(data => {
                if (data.status !== 'success') throw new Error(data.message || 'Meeting status unavailable');
                currentHostJoinUrl = data.owned ? data.join_url : null;
                const badge = document.getElementById('pendingRequestBadge');
                const joinButton = document.getElementById('btnJoinGoogleMeeting');
                const startButton = document.getElementById('btnStartVideoMeeting');
                const endButton = document.getElementById('btnEndVideoMeeting');
                if (data.pending && badge) {
                    badge.classList.remove('hidden');
                    badge.classList.add('flex');
                } else if (badge) {
                    badge.classList.add('hidden');
                    badge.classList.remove('flex');
                }
                if (data.has_meeting && data.owned) {
                    startButton?.classList.add('hidden');
                    joinButton?.classList.remove('hidden');
                    joinButton?.classList.add('flex');
                    endButton?.classList.remove('hidden');
                    endButton?.classList.add('flex');
                } else {
                    startButton.disabled = !!data.has_meeting;
                    startButton.title = data.has_meeting ? 'Another host has an active session for this student.' : '';
                    startButton?.classList.remove('hidden');
                    joinButton?.classList.add('hidden');
                    joinButton?.classList.remove('flex');
                    endButton?.classList.add('hidden');
                    endButton?.classList.remove('flex');
                }
            })
            .catch(() => {});
        }
        checkPendingRequest();
        setInterval(checkPendingRequest, 15000);

        // Load Page Data
        function loadCaseData() {
            fetch(`${apiBaseUrl}/${studentId}`)
                .then(res => {
                    if (!res.ok) throw new Error("HTTP error " + res.status);
                    return res.json();
                })
                .then(data => {
                    document.getElementById('skeleton-loader').classList.add('hidden');
                    document.getElementById('report-content').classList.remove('hidden');

                    const u = data.student;
                    if (data.csrf) {
                        caseCsrfToken = data.csrf;
                        const meta = document.querySelector('meta[name="csrf-token"]');
                        if (meta) meta.setAttribute('content', data.csrf);
                    }
                    
                    // Profile info
                    document.getElementById('stName').innerText = u.name;
                    document.getElementById('stId').innerText = u.student_id || 'N/A';
                    document.getElementById('stSection').innerText = `${u.grade_level || 'Grade N/A'} - ${u.section || 'Unassigned'}`;
                    document.getElementById('stAdviser').innerText = u.adviser_name || 'None Assigned';
                    document.getElementById('stParentEmail').innerText = u.parent_email || (u.guardian_unsafe ? 'Redacted (unsafe guardian)' : 'N/A');
                    document.getElementById('stParentPhone').innerText = u.parent_phone || (u.guardian_unsafe ? 'Redacted (unsafe guardian)' : 'N/A');

                    const safetyNoteEl = document.getElementById('stGuardianSafetyNote');
                    if (safetyNoteEl) {
                        if (u.guardian_unsafe) {
                            safetyNoteEl.textContent = data.guardian_route_note || 'Registered guardian is marked unsafe. Use only the school-approved alternate contact or arrange safe school outreach.';
                            safetyNoteEl.classList.remove('hidden');
                        } else {
                            safetyNoteEl.classList.add('hidden');
                        }
                    }

                    const isLocked = Number(u.is_locked) === 1;
                    document.getElementById('stReportingLockedBadge')?.classList.toggle('hidden', !isLocked);
                    document.getElementById('btnUnlockReporting')?.classList.toggle('hidden', !isLocked);

                    // Initials
                    const names = u.name.split(' ');
                    let initials = names[0].charAt(0);
                    if (names.length > 1) initials += names[names.length - 1].charAt(0);
                    document.getElementById('stInitials').innerText = initials.toUpperCase();

                    // Risk Badge (Canonical platform colors)
                    const risk = data.currentRisk || 'LOW';
                    const riskBadge = document.getElementById('riskBadge');
                    riskBadge.innerText = `${risk} RISK`;
                    riskBadge.className = `px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider border ${
                        risk === 'CRITICAL' ? 'bg-[#FDF1F0] text-[#A62620] border-[#F1C4C1]' :
                        risk === 'HIGH' ? 'bg-[#FEF5EB] text-[#9A4D09] border-[#F2D2AE]' :
                        risk === 'MEDIUM' ? 'bg-[#EFF5FC] text-[#1F4B91] border-[#C3D7F2]' : 'bg-[#ECF7F0] text-[#165932] border-[#BFE2CC]'
                    }`;

                    // Summary Stats
                    document.getElementById('statTotalVents').innerText = data.totalVents;
                    document.getElementById('statBullyReports').innerText = data.bullyStats.total;
                    document.getElementById('statNotifications').innerText = data.totalNotifications;
                    document.getElementById('statHighestRisk').innerText = data.highestRisk;
                    document.getElementById('statHighestRisk').className = `text-3xl font-extrabold mt-1.5 ${
                        data.highestRisk === 'CRITICAL' ? 'text-[#C4322B]' :
                        data.highestRisk === 'HIGH' ? 'text-[#B85D0C]' :
                        data.highestRisk === 'MEDIUM' ? 'text-[#2558A8]' : 'text-[#1B6B3D]'
                    }`;
                    if (data.highestRiskDate) {
                        const dateFormatted = formatPHDate(data.highestRiskDate, {month: 'short', day: 'numeric', year: 'numeric'}, 'en-US');
                        document.getElementById('statHighestRiskDate').innerText = `Flagged on ${dateFormatted}`;
                    } else {
                        document.getElementById('statHighestRiskDate').innerText = `No recorded risk`;
                    }

                    // Render Charts
                    renderWellnessTrend(data.riskTimeline);
                    renderEmotions(data.emotionCounts);

                    // Render Tables & Timeline
                    renderIncidentsTable(data.bullyReports);
                    renderNotificationsTable(data.smsLogs, data.emailLogs);
                    renderTimeline(data.timeline);
                    renderNotes(data.notes);
                    renderStatusHistoryTable(data.statusHistory);
                })
                .catch(err => {
                    console.error("Failed to load case data:", err);
                    showCaseToast("Failed to load case data. Please refresh and try again.", "error");
                });
        }

        // Stepped Area Wellness Chart
        function renderWellnessTrend(timelineData) {
            if (wellnessChart) wellnessChart.destroy();

            const chartEl = document.getElementById('mainRiskChart');
            if (!timelineData || timelineData.length === 0) {
                chartEl.innerHTML = '<div style="height:280px;" class="w-full flex items-center justify-center text-[#5A6D62] text-sm font-medium">No Safe Space entries yet.</div>';
                return;
            }

            chartEl.replaceChildren();

            const options = {
                series: [{ name: 'Wellness Status', data: timelineData }],
                chart: {
                    type: 'area',
                    height: 280,
                    fontFamily: "'Plus Jakarta Sans', 'Inter', system-ui, sans-serif",
                    toolbar: { show: false },
                    zoom: { enabled: false }
                },
                colors: ['#1B4D30'],
                fill: {
                    type: 'gradient',
                    gradient: { shadeIntensity: 1, gradientToColors: ['#2F855A'], opacityFrom: 0.28, opacityTo: 0.03, stops: [0, 100] }
                },
                markers: {
                    size: 6,
                    colors: ['#FFFEFC'],
                    strokeColors: '#1B4D30',
                    strokeWidth: 3,
                    hover: { size: 8 }
                },
                dataLabels: { enabled: false },
                stroke: { curve: 'stepline', width: 3 },
                xaxis: {
                    type: 'datetime',
                    labels: {
                        style: { colors: '#5A6D62', fontSize: '11px', fontWeight: 500 },
                        formatter: function(value, timestamp) {
                            const ts = typeof timestamp === 'number' ? timestamp : value;
                            return formatPHDate(ts, { month: 'short', day: 'numeric' }, 'en-US');
                        }
                    }
                },
                yaxis: {
                    min: 15,
                    max: 110,
                    tickAmount: 4,
                    labels: {
                        style: { colors: '#43544A', fontSize: '11px', fontWeight: 600 },
                        formatter: function(val) {
                            if (Math.abs(val - 100) < 5) return 'CRITICAL';
                            if (Math.abs(val - 75) < 5) return 'HIGH';
                            if (Math.abs(val - 50) < 5) return 'MEDIUM';
                            if (Math.abs(val - 25) < 5) return 'LOW';
                            return '';
                        }
                    }
                },
                grid: { borderColor: '#E3EAE5', strokeDashArray: 3 },
                tooltip: {
                    x: {
                        formatter: function(val) {
                            return formatPHDate(val, { month: 'short', day: 'numeric', year: 'numeric', hour: '2-digit', minute: '2-digit' }, 'en-US');
                        }
                    },
                    y: {
                        formatter: function(val) {
                            if (val >= 100) return 'Critical Risk';
                            if (val >= 75) return 'High Risk';
                            if (val >= 50) return 'Medium Risk';
                            return 'Low Risk';
                        }
                    }
                }
            };

            wellnessChart = new ApexCharts(chartEl, options);
            wellnessChart.render();
        }

        // Emotions Bar Chart
        function renderEmotions(emotionCounts) {
            if (emotionChart) emotionChart.destroy();

            const chartEl = document.getElementById('emotionsChart');
            const categories = Object.keys(emotionCounts);
            const seriesData = Object.values(emotionCounts);

            if (categories.length === 0) {
                chartEl.innerHTML = '<div style="height:280px;" class="w-full flex items-center justify-center text-[#5A6D62] text-sm font-medium">No emotion analysis metrics recorded.</div>';
                return;
            }

            chartEl.replaceChildren();

            const options = {
                series: [{ name: 'Count', data: seriesData }],
                chart: {
                    type: 'bar',
                    height: 280,
                    fontFamily: "'Plus Jakarta Sans', 'Inter', system-ui, sans-serif",
                    toolbar: { show: false }
                },
                colors: ['#C8961E'],
                plotOptions: {
                    bar: {
                        borderRadius: 6,
                        horizontal: true,
                        barHeight: '58%'
                    }
                },
                dataLabels: { enabled: false },
                xaxis: {
                    categories: categories,
                    labels: { style: { colors: '#5A6D62', fontSize: '11px' } }
                },
                yaxis: {
                    labels: { style: { colors: '#314238', fontWeight: 600, fontSize: '12px' } }
                },
                grid: { borderColor: '#E3EAE5', strokeDashArray: 3 }
            };

            emotionChart = new ApexCharts(chartEl, options);
            emotionChart.render();
        }

        // Render Bullying Incidents Table
        function renderIncidentsTable(reports) {
            const tbody = document.getElementById('incidentsTableBody');
            tbody.replaceChildren();

            if (!reports || reports.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" class="py-6 px-4 text-left sm:text-center text-[#5A6D62] text-xs font-medium">No incident involvement recorded.</td></tr>';
                return;
            }

            reports.forEach(r => {
                let role = 'Involved';
                let roleBadge = 'bg-[#F1F4EF] text-[#314238] border border-[#DCE4DE]';
                if (r.reporter_student_id == studentId) {
                    role = 'Reporter';
                    roleBadge = 'bg-[#EFF5FC] text-[#1F4B91] border border-[#C3D7F2]';
                } else if (r.victim_student_id == studentId) {
                    role = 'Victim';
                    roleBadge = 'bg-[#FDF1F0] text-[#A62620] border border-[#F1C4C1]';
                } else if (r.bully_student_id == studentId) {
                    role = 'Accused Bully';
                    roleBadge = 'bg-[#FEF5EB] text-[#9A4D09] border border-[#F2D2AE]';
                }

                const dateStr = formatPHDate(r.created_at, {month: 'short', day: 'numeric', year: 'numeric'}, 'en-US');
                
                let statusBadge = '';
                let reviewerInfo = r.reviewed_by_name ? `<span class="text-xs text-[#5A6D62] font-normal leading-tight mt-0.5">by ${escapeHtml(r.reviewed_by_name)}</span>` : '';

                if (r.status === 'resolved' || r.status === 'Resolved') {
                    statusBadge = `<span class="px-2.5 py-1 rounded-lg bg-[#ECF7F0] text-[#165932] font-semibold border border-[#BFE2CC] flex flex-col w-max"><div class="flex items-center"><svg class="w-3.5 h-3.5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>Closed / Resolved</div>${reviewerInfo}</span>`;
                } else if (r.status === 'verified') {
                    statusBadge = `<span class="px-2.5 py-1 rounded-lg bg-[#ECF7F0] text-[#165932] font-semibold border border-[#BFE2CC] flex flex-col w-max"><div class="flex items-center"><svg class="w-3.5 h-3.5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>Verified True</div>${reviewerInfo}</span>`;
                } else if (['closed_unverified', 'confirmed_false', 'rejected_fake'].includes(r.status)) {
                    const reviewLabel = r.status === 'confirmed_false' ? 'Confirmed false' : (r.status === 'closed_unverified' ? 'Closed as unverified' : 'Earlier rejection');
                    statusBadge = `<span class="px-2.5 py-1 rounded-lg bg-[#FDF1F0] text-[#A62620] font-semibold border border-[#F1C4C1] flex flex-col w-max"><div class="flex items-center"><svg class="w-3.5 h-3.5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>${reviewLabel}</div>${reviewerInfo}</span>`;
                } else {
                    statusBadge = `<span class="px-2.5 py-1 rounded-lg bg-[#FEF5EB] text-[#9A4D09] font-semibold border border-[#F2D2AE] flex items-center w-max"><svg class="w-3.5 h-3.5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>Pending Review</span>`;
                }

                tbody.innerHTML += `
                    <tr class="hover:bg-[#F7FAF8] transition-colors">
                        <td class="py-3.5 px-3.5 font-semibold text-[#17231C] whitespace-nowrap">#${escapeHtml(r.id)}</td>
                        <td class="py-3.5 px-3.5 whitespace-nowrap"><span class="px-2.5 py-0.5 rounded-full text-xs font-semibold ${roleBadge}">${escapeHtml(role)}</span></td>
                        <td class="py-3.5 px-3.5 max-w-[220px] sm:max-w-xs truncate text-[#314238]">${escapeHtml(r.incident_details || '')}</td>
                        <td class="py-3.5 px-3.5 text-xs whitespace-nowrap">${statusBadge}</td>
                        <td class="py-3.5 px-3.5 text-[#5A6D62] text-xs font-medium whitespace-nowrap">${escapeHtml(dateStr)}</td>
                    </tr>
                `;
            });
        }

        // Render Notifications Table
        function renderNotificationsTable(smsLogs, emailLogs) {
            const tbody = document.getElementById('notificationsTableBody');
            tbody.replaceChildren();

            const allNotifs = [];
            smsLogs.forEach(s => allNotifs.push({ ...s, type: 'SMS', recipient: s.parent_number, timestamp: s.timestamp }));
            emailLogs.forEach(e => allNotifs.push({ ...e, type: 'Email', recipient: e.recipient_email, timestamp: e.timestamp }));

            allNotifs.sort((a, b) => parsePHDate(b.timestamp) - parsePHDate(a.timestamp));

            if (allNotifs.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" class="py-6 px-4 text-left sm:text-center text-[#5A6D62] text-xs font-medium">No alerts generated or sent.</td></tr>';
                return;
            }

            allNotifs.slice(0, 15).forEach(n => {
                const dateStr = formatPHDate(n.timestamp, {month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit'}, 'en-US');
                const statusColor = n.sent_status === 'sent' || n.sent_status === 'delivered' || n.sent_status === 'success' ? 'text-[#1B6B3D]' : 'text-[#9A4D09]';
                tbody.innerHTML += `
                    <tr class="hover:bg-[#F7FAF8] transition-colors">
                        <td class="py-3.5 px-3.5 font-semibold text-[#17231C] whitespace-nowrap">${escapeHtml(n.alert_type || 'Critical Warning')}</td>
                        <td class="py-3.5 px-3.5 font-medium text-[#314238] whitespace-nowrap">${escapeHtml(n.type)}</td>
                        <td class="py-3.5 px-3.5 text-[#43544A] font-mono text-xs">${escapeHtml(n.recipient || 'N/A')}</td>
                        <td class="py-3.5 px-3.5 whitespace-nowrap"><span class="flex items-center gap-1.5 ${statusColor} font-bold text-xs uppercase">• ${escapeHtml(n.sent_status || 'pending')}</span></td>
                        <td class="py-3.5 px-3.5 text-[#5A6D62] text-xs font-medium whitespace-nowrap">${escapeHtml(dateStr)}</td>
                    </tr>
                `;
            });
        }

        // Render Combined Chronological Event Feed
        function renderTimeline(timeline) {
            const feed = document.getElementById('chronTimeline');
            feed.replaceChildren();

            if (!timeline || timeline.length === 0) {
                feed.innerHTML = '<div class="text-center py-6 text-[#5A6D62] text-sm">No documented events.</div>';
                return;
            }

            timeline.slice(0, 25).forEach(item => {
                const dateStr = item.date ? formatPHDate(item.date, {month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit'}, 'en-US') : 'N/A';
                
                let iconBg = 'bg-[#DCE4DE] text-[#17231C]';
                let iconSvg = '';

                if (item.type === 'vent') {
                    const r = item.risk_level;
                    iconBg = r === 'CRITICAL' ? 'bg-[#C4322B] text-white' : r === 'HIGH' ? 'bg-[#D97706] text-white' : r === 'MEDIUM' ? 'bg-[#2558A8] text-white' : 'bg-[#1B6B3D] text-white';
                    iconSvg = `<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 10.742l1.99 9.961a1 1 0 001.99-.046l1.353-6.767a1 1 0 01.78-.78l6.767-1.352a1 1 0 00.046-1.99l-9.962-1.99a1 1 0 00-1.121 1.122z" /></svg>`;
                } else if (item.type === 'incident') {
                    iconBg = 'bg-[#B85D0C] text-white';
                    iconSvg = `<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>`;
                } else if (item.type === 'sms' || item.type === 'email') {
                    iconBg = 'bg-[#2558A8] text-white';
                    iconSvg = `<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" /></svg>`;
                } else if (item.type === 'note') {
                    iconBg = 'bg-[#1B4D30] text-white';
                    iconSvg = `<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>`;
                } else if (item.type === 'status_change') {
                    iconBg = 'bg-[#9B7112] text-white';
                    iconSvg = `<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" /></svg>`;
                }

                feed.innerHTML += `
                    <div class="relative pl-2 pb-2">
                        <span class="absolute -left-[35px] top-1.5 w-8 h-8 rounded-full ${iconBg} flex items-center justify-center ring-4 ring-[#FFFEFC]">
                            ${iconSvg}
                        </span>
                        <div>
                            <div class="flex flex-wrap justify-between items-baseline gap-2">
                                <h4 class="font-bold text-sm text-[#17231C]">${escapeHtml(item.title || '')}</h4>
                                <span class="text-xs text-[#5A6D62] font-medium tabular-nums">${escapeHtml(dateStr)}</span>
                            </div>
                            <p class="text-xs text-[#43544A] mt-1 leading-relaxed">${escapeHtml(item.description || '')}</p>
                            ${item.counselor ? `<span class="text-xs font-semibold text-[#1B4D30] block mt-1">Logged by: ${escapeHtml(item.counselor)}</span>` : ''}
                        </div>
                    </div>
                `;
            });
        }

        // Render Counselor Notes
        function renderNotes(notes) {
            const container = document.getElementById('notesContainer');
            container.replaceChildren();

            if (!notes || notes.length === 0) {
                container.innerHTML = '<div class="text-center py-8 text-[#5A6D62] text-xs font-medium">No counselor documentation logged.</div>';
                return;
            }

            notes.forEach(n => {
                const dateStr = n.created_at ? formatPHDate(n.created_at, {month: 'short', day: 'numeric', year: 'numeric', hour: '2-digit', minute: '2-digit'}, 'en-US') : 'N/A';
                const typeLabels = {
                    'general': 'General note',
                    'observation': 'Observation',
                    'intervention': 'Action/Intervention',
                    'recommendation': 'Recommendation',
                    'follow_up': 'Follow-Up Note'
                };
                
                container.innerHTML += `
                    <div class="p-4 rounded-xl border border-[#DCE4DE] bg-[#F6F5F0]/70 hover:bg-[#F1F4EF] transition relative group">
                        <div class="flex justify-between items-start gap-2">
                            <div>
                                <span class="text-xs font-semibold text-[#165932] bg-[#ECF7F0] px-2.5 py-0.5 rounded-full border border-[#BFE2CC]">
                                    ${escapeHtml(typeLabels[n.note_type] || 'Note')}
                                </span>
                                <h4 class="font-medium text-xs text-[#5A6D62] mt-1.5 tabular-nums">
                                    Logged by ${escapeHtml(n.counselor_name || 'System Counselor')} on ${escapeHtml(dateStr)}
                                </h4>
                            </div>
                            <button type="button" onclick="deleteNote(${Number(n.id)})" class="no-print sm:opacity-0 sm:group-hover:opacity-100 focus:opacity-100 p-1.5 text-[#A62620] hover:bg-[#FDF1F0] rounded-lg transition-opacity cursor-pointer" title="Delete Note" aria-label="Delete Note">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                            </button>
                        </div>
                        <p class="text-sm text-[#17231C] mt-3 whitespace-pre-line leading-relaxed">${escapeHtml(n.content || '')}</p>
                    </div>
                `;
            });
        }

        // Render Previous case status history (read-only)
        function renderStatusHistoryTable(history) {
            const tbody = document.getElementById('statusHistoryTableBody');
            tbody.replaceChildren();

            if (!history || history.length === 0) {
                tbody.innerHTML = '<tr><td colspan="4" class="py-6 px-4 text-center text-[#5A6D62] text-xs font-medium">No status change events logged.</td></tr>';
                return;
            }

            const cleanStatus = {
                'active_monitoring': 'Active Monitoring',
                'intervention_ongoing': 'Intervention Ongoing',
                'parent_consultation_required': 'Parent Consultation Required',
                'escalated': 'Escalated',
                'under_investigation': 'Under Investigation',
                'resolved': 'Resolved Case',
                'closed': 'Closed Case'
            };

            const statusBadges = {
                'active_monitoring': 'bg-[#ECF7F0] text-[#165932] border-[#BFE2CC]',
                'intervention_ongoing': 'bg-[#EFF5FC] text-[#1F4B91] border-[#C3D7F2]',
                'parent_consultation_required': 'bg-[#FEF5EB] text-[#9A4D09] border-[#F2D2AE]',
                'escalated': 'bg-[#FDF1F0] text-[#A62620] border-[#F1C4C1]',
                'under_investigation': 'bg-[#F1F4EF] text-[#314238] border-[#C2D0C6]',
                'resolved': 'bg-[#ECF7F0] text-[#165932] border-[#BFE2CC]',
                'closed': 'bg-[#F1F4EF] text-[#43544A] border-[#C2D0C6]'
            };

            history.forEach(h => {
                const dateStr = h.created_at ? formatPHDate(h.created_at, {month: 'short', day: 'numeric', year: 'numeric', hour: '2-digit', minute: '2-digit'}, 'en-US') : 'N/A';
                tbody.innerHTML += `
                    <tr class="hover:bg-[#F7FAF8] transition-colors">
                        <td class="py-3.5 px-3.5"><span class="px-2.5 py-0.5 rounded-full text-xs font-semibold border ${statusBadges[h.status] || 'bg-[#F1F4EF] text-[#43544A] border-[#C2D0C6]'}">${escapeHtml(cleanStatus[h.status] || h.status || 'Unknown')}</span></td>
                        <td class="py-3.5 px-3.5 text-xs text-[#314238] max-w-sm whitespace-pre-line">${escapeHtml(h.remarks || 'No remarks provided')}</td>
                        <td class="py-3.5 px-3.5 font-semibold text-xs text-[#17231C]">${escapeHtml(h.changed_by_name || 'System')}</td>
                        <td class="py-3.5 px-3.5 text-[#5A6D62] text-xs font-medium">${escapeHtml(dateStr)}</td>
                    </tr>
                `;
            });
        }

        // Note Form Submission
        function submitNote(e) {
            e.preventDefault();
            const form = document.getElementById('noteForm');
            const submitBtn = form?.querySelector('button[type="submit"]');
            if (submitBtn?.disabled) return;
            const noteType = document.getElementById('noteType').value;
            const content = document.getElementById('noteContent').value;

            const formData = new FormData();
            formData.append('note_type', noteType);
            formData.append('content', content);

            if (submitBtn) submitBtn.disabled = true;

            fetch(`${formBaseUrl}/${studentId}/note`, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
                body: formData
            })
            .then(res => {
                if (!res.ok) throw new Error("HTTP error " + res.status);
                return res.json();
            })
            .then(data => {
                document.getElementById('noteContent').value = '';
                showCaseToast('Counseling note saved.', 'success');
                loadCaseData();
            })
            .catch(err => {
                console.error("Note submit error:", err);
                showCaseToast("Failed to submit note. Please try again.", "error");
            })
            .finally(() => {
                if (submitBtn) submitBtn.disabled = false;
            });
        }

        // Delete Counselor Note
        function deleteNote(id) {
            if (!confirm("Are you sure you want to delete this counseling note? This action will archive it from active view.")) return;

            fetch(`${formBaseUrl}/note/delete/${id}`, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' }
            })
            .then(res => {
                if (!res.ok) throw new Error("HTTP error " + res.status);
                return res.json();
            })
            .then(data => {
                showCaseToast('Counseling note archived.', 'success');
                loadCaseData();
            })
            .catch(err => {
                console.error("Delete note error:", err);
                showCaseToast("Failed to delete note. Please try again.", "error");
            });
        }

        function startVideoMeeting() {
            document.getElementById('googleMeetError').classList.add('hidden');
            document.getElementById('googleMeetModal').classList.remove('hidden');
            document.getElementById('googleMeetModal').classList.add('flex');
            document.getElementById('googleMeetLink').focus();
        }

        function hideGoogleMeetDialog() {
            document.getElementById('googleMeetModal').classList.add('hidden');
            document.getElementById('googleMeetModal').classList.remove('flex');
        }

        function joinGoogleMeeting() {
            if (currentHostJoinUrl) window.open(currentHostJoinUrl, '_blank', 'noopener,noreferrer');
            else showCaseToast('This session is unavailable. Refresh the page and try again.', 'error');
        }

        async function endVideoMeeting() {
            if (!confirm('Close StudentShield access? You must also end the call for everyone in Google Meet.')) return;
            const button = document.getElementById('btnEndVideoMeeting');
            button.disabled = true;
            try {
                const response = await fetch(`${formBaseUrl}/${studentId}/meeting/cancel`, {
                    method: 'POST',
                    headers: {'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''}
                });
                const data = await response.json();
                if (!response.ok || data.status !== 'success') throw new Error(data.message || 'Unable to close the session.');
                currentHostJoinUrl = null;
                document.getElementById('btnJoinGoogleMeeting').classList.add('hidden');
                checkPendingRequest();
                showCaseToast(data.message || 'Session access closed.', 'success');
            } catch (e) { showCaseToast(e.message || 'Unable to close the session.', 'error'); }
            finally { button.disabled = false; }
        }

        function publishGoogleMeet(event) {
            event.preventDefault();
            const button = document.getElementById('publishGoogleMeetButton');
            const error = document.getElementById('googleMeetError');
            button.disabled = true;
            button.textContent = 'Publishing...';
            error.classList.add('hidden');
            const body = new URLSearchParams(new FormData(document.getElementById('googleMeetForm')));
            fetch(`${formBaseUrl}/${studentId}/meeting/start`, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
                body
            }).then(res => res.json()).then(data => {
                if (data.status !== 'success') throw new Error(data.message || 'Could not publish this meeting.');
                currentHostJoinUrl = data.join_url;
                hideGoogleMeetDialog();
                document.getElementById('pendingRequestBadge').classList.add('hidden');
                document.getElementById('btnStartVideoMeeting').classList.add('hidden');
                document.getElementById('btnJoinGoogleMeeting').classList.remove('hidden');
                document.getElementById('btnJoinGoogleMeeting').classList.add('flex');
                document.getElementById('btnEndVideoMeeting').classList.remove('hidden');
                document.getElementById('btnEndVideoMeeting').classList.add('flex');
                document.getElementById('googleMeetForm').reset();
            }).catch(err => {
                error.textContent = err.message;
                error.classList.remove('hidden');
            }).finally(() => {
                button.disabled = false;
                button.textContent = 'Publish for this student';
            });
        }

        // Bootstrap load
        window.addEventListener('DOMContentLoaded', loadCaseData);

        // Escape key closes any open modal on this page
        document.addEventListener('keydown', function(e) {
            if (e.key !== 'Escape') return;
            const meetModal  = document.getElementById('googleMeetModal');
            if (meetModal && !meetModal.classList.contains('hidden')) hideGoogleMeetDialog();
        });
    </script>
    <?= view('partials/session_idle_modal') ?>
    <!-- ── Floating Scroll-to-Top Button ── -->
    <button id="scrollTopBtn" type="button" class="case-scroll-top no-print" title="Back to top"
        aria-label="Scroll back to top">
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"
             fill="none" stroke="currentColor" stroke-width="2.4"
             stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <polyline points="18 15 12 9 6 15"/>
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
    </script>
</body>
</html>
