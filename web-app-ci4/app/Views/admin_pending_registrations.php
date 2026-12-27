<?php $registrationStatus = $registrationStatus ?? 'pending'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="csrf-token" content="<?= csrf_hash() ?>">
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="<?= base_url('images/logo.png?v=3') ?>">
    <link rel="shortcut icon" type="image/png" href="<?= base_url('images/logo.png?v=3') ?>">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StudentShield — Pending Registrations</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <?= view('partials/school_brand', ['studentPalette' => true]) ?>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'Inter', 'sans-serif'],
                        heading: ['Fraunces', 'Georgia', 'serif']
                    },
                    colors: {
                        primary: StudentShieldBrand.primary,
                        gold: { DEFAULT: '#C8961E', light: '#E3B94C', dark: '#9B7212' },
                    }
                }
            }
        }
    </script>
    <style>
        @media (max-width: 1440px) { html { font-size: 15px; } }
        @media (max-width: 1280px) { html { font-size: 14px; } }
        @media (max-width: 768px) { html { font-size: 16px; } } /* Reset for mobile */
        body {
            background-color: var(--ss-canvas, #F6F5F0);
            color: var(--ss-ink, #17231C);
            font-family: var(--ss-font-sans, 'Plus Jakarta Sans', system-ui, sans-serif);
        }
        h1, .registration-dialog-title, #manualConsentModalTitle {
            font-family: var(--ss-font-display, 'Fraunces', Georgia, serif);
        }
        h2, h3, h4 { font-family: var(--ss-font-sans, 'Plus Jakarta Sans', system-ui, sans-serif); }
        .glass-header {
            background: linear-gradient(160deg, var(--ss-forest, #1B4D30) 0%, var(--ss-forest-deep, #123621) 100%);
            border-bottom: 3px solid var(--ss-gold, #C8961E);
            box-shadow: 0 4px 20px -2px rgba(18, 54, 33, 0.35);
        }
        .dashboard-card {
            background: var(--ss-surface, #FFFEFC);
            border: 1px solid var(--ss-border, #DCE4DE);
            border-radius: var(--ss-radius-md, 16px);
            box-shadow: var(--ss-shadow-md, 0 2px 4px -2px rgba(23, 35, 28, 0.05), 0 12px 28px -16px rgba(23, 35, 28, 0.1));
        }
        .section-header {
            background: var(--ss-surface, #FFFEFC);
            color: var(--ss-ink, #17231C);
            padding: 18px 24px;
            border-bottom: 1px solid var(--ss-border, #DCE4DE);
            border-left: 0;
        }
        .staff-layout #staffMain .registration-table thead tr,
        .thead-green {
            background: var(--ss-surface-soft, #F1F4EF);
            color: var(--ss-ink-secondary, #43544A);
        }
        .staff-layout #staffMain .registration-table thead th,
        .thead-green th {
            color: var(--ss-ink-secondary, #43544A);
            background: var(--ss-surface-soft, #F1F4EF);
            border-bottom: 1px solid var(--ss-border, #DCE4DE);
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.02em;
            text-transform: none;
            padding-top: 13px;
            padding-bottom: 13px;
        }
        .badge-pending {
            background: var(--ss-gold-soft, #FDF6E2);
            color: #825605;
            border: 1px solid #E8D5A3;
        }
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes modalPop {
            from { opacity: 0; transform: translateY(10px) scale(0.975); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        .animate-slide-up { animation: slideUp 0.35s ease both; }
        .animate-modal-pop { animation: modalPop 0.24s cubic-bezier(0.16, 1, 0.3, 1) both; }
        #manualConsentModal[hidden], #manualConsentBanner[hidden] { display: none !important; }
        .approve-btn {
            background: var(--ss-forest, #1B4D30);
            color: #fff;
            transition: background-color 0.18s ease, box-shadow 0.18s ease, transform 0.18s ease;
        }
        .approve-btn:hover {
            background: var(--ss-forest-deep, #123621);
            transform: translateY(-1px);
            box-shadow: 0 5px 14px -4px rgba(18, 54, 33, 0.38);
        }
        .custom-scrollbar {
            scrollbar-width: thin;
            scrollbar-color: var(--ss-border-strong, #C2D0C6) var(--ss-surface-soft, #F1F4EF);
        }
        @supports not (scrollbar-color: auto) {
            .custom-scrollbar { scrollbar-width: auto; }
            .custom-scrollbar::-webkit-scrollbar { width: 5px; height: 5px; }
            .custom-scrollbar::-webkit-scrollbar-track { background: var(--ss-surface-soft, #F1F4EF); border-radius: 10px; }
            .custom-scrollbar::-webkit-scrollbar-thumb { background: var(--ss-border-strong, #C2D0C6); border-radius: 10px; }
        }
        .live-dot { animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite; }
        @keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: .4; } }
        .registration-table { width: 100%; font-variant-numeric: tabular-nums; }
        @media (min-width: 768px) {
            .registration-table th, .registration-table td { padding-left: .85rem; padding-right: .85rem; }
            .registration-table th:first-child, .registration-table td:first-child { padding-left: 1.25rem; padding-right: .5rem; }
            .registration-table th:last-child, .registration-table td:last-child { padding-right: 1.25rem; }
        }
        @media (max-width: 768px) {
            .staff-layout #staffMain .staff-filter-bar.registration-filter-bar { display: flex; flex-direction: column; align-items: stretch; gap: 10px; padding: 12px 16px; }
            .staff-layout #staffMain .registration-filter-bar form,
            .staff-layout #staffMain .registration-filter-bar > div { width: 100%; max-width: none; margin-left: 0; }
        }
        .registration-contact > div { max-width: 15rem; overflow-wrap: break-word; }
        .registration-contact svg { flex-shrink: 0; }
        .guardian-verification { min-width: 0; max-width: none; margin: 0; padding: 1rem; background: var(--ss-surface-soft, #F1F4EF); border: 1px solid var(--ss-border, #DCE4DE); border-radius: var(--ss-radius-sm, 10px); text-align: left; }
        .registration-manage { display: inline-flex; flex-direction: column; align-items: center; gap: .375rem; text-align: center; }
        .registration-dialog { position: fixed; inset: 0; margin: auto; width: min(35rem, calc(100% - 2rem)); max-height: calc(100dvh - 2rem); overflow: hidden; padding: 0; border: 1px solid var(--ss-border, #DCE4DE); border-radius: var(--ss-radius-lg, 22px); background: var(--ss-surface, #FFFEFC); box-shadow: var(--ss-shadow-lg, 0 24px 64px -16px rgba(18, 36, 25, 0.36)); text-align: left; }
        .registration-dialog[open] { animation: modalPop 0.22s cubic-bezier(0.16, 1, 0.3, 1) both; }
        .registration-dialog::backdrop { background: rgba(18, 36, 25, 0.48); backdrop-filter: blur(5px); }
        .registration-actions .consent-action { display: inline-flex; align-items: center; justify-content: center; min-height: 42px; padding: .55rem .95rem; border-radius: var(--ss-radius-sm, 10px); font-size: .8rem; cursor: pointer; }
        .registration-actions .secondary-consent-btn { border: 1px solid var(--ss-border-strong, #C2D0C6); background: var(--ss-surface, #FFFEFC); color: var(--ss-forest, #1B4D30); transition: background-color 0.18s ease, border-color 0.18s ease; }
        .registration-actions .secondary-consent-btn:hover { background: var(--ss-forest-soft, #E9F2EC); border-color: var(--ss-forest, #1B4D30); }
        .registration-actions .archive-action { min-height: 38px; padding: .45rem .85rem; color: #A63232; border: 1px solid #F0C7C5; background: var(--ss-surface, #FFFEFC); transition: background-color 0.18s ease, border-color 0.18s ease; }
        .registration-actions .archive-action:hover { background: #FDF1F0; border-color: #E2A29E; }
        .registration-dialog details summary { cursor: pointer; font-size: .8rem; font-weight: 600; color: var(--ss-forest, #1B4D30); padding: .2rem 0; user-select: none; }
        .registration-dialog details .guardian-verification { border: 0; background: transparent; padding: .75rem 0 .15rem; }
        .guardian-verification h3 { color: var(--ss-ink, #17231C); font-size: .95rem; font-weight: 700; }
        .guardian-verification p { margin-top: .25rem; color: var(--ss-ink-muted, #5A6D62); font-size: .75rem; line-height: 1.5; }
        .guardian-verification .guardian-field { margin-top: .75rem; }
        .guardian-verification label { display: block; color: var(--ss-ink-secondary, #43544A); font-size: .75rem; font-weight: 600; }
        .guardian-verification input[type='text'], .guardian-verification input[type='tel'], .guardian-verification input[type='email'] { display: block; width: 100%; min-height: 42px; margin-top: .3rem; padding: .55rem .75rem; border: 1px solid var(--ss-border-strong, #C2D0C6); border-radius: var(--ss-radius-sm, 10px); background: var(--ss-surface, #FFFEFC); color: var(--ss-ink, #17231C); }
        .guardian-verification input:focus-visible { outline: 2.5px solid var(--ss-gold, #C8961E); outline-offset: 2px; border-color: var(--ss-forest, #1B4D30); }
        .guardian-verification .guardian-check { display: flex; align-items: flex-start; gap: .55rem; margin: .85rem 0 1rem; font-weight: 400; line-height: 1.45; cursor: pointer; }
        .guardian-verification .guardian-check input { width: 16px; height: 16px; flex: 0 0 16px; margin-top: 2px; accent-color: var(--ss-forest, #1B4D30); }
        .guardian-verification .guardian-actions { display: flex; flex-wrap: wrap; gap: .625rem; }
        .guardian-verification .guardian-actions > button { flex: 1 1 11rem; display: inline-flex; align-items: center; justify-content: center; text-align: center; min-height: 42px; padding: .55rem .9rem; border-radius: var(--ss-radius-sm, 10px); font-size: .8rem; line-height: 1.25; cursor: pointer; }
        .registration-page-header {
            padding-bottom: 18px;
            border-bottom: 1px solid var(--ss-border, #DCE4DE);
        }
        .registration-page-symbol {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            background: var(--ss-forest-soft, #E9F2EC);
            border: 1px solid #C8DDD0;
            color: var(--ss-forest, #1B4D30);
            display: grid;
            place-items: center;
            flex-shrink: 0;
        }
        @media (max-width: 767px) { .guardian-verification .guardian-actions > button { flex-basis: 100%; width: 100%; } }
        .registration-nav > *, .registration-nav svg { flex-shrink: 0; }
        .registration-nav > a, .registration-nav > span, .registration-nav button { white-space: nowrap; }
        @media (max-width: 1023px) {
            nav .registration-header { flex-direction: column; align-items: stretch; gap: 12px; }
            nav .registration-nav { width: 100%; gap: 8px; overflow-x: auto; }
            .registration-nav > a, .registration-nav > span, .registration-nav button { min-height: 44px; }
        }
        @media (max-width: 767px) {
            main.registration-main { padding-top: 24px; }
            .registration-main .registration-section-header { flex-direction: column; align-items: flex-start; gap: 4px; padding: 16px; }
            .registration-section-header svg { flex-shrink: 0; }
            .registration-table, .registration-table tbody { display: block; width: 100%; min-width: 0; }
            /* Keep column headers available to screen readers when rows stack. */
            .registration-table thead { position: absolute; width: 1px; height: 1px; padding: 0; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; }
            .registration-table tbody tr { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px 16px; padding: 20px 16px; }
            .registration-table td { display: block; min-width: 0; padding: 0; text-align: left; overflow-wrap: anywhere; }
            .registration-table td::before { content: attr(data-label); display: block; margin-bottom: 4px; font-size: .75rem; font-weight: 600; color: #4b5563; }
            .registration-table .registration-number { display: none; }
            .registration-name, .registration-contact, .registration-actions { grid-column: 1 / -1; }
            .registration-name::before, .registration-status::before, .registration-actions::before { display: none !important; }
            .registration-name > div { align-items: flex-start; }
            .registration-name > div > span { font-size: 1rem; line-height: 1.5; }
            .registration-status { align-self: center; justify-self: end; }
            .registration-actions > div { margin-top: 4px; width: 100%; }
            .registration-actions .registration-manage > button { width: 100%; min-height: 44px; justify-content: center; font-size: .8125rem; }
            #toastContainer { left: 16px; right: 16px; top: 16px; }
        }
    </style>
    <link rel="stylesheet" href="<?= base_url('css/staff-layout.css?v=' . filemtime(FCPATH . 'css/staff-layout.css')) ?>">
<?= view('partials/ui_polish') ?>
</head>
<body class="school-staff-page staff-layout min-h-screen flex flex-col">

    <?= view('partials/staff_navigation', ['staffPage' => 'registrations', 'staffPageLabel' => 'Registrations']) ?>

    <!-- Main Content -->
    <main id="staffMain" class="staff-main registration-main container mx-auto px-4 sm:px-6 py-8 flex-1">

        <!-- Page Header -->
        <div class="registration-page-header mb-6 flex flex-col md:flex-row justify-between items-start md:items-center gap-4 animate-slide-up">
            <div class="flex items-center gap-4 min-w-0">
                <span class="registration-page-symbol" aria-hidden="true">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                    </svg>
                </span>
                <div class="min-w-0">
                    <h1 class="text-[clamp(26px,2.4vw,32px)] font-bold text-[#17231C] leading-tight tracking-tight">Student Registrations</h1>
                    <p class="text-[#43544A] text-sm mt-1"><?= $canVerifyContact
                        ? 'Check guardian contacts against school records and send the consent form.'
                        : 'Review guardian responses and decide which registrations to approve.' ?></p>
                </div>
            </div>
            <div class="flex items-center gap-3 shrink-0">
                <?php
                    $hdrBadge = $registrationStatus === 'approved' ? 'bg-[#E9F2EC] text-[#1B4D30] border-[#C2D9CA]' : ($registrationStatus === 'rejected' ? 'bg-[#FDF1F0] text-[#9E2B25] border-[#F0C7C5]' : 'bg-[#FDF6E2] text-[#825605] border-[#E8D5A3]');
                    $hdrDot = $registrationStatus === 'approved' ? 'bg-[#1B4D30]' : ($registrationStatus === 'rejected' ? 'bg-[#C9413B]' : 'bg-[#C8961E]');
                ?>
                <div class="flex items-center gap-2 <?= $hdrBadge ?> px-4 py-2 rounded-full border shadow-2xs">
                    <span class="w-2 h-2 rounded-full <?= $hdrDot ?> live-dot"></span>
                    <span class="text-xs font-bold uppercase tracking-wider tabular-nums">
                        <?= count($pendingUsers) ?> <?= esc(ucfirst($registrationStatus)) ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Flash Messages -->
        <?php if (session()->getFlashdata('success')): ?>
            <div class="mb-6 bg-green-50 border border-green-200 rounded-xl p-4 flex items-center gap-3 animate-slide-up">
                <svg class="w-5 h-5 text-green-600 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <p class="text-green-800 font-semibold text-sm"><?= esc(session()->getFlashdata('success')) ?></p>
            </div>
        <?php endif; ?>
        <?php if (session()->getFlashdata('error')): ?>
            <div class="mb-6 bg-red-50 border border-red-200 rounded-xl p-4 flex items-center gap-3 animate-slide-up">
                <svg class="w-5 h-5 text-red-600 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                <p class="text-red-800 font-semibold text-sm"><?= esc(session()->getFlashdata('error')) ?></p>
            </div>
        <?php endif; ?>

        <?php
            $manualLink = $canVerifyContact ? (string) session()->getFlashdata('manual_consent_link') : '';
            $rawMeta = ($manualLink !== '' && is_array(session()->getFlashdata('manual_consent_meta'))) ? session()->getFlashdata('manual_consent_meta') : [];
            $metaStudent = trim((string) ($rawMeta['student_name'] ?? ''));
            $metaGuardian = trim((string) ($rawMeta['guardian_name'] ?? ''));
            $metaPhone = trim((string) ($rawMeta['phone'] ?? ''));
            $metaExpires = trim((string) ($rawMeta['expires_at'] ?? ''));
            $hasManualContext = ($metaStudent !== '' || $metaGuardian !== '' || $metaPhone !== '' || $metaExpires !== '');
            $greetingName = $metaGuardian !== '' ? $metaGuardian : 'Guardian';
            $studentSubject = $metaStudent !== '' ? $metaStudent . "'s" : "your child's";
            $inviteMessage = $manualLink !== ''
                ? "Good day {$greetingName}, this is St. Vincent Blessed School of Manila regarding {$studentSubject} StudentShield registration. Please complete the guardian consent form within 72 hours using this private link: {$manualLink}"
                : '';
        ?>
        <?php if ($manualLink !== ''): ?>
            <div id="manualConsentBanner" hidden class="mb-6 bg-emerald-50/90 border border-emerald-200 rounded-xl px-4 py-3 flex flex-wrap items-center justify-between gap-3 animate-slide-up">
                <div class="flex items-center gap-2.5 text-sm text-[#174d30]">
                    <svg class="w-5 h-5 text-[#096328] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/>
                    </svg>
                    <span class="font-semibold">
                        Private guardian consent link generated<?= $metaStudent !== '' ? ' for ' . esc($metaStudent) : '' ?>
                    </span>
                    <span class="text-xs font-medium text-[#3e614c]">(expires in 72 hours)</span>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" id="reopenManualConsentBtn" onclick="reopenManualConsentModal()" class="approve-btn inline-flex items-center gap-1.5 px-3.5 py-2 min-h-[38px] rounded-lg text-xs font-bold cursor-pointer">
                        View & Copy Link
                    </button>
                    <button type="button" onclick="dismissManualConsentBanner()" aria-label="Dismiss reminder" class="inline-flex items-center justify-center w-9 h-9 rounded-lg text-[#41584b] hover:bg-emerald-100 transition-colors cursor-pointer">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>
        <?php endif; ?>

        <!-- Table Card -->
        <div class="dashboard-card overflow-hidden animate-slide-up" style="animation-delay: 0.1s">
            <div class="registration-section-header section-header flex justify-between items-center gap-4">
                <h2 class="text-base font-bold text-[#17231C] flex items-center gap-2.5">
                    <svg class="h-5 w-5 text-[#1B4D30]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                    </svg>
                    <?= esc(ucfirst($registrationStatus)) ?> Student Registrations
                </h2>
                <span class="text-xs text-[#5A6D62] font-medium">Accounts remain inactive until approved</span>
            </div>

            <div class="staff-filter-bar registration-filter-bar px-4 sm:px-6 py-3.5 flex flex-col sm:flex-row justify-between items-stretch sm:items-center bg-[#FFFEFC] border-b border-[#DCE4DE] gap-3">
                <form method="get" class="flex gap-2.5 items-center flex-wrap w-full sm:w-auto">
                    <label for="registrationStatus" class="text-xs font-semibold text-[#43544A] shrink-0">Status:</label>
                    <select id="registrationStatus" name="status" class="flex-1 sm:flex-initial min-w-[170px] min-h-[42px] text-sm px-3 py-1.5 border border-[#C2D0C6] rounded-[10px] outline-none focus:border-[#1B4D30] bg-[#FFFEFC] text-[#17231C] font-medium cursor-pointer transition-all">
                        <?php foreach (['pending' => 'Pending Review', 'approved' => 'Approved Accounts', 'rejected' => 'Rejected Requests', 'archived' => 'Archived Requests'] as $statusVal => $statusLabel): ?>
                            <option value="<?= $statusVal ?>" <?= $registrationStatus === $statusVal ? 'selected' : '' ?>><?= esc($statusLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <noscript><button type="submit" class="text-xs font-semibold text-white bg-[#1B4D30] px-3.5 py-1.5 min-h-[38px] rounded-[10px]">View</button></noscript>
                </form>
                <div class="flex items-center gap-2 w-full sm:w-auto sm:flex-1 sm:min-w-[230px] sm:max-w-xs relative sm:ml-auto">
                    <svg class="w-4 h-4 text-[#5A6D62] absolute left-3 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                    <input type="text" id="searchRegistrations" aria-label="Search registrations" placeholder="Filter by name, ID, section..." class="w-full min-h-[42px] pl-9 pr-4 py-1.5 text-sm border border-[#C2D0C6] rounded-[10px] bg-[#FFFEFC] text-[#17231C] outline-none focus:border-[#1B4D30] transition-all">
                </div>
            </div>
            <div class="overflow-x-auto custom-scrollbar">
                <?php if (empty($pendingUsers)): ?>
                    <div class="flex flex-col items-center justify-center py-20 px-6 text-center">
                        <div class="w-20 h-20 rounded-full bg-green-50 flex items-center justify-center mb-4">
                            <svg class="w-10 h-10 text-green-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <h4 class="text-lg font-bold text-gray-700 mb-1">No matching registrations</h4>
                        <p class="text-gray-500 text-sm max-w-sm">No <?= esc($registrationStatus) ?> student registrations match this view.</p>
                    </div>
                <?php else: ?>
                    <table class="registration-table w-full text-left border-collapse" aria-label="Student registrations">
                        <thead>
                            <tr class="thead-green text-xs uppercase tracking-wider">
                                <th class="px-6 py-4">#</th>
                                <th class="px-6 py-4">Student Name</th>
                                <th class="px-6 py-4">Student ID</th>
                                <th class="px-6 py-4">Grade & Section</th>
                                <th class="px-6 py-4">Parent Contact</th>
                                <th class="px-6 py-4">Registered On</th>
                                <th class="px-6 py-4 text-center">Status</th>
                                <th class="px-6 py-4 text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E7EDE9]">
                            <?php foreach ($pendingUsers as $i => $student): 
                                $uid = (int)($student['user_id'] ?? $student['id']);
                            ?>
                            <tr id="row-user-<?= $uid ?>" class="hover:bg-[#F8FAF7] transition-colors duration-200">
                                <td class="registration-number px-6 py-4 text-sm text-[#5A6D62] font-medium"><?= $i + 1 ?></td>
                                <td data-label="Student Name" class="registration-name px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-9 h-9 rounded-full bg-[#E9F2EC] border border-[#C8DDD0] flex items-center justify-center flex-shrink-0">
                                            <span class="text-sm font-bold text-[#1B4D30]">
                                                <?= esc(strtoupper(mb_substr((string) ($student['name'] ?? ''), 0, 1))) ?>
                                            </span>
                                        </div>
                                        <span class="text-sm font-semibold text-[#17231C]"><?= esc($student['name']) ?></span>
                                    </div>
                                </td>
                                <td data-label="Student ID" class="px-6 py-4">
                                    <span class="text-sm font-mono font-medium text-gray-700"><?= esc($student['student_id'] ?? '—') ?></span><span class="block text-xs text-gray-600 mt-1">LRN: <?= esc($student['lrn'] ?? 'Not provided') ?></span>
                                </td>
                                <td data-label="Grade &amp; Section" class="px-6 py-4">
                                    <div class="text-sm text-gray-800">
                                        <span class="font-semibold"><?= esc($student['grade_level'] ?? '—') ?></span>
                                        <?php if (!empty($student['section'])): ?>
                                            <span class="text-gray-400"> · </span>
                                            <span class="text-gray-600"><?= esc($student['section']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td data-label="Parent Contact" class="registration-contact px-6 py-4">
                                    <?php $displayPhone = !empty($student['parent_phone']) ? $student['parent_phone'] : ($student['verified_phone'] ?? ''); ?>
                                    <div class="text-sm text-gray-700 space-y-0.5">
                                        <?php if ($displayPhone !== ''): ?>
                                            <div class="flex items-center gap-1 flex-wrap">
                                                <svg class="w-3.5 h-3.5 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                                <span class="whitespace-nowrap"><?= esc($displayPhone) ?></span>
                                                <?php if (empty($student['parent_phone']) && !empty($student['verified_phone'])): ?>
                                                    <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 text-[10px] font-semibold">Verified</span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!empty($student['parent_email'])): ?>
                                            <div class="flex items-center gap-1.5 min-w-0">
                                                <svg class="w-3.5 h-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                                <span class="text-xs break-words min-w-0"><?= esc($student['parent_email']) ?></span>
                                            </div>
                                        <?php endif; ?>
                                        <?php if ($displayPhone === '' && empty($student['parent_email'])): ?>
                                            <span class="text-gray-400">—</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td data-label="Registered On" class="px-6 py-4 whitespace-nowrap">
                                    <?php $registeredDt = \App\Libraries\ManilaTime::parse($student['created_at'] ?? ''); ?>
                                    <span class="text-sm text-gray-600">
                                        <?= esc($registeredDt ? $registeredDt->format('M d, Y') : '—') ?>
                                    </span>
                                    <div class="text-xs text-gray-400"><?= esc($registeredDt ? $registeredDt->format('g:i A') . ' PHT' : '') ?></div>
                                </td>
                                <td data-label="Status" class="registration-status px-6 py-4 text-center">
                                    <?php
                                        $consentStatus = match (true) {
                                            $registrationStatus !== 'pending' => ucfirst($registrationStatus),
                                            ($student['response'] ?? '') === 'accepted' => 'Ready for counselor approval',
                                            ($student['response'] ?? '') === 'declined' => 'Consent declined',
                                            empty($student['verified_phone']) => 'Waiting for guardian contact verification',
                                            empty($student['requested_at']) => 'Ready to request guardian consent',
                                            (\App\Libraries\ManilaTime::unix($student['expires_at'] ?? '') ?? 0) <= time() => 'Consent request expired',
                                            in_array($student['sms_state'] ?? '', ['Queued', 'EmailSent', 'Manual'], true) => 'Awaiting guardian consent',
                                            ($student['sms_state'] ?? '') === 'EmailPending' => 'Consent email pending',
                                            ($student['sms_state'] ?? '') === 'Unknown' => 'Consent delivery uncertain',
                                            default => 'Consent delivery unsuccessful',
                                        };
                                        $statusTone = match ($consentStatus) {
                                            'Approved', 'Ready for counselor approval' => 'bg-[#E9F2EC] text-[#1B4D30] border-[#C2D9CA]',
                                            'Rejected', 'Consent declined', 'Consent request expired', 'Consent delivery unsuccessful' => 'bg-[#FDF1F0] text-[#9E2B25] border-[#F0C7C5]',
                                            'Archived' => 'bg-[#F1F4EF] text-[#43544A] border-[#DCE4DE]',
                                            default => 'bg-[#FDF6E2] text-[#825605] border-[#E8D5A3]',
                                        };
                                        $nextStep = match ($consentStatus) {
                                            'Waiting for guardian contact verification' => 'Super Admin checks the guardian name and mobile number against school records.',
                                            'Ready to request guardian consent' => 'Super Admin can issue a consent request using the verified contact.',
                                            'Awaiting guardian consent' => 'The verified guardian needs to respond to the consent request.',
                                            'Ready for counselor approval' => 'Consent is recorded. The Guidance Counselor can approve the account.',
                                            'Consent declined' => 'The guardian declined. The account remains inactive.',
                                            'Consent email pending' => 'The consent email is being processed.',
                                            'Consent delivery uncertain' => 'Follow up with the verified guardian to confirm whether they received the request.',
                                            default => 'Super Admin can follow up with the verified guardian and issue a replacement request.',
                                        };
                                    ?>
                                    <span class="<?= $statusTone ?> inline-flex max-w-48 rounded-full border px-3 py-1 text-xs font-semibold leading-snug">
                                        <?= esc($consentStatus) ?>
                                    </span>
                                </td>
                                <td data-label="Action" class="registration-actions px-6 py-4 text-center">
                                    <?php if ($registrationStatus === 'pending'): ?>
                                    <div class="registration-manage">
                                        <button type="button" class="inline-flex items-center justify-center gap-1.5 min-h-[40px] px-3.5 py-1.5 rounded-[10px] border border-[#C2D0C6] bg-[#FFFEFC] hover:bg-[#E9F2EC] hover:border-[#1B4D30] text-[#1B4D30] text-xs font-bold shadow-2xs transition-colors cursor-pointer whitespace-nowrap" aria-haspopup="dialog" aria-controls="registration-dialog-<?= $uid ?>" onclick="document.getElementById(this.getAttribute('aria-controls')).showModal()">
                                            <span>Manage</span>
                                            <svg class="w-3.5 h-3.5 text-[#43544A]" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                        </button>
                                        <dialog class="registration-dialog" id="registration-dialog-<?= $uid ?>" aria-labelledby="registration-title-<?= $uid ?>" onclick="if (event.target === this) this.close()">
                                            <div class="flex flex-col max-h-[calc(100dvh-2rem)]">
                                                <div class="h-1 w-full bg-gradient-to-r from-[#1B4D30] via-[#2B6B44] to-[#C8961E] flex-shrink-0"></div>
                                                <div class="px-5 sm:px-6 pt-5 pb-4 border-b border-[#DCE4DE] flex-shrink-0 bg-[#FFFEFC]">
                                                    <div class="flex items-start justify-between gap-3">
                                                        <span class="<?= $statusTone ?> inline-flex rounded-full border px-3 py-1 text-xs font-semibold leading-snug"><?= esc($consentStatus) ?></span>
                                                        <button type="button" autofocus onclick="this.closest('dialog').close()" aria-label="Close modal" title="Close" class="dialog-close-btn w-9 h-9 min-w-[36px] min-h-[36px] rounded-full bg-[#F1F4EF] hover:bg-[#E9F2EC] border border-[#DCE4DE] text-[#43544A] flex items-center justify-center transition-colors cursor-pointer">
                                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                                        </button>
                                                    </div>
                                                    <h2 class="registration-dialog-title text-lg sm:text-xl font-bold text-[#17231C] mt-3 leading-snug break-words" id="registration-title-<?= $uid ?>">Manage registration · <?= esc($student['name']) ?></h2>
                                                    <?php if (!empty($student['student_id']) || !empty($student['grade_level'])): ?>
                                                        <p class="text-xs text-[#526b5b] mt-0.5 tabular-nums">
                                                            <?php if (!empty($student['student_id'])): ?><?= esc($student['student_id']) ?><?php endif; ?>
                                                            <?php if (!empty($student['student_id']) && !empty($student['grade_level'])): ?> · <?php endif; ?>
                                                            <?php if (!empty($student['grade_level'])): ?>Grade <?= esc($student['grade_level']) ?><?php if (!empty($student['section'])): ?> · <?= esc($student['section']) ?><?php endif; ?><?php endif; ?>
                                                        </p>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="px-5 sm:px-6 py-4 sm:py-5 space-y-4 overflow-y-auto custom-scrollbar">
                                                    <p class="rounded-lg border border-[#dce7df] bg-[#f4f8f5] px-3.5 py-2.5 text-sm text-[#173a2a]"><?= esc($nextStep) ?></p>
                                    <?php endif; ?>
                                    <?php if (!empty($student['verified_phone'])): ?>
                                        <div class="rounded-xl bg-[#f8faf6] border border-[#e3ebe3] p-3.5 text-xs space-y-2.5 leading-relaxed">
                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                                <div>
                                                    <span class="block uppercase tracking-wider text-[10px] font-bold text-[#61756b]">Verified number</span>
                                                    <span class="block font-semibold text-[#173a2a] mt-0.5 tabular-nums"><?= esc($student['verified_phone']) ?></span>
                                                </div>
                                                <div>
                                                    <span class="block uppercase tracking-wider text-[10px] font-bold text-[#61756b]">Guardian on school record</span>
                                                    <span class="block font-semibold text-[#173a2a] mt-0.5 break-words"><?= esc($student['verified_name']) ?></span>
                                                </div>
                                                <?php if (!empty($student['parent_email'])): ?>
                                                <div class="sm:col-span-2">
                                                    <span class="block uppercase tracking-wider text-[10px] font-bold text-[#61756b]">Guardian email on record</span>
                                                    <span class="block font-semibold text-[#173a2a] mt-0.5 break-all"><?= esc($student['parent_email']) ?></span>
                                                </div>
                                                <?php endif; ?>
                                            </div>
                                            <?php if (empty($student['response']) && ($student['sms_state'] ?? '') === 'Queued' && (\App\Libraries\ManilaTime::unix($student['expires_at'] ?? '') ?? 0) > time()): ?>
                                                <p class="text-[11px] text-[#526b5b] pt-2 border-t border-[#e7efe7]">Submitted to the SMS carrier; live delivery receipts are unavailable. You can resend after 5 minutes or generate a link below.</p>
                                            <?php elseif (empty($student['response']) && ($student['sms_state'] ?? '') === 'EmailSent' && (\App\Libraries\ManilaTime::unix($student['expires_at'] ?? '') ?? 0) > time()): ?>
                                                <p class="text-[11px] text-[#526b5b] pt-2 border-t border-[#e7efe7]">Consent link emailed. You can resend by email after 5 minutes, send a follow-up SMS, or generate a replacement link below.</p>
                                            <?php elseif ($consentStatus === 'Consent delivery unsuccessful' && ($student['sms_state'] ?? '') === 'EmailFailed'): ?>
                                                <p class="text-xs text-rose-800 pt-2 border-t border-[#e7efe7]">Consent email failed.</p>
                                            <?php endif; ?>
                                            <?php if ($student['guardian_name']): ?>
                                                <p class="text-[#15492c] font-semibold pt-2 border-t border-[#e7efe7]">Signed by <?= esc($student['guardian_name']) ?> · <?= esc(\App\Libraries\ManilaTime::format($student['responded_at'] ?? '', 'M d, Y g:i A \P\H\T')) ?></p>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($registrationStatus === 'pending'):
                                        $consentNow = time();
                                        $canSendSms = ($canVerifyContact && empty($student['response']))
                                            ? \App\Libraries\GuardianConsent::canSend(!empty($student['requested_at']) ? $student : null, $consentNow)
                                            : false;
                                        $canSendEmail = ($canVerifyContact && empty($student['response']))
                                            ? \App\Libraries\GuardianConsent::canSendEmail(!empty($student['requested_at']) ? $student : null, $consentNow)
                                            : false; ?>
                                    <?php if ($canVerifyContact && !empty($student['verified_phone']) && empty($student['response'])): ?>
                                        <div class="rounded-xl border border-[#dce7df] bg-white p-3.5 space-y-3">
                                            <?php if ($canSendSms): ?>
                                                <form method="post" action="<?= esc(site_url('admin/registrations/' . $uid . '/send-consent'), 'attr') ?>">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="use_verified" value="1">
                                                    <button type="submit" name="delivery" value="sms" class="w-full approve-btn consent-action font-semibold shadow-xs" onclick="return confirm('Resend a new consent SMS to the verified guardian number? Any prior unexpired SMS codes for this number stay active until a response is submitted.')">Resend consent SMS</button>
                                                    <p class="text-[11px] text-[#526b5b] mt-1.5 leading-relaxed">Sends a fresh SMS code while keeping prior active SMS codes usable for this number.</p>
                                                </form>
                                            <?php else:
                                                $smsStateNow = (string) ($student['sms_state'] ?? '');
                                                if ($smsStateNow === 'Queued' && !empty($student['requested_at'])) {
                                                    $waitSeconds = max(1, ((\App\Libraries\ManilaTime::unix($student['requested_at'] ?? '') ?? 0) + 300) - $consentNow);
                                                    $waitLabel = $waitSeconds >= 60 ? (int) ceil($waitSeconds / 60) . 'm' : $waitSeconds . 's';
                                                    $disabledLabel = 'Resend SMS (wait ' . $waitLabel . ')';
                                                    $disabledHint = 'Wait 5 minutes from the last SMS before resending.';
                                                } elseif ($smsStateNow === 'Unknown') {
                                                    $disabledLabel = 'Resend SMS unavailable';
                                                    $disabledHint = 'Carrier delivery status is unknown; generate a replacement link or wait for expiry.';
                                                } else {
                                                    $disabledLabel = 'Resend SMS unavailable';
                                                    $disabledHint = 'Active manual link exists; wait until expiry or generate a replacement link.';
                                                } ?>
                                                <div>
                                                    <button type="button" disabled aria-disabled="true" class="w-full inline-flex items-center justify-center min-h-[42px] px-3 py-2 rounded-lg border border-gray-300 bg-gray-100 text-gray-500 text-xs font-semibold cursor-not-allowed"><?= esc($disabledLabel) ?></button>
                                                    <p class="text-[11px] text-[#526b5b] mt-1.5 leading-relaxed"><?= esc($disabledHint) ?></p>
                                                </div>
                                            <?php endif; ?>
                                            <?php if (!empty($student['parent_email'])): ?>
                                                <?php if ($canSendEmail): ?>
                                                    <form method="post" action="<?= esc(site_url('admin/registrations/' . $uid . '/send-consent'), 'attr') ?>" class="pt-2.5 border-t border-[#edf2ed]">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="use_verified" value="1">
                                                        <button type="submit" name="delivery" value="email" data-confirm-email="<?= esc((string) $student['parent_email'], 'attr') ?>" class="w-full secondary-consent-btn consent-action font-semibold" onclick="return confirm('Send the 72-hour guardian consent link to ' + (this.dataset.confirmEmail || '') + '? Any active SMS codes stay usable.')">Send consent link by Email</button>
                                                        <p class="text-[11px] text-[#526b5b] mt-1.5 leading-relaxed">Emails a 72-hour consent link to <?= esc($student['parent_email']) ?> while keeping active SMS codes usable.</p>
                                                    </form>
                                                <?php else:
                                                    $emailWaitSeconds = max(1, ((\App\Libraries\ManilaTime::unix($student['requested_at'] ?? '') ?? 0) + 300) - $consentNow);
                                                    $emailWaitLabel = $emailWaitSeconds >= 60 ? (int) ceil($emailWaitSeconds / 60) . 'm' : $emailWaitSeconds . 's'; ?>
                                                    <div class="pt-2.5 border-t border-[#edf2ed]">
                                                        <button type="button" disabled aria-disabled="true" class="w-full inline-flex items-center justify-center min-h-[42px] px-3 py-2 rounded-lg border border-gray-300 bg-gray-100 text-gray-500 text-xs font-semibold cursor-not-allowed">Resend email (wait <?= esc($emailWaitLabel) ?>)</button>
                                                        <p class="text-[11px] text-[#526b5b] mt-1.5 leading-relaxed">Wait 5 minutes from the last email before resending, or use SMS / replacement link.</p>
                                                    </div>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                            <form method="post" action="<?= esc(site_url('admin/registrations/' . $uid . '/send-consent'), 'attr') ?>" class="pt-2.5 border-t border-[#edf2ed]">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="use_verified" value="1">
                                                <button type="submit" name="delivery" value="manual" class="w-full secondary-consent-btn consent-action font-semibold" onclick="return confirm('Generate a new replacement consent link? Any older replacement link will stop working, while active SMS codes for this number stay usable.')">Generate replacement link</button>
                                                <p class="text-[11px] text-[#526b5b] mt-1.5 leading-relaxed">Share privately if SMS delivery is uncertain; active SMS codes remain usable.</p>
                                            </form>
                                        </div>
                                    <?php endif; ?>

                                    <?php if ($canVerifyContact && empty($student['response'])): ?>
                                        <?php if (!empty($student['verified_phone'])): ?>
                                        <details class="rounded-xl border border-[#e3ebe3] bg-[#f9fbf9] px-3.5 py-2.5">
                                        <summary>Verify or update guardian contact</summary>
                                        <?php endif; ?>
                                        <form method="post" action="<?= esc(site_url('admin/registrations/' . $uid . '/send-consent'), 'attr') ?>" class="guardian-verification">
                                            <?= csrf_field() ?>
                                            <h3>Verify guardian contact</h3>
                                            <p>Check the details against school records before sending the consent code or link.</p>
                                            <div class="guardian-field"><label for="verified-name-<?= $uid ?>">Guardian name from school records</label>
                                            <input class="w-full border rounded-lg px-2 py-2 text-sm" type="text" id="verified-name-<?= $uid ?>" name="verified_name" maxlength="120" required>
                                            </div>
                                            <div class="guardian-field"><label for="verified-phone-<?= $uid ?>">Guardian mobile from school records</label>
                                            <input class="w-full border rounded-lg px-2 py-2 text-sm" type="tel" id="verified-phone-<?= $uid ?>" name="verified_phone" placeholder="09123456789" maxlength="32" required>
                                            </div>
                                            <div class="guardian-field"><label for="verified-email-<?= $uid ?>">Guardian email from school records (optional; needed for Email link)</label>
                                            <input class="w-full border rounded-lg px-2 py-2 text-sm" type="email" id="verified-email-<?= $uid ?>" name="verified_email" value="<?= esc((string) ($student['parent_email'] ?? ''), 'attr') ?>" placeholder="guardian@example.com" maxlength="254">
                                            </div>
                                            <label class="guardian-check">
                                                <input type="checkbox" name="checked_records" value="1" required>
                                                <span>I confirmed the guardian and this number against current school records.</span>
                                            </label>
                                            <div class="guardian-actions">
                                                <?php if ($canSendSms): ?>
                                                <button type="submit" name="delivery" value="sms" class="approve-btn font-semibold">Send consent code by SMS</button>
                                                <?php endif; ?>
                                                <?php if ($canSendEmail): ?>
                                                <button type="submit" name="delivery" value="email" class="secondary-consent-btn font-semibold">Send consent link by Email</button>
                                                <?php endif; ?>
                                                <button type="submit" name="delivery" value="manual" class="secondary-consent-btn font-semibold">Generate link for private sharing</button>
                                            </div>
                                        </form>
                                        <?php if (!empty($student['verified_phone'])): ?>
                                        </details>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    <?php if (!$canVerifyContact): ?>
                                    <div class="flex flex-wrap items-center justify-end gap-2.5 pt-1">
                                        <?php if ($student['response'] === 'accepted'): ?>
                                        <button type="button" data-student-name="<?= esc((string) ($student['name'] ?? ''), 'attr') ?>" onclick="handleAction('approve', <?= $uid ?>, this.dataset.studentName || '', this)" class="approve-btn inline-flex items-center gap-1.5 px-4 py-2 min-h-[42px] rounded-lg text-xs font-bold uppercase tracking-wide shadow-sm cursor-pointer">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                            </svg>
                                            <span>Approve</span>
                                        </button>
                                        <?php endif; ?>
                                        <button type="button" data-student-name="<?= esc((string) ($student['name'] ?? ''), 'attr') ?>" onclick="handleAction('reject', <?= $uid ?>, this.dataset.studentName || '', this)" class="inline-flex items-center gap-1.5 px-4 py-2 min-h-[42px] rounded-lg text-xs font-semibold text-red-600 hover:text-red-800 hover:bg-red-50 border border-red-200 transition-colors cursor-pointer">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                            </svg>
                                            <span>Reject</span>
                                        </button>
                                    </div>
                                    <?php endif; ?>
                                                </div>
                                                <?php if ($canVerifyContact): ?>
                                                <div class="px-5 sm:px-6 py-3 bg-[#fafcfb] border-t border-[#edf2ed] flex flex-wrap items-center justify-between gap-2 flex-shrink-0">
                                                    <span class="text-[11px] text-[#61756b]">Close out duplicate or invalid pending requests</span>
                                                    <form method="post" action="<?= esc(site_url('admin/registrations/' . $uid . '/archive'), 'attr') ?>" onsubmit="return confirm('Archive this registration? Any outstanding consent link will close.')">
                                                        <?= csrf_field() ?>
                                                        <button type="submit" class="consent-action archive-action font-semibold">Archive registration</button>
                                                    </form>
                                                </div>
                                                <?php endif; ?>
                                            </div>
                                        </dialog>
                                    </div>
                                    <?php else: ?><span class="text-sm text-gray-500">Decision recorded</span><?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <tr id="noRegistrationsFound" style="display:none;"><td colspan="8" class="px-6 py-12 text-center text-gray-500 font-medium">No registrations match your search filter.</td></tr>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>

        <!-- Toast Notification Container -->
        <div id="toastContainer" class="fixed top-20 right-6 z-[1100] flex flex-col gap-2 pointer-events-none"></div>

        <!-- Info Note -->
        <div class="mt-6 flex items-start gap-3.5 bg-[#F1F4EF] border border-[#DCE4DE] rounded-2xl p-4 animate-slide-up" style="animation-delay: 0.15s">
            <svg class="w-5 h-5 text-[#1B4D30] flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <div>
                <p class="text-[#17231C] text-sm font-semibold">Approval Policy</p>
                <p class="text-[#43544A] text-xs mt-0.5 leading-relaxed">
                    Super Admin verifies guardian contact details against school records. After the guardian gives consent, only a Guidance Counselor can approve the registration. Students who lack a safe guardian contact can ask the Guidance Office for help.
                </p>
            </div>
        </div>

        <?php if ($manualLink !== ''): ?>
            <!-- Generated Guardian Consent Link Modal -->
            <div id="manualConsentModal" role="dialog" aria-modal="true" aria-labelledby="manualConsentModalTitle" aria-hidden="false" tabindex="-1" onclick="if (event.target === this) closeManualConsentModal();" class="fixed inset-0 z-[1000] flex items-center justify-center p-4 bg-[#122419]/50 backdrop-blur-sm">
                <div class="relative w-full max-w-2xl bg-[#FFFEFC] rounded-[22px] border border-[#DCE4DE] shadow-[0_24px_64px_-16px_rgba(18,36,25,0.36)] overflow-hidden max-h-[90vh] flex flex-col animate-modal-pop">
                    <div class="h-1 w-full bg-gradient-to-r from-[#1B4D30] via-[#2B6B44] to-[#C8961E] flex-shrink-0"></div>

                    <div class="px-6 pt-5 pb-4 border-b border-[#DCE4DE] flex-shrink-0">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#E9F2EC] border border-[#C2D9CA] text-[#1B4D30] text-[11px] font-bold uppercase tracking-wider">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#1B4D30]"></span>
                                    Private Share Link
                                </span>
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-[#FDF6E2] border border-[#E8D5A3] text-[#825605] text-[11px] font-semibold">
                                    <svg class="w-3.5 h-3.5 text-[#C8961E]" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    Expires in 72 hours
                                </span>
                            </div>
                            <button type="button" onclick="closeManualConsentModal()" aria-label="Close modal" class="w-9 h-9 min-w-[36px] min-h-[36px] rounded-full bg-[#F1F4EF] hover:bg-[#E9F2EC] border border-[#DCE4DE] text-[#43544A] flex items-center justify-center transition-colors cursor-pointer">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                        <h3 id="manualConsentModalTitle" class="text-xl font-bold text-[#17231C] mt-3 leading-snug">Guardian Consent Link Ready</h3>
                        <p class="text-xs sm:text-sm text-[#43544A] mt-1 leading-relaxed">Copy this private URL or ready-to-send message to share directly with the verified guardian.</p>
                    </div>

                    <div class="px-6 py-5 space-y-4 overflow-y-auto custom-scrollbar">
                        <?php if ($hasManualContext): ?>
                            <div class="rounded-xl bg-[#F1F4EF] border border-[#DCE4DE] p-3.5 grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                                <?php if ($metaStudent !== ''): ?>
                                    <div>
                                        <span class="block uppercase tracking-wider text-[10px] font-bold text-[#5A6D62]">Student</span>
                                        <span class="block font-semibold text-[#17231C] text-sm mt-0.5 break-words"><?= esc($metaStudent) ?></span>
                                    </div>
                                <?php endif; ?>
                                <?php if ($metaGuardian !== '' || $metaPhone !== ''): ?>
                                    <div>
                                        <span class="block uppercase tracking-wider text-[10px] font-bold text-[#5A6D62]">Verified Guardian</span>
                                        <span class="block font-medium text-[#17231C] text-sm mt-0.5 break-words">
                                            <?= esc($metaGuardian) ?>
                                            <?php if ($metaGuardian !== '' && $metaPhone !== ''): ?> · <?php endif; ?>
                                            <?php if ($metaPhone !== ''): ?><span class="tabular-nums text-[#43544A]"><?= esc($metaPhone) ?></span><?php endif; ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                                <?php if ($metaExpires !== ''): ?>
                                    <div class="sm:col-span-2 pt-2 border-t border-[#DCE4DE] flex items-center gap-1.5 text-[#43544A]">
                                        <svg class="w-3.5 h-3.5 text-[#1B4D30] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                        <span>Valid until <strong class="text-[#17231C] tabular-nums"><?= esc($metaExpires) ?></strong></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <div class="rounded-xl bg-[#F1F4EF] border border-[#C8DDD0] p-3.5 space-y-3 focus-within:border-[#1B4D30] transition-all">
                            <div class="flex items-center justify-between gap-2">
                                <label for="manual-consent-link" class="text-xs font-bold uppercase tracking-wider text-[#1B4D30]">New guardian consent link</label>
                                <span class="text-[11px] text-[#5A6D62]">Tap URL to select all</span>
                            </div>
                            <input type="text" id="manual-consent-link" readonly value="<?= esc($manualLink, 'attr') ?>" onclick="this.select()" class="w-full min-w-0 bg-[#FFFEFC] border border-[#DCE4DE] rounded-[10px] px-3.5 py-2.5 text-xs sm:text-[13px] font-mono text-[#17231C] focus:outline-none">
                            <div class="flex flex-col sm:flex-row sm:items-center gap-2.5 pt-0.5">
                                <button type="button" id="copyConsentLinkBtn" onclick="copyManualConsentField('link')" class="approve-btn inline-flex items-center justify-center gap-2 px-4 py-2.5 min-h-[44px] rounded-[10px] text-sm font-bold whitespace-nowrap cursor-pointer shadow-sm">
                                    <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                    <span data-label>Copy Link</span>
                                </button>
                                <button type="button" id="copyConsentMessageBtn" data-message="<?= esc($inviteMessage, 'attr') ?>" onclick="copyManualConsentField('message')" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 min-h-[44px] rounded-[10px] border border-[#C2D0C6] bg-[#FFFEFC] hover:bg-[#E9F2EC] hover:border-[#1B4D30] text-[#1B4D30] text-sm font-bold whitespace-nowrap transition-colors cursor-pointer">
                                    <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                                    <span data-label>Copy Message</span>
                                </button>
                            </div>
                        </div>

                        <details class="rounded-xl border border-[#DCE4DE] bg-[#FFFEFC] px-3.5 py-2.5 text-xs text-[#43544A]">
                            <summary class="cursor-pointer font-semibold text-[#17231C] select-none py-1">Preview ready-to-send message (Messenger / Viber / SMS)</summary>
                            <p class="text-xs text-[#43544A] bg-[#F1F4EF] border border-[#DCE4DE] rounded-lg p-3 mt-2 leading-relaxed break-words select-all"><?= esc($inviteMessage) ?></p>
                        </details>

                        <div class="flex items-start gap-2.5 text-xs text-[#7A5406] bg-[#FDF6E2] border border-[#E8D5A3] rounded-xl px-3.5 py-2.5 leading-relaxed">
                            <svg class="w-4 h-4 text-[#C8961E] flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                            <span>Copy this link now and share it privately with the verified guardian only. Generating a replacement link immediately invalidates older links.</span>
                        </div>
                    </div>

                    <div class="px-6 py-4 bg-[#F1F4EF] border-t border-[#DCE4DE] flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-2.5 flex-shrink-0">
                        <span class="text-[11px] text-[#5A6D62] text-center sm:text-left">Press <kbd class="px-1.5 py-0.5 rounded bg-[#FFFEFC] border border-[#C2D0C6] font-mono text-[10px]">Esc</kbd> to minimize and keep the recall banner</span>
                        <button type="button" id="closeManualConsentBtn" onclick="closeManualConsentModal()" class="inline-flex items-center justify-center px-5 py-2.5 min-h-[42px] rounded-[10px] bg-[#FFFEFC] hover:bg-[#E9F2EC] text-[#1B4D30] border border-[#C2D0C6] text-sm font-bold transition-colors cursor-pointer">
                            Done & Close
                        </button>
                    </div>
                </div>
            </div>
        <?php endif; ?>

    </main>

    <!-- Footer -->
    <footer class="mt-auto py-4 bg-white border-t border-gray-100">
        <div class="container mx-auto px-6 text-center text-xs text-gray-400">
            © <?= \App\Libraries\ManilaTime::now('Y') ?> StudentShield — St. Vincent Blessed School of Manila
        </div>
    </footer>

    <script>
        const registrationStatus = document.getElementById('registrationStatus');
        registrationStatus?.addEventListener('change', () => registrationStatus.form.requestSubmit());
        const APPROVE_STUDENT_BASE_URL = <?= json_encode(rtrim(base_url('admin/approve-student'), '/')) ?>;
        const REJECT_STUDENT_BASE_URL = <?= json_encode(rtrim(base_url('admin/reject-student'), '/')) ?>;

        function showToast(message, isSuccess = true) {
            const container = document.getElementById('toastContainer');
            const toast = document.createElement('div');
            toast.setAttribute('role', isSuccess ? 'status' : 'alert');
            toast.className = `px-5 py-3 rounded-xl shadow-lg border text-sm font-semibold flex items-center gap-2 transform transition-all duration-300 pointer-events-auto ${
                isSuccess 
                    ? 'bg-green-50 text-green-800 border-green-200' 
                    : 'bg-red-50 text-red-800 border-red-200'
            }`;
            toast.innerHTML = `
                <svg class="w-5 h-5 flex-shrink-0 ${isSuccess ? 'text-green-600' : 'text-red-600'}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="${isSuccess ? 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z' : 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z'}" />
                </svg>
            `;
            const textSpan = document.createElement('span');
            textSpan.textContent = String(message ?? '');
            toast.appendChild(textSpan);
            container.appendChild(toast);
            setTimeout(() => {
                toast.style.opacity = '0';
                toast.style.transform = 'translateY(-10px)';
                setTimeout(() => toast.remove(), 300);
            }, 4000);
        }

        async function handleAction(action, userId, studentName, btn) {
            const isApprove = (action === 'approve');
            const endpoint = `${isApprove ? APPROVE_STUDENT_BASE_URL : REJECT_STUDENT_BASE_URL}/${encodeURIComponent(userId)}`;
            
            // Visual loading state on button
            const originalHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = `<span class="inline-block animate-spin mr-1">⏳</span> ${isApprove ? 'Approving...' : 'Rejecting...'}`;

            try {
                const response = await fetch(endpoint, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                    }
                });

                let data = {};
                try {
                    data = await response.json();
                } catch (_) {
                    data = {};
                }

                if (data.csrf) {
                    const meta = document.querySelector('meta[name="csrf-token"]');
                    if (meta) meta.content = data.csrf;
                }

                if (response.ok && data.status === 'success') {
                    showToast(isApprove ? `Account for "${studentName}" approved!` : `Registration for "${studentName}" rejected.`, true);

                    // Animate row removal
                    const row = document.getElementById(`row-user-${userId}`);
                    if (row) {
                        row.style.transition = 'all 0.4s ease';
                        row.style.opacity = '0';
                        row.style.transform = 'scale(0.95)';
                        setTimeout(() => {
                            row.remove();
                            // Check if no more rows left
                            const remainingRows = document.querySelectorAll('.registration-table tbody tr:not(#noRegistrationsFound)');
                            if (remainingRows.length === 0) {
                                location.reload();
                            }
                        }, 400);
                    }
                } else {
                    showToast(data.message || 'Action could not be completed. Please try again.', false);
                    btn.disabled = false;
                    btn.innerHTML = originalHtml;
                }
            } catch (err) {
                console.error('Fetch error:', err);
                showToast('Action could not be completed. Please check your connection and try again.', false);
                btn.disabled = false;
                btn.innerHTML = originalHtml;
            }
        }

        const searchRegInput = document.getElementById('searchRegistrations');
        if (searchRegInput) {
            searchRegInput.addEventListener('input', function() {
                const query = this.value.toLowerCase().trim();
                const rows = document.querySelectorAll('.registration-table tbody tr:not(#noRegistrationsFound)');
                let visible = 0;
                rows.forEach(row => {
                    const match = !query || row.innerText.toLowerCase().includes(query);
                    row.style.display = match ? '' : 'none';
                    if (match) visible++;
                });
                const emptyRow = document.getElementById('noRegistrationsFound');
                if (emptyRow) {
                    emptyRow.style.display = (visible === 0 && rows.length > 0) ? '' : 'none';
                }
            });
        }

        function setCopyButtonState(btn, copiedLabel, defaultLabel) {
            if (!btn) return;
            const labelEl = btn.querySelector('[data-label]');
            if (!labelEl) return;
            clearTimeout(btn._copyResetTimer);
            labelEl.textContent = copiedLabel;
            btn._copyResetTimer = setTimeout(() => {
                labelEl.textContent = defaultLabel;
            }, 2200);
        }

        async function copyTextSafely(text) {
            if (window.isSecureContext && navigator.clipboard && navigator.clipboard.writeText) {
                try {
                    await navigator.clipboard.writeText(text);
                    return true;
                } catch (err) {
                    // Fall back to execCommand below when Clipboard API permission is restricted.
                }
            }
            const helper = document.createElement('textarea');
            helper.value = text;
            helper.setAttribute('readonly', '');
            helper.style.position = 'fixed';
            helper.style.top = '-9999px';
            document.body.appendChild(helper);
            helper.select();
            helper.setSelectionRange(0, text.length);
            let ok = false;
            try {
                ok = document.execCommand('copy');
            } catch (err) {
                ok = false;
            }
            helper.remove();
            return ok;
        }

        async function copyManualConsentField(mode) {
            const linkInput = document.getElementById('manual-consent-link');
            const isLink = (mode === 'link');
            const btn = document.getElementById(isLink ? 'copyConsentLinkBtn' : 'copyConsentMessageBtn');
            const text = isLink ? (linkInput?.value || '') : (btn?.dataset.message || '');
            if (!text) return;

            const copied = await copyTextSafely(text);
            if (copied) {
                setCopyButtonState(btn, 'Copied!', isLink ? 'Copy Link' : 'Copy Message');
                showToast(isLink ? 'Consent link copied to clipboard.' : 'Ready-to-send message copied to clipboard.', true);
            } else {
                if (linkInput && isLink) {
                    linkInput.focus();
                    linkInput.select();
                }
                showToast('Clipboard blocked by browser. Select and press Ctrl+C to copy.', false);
            }
        }

        function closeManualConsentModal() {
            const modal = document.getElementById('manualConsentModal');
            const banner = document.getElementById('manualConsentBanner');
            if (!modal) return;
            modal.hidden = true;
            modal.setAttribute('aria-hidden', 'true');
            if (banner) {
                banner.hidden = false;
                document.getElementById('reopenManualConsentBtn')?.focus();
            }
        }

        function reopenManualConsentModal() {
            const modal = document.getElementById('manualConsentModal');
            const banner = document.getElementById('manualConsentBanner');
            if (!modal) return;
            if (banner) banner.hidden = true;
            modal.hidden = false;
            modal.setAttribute('aria-hidden', 'false');
            document.getElementById('copyConsentLinkBtn')?.focus();
        }

        function dismissManualConsentBanner() {
            const banner = document.getElementById('manualConsentBanner');
            if (banner) banner.hidden = true;
        }

        (function initManualConsentModal() {
            const modal = document.getElementById('manualConsentModal');
            if (!modal) return;
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && !modal.hidden) {
                    closeManualConsentModal();
                }
            });
            setTimeout(() => {
                document.getElementById('copyConsentLinkBtn')?.focus();
            }, 60);
        })();
    </script>
    <?= view('partials/session_idle_modal') ?>
    <!-- ── Floating Scroll-to-Top Button ── -->
    <button id="scrollTopBtn" title="Back to top"
        aria-label="Scroll back to top"
        style="
            position: fixed;
            bottom: 28px;
            right: 24px;
            z-index: 999;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 48px;
            height: 48px;
            border-radius: 50%;
            border: none;
            cursor: pointer;
            background: linear-gradient(135deg, #D9AA2E 0%, #B5881D 100%);
            color: #083318;
            box-shadow: 0 6px 20px -4px rgba(0,0,0,0.35), 0 0 0 3px rgba(217,170,46,0.20);
            opacity: 0;
            transform: translateY(16px) scale(0.85);
            pointer-events: none;
            transition: opacity 0.28s ease, transform 0.28s cubic-bezier(0.34,1.56,0.64,1), box-shadow 0.2s ease;
        ">
        <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24"
             fill="none" stroke="currentColor" stroke-width="2.5"
             stroke-linecap="round" stroke-linejoin="round">
            <polyline points="18 15 12 9 6 15"/>
        </svg>
    </button>
    <script>
    (function () {
        var btn = document.getElementById('scrollTopBtn');
        var SHOW_AT = 400;
        function update() {
            var scrolled = window.scrollY || document.documentElement.scrollTop;
            if (scrolled > SHOW_AT) {
                btn.style.opacity = '1';
                btn.style.transform = 'translateY(0) scale(1)';
                btn.style.pointerEvents = 'auto';
            } else {
                btn.style.opacity = '0';
                btn.style.transform = 'translateY(16px) scale(0.85)';
                btn.style.pointerEvents = 'none';
            }
        }
        window.addEventListener('scroll', update, { passive: true });
        btn.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
        btn.addEventListener('mouseenter', function () {
            this.style.boxShadow = '0 10px 28px -4px rgba(0,0,0,0.45), 0 0 0 4px rgba(217,170,46,0.30)';
            this.style.transform = 'translateY(-2px) scale(1.07)';
        });
        btn.addEventListener('mouseleave', function () {
            this.style.boxShadow = '0 6px 20px -4px rgba(0,0,0,0.35), 0 0 0 3px rgba(217,170,46,0.20)';
            this.style.transform = 'translateY(0) scale(1)';
        });
        document.querySelectorAll('.guardian-verification button[name="delivery"]').forEach(function (actionBtn) {
            actionBtn.addEventListener('click', function () {
                var form = actionBtn.closest('form');
                var emailInput = form ? form.querySelector('input[name="verified_email"]') : null;
                if (emailInput) {
                    emailInput.required = actionBtn.value === 'email';
                }
            });
        });
    })();
    </script>
</body>
</html>
