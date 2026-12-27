<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="<?= base_url('images/logo.png?v=3') ?>">
    <link rel="shortcut icon" type="image/png" href="<?= base_url('images/logo.png?v=3') ?>">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= csrf_hash() ?>">
    <title>StudentShield - Path Selection</title>
    <link rel="preload" as="image" href="<?= base_url('images/logo.png?v=6') ?>">
    <script src="https://cdn.tailwindcss.com"></script>
    <?= view('partials/school_brand') ?>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Nunito', 'sans-serif'],
                        heading: ['Nunito', 'sans-serif']
                    },
                    colors: {
                        white: '#FBFDFB',
                        black: '#131A15',
                        gray: {
                            50: '#F4F7F5',
                            100: '#E6EBE8',
                            200: '#CFD9D4',
                            300: '#AAB8B1',
                            400: '#82958B',
                            500: '#61756B',
                            600: '#4D5D55',
                            700: '#3D4943',
                            800: '#2E3833',
                            900: '#212825',
                        },
                        red: {
                            50: '#FDF7F7',
                            100: '#FAEDED',
                            200: '#F4D6D6',
                            500: '#C4322B',
                            600: '#C4322B',
                            700: '#A62620',
                        },
                        primary: StudentShieldBrand.primary,
                        gold: { DEFAULT: '#D9AA2E', light: '#EAC255', bright: '#FCEEA1', dark: '#B5881D' },
                        calm: {
                            50: '#F2F7F3',
                            100: '#E2EFE6',
                            200: '#C5DFCD',
                            300: '#9BC4A9',
                            400: '#6BA27F',
                            500: '#3D7D56',
                            600: '#27633F',
                            700: '#235D3A',
                            800: '#143B24',
                            900: '#0E2919',
                        }
                    }
                }
            }
        }
    </script>
    <?= view('partials/ui_polish') ?>
    <style>
        .bg-student {
            background:
                radial-gradient(ellipse at 85% 85%, rgba(0, 0, 0, 0.16) 0%, transparent 60%),
                radial-gradient(ellipse at 70% 10%, rgba(217, 170, 46, 0.10) 0%, transparent 45%),
                linear-gradient(160deg, #128F42 0%, #0E7C38 55%, #09682D 100%);
            background-attachment: fixed;
        }
        .bg-grid {
            position: fixed;
            inset: 0;
            z-index: 0;
            pointer-events: none;
            background-image:
                linear-gradient(rgba(255, 255, 255, 0.035) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.035) 1px, transparent 1px);
            background-size: 48px 48px;
        }
        .bg-rings {
            position: fixed;
            inset: 0;
            z-index: 0;
            pointer-events: none;
            overflow: hidden;
        }
        .bg-rings::before {
            content: '';
            position: absolute;
            width: 520px;
            height: 520px;
            border-radius: 50%;
            border: 2px solid rgba(255, 255, 255, 0.10);
            top: -200px;
            left: -200px;
            box-shadow: inset 0 0 0 40px rgba(255, 255, 255, 0.03);
        }
        .bg-rings::after {
            content: '';
            position: absolute;
            width: 420px;
            height: 420px;
            border-radius: 50%;
            border: 2px solid rgba(255, 255, 255, 0.08);
            bottom: -160px;
            right: -160px;
            box-shadow: inset 0 0 0 30px rgba(255, 255, 255, 0.03);
        }
        .ambient-orb {
            position: fixed;
            border-radius: 9999px;
            pointer-events: none;
            z-index: 0;
            filter: blur(64px);
        }

        body.student-home {
            font-family: 'Nunito', sans-serif;
            color: #FFFFFF;
        }
        body.student-home > nav.student-home-nav {
            position: relative;
            z-index: 30;
            width: 100%;
            padding: 18px 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            background: transparent;
            border-bottom: 1px solid rgba(255, 255, 255, 0.10);
        }
        .student-home-brand-crest {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(255, 255, 255, 0.22);
            backdrop-filter: blur(8px);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .student-home-signout {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            min-height: 42px;
            padding: 8px 16px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 700;
            color: rgba(255, 255, 255, 0.95);
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.24);
            backdrop-filter: blur(8px);
            transition: background-color 180ms ease, border-color 180ms ease, transform 180ms ease;
            cursor: pointer;
        }
        .student-home-signout:hover {
            background: rgba(255, 255, 255, 0.22);
            border-color: rgba(255, 255, 255, 0.38);
            color: #FFFFFF;
        }
        .student-home-signout:focus-visible {
            outline: none;
            box-shadow: 0 0 0 3px rgba(234, 194, 85, 0.6);
        }

        body.student-home .student-home-content {
            position: relative;
            z-index: 20;
            width: 100%;
            max-width: 1060px;
            margin: 0 auto;
            padding: 28px 24px 36px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 28px;
            flex: 1 0 auto;
        }
        body.student-home .student-home-intro {
            text-align: center;
            max-width: 680px;
        }
        body.student-home .student-home-artwork {
            width: 280px;
            height: 118px;
            object-fit: contain;
            margin: 0 auto 12px;
            display: block;
            filter: drop-shadow(0 12px 24px rgba(5, 52, 24, 0.25));
        }
        body.student-home .student-home-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 5px 13px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(255, 255, 255, 0.24);
            color: #FFF4C7;
            font-size: 11.5px;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            margin-bottom: 12px;
            backdrop-filter: blur(6px);
        }
        body.student-home .student-home-eyebrow-dot {
            width: 7px;
            height: 7px;
            border-radius: 999px;
            background: #EAC255;
        }
        body.student-home .student-home-intro h1 {
            font-family: 'Nunito', sans-serif;
            font-size: clamp(32px, 4.4vw, 48px);
            font-weight: 900;
            line-height: 1.12;
            letter-spacing: -0.02em;
            color: #FFFFFF;
            margin: 0 0 12px;
            text-shadow: 0 2px 12px rgba(5, 52, 24, 0.18);
        }
        body.student-home .student-home-intro p {
            color: rgba(255, 255, 255, 0.90);
            font-size: 16px;
            line-height: 1.6;
            max-width: 560px;
            margin: 0 auto;
        }

        body.student-home .student-home-actions {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 24px;
            width: 100%;
            max-width: 980px;
        }
        .glass-card {
            position: relative;
            display: flex;
            flex-direction: column;
            border-radius: 22px;
            padding: 30px 32px 24px;
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.98) 0%, rgba(250, 253, 251, 0.94) 100%);
            border: 1px solid rgba(255, 255, 255, 0.55);
            box-shadow: 0 10px 32px -12px rgba(5, 52, 24, 0.36), 0 2px 6px -1px rgba(5, 52, 24, 0.14);
            backdrop-filter: blur(18px);
            overflow: hidden;
            text-decoration: none;
            transition: transform 280ms cubic-bezier(0.16, 1, 0.3, 1), box-shadow 280ms cubic-bezier(0.16, 1, 0.3, 1), border-color 200ms ease, background 200ms ease;
        }
        .glass-card::before {
            content: '';
            position: absolute;
            inset: 0 0 auto 0;
            height: 4px;
            border-radius: 22px 22px 0 0;
            background: linear-gradient(90deg, #235D3A 0%, #2F754A 100%);
        }
        .glass-card--report::before {
            background: linear-gradient(90deg, #C4322B 0%, #D9534F 100%);
        }
        .student-choice-icon {
            width: 56px;
            height: 56px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 18px;
            border: 1px solid transparent;
            transition: transform 260ms cubic-bezier(0.16, 1, 0.3, 1), background-color 200ms ease, border-color 200ms ease;
        }
        .student-choice-icon svg {
            width: 28px;
            height: 28px;
        }
        .glass-card--vent .student-choice-icon {
            background: #EDF6F0;
            border-color: #BFE2CC;
            color: #235D3A;
        }
        .glass-card--report .student-choice-icon {
            background: #FDF1F0;
            border-color: #F1C4C1;
            color: #C4322B;
        }
        .glass-card h2 {
            font-family: 'Nunito', sans-serif;
            font-size: 24px;
            font-weight: 800;
            line-height: 1.25;
            color: #212825;
            margin: 0 0 10px;
            transition: color 200ms ease;
        }
        .glass-card p {
            color: #4D5D55;
            font-size: 14.5px;
            line-height: 1.62;
            margin: 0 0 22px;
            flex: 1;
        }
        .student-choice-cta {
            margin-top: auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            border-top: 1px solid #E2E8E5;
            padding-top: 16px;
            font-size: 13.5px;
            font-weight: 800;
            letter-spacing: 0.03em;
            text-transform: uppercase;
        }
        .glass-card--vent .student-choice-cta {
            color: #235D3A;
        }
        .glass-card--report .student-choice-cta {
            color: #C4322B;
        }
        .student-choice-cta svg {
            transition: transform 220ms cubic-bezier(0.16, 1, 0.3, 1);
        }
        @media (hover: hover) {
            a.glass-card:hover {
                transform: translateY(-5px);
                border-color: #EAC255;
                box-shadow: 0 24px 48px -18px rgba(5, 52, 24, 0.45), 0 6px 16px -6px rgba(5, 52, 24, 0.22);
                background: #FFFFFF;
            }
            a.glass-card--vent:hover .student-choice-icon {
                background: #DFEFE5;
                transform: scale(1.06);
            }
            a.glass-card--vent:hover h2 {
                color: #235D3A;
            }
            a.glass-card--report:hover .student-choice-icon {
                background: #F9E1DF;
                transform: scale(1.06);
            }
            a.glass-card--report:hover h2 {
                color: #A62620;
            }
            a.glass-card:hover .student-choice-cta svg {
                transform: translateX(4px);
            }
        }
        a.glass-card:focus-visible {
            outline: none;
            border-color: #EAC255;
            box-shadow: 0 0 0 4px rgba(234, 194, 85, 0.55), 0 18px 40px -16px rgba(5, 52, 24, 0.42);
        }
        a.glass-card:active {
            transform: translateY(0) scale(0.99);
            transition-duration: 100ms;
        }

        body.student-home .student-home-meeting {
            width: 100%;
            max-width: 980px;
            margin: 0;
            border-radius: 18px;
            border: 1px solid rgba(255, 255, 255, 0.40);
            background: rgba(255, 255, 255, 0.96);
            box-shadow: 0 10px 28px -14px rgba(5, 52, 24, 0.35);
            overflow: hidden;
        }
        body.student-home .student-home-meeting .student-meet-card {
            border: 0;
            border-radius: 0;
            box-shadow: none;
            background: transparent;
            padding: 16px 24px;
        }
        body.student-home .student-home-footer {
            margin-top: 4px;
            text-align: center;
        }
        body.student-home .student-home-footer p {
            color: rgba(255, 255, 255, 0.80);
            font-size: 12.5px;
            font-weight: 600;
            letter-spacing: 0.04em;
            margin: 0;
        }

        @media (min-width: 900px) and (max-height: 850px) {
            body.student-home .student-home-content {
                gap: 18px;
                padding: 18px 24px 22px;
            }
            body.student-home .student-home-artwork {
                width: 240px;
                height: 100px;
                margin-bottom: 8px;
            }
            body.student-home .student-home-intro h1 {
                font-size: 38px;
                margin-bottom: 8px;
            }
            .glass-card {
                padding: 24px 26px 20px;
            }
            .student-choice-icon {
                width: 48px;
                height: 48px;
                margin-bottom: 14px;
            }
        }
        @media (max-width: 820px) {
            body.student-home > nav.student-home-nav {
                padding: 14px 18px;
            }
            body.student-home .student-home-content {
                padding: 22px 18px 32px;
                gap: 20px;
            }
            body.student-home .student-home-actions {
                grid-template-columns: minmax(0, 1fr);
                gap: 16px;
            }
            .glass-card {
                padding: 24px 22px 20px;
                border-radius: 18px;
            }
            body.student-home .student-home-meeting .student-meet-card {
                padding: 16px 18px;
            }
        }
        @media (prefers-reduced-motion: reduce) {
            a.glass-card:hover,
            a.glass-card:hover .student-choice-icon,
            a.glass-card:hover .student-choice-cta svg {
                transform: none !important;
            }
        }
    </style>
</head>
<body class="student-home school-student-page text-white antialiased min-h-screen flex flex-col relative overflow-x-hidden bg-student">
    <div class="bg-grid" aria-hidden="true"></div>
    <div class="bg-rings" aria-hidden="true"></div>

    <!-- Soft ambient glow orbs matching original StudentShield wallpaper -->
    <div class="ambient-orb w-[400px] h-[400px] bg-gold/[0.10] top-[5%] right-[-8%]" aria-hidden="true"></div>
    <div class="ambient-orb w-[320px] h-[320px] bg-white/[0.08] bottom-[8%] left-[-8%]" aria-hidden="true"></div>
    <div class="ambient-orb w-[220px] h-[220px] bg-white/[0.05] top-[50%] left-[40%] -translate-x-1/2 -translate-y-1/2" aria-hidden="true"></div>

    <!-- Top Navigation (form remains direct child of nav for layout contract) -->
    <nav class="student-home-nav">
        <a href="<?= base_url('student/dashboard') ?>"
           aria-label="Go to StudentShield action selection"
           class="flex min-h-11 items-center gap-3 rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold">
            <div class="student-home-brand-crest">
                <img src="<?= base_url('images/logo.png?v=6') ?>" alt="" class="h-8 w-8 object-contain">
            </div>
            <div class="flex flex-col">
                <span class="font-heading font-extrabold text-white text-[16px] leading-none tracking-wide">StudentShield</span>
                <span class="text-[11px] text-white/85 font-bold uppercase tracking-widest mt-1">Mental Wellness Portal</span>
            </div>
        </a>
        <form action="<?= base_url('logout') ?>" method="POST" class="inline m-0"><?= csrf_field() ?><button type="submit" class="student-home-signout">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
            Sign Out
        </button></form>
    </nav>

    <!-- Main Content (Centered) -->
    <div class="student-home-content">

        <!-- Header Section -->
        <div class="student-home-intro">
            <img class="student-home-artwork" src="<?= base_url('images/student-welcome-counselor.webp') ?>" alt="" width="800" height="334" decoding="async" aria-hidden="true">
            <span class="student-home-eyebrow">
                <span class="student-home-eyebrow-dot" aria-hidden="true"></span>
                Private Student Sanctuary
            </span>
            <h1>How can we help you today?</h1>
            <p>
                Share how you’re feeling in Safe Space, or report bullying you experienced or witnessed.
            </p>
        </div>

        <!-- Choice Cards Container -->
        <div class="student-home-actions">

            <!-- PATH 1: SAFE SPACE (VENTING) -->
            <a href="<?= base_url('student/vent') ?>" class="glass-card glass-card--vent group">
                <div class="student-choice-icon">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                    </svg>
                </div>

                <h2>Safe Space</h2>
                <p>
                    Write down how you feel, what worries you, or what made today hard. It is encrypted and judgment-free, and only your connected counselors can read what you write.
                </p>

                <div class="student-choice-cta">
                    <span>Enter Safe Space</span>
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                </div>
            </a>

            <!-- PATH 2: INCIDENT REPORT -->
            <?php if (!empty($isLocked)): ?>
            <!-- LOCKED: Student cannot file reports -->
            <div class="glass-card glass-card--report opacity-60 cursor-not-allowed select-none">
                <div class="absolute inset-0 bg-gray-900/10 backdrop-blur-[1px] rounded-[22px] z-10 flex items-center justify-center p-4">
                    <div class="bg-white rounded-2xl px-6 py-4 shadow-lg text-center border border-red-200">
                        <svg class="w-8 h-8 text-red-500 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                        <p class="text-red-700 font-bold text-sm">Reporting Suspended</p>
                        <p class="text-gray-500 text-xs mt-1">Visit the Guidance Office</p>
                    </div>
                </div>
                <div class="student-choice-icon">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <h2>Report Bullying</h2>
                <p>
                    Reporting is paused on your account after several reports were marked as false. Please visit the Guidance Office to get it back.
                </p>
                <div class="student-choice-cta" style="color:#61756B;">
                    <span class="inline-flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                        Access Locked
                    </span>
                </div>
            </div>
            <?php else: ?>
            <a href="<?= base_url('report-bullying') ?>" class="glass-card glass-card--report group">
                <div class="student-choice-icon">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>

                <h2>Report Bullying</h2>
                <p>
                    Use this if you or someone you know is dealing with <strong>bullying, serious harassment, threats, or danger</strong>. Your guidance counselor will review your report and help with the next steps.
                </p>

                <div class="student-choice-cta">
                    <span>Make a Report</span>
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                </div>
            </a>
            <?php endif; ?>

        </div>

        <div class="student-home-meeting"><?= view('partials/student_meet_card') ?></div>

        <div class="student-home-footer">
            <p>© 2026 StudentShield · SVBSM</p>
        </div>
    </div>

    <!-- FALSE REPORT STRIKE WARNING MODAL -->
    <?php $strikes = $falseReportStrikes ?? 0; ?>
    <?php if ($strikes >= 1 && $strikes < 3 && empty($isLocked)): ?>
    <div id="strikeWarningModal" class="fixed inset-0 z-[9999] flex items-center justify-center p-4" style="background: rgba(10, 28, 17, 0.62); backdrop-filter: blur(6px);">
        <div class="bg-white border border-[#CFD9D4] rounded-[22px] shadow-2xl max-w-md w-full p-8 text-center relative animate-[scaleIn_0.3s_ease-out]">

            <?php if ($strikes === 1): ?>
            <div class="w-16 h-16 rounded-2xl bg-[#FFF4C7] text-[#7A5406] flex items-center justify-center mx-auto mb-5 border border-[#E8D493]">
                <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
            </div>
            <h3 class="text-xl font-heading font-extrabold text-gray-900 mb-2">Accountability Notice</h3>
            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#FFF4C7] text-[#7A5406] text-xs font-bold mb-4 border border-[#E8D493]">
                <span class="w-2 h-2 rounded-full bg-[#D9AA2E]"></span> Strike 1 of 3
            </div>
            <p class="text-gray-600 text-sm leading-relaxed mb-6">
                One of your recent incident reports was reviewed and <strong class="text-red-600">flagged as a false report</strong> by the school counselor.
                StudentShield is a serious safety tool designed to protect students. Please use it responsibly.
            </p>
            <p class="text-gray-500 text-xs mb-6">Filing false reports wastes school resources and could put innocent people at risk.</p>

            <?php elseif ($strikes === 2): ?>
            <div class="w-16 h-16 rounded-2xl bg-[#FDF1F0] text-[#C4322B] flex items-center justify-center mx-auto mb-5 border border-[#F1C4C1]">
                <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
            </div>
            <h3 class="text-2xl font-heading font-extrabold text-red-700 mb-2">Final Warning</h3>
            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#FDF1F0] text-red-700 text-xs font-bold mb-4 border border-[#F1C4C1]">
                <span class="w-2 h-2 rounded-full bg-red-500 animate-pulse"></span> Strike 2 of 3
            </div>
            <p class="text-gray-600 text-sm leading-relaxed mb-4">
                You now have <strong class="text-red-600">2 reports flagged as false</strong>. Your parent/guardian has been notified of this behavior.
            </p>
            <div class="bg-[#FDF1F0] border border-[#F1C4C1] rounded-2xl p-4 mb-6">
                <p class="text-red-700 text-xs font-bold leading-relaxed">
                    WARNING: One more false report will result in <strong>automatic suspension of your reporting privileges</strong>. You will need to physically visit the Guidance Office to restore access.
                </p>
            </div>
            <?php endif; ?>

            <button onclick="document.getElementById('strikeWarningModal').remove()"
                    class="w-full min-h-[46px] bg-[#235D3A] hover:bg-[#12331F] text-white font-bold py-3 rounded-xl text-sm transition-colors shadow-sm cursor-pointer">
                I Understand
            </button>
        </div>
    </div>
    <style>
        @keyframes scaleIn {
            from { opacity: 0; transform: scale(0.94); }
            to { opacity: 1; transform: scale(1); }
        }
    </style>
    <?php endif; ?>

    <?php if (!empty($isLocked)): ?>
    <!-- STRIKE 3: FULL LOCK OVERLAY -->
    <div class="fixed inset-0 z-[9998] flex items-center justify-center p-4" style="background: rgba(10, 28, 17, 0.78); backdrop-filter: blur(8px);">
        <div class="bg-white border border-[#CFD9D4] rounded-[22px] shadow-2xl max-w-lg w-full p-6 sm:p-10 text-center">
            <div class="w-20 h-20 rounded-2xl bg-[#FDF1F0] text-[#C4322B] flex items-center justify-center mx-auto mb-5 border border-[#F1C4C1]">
                <svg class="w-9 h-9" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
            </div>
            <h3 class="text-2xl font-heading font-extrabold text-red-700 mb-3">Reporting Privileges Suspended</h3>
            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#FDF1F0] text-red-700 text-xs font-bold mb-5 border border-[#F1C4C1]">
                <span class="w-2 h-2 rounded-full bg-red-500"></span> Bullying reporting restricted
            </div>
            <p class="text-gray-600 text-sm leading-relaxed mb-4">
                Your incident reporting access has been <strong class="text-red-600">temporarily suspended</strong>.
                This action was taken to protect other students and maintain the integrity of the reporting system.
            </p>
            <div class="bg-[#FFF4C7] border border-[#E8D493] rounded-2xl p-4 mb-6">
                <p class="text-[#7A5406] text-xs font-bold leading-relaxed">
                    To restore your reporting privileges, please visit the <strong>Guidance Office</strong> for a disciplinary meeting.
                    You may still access the <strong>Safe Space (Vent)</strong> feature.
                </p>
            </div>
            <a href="<?= base_url('student/vent') ?>" class="block w-full min-h-[46px] bg-[#235D3A] hover:bg-[#12331F] text-white font-bold py-3.5 rounded-xl text-sm transition-colors shadow-sm mb-3 no-underline">
                Go to Safe Space Instead
            </a>
            <form action="<?= base_url('logout') ?>" method="POST" class="inline w-full"><?= csrf_field() ?>
                <button type="submit" class="w-full min-h-[46px] bg-[#F4F7F5] hover:bg-[#E6EBE8] text-[#4D5D55] font-bold py-3 rounded-xl text-sm transition-colors border border-[#CFD9D4] cursor-pointer">
                    Sign Out
                </button>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <?= view('partials/session_idle_modal') ?>
</body>
</html>
