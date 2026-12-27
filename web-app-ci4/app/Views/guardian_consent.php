<?php helper('url'); ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>Guardian consent | StudentShield</title>
    <link rel="icon" type="image/png" href="<?= base_url('images/logo.png?v=6') ?>">
    <link rel="shortcut icon" type="image/png" href="<?= base_url('images/logo.png?v=6') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --ss-font-display: 'Fraunces', Georgia, serif;
            --ss-font-sans: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            --ss-canvas: #F6F5F0;
            --ss-surface: #FFFEFC;
            --ss-forest: #1B4D30;
            --ss-forest-deep: #123621;
            --ss-forest-night: #0A2214;
            --ss-gold: #C8961E;
            --ss-gold-bright: #E9C358;
            --ss-border: #DCE4DE;
            --ss-ink: #17231C;
            --ss-ink-secondary: #43544A;
            --ss-ink-muted: #5A6D62;
            --ss-radius-sm: 10px;
            --ss-radius-md: 16px;
            --ss-radius-lg: 22px;
            --ss-shadow-lg: 0 10px 24px -8px rgba(6, 26, 15, 0.34), 0 32px 72px -24px rgba(6, 26, 15, 0.56);
            --ss-focus-ring: 0 0 0 3px rgba(200, 150, 30, 0.35);
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100dvh;
            padding: clamp(1.25rem, 5vw, 3.5rem) 1rem;
            background-color: var(--ss-forest-deep);
            color: var(--ss-ink);
            font: 400 1rem/1.6 var(--ss-font-sans);
            font-variant-numeric: tabular-nums;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            isolation: isolate;
            overflow-x: hidden;
        }

        .consent-scene {
            position: fixed;
            inset: 0;
            z-index: 0;
            overflow: hidden;
            pointer-events: none;
            background: linear-gradient(160deg, var(--ss-forest) 0%, var(--ss-forest-deep) 55%, var(--ss-forest-night) 100%);
        }
        .consent-scene-art {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center 26%;
        }
        .consent-scene::after {
            content: '';
            position: absolute;
            inset: 0;
            background:
                radial-gradient(ellipse at 50% 10%, rgba(200, 150, 30, 0.14) 0%, transparent 55%),
                linear-gradient(180deg, rgba(10, 34, 20, 0.20) 0%, rgba(10, 34, 20, 0.48) 60%, rgba(10, 34, 20, 0.66) 100%);
        }

        @media (prefers-reduced-motion: no-preference) {
            .consent-scene-art { animation: consent-scene-arrive 600ms ease-out; }
            @keyframes consent-scene-arrive {
                from { opacity: 0.85; }
                to { opacity: 1; }
            }
        }

        main {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 42rem;
            background: var(--ss-surface);
            border: 1px solid rgba(220, 228, 222, 0.92);
            border-top: 5px solid var(--ss-forest);
            border-radius: var(--ss-radius-lg);
            box-shadow: var(--ss-shadow-lg);
            padding: clamp(1.5rem, 4vw, 2.5rem);
        }

        .consent-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 14px;
            padding-bottom: 1.2rem;
            margin-bottom: 1.4rem;
            border-bottom: 1px solid var(--ss-border);
        }
        .consent-identity {
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .consent-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.4rem 0.8rem;
            border-radius: 9999px;
            background: var(--ss-canvas);
            border: 1px solid var(--ss-border);
            color: var(--ss-forest);
            font-size: 0.74rem;
            font-weight: 700;
            letter-spacing: 0.015em;
            white-space: nowrap;
        }
        .consent-badge svg {
            color: var(--ss-gold);
            flex-shrink: 0;
        }
        .consent-logo {
            width: 48px;
            height: 48px;
            object-fit: contain;
            flex-shrink: 0;
        }
        .consent-school {
            margin: 0 0 2px;
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--ss-ink-muted);
        }
        .brand {
            font-family: var(--ss-font-display);
            font-variation-settings: "SOFT" 50;
            font-size: 1.18rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: var(--ss-forest);
        }
        .brand span { color: var(--ss-gold); }

        h1 {
            margin: 0 0 0.75rem;
            font-family: var(--ss-font-display);
            font-variation-settings: "SOFT" 50;
            font-size: clamp(1.55rem, 3.2vw, 1.95rem);
            font-weight: 700;
            line-height: 1.18;
            color: var(--ss-ink);
            letter-spacing: -0.02em;
        }

        p {
            margin: 0 0 1rem;
            color: var(--ss-ink-secondary);
            font-size: 0.96rem;
        }

        /* Distinct status (sage) vs error (crimson) cards */
        .message {
            display: flex;
            align-items: flex-start;
            gap: 0.65rem;
            padding: 0.9rem 1.05rem;
            margin: 0 0 1.25rem;
            border-radius: var(--ss-radius-sm);
            font-size: 0.94rem;
            font-weight: 600;
            line-height: 1.5;
        }
        .message-icon {
            flex-shrink: 0;
            margin-top: 0.15rem;
        }
        .message--status {
            background: #EDF5EF;
            border: 1px solid #C2DAC9;
            border-left: 4px solid var(--ss-forest);
            color: var(--ss-forest-deep);
        }
        .message--status .message-icon {
            color: var(--ss-forest);
        }
        .message--error {
            background: #FDF3F2;
            border: 1px solid #EBC5C0;
            border-left: 4px solid #B83B3B;
            color: #6E1F1F;
        }
        .message--error .message-icon {
            color: #B83B3B;
        }

        .notice {
            white-space: pre-wrap;
            overflow-wrap: anywhere;
            margin: 1rem 0 1.35rem;
            padding: 1.05rem 1.15rem;
            background: var(--ss-canvas);
            border: 1px solid #E5DEC4;
            border-left: 4px solid var(--ss-gold);
            border-radius: var(--ss-radius-sm);
            color: var(--ss-ink);
            font-size: 0.94rem;
            line-height: 1.65;
        }

        label {
            display: block;
            font-size: 0.875rem;
            font-weight: 700;
            color: var(--ss-ink);
            margin-bottom: 0.4rem;
        }

        input[type="text"],
        input[type="tel"] {
            display: block;
            width: 100%;
            min-height: 48px;
            padding: 0.7rem 0.9rem;
            border: 1.5px solid #B8C8BE;
            border-radius: var(--ss-radius-sm);
            font: 500 1rem/1.4 var(--ss-font-sans);
            color: var(--ss-ink);
            background: var(--ss-surface);
            margin: 0 0 1.25rem;
            transition: border-color 150ms ease, box-shadow 150ms ease;
        }
        input[type="text"]::placeholder,
        input[type="tel"]::placeholder {
            color: var(--ss-ink-muted);
            opacity: 0.85;
        }
        input[type="text"]:focus,
        input[type="tel"]:focus {
            outline: none;
            border-color: var(--ss-gold);
            box-shadow: var(--ss-focus-ring);
        }
        input.code-input {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-weight: 600;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .helper {
            color: var(--ss-ink-secondary);
            font-size: 0.93rem;
            margin-top: -0.2rem;
            margin-bottom: 1.35rem;
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
            margin-top: 0.25rem;
        }

        button {
            min-height: 46px;
            padding: 0.72rem 1.4rem;
            background: var(--ss-forest);
            color: var(--ss-surface);
            border: 1px solid var(--ss-forest);
            border-radius: var(--ss-radius-sm);
            font: 700 0.95rem/1.2 var(--ss-font-sans);
            cursor: pointer;
            transition: background-color 150ms ease, border-color 150ms ease;
        }
        button:hover:not(:disabled) {
            background: var(--ss-forest-deep);
            border-color: var(--ss-forest-deep);
        }
        button.secondary {
            background: var(--ss-surface);
            color: var(--ss-forest);
            border-color: #B8C8BE;
        }
        button.secondary:hover:not(:disabled) {
            background: var(--ss-canvas);
            border-color: var(--ss-forest);
        }

        .consent-footer {
            margin-top: 1.5rem;
            padding-top: 1rem;
            border-top: 1px solid var(--ss-border);
        }

        .nav-link {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            min-height: 44px;
            padding: 0.35rem 0.5rem;
            margin-left: -0.5rem;
            border-radius: var(--ss-radius-sm);
            color: var(--ss-forest);
            font-size: 0.93rem;
            font-weight: 700;
            text-decoration: none;
            transition: background-color 150ms ease, color 150ms ease;
        }
        .nav-link:hover {
            background: var(--ss-canvas);
            color: var(--ss-forest-deep);
            text-decoration: underline;
            text-underline-offset: 0.22em;
        }

        /* Unified antique-gold focus ring */
        :is(a, button, input):focus-visible {
            outline: 2px solid var(--ss-gold);
            outline-offset: 2px;
            box-shadow: var(--ss-focus-ring);
        }

        @media (max-width: 799px) {
            body {
                padding-top: clamp(6.5rem, 24vw, 9rem);
                align-items: flex-start;
            }
            .consent-scene-art { object-position: top center; }
            main { border-radius: var(--ss-radius-md); }
        }
        @media (max-width: 520px) {
            .actions { flex-direction: column; }
            button { width: 100%; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, ::before, ::after {
                animation: none !important;
                transition: none !important;
            }
        }
    </style>
</head>
<body>
<div class="consent-scene" aria-hidden="true">
    <?php
        $campusMain = is_file(FCPATH . 'images/login-campus-quiet.webp') ? filemtime(FCPATH . 'images/login-campus-quiet.webp') : 1;
        $campusSmall = is_file(FCPATH . 'images/login-campus-quiet-small.webp') ? filemtime(FCPATH . 'images/login-campus-quiet-small.webp') : 1;
    ?>
    <img class="consent-scene-art"
         src="<?= base_url('images/login-campus-quiet.webp?v=' . $campusMain) ?>"
         srcset="<?= base_url('images/login-campus-quiet-small.webp?v=' . $campusSmall) ?> 800w, <?= base_url('images/login-campus-quiet.webp?v=' . $campusMain) ?> 1600w"
         sizes="100vw" width="1600" height="900" alt="" decoding="async" fetchpriority="high">
</div>
<main>
    <div class="consent-header">
        <div class="consent-identity">
            <img src="<?= base_url('images/logo.png?v=6') ?>" alt="SVBSM Logo" class="consent-logo">
            <div>
                <p class="consent-school">St. Vincent Blessed School of Manila, Inc.</p>
                <div class="brand">Student<span>Shield</span></div>
            </div>
        </div>
        <span class="consent-badge">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
            </svg>
            Official Parent &amp; Guardian Portal
        </span>
    </div>

    <h1>Guardian consent</h1>

    <?php $flashError = (string) (session()->getFlashdata('error') ?? ''); ?>
    <?php if ($flashError !== ''): ?>
        <div class="message message--error" role="alert">
            <svg class="message-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="8" x2="12" y2="12"></line>
                <line x1="12" y1="16" x2="12.01" y2="16"></line>
            </svg>
            <span><?= esc($flashError) ?></span>
        </div>
    <?php elseif (($message ?? '') !== ''): ?>
        <div class="message message--status" role="status">
            <svg class="message-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                <polyline points="22 4 12 14.01 9 11.01"></polyline>
            </svg>
            <span><?= esc($message) ?></span>
        </div>
    <?php endif; ?>

    <?php if (!empty($showLookup)): ?>
        <p class="helper">Enter the verified parent or guardian mobile number and the 8-character code from your StudentShield SMS.</p>
        <form method="post" action="<?= esc(site_url('guardian-consent'), 'attr') ?>">
            <?= csrf_field() ?>
            <label for="guardian-phone">Guardian mobile number</label>
            <input type="tel" id="guardian-phone" name="guardian_phone" value="<?= esc($lookupPhone ?? '', 'attr') ?>" placeholder="09123456789" autocomplete="tel" maxlength="32" required>
            <label for="consent-code">Consent code</label>
            <input type="text" id="consent-code" name="consent_code" class="code-input" value="<?= esc($lookupCode ?? '', 'attr') ?>" placeholder="ABCD-EFGH" autocomplete="one-time-code" autocapitalize="characters" spellcheck="false" maxlength="32" required>
            <div class="actions">
                <button type="submit">View consent form</button>
            </div>
        </form>
        <div class="consent-footer">
            <a class="nav-link" href="<?= esc(site_url('login'), 'attr') ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="19" y1="12" x2="5" y2="12"></line>
                    <polyline points="12 19 5 12 12 5"></polyline>
                </svg>
                <span>Return to sign-in</span>
            </a>
        </div>
    <?php elseif ($notice !== null): ?>
        <p>Complete this form only if you are the parent or guardian the school contacted. Contact the guidance office if you received this notice by mistake or have questions.</p>
        <p>The school uses the student’s registration details and your verified contact information to match this request to the correct account. Your name and consent decision are recorded for Guidance Office review.</p>
        <p class="notice"><?= esc($notice) ?></p>
        <?php $action = $token !== null ? site_url('guardian-consent/' . $token) : site_url('guardian-consent/respond'); ?>
        <form method="post" action="<?= esc($action, 'attr') ?>">
            <?= csrf_field() ?>
            <?php if ($token === null): ?>
                <input type="hidden" name="guardian_phone" value="<?= esc($lookupPhone ?? '', 'attr') ?>">
                <input type="hidden" name="consent_code" value="<?= esc($lookupCode ?? '', 'attr') ?>">
            <?php endif; ?>
            <label for="guardian-name">Parent or guardian full name</label>
            <input type="text" id="guardian-name" name="guardian_name" autocomplete="name" maxlength="120" required>
            <div class="actions">
                <button name="choice" value="accepted">I give consent</button>
                <button name="choice" value="declined" class="secondary">I do not give consent</button>
            </div>
        </form>
    <?php else: ?>
        <div class="consent-footer">
            <a class="nav-link" href="<?= esc(site_url('login'), 'attr') ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="19" y1="12" x2="5" y2="12"></line>
                    <polyline points="12 19 5 12 12 5"></polyline>
                </svg>
                <span>Return to StudentShield sign-in</span>
            </a>
        </div>
    <?php endif; ?>
</main>
<script>
document.querySelectorAll('main form').forEach(form => {
    let clickedSubmitter = null;
    form.querySelectorAll('button').forEach(btn => {
        btn.dataset.originalText = btn.textContent;
        btn.addEventListener('click', () => { clickedSubmitter = btn; });
    });
    form.addEventListener('submit', event => {
        if (form.dataset.submitting === '1') {
            event.preventDefault();
            return;
        }
        form.dataset.submitting = '1';
        const submitter = event.submitter || clickedSubmitter;
        if (submitter && submitter.name) {
            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = submitter.name;
            hidden.value = submitter.value;
            hidden.dataset.submitterClone = '1';
            form.appendChild(hidden);
        }
        form.querySelectorAll('button').forEach(btn => {
            btn.disabled = true;
            btn.style.opacity = '0.75';
            btn.style.cursor = 'wait';
        });
        if (submitter) {
            submitter.textContent = 'Submitting...';
        }
    });
});

window.addEventListener('pageshow', () => {
    document.querySelectorAll('main form').forEach(form => {
        delete form.dataset.submitting;
        form.querySelectorAll('input[data-submitter-clone="1"]').forEach(el => el.remove());
        form.querySelectorAll('button').forEach(btn => {
            btn.disabled = false;
            btn.style.opacity = '';
            btn.style.cursor = '';
            if (btn.dataset.originalText !== undefined) {
                btn.textContent = btn.dataset.originalText;
            }
        });
    });
});
</script>
</body>
</html>
