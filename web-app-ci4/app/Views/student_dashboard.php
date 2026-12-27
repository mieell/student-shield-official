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
                        sans: ['Plus Jakarta Sans', 'Nunito', 'system-ui', 'sans-serif'],
                        heading: ['Fraunces', 'Georgia', 'serif'],
                        display: ['Fraunces', 'Georgia', 'serif']
                    },
                    colors: {
                        white: '#FFFEFC',
                        black: '#17231C',
                        gray: {
                            50: '#F6F5F0',
                            100: '#F1F4EF',
                            200: '#DCE4DE',
                            300: '#C2D0C6',
                            400: '#8DA094',
                            500: '#5A6D62',
                            600: '#43544A',
                            700: '#314238',
                            800: '#223128',
                            900: '#17231C',
                        },
                        red: {
                            50: '#FDF3EF',
                            100: '#FAE6DF',
                            200: '#EFC9BC',
                            500: '#C24634',
                            600: '#A83A28',
                            700: '#8B2D1F',
                        },
                        primary: StudentShieldBrand.primary,
                        gold: { DEFAULT: '#C8961E', light: '#E5BC54', bright: '#FDF6E2', dark: '#9A7214' },
                        calm: {
                            50: '#F2F7F3',
                            100: '#E2EFE6',
                            200: '#C5DFCD',
                            300: '#9BC4A9',
                            400: '#6BA27F',
                            500: '#3D7D56',
                            600: '#27633F',
                            700: '#1B4D30',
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
        /* Botanical Sanctuary — Student Dashboard */
        body.student-home.student-sanctuary {
            --sanctuary-canvas: var(--ss-canvas, #F6F5F0);
            --sanctuary-surface: var(--ss-surface, #FFFEFC);
            --sanctuary-soft: var(--ss-surface-soft, #F1F4EF);
            --sanctuary-warm: var(--ss-surface-warm, #FCF9F0);
            --sanctuary-forest: var(--ss-forest, #1B4D30);
            --sanctuary-forest-deep: var(--ss-forest-deep, #123621);
            --sanctuary-forest-soft: var(--ss-forest-soft, #E9F2EC);
            --sanctuary-gold: var(--ss-gold, #C8961E);
            --sanctuary-gold-soft: var(--ss-gold-soft, #FDF6E2);
            --sanctuary-border: var(--ss-border, #DCE4DE);
            --sanctuary-border-strong: var(--ss-border-strong, #C2D0C6);
            --sanctuary-ink: var(--ss-ink, #17231C);
            --sanctuary-ink-secondary: var(--ss-ink-secondary, #43544A);
            --sanctuary-ink-muted: var(--ss-ink-muted, #5A6D62);
            --sanctuary-shadow: 0 2px 4px -1px rgba(18, 54, 33, .05), 0 12px 28px -12px rgba(18, 54, 33, .11), inset 0 1px 0 rgba(255, 255, 255, .85);
            --sanctuary-display: var(--ss-font-display, 'Fraunces', Georgia, serif);
            --sanctuary-sans: var(--ss-font-sans, 'Plus Jakarta Sans', system-ui, sans-serif);

            font-family: var(--sanctuary-sans);
            color: var(--sanctuary-ink);
            background-color: var(--sanctuary-canvas);
            background-image:
                radial-gradient(ellipse 68% 48% at 12% 6%, rgba(27, 77, 48, 0.07) 0%, transparent 62%),
                radial-gradient(ellipse 54% 44% at 88% 12%, rgba(200, 150, 30, 0.08) 0%, transparent 58%),
                radial-gradient(ellipse 64% 48% at 50% 100%, rgba(27, 77, 48, 0.05) 0%, transparent 64%);
            background-attachment: fixed;
        }

        body.student-home.student-sanctuary button,
        body.student-home.student-sanctuary input,
        body.student-home.student-sanctuary select,
        body.student-home.student-sanctuary textarea {
            font-family: var(--sanctuary-sans);
        }

        body.student-home.student-sanctuary .font-heading {
            font-family: var(--sanctuary-display);
        }

        body.student-home.student-sanctuary :is(a, button):focus-visible {
            outline: 2px solid var(--sanctuary-gold);
            outline-offset: 2px;
            box-shadow: 0 0 0 3px rgba(200, 150, 30, 0.35);
        }

        /* Top Navigation Bar */
        body.student-home.student-sanctuary > nav.sanctuary-nav {
            position: sticky;
            top: 0;
            width: 100%;
            z-index: 40;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 14px max(20px, calc((100% - 1140px) / 2 + 28px));
            background: rgba(255, 254, 252, 0.86);
            -webkit-backdrop-filter: blur(12px);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--sanctuary-border);
        }

        .sanctuary-brand-crest {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            background: var(--sanctuary-soft);
            border: 1px solid var(--sanctuary-border);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .sanctuary-brand-name {
            font-family: var(--sanctuary-display);
            font-weight: 600;
            font-size: 19px;
            line-height: 1.1;
            letter-spacing: -0.02em;
            color: var(--sanctuary-forest);
        }

        .sanctuary-brand-sub {
            font-family: var(--sanctuary-sans);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: #8A6510;
            margin-top: 2px;
        }

        .sanctuary-signout-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 44px;
            padding: 9px 16px;
            border-radius: 10px;
            border: 1px solid var(--sanctuary-border-strong);
            background: var(--sanctuary-surface);
            color: var(--sanctuary-ink);
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 160ms ease, border-color 160ms ease, color 160ms ease;
        }

        .sanctuary-signout-btn:hover {
            background: var(--sanctuary-forest-soft);
            border-color: var(--sanctuary-forest);
            color: var(--sanctuary-forest-deep);
        }

        /* Main Centered Sanctuary Layout */
        body.student-home.student-sanctuary .student-home-content {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            align-items: center;
            gap: 28px;
            width: 100%;
            max-width: 1140px;
            margin: auto;
            padding: 36px 28px 40px;
        }

        body.student-home.student-sanctuary .student-home-intro {
            text-align: center;
            margin: 0 auto;
            max-width: 680px;
        }

        .sanctuary-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 5px 14px;
            margin-bottom: 14px;
            border-radius: 9999px;
            background: var(--sanctuary-forest-soft);
            border: 1px solid #C6DEC9;
            color: var(--sanctuary-forest);
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.04em;
        }

        .sanctuary-eyebrow-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: var(--sanctuary-forest);
        }

        body.student-home.student-sanctuary .student-home-artwork {
            display: block;
            width: 280px;
            max-width: 72%;
            height: 122px;
            object-fit: contain;
            margin: 0 auto 14px;
            filter: drop-shadow(0 10px 20px rgba(18, 54, 33, 0.09));
        }

        body.student-home.student-sanctuary .student-home-intro h1 {
            font-family: var(--sanctuary-display);
            font-size: clamp(32px, 3.6vw, 48px);
            font-weight: 600;
            line-height: 1.14;
            letter-spacing: -0.028em;
            color: var(--sanctuary-ink);
            margin: 0 auto 12px;
            font-variation-settings: "SOFT" 50, "opsz" 48;
            text-wrap: balance;
        }

        body.student-home.student-sanctuary .student-home-intro > p {
            font-size: 16.5px;
            line-height: 1.62;
            color: var(--sanctuary-ink-secondary);
            margin: 0 auto;
            max-width: 56ch;
        }

        /* Two Semantic Action Cards */
        body.student-home.student-sanctuary .student-home-actions {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 24px;
            width: 100%;
            max-width: none;
        }

        body.student-home.student-sanctuary .student-home-actions > .glass-card.sanctuary-card {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 0;
            padding: 30px 30px 26px;
            border-radius: 22px;
            background: var(--sanctuary-surface);
            border: 1px solid var(--sanctuary-border);
            box-shadow: var(--sanctuary-shadow);
            text-decoration: none;
            overflow: hidden;
            transition: transform 280ms cubic-bezier(0.16, 1, 0.3, 1), border-color 200ms ease, box-shadow 280ms cubic-bezier(0.16, 1, 0.3, 1), background-color 200ms ease;
        }

        body.student-home.student-sanctuary .student-home-actions > .glass-card.sanctuary-card::before {
            content: '';
            position: absolute;
            inset: 0 0 auto 0;
            height: 3px;
            opacity: 0.85;
            transition: opacity 200ms ease;
        }

        body.student-home.student-sanctuary .student-home-actions > .glass-card.sanctuary-card--vent::before {
            background: linear-gradient(90deg, var(--sanctuary-forest) 0%, #3E825A 100%);
        }

        body.student-home.student-sanctuary .student-home-actions > .glass-card.sanctuary-card--report::before {
            background: linear-gradient(90deg, #B85A32 0%, #D98A42 100%);
        }

        /* Icon Wells — Distinct Semantic Craft */
        body.student-home.student-sanctuary .student-home-actions .sanctuary-card .student-choice-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 56px;
            height: 56px;
            border-radius: 16px;
            margin: 0 0 20px;
            flex-shrink: 0;
            transition: transform 240ms cubic-bezier(0.16, 1, 0.3, 1), background-color 200ms ease, border-color 200ms ease;
        }

        body.student-home.student-sanctuary .student-home-actions .sanctuary-card .student-choice-icon svg {
            width: 28px;
            height: 28px;
        }

        body.student-home.student-sanctuary .student-home-actions .sanctuary-card--vent .student-choice-icon {
            background: var(--sanctuary-forest-soft);
            border: 1px solid #C6DEC9;
            color: var(--sanctuary-forest);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.8);
        }

        body.student-home.student-sanctuary .student-home-actions .sanctuary-card--report .student-choice-icon {
            background: #FDF1E8;
            border: 1px solid #EDCBB4;
            color: #A84A24;
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.8);
        }

        body.student-home.student-sanctuary .student-home-actions .sanctuary-card > h2 {
            font-family: var(--sanctuary-display);
            font-size: 25px;
            font-weight: 600;
            line-height: 1.22;
            letter-spacing: -0.02em;
            color: var(--sanctuary-ink);
            margin: 0 0 10px;
            transition: color 180ms ease;
        }

        body.student-home.student-sanctuary .student-home-actions .sanctuary-card > p {
            font-size: 14.5px;
            line-height: 1.66;
            color: var(--sanctuary-ink-secondary);
            margin: 0 0 24px;
            flex: 1;
        }

        body.student-home.student-sanctuary .student-home-actions .sanctuary-card > .sanctuary-card-cta {
            width: 100%;
            margin-top: auto;
            padding-top: 16px;
            border-top: 1px solid var(--sanctuary-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 14px;
            font-weight: 700;
            letter-spacing: 0.01em;
            min-height: 40px;
        }

        body.student-home.student-sanctuary .student-home-actions .sanctuary-card--vent > .sanctuary-card-cta {
            color: var(--sanctuary-forest);
        }

        body.student-home.student-sanctuary .student-home-actions .sanctuary-card--report > .sanctuary-card-cta {
            color: #9D411E;
        }

        body.student-home.student-sanctuary .student-home-actions .sanctuary-card--locked > .sanctuary-card-cta {
            color: var(--sanctuary-ink-muted);
        }

        body.student-home.student-sanctuary .student-home-actions .sanctuary-card .sanctuary-cta-arrow {
            transition: transform 220ms cubic-bezier(0.16, 1, 0.3, 1);
        }

        /* Distinct Hover States */
        @media (hover: hover) and (pointer: fine) {
            body.student-home.student-sanctuary .student-home-actions > a.sanctuary-card--vent:hover {
                transform: translateY(-4px);
                border-color: var(--sanctuary-forest);
                background: #FFFEFC;
                box-shadow: 0 8px 20px -8px rgba(27, 77, 48, 0.16), 0 24px 44px -18px rgba(27, 77, 48, 0.16), inset 0 1px 0 rgba(255, 255, 255, 0.9);
            }
            body.student-home.student-sanctuary .student-home-actions > a.sanctuary-card--vent:hover .student-choice-icon {
                background: #DCECE1;
                border-color: #A8CEB3;
                transform: scale(1.04);
            }
            body.student-home.student-sanctuary .student-home-actions > a.sanctuary-card--vent:hover > h2 {
                color: var(--sanctuary-forest);
            }
            body.student-home.student-sanctuary .student-home-actions > a.sanctuary-card--report:hover {
                transform: translateY(-4px);
                border-color: #B85A32;
                background: #FFFEFC;
                box-shadow: 0 8px 20px -8px rgba(168, 74, 36, 0.15), 0 24px 44px -18px rgba(168, 74, 36, 0.14), inset 0 1px 0 rgba(255, 255, 255, 0.9);
            }
            body.student-home.student-sanctuary .student-home-actions > a.sanctuary-card--report:hover .student-choice-icon {
                background: #FBE4D4;
                border-color: #E2B392;
                transform: scale(1.04);
            }
            body.student-home.student-sanctuary .student-home-actions > a.sanctuary-card--report:hover > h2 {
                color: #8E3B1B;
            }
            body.student-home.student-sanctuary .student-home-actions > a.sanctuary-card:hover .sanctuary-cta-arrow {
                transform: translateX(4px);
            }
        }

        /* Counselor Video Session Banner on Dashboard */
        body.student-home.student-sanctuary .student-home-meeting {
            grid-column: 1 / -1;
            width: 100%;
            max-width: none;
            margin: 0;
            border: 1px solid var(--sanctuary-border);
            border-radius: 20px;
            background: var(--sanctuary-surface);
            box-shadow: var(--sanctuary-shadow);
            overflow: hidden;
        }

        body.student-home.student-sanctuary .student-home-meeting .student-meet-card {
            border: 0;
            border-radius: 0;
            box-shadow: none;
            background: transparent;
            padding: 18px 26px;
        }

        body.student-home.student-sanctuary .student-home-footer {
            grid-column: 1 / -1;
            margin: 6px 0 0;
            text-align: center;
        }

        body.student-home.student-sanctuary .student-home-footer p {
            color: var(--sanctuary-ink-muted);
            font-size: 12.5px;
            font-weight: 500;
            letter-spacing: 0.03em;
        }

        @media (min-width: 900px) and (max-height: 850px) {
            body.student-home.student-sanctuary .student-home-content {
                gap: 18px;
                padding: 20px 28px 24px;
            }
            body.student-home.student-sanctuary .student-home-artwork {
                width: 230px;
                height: 98px;
                margin-bottom: 10px;
            }
            body.student-home.student-sanctuary .student-home-intro h1 {
                font-size: 36px;
                margin-bottom: 8px;
            }
            body.student-home.student-sanctuary .student-home-actions > .glass-card.sanctuary-card {
                padding: 24px 26px 22px;
            }
            body.student-home.student-sanctuary .student-home-actions .sanctuary-card .student-choice-icon {
                width: 48px;
                height: 48px;
                margin-bottom: 14px;
            }
        }

        @media (max-width: 899px) {
            body.student-home.student-sanctuary .student-home-content {
                padding: 24px 18px 32px;
                gap: 20px;
                max-width: 640px;
            }
            body.student-home.student-sanctuary .student-home-actions {
                grid-template-columns: minmax(0, 1fr);
                gap: 16px;
            }
            body.student-home.student-sanctuary .student-home-actions > .glass-card.sanctuary-card {
                padding: 24px 22px 20px;
                border-radius: 18px;
            }
            body.student-home.student-sanctuary .student-home-meeting .student-meet-card {
                padding: 18px 20px;
            }
        }

        @media (max-width: 600px) {
            body.student-home.student-sanctuary > nav.sanctuary-nav {
                padding: 12px 16px;
            }
            .sanctuary-brand-name {
                font-size: 17px;
            }
            .sanctuary-brand-sub {
                font-size: 10px;
            }
            body.student-home.student-sanctuary .student-home-intro h1 {
                font-size: 30px;
            }
            body.student-home.student-sanctuary .student-home-intro > p {
                font-size: 15px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            body.student-home.student-sanctuary .student-home-actions > a.sanctuary-card:hover,
            body.student-home.student-sanctuary .student-home-actions > a.sanctuary-card:hover .student-choice-icon,
            body.student-home.student-sanctuary .student-home-actions > a.sanctuary-card:hover .sanctuary-cta-arrow {
                transform: none !important;
            }
        }
    </style>
</head>
<body class="student-home school-student-page student-sanctuary antialiased min-h-screen flex flex-col relative overflow-x-hidden">

    <!-- Top Navigation (form remains direct child of nav for security & layout contract) -->
    <nav class="sanctuary-nav">
        <a href="<?= base_url('student/dashboard') ?>"
           aria-label="Go to StudentShield action selection"
           class="flex min-h-11 items-center gap-3 rounded-xl no-underline">
            <div class="sanctuary-brand-crest">
                <img src="<?= base_url('images/logo.png?v=6') ?>" alt="" class="h-8 w-8 object-contain">
            </div>
            <div class="flex flex-col">
                <span class="sanctuary-brand-name">StudentShield</span>
                <span class="sanctuary-brand-sub">Mental Wellness Portal</span>
            </div>
        </a>
        <form action="<?= base_url('logout') ?>" method="POST" class="inline m-0"><?= csrf_field() ?><button type="submit" class="sanctuary-signout-btn">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
            Sign Out
        </button></form>
    </nav>

    <!-- Main Content (Centered) -->
    <div class="student-home-content relative z-20 flex-1">

        <!-- Header Section -->
        <div class="student-home-intro">
            <img class="student-home-artwork" src="<?= base_url('images/student-welcome-counselor.webp') ?>" alt="" width="800" height="334" decoding="async" aria-hidden="true">
            <span class="sanctuary-eyebrow">
                <span class="sanctuary-eyebrow-dot" aria-hidden="true"></span>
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
            <a href="<?= base_url('student/vent') ?>" class="glass-card sanctuary-card sanctuary-card--vent group">
                <div class="student-choice-icon">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                    </svg>
                </div>

                <h2>Safe Space</h2>
                <p>
                    Write down how you feel, what worries you, or what made today hard. It is encrypted and judgment-free, and only your connected counselors can read what you write.
                </p>

                <div class="sanctuary-card-cta">
                    <span>Enter Safe Space</span>
                    <svg class="w-4 h-4 sanctuary-cta-arrow" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                </div>
            </a>

            <!-- PATH 2: INCIDENT REPORT -->
            <?php if (!empty($isLocked)): ?>
            <!-- LOCKED: Student cannot file reports -->
            <div class="glass-card sanctuary-card sanctuary-card--report sanctuary-card--locked opacity-65 cursor-not-allowed select-none">
                <div class="absolute inset-0 bg-[#17231C]/10 backdrop-blur-[1.5px] rounded-[22px] z-10 flex items-center justify-center p-4">
                    <div class="bg-[#FFFEFC] rounded-2xl px-6 py-4 shadow-lg text-center border border-[#EBC5C1]">
                        <svg class="w-8 h-8 text-[#A83A28] mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                        <p class="text-[#8B2D1F] font-bold text-sm">Reporting Suspended</p>
                        <p class="text-[#5A6D62] text-xs mt-1">Visit the Guidance Office</p>
                    </div>
                </div>
                <div class="student-choice-icon">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <h2>Report Bullying</h2>
                <p>
                    Reporting is paused on your account after several reports were marked as false. Please visit the Guidance Office to get it back.
                </p>
                <div class="sanctuary-card-cta">
                    <span class="inline-flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                        Access Locked
                    </span>
                </div>
            </div>
            <?php else: ?>
            <a href="<?= base_url('report-bullying') ?>" class="glass-card sanctuary-card sanctuary-card--report group">
                <div class="student-choice-icon">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>

                <h2>Report Bullying</h2>
                <p>
                    Use this if you or someone you know is dealing with <strong>bullying, serious harassment, threats, or danger</strong>. Your guidance counselor will review your report and help with the next steps.
                </p>

                <div class="sanctuary-card-cta">
                    <span>Make a Report</span>
                    <svg class="w-4 h-4 sanctuary-cta-arrow" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                </div>
            </a>
            <?php endif; ?>

        </div>

        <div class="student-home-meeting"><?= view('partials/student_meet_card') ?></div>

        <div class="student-home-footer">
            <p>© 2026 StudentShield · SVBSM</p>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════════ -->
    <!-- FALSE REPORT STRIKE WARNING MODAL                          -->
    <!-- Progressive discipline: Strike 1 = Warning, 2 = Final, 3 = Locked -->
    <!-- ═══════════════════════════════════════════════════════════ -->
    <?php $strikes = $falseReportStrikes ?? 0; ?>
    <?php if ($strikes >= 1 && $strikes < 3 && empty($isLocked)): ?>
    <div id="strikeWarningModal" class="fixed inset-0 z-[9999] flex items-center justify-center p-4" style="background: rgba(23, 35, 28, 0.55); backdrop-filter: blur(6px);">
        <div class="bg-[#FFFEFC] border border-[#DCE4DE] rounded-[22px] shadow-2xl max-w-md w-full p-8 text-center relative animate-[scaleIn_0.3s_ease-out]">

            <?php if ($strikes === 1): ?>
            <!-- STRIKE 1: Gentle Warning -->
            <div class="w-16 h-16 rounded-2xl bg-[#FDF6E2] text-[#9A7214] flex items-center justify-center mx-auto mb-5 border border-[#E8D093]">
                <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
            </div>
            <h3 class="text-2xl font-heading font-semibold text-[#17231C] mb-2">Accountability Notice</h3>
            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#FDF6E2] text-[#785609] text-xs font-bold mb-4 border border-[#E8D093]">
                <span class="w-2 h-2 rounded-full bg-[#C8961E]"></span> Strike 1 of 3
            </div>
            <p class="text-[#43544A] text-sm leading-relaxed mb-5">
                One of your recent incident reports was reviewed and <strong class="text-[#A83A28]">flagged as a false report</strong> by the school counselor.
                StudentShield is a serious safety tool designed to protect students. Please use it responsibly.
            </p>
            <p class="text-[#5A6D62] text-xs mb-6">Filing false reports wastes school resources and could put innocent people at risk.</p>

            <?php elseif ($strikes === 2): ?>
            <!-- STRIKE 2: Final Warning — Parent will be notified -->
            <div class="w-16 h-16 rounded-2xl bg-[#FDF1F0] text-[#A83A28] flex items-center justify-center mx-auto mb-5 border border-[#EBC5C1]">
                <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
            </div>
            <h3 class="text-2xl font-heading font-semibold text-[#8B2D1F] mb-2">Final Warning</h3>
            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#FDF1F0] text-[#8B2D1F] text-xs font-bold mb-4 border border-[#EBC5C1]">
                <span class="w-2 h-2 rounded-full bg-[#C24634] animate-pulse"></span> Strike 2 of 3
            </div>
            <p class="text-[#43544A] text-sm leading-relaxed mb-4">
                You now have <strong class="text-[#A83A28]">2 reports flagged as false</strong>. Your parent/guardian has been notified of this behavior.
            </p>
            <div class="bg-[#FDF3EF] border border-[#EBC5C1] rounded-2xl p-4 mb-6">
                <p class="text-[#8B2D1F] text-xs font-bold leading-relaxed">
                    WARNING: One more false report will result in <strong>automatic suspension of your reporting privileges</strong>. You will need to physically visit the Guidance Office to restore access.
                </p>
            </div>
            <?php endif; ?>

            <button onclick="document.getElementById('strikeWarningModal').remove()"
                    class="w-full min-h-[46px] bg-[#1B4D30] hover:bg-[#123621] text-[#FFFEFC] font-bold py-3 rounded-[10px] text-sm transition-colors shadow-sm cursor-pointer">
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
    <div class="fixed inset-0 z-[9998] flex items-center justify-center p-4" style="background: rgba(23, 35, 28, 0.72); backdrop-filter: blur(8px);">
        <div class="bg-[#FFFEFC] border border-[#DCE4DE] rounded-[22px] shadow-2xl max-w-lg w-full p-6 sm:p-10 text-center">
            <div class="w-18 h-18 rounded-2xl bg-[#FDF1F0] text-[#A83A28] flex items-center justify-center mx-auto mb-5 p-4 border border-[#EBC5C1]">
                <svg class="w-9 h-9" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
            </div>
            <h3 class="text-2xl font-heading font-semibold text-[#8B2D1F] mb-3">Reporting Privileges Suspended</h3>
            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#FDF1F0] text-[#8B2D1F] text-xs font-bold mb-5 border border-[#EBC5C1]">
                <span class="w-2 h-2 rounded-full bg-[#C24634]"></span> Bullying reporting restricted
            </div>
            <p class="text-[#43544A] text-sm leading-relaxed mb-4">
                Your incident reporting access has been <strong class="text-[#A83A28]">temporarily suspended</strong>.
                This action was taken to protect other students and maintain the integrity of the reporting system.
            </p>
            <div class="bg-[#FCF9F0] border border-[#E7D9B4] rounded-2xl p-4 mb-6">
                <p class="text-[#6B4C07] text-xs font-bold leading-relaxed">
                    To restore your reporting privileges, please visit the <strong>Guidance Office</strong> for a disciplinary meeting.
                    You may still access the <strong>Safe Space (Vent)</strong> feature.
                </p>
            </div>
            <a href="<?= base_url('student/vent') ?>" class="block w-full min-h-[46px] bg-[#1B4D30] hover:bg-[#123621] text-[#FFFEFC] font-bold py-3.5 rounded-[10px] text-sm transition-colors shadow-sm mb-3 no-underline">
                Go to Safe Space Instead
            </a>
            <form action="<?= base_url('logout') ?>" method="POST" class="inline w-full"><?= csrf_field() ?>
                <button type="submit" class="w-full min-h-[46px] bg-[#F1F4EF] hover:bg-[#E2EBE4] text-[#43544A] font-bold py-3 rounded-[10px] text-sm transition-colors border border-[#DCE4DE] cursor-pointer">
                    Sign Out
                </button>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <?= view('partials/session_idle_modal') ?>
</body>
</html>
