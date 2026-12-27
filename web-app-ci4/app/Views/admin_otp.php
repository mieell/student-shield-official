<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="<?= base_url('images/logo.png?v=3') ?>">
    <link rel="shortcut icon" type="image/png" href="<?= base_url('images/logo.png?v=3') ?>">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Two-Factor Authentication | StudentShield</title>
    <link rel="preload" as="image" href="<?= base_url('images/logo.png?v=6') ?>">
    <script src="https://cdn.tailwindcss.com"></script>
    <?= view('partials/school_brand', ['studentPalette' => true]) ?>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'system-ui', '-apple-system', 'sans-serif'],
                        heading: ['Fraunces', 'Georgia', 'serif']
                    },
                    colors: {
                        white: '#FFFEFC',
                        black: '#17231C',
                        gray: {
                            50: '#F6F5F0',
                            100: '#ECECE5',
                            200: '#DCE4DE',
                            300: '#B8C6BD',
                            400: '#889B90',
                            500: '#5A6D62',
                            600: '#43544A',
                            700: '#314037',
                            800: '#212D26',
                            900: '#17231C',
                        },
                        red: {
                            50: '#FDF6F5',
                            100: '#FBEAE8',
                            200: '#F4CFCB',
                            500: '#C94A4A',
                            600: '#B13A3A',
                            700: '#912C2C',
                        },
                        primary: StudentShieldBrand.primary,
                        gold: { DEFAULT: '#C8961E', light: '#E9C358', bright: '#F6DF93', dark: '#A37714' },
                        calm: { 50: '#F0F7F2', 100: '#DCEEE2', 200: '#B8DEC6', 600: '#1B4D30' }
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
          integrity="sha384-iw3OoTErCYJJB9mCa8LNS2hbsQ7M3C0EpIsO/H5+EGAkPGc6rk+V8i04oW/K5xq0"
          crossorigin="anonymous" referrerpolicy="no-referrer">
    <style>
        html, body {
            overflow-x: hidden;
            max-width: 100%;
            font-size: 16px;
        }
        body.admin-otp-page {
            font-family: var(--ss-font-sans, 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif);
            background-color: var(--ss-forest-deep, #123621);
            min-height: 100dvh;
            isolation: isolate;
        }
        h1, h2, .font-heading {
            font-family: var(--ss-font-display, 'Fraunces', Georgia, serif);
            font-variation-settings: "SOFT" 50;
        }

        /* Illustrated campus backdrop unified with Login & Registration */
        .otp-scene {
            position: fixed;
            inset: 0;
            z-index: 0;
            overflow: hidden;
            pointer-events: none;
            background: #1B3B28;
        }
        .otp-scene-art {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center 26%;
        }
        .otp-scene::after {
            content: '';
            position: absolute;
            inset: 0;
            background:
                radial-gradient(ellipse at 50% 12%, rgba(233, 195, 88, 0.10) 0%, transparent 56%),
                linear-gradient(180deg, rgba(10, 34, 20, 0.18) 0%, rgba(10, 34, 20, 0.46) 100%);
        }

        .admin-card {
            background: #0E4728;
            border: 1px solid rgba(217, 228, 200, 0.72);
            border-radius: var(--ss-radius-lg, 22px);
            box-shadow:
                var(--ss-shadow-lg, 0 10px 24px -8px rgba(6, 26, 15, 0.34), 0 32px 72px -24px rgba(6, 26, 15, 0.56)),
                inset 0 1px 0 rgba(255, 254, 252, 0.16);
        }

        .otp-crest {
            width: 68px;
            height: 68px;
            object-fit: contain;
            filter: drop-shadow(0 6px 14px rgba(6, 26, 15, 0.42));
        }

        .otp-badge {
            background: #072B17;
            border: 1px solid rgba(217, 228, 200, 0.26);
            color: #E7F2EB;
        }

        .otp-input {
            width: 52px;
            height: 60px;
            text-align: center;
            font-family: var(--ss-font-sans, 'Plus Jakarta Sans', system-ui, sans-serif);
            font-size: 24px;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            background: #08341C;
            border: 1.5px solid rgba(217, 228, 200, 0.48);
            color: #FFFEFC;
            border-radius: var(--ss-radius-sm, 10px);
            box-shadow: inset 0 2px 4px rgba(5, 24, 13, 0.28);
            transition: border-color 160ms ease, background-color 160ms ease, box-shadow 160ms ease;
        }

        @media (max-width: 640px) {
            .otp-input { width: 44px; height: 52px; font-size: 20px; }
        }
        @media (max-width: 400px) {
            .otp-input { width: 39px; height: 48px; font-size: 18px; }
        }

        .otp-input:focus {
            background: #072F19;
            border-color: #E9C358;
            box-shadow: 0 0 0 3px rgba(233, 195, 88, 0.34);
            outline: none;
        }

        .otp-trust-box {
            background: #072B17;
            border: 1px solid rgba(217, 228, 200, 0.22);
            border-radius: var(--ss-radius-sm, 10px);
        }

        .otp-cta {
            background: #E9C358;
            border: 1px solid #F2D479;
            color: #10331E;
            border-radius: var(--ss-radius-sm, 10px);
            box-shadow: 0 2px 6px rgba(6, 26, 15, 0.28), inset 0 1px 0 rgba(255, 250, 230, 0.55);
            transition: background-color 160ms ease, border-color 160ms ease;
        }
        .otp-cta:hover:not(:disabled) {
            background: #F2D06B;
            border-color: #F7DE91;
        }
        .otp-cta:active:not(:disabled) {
            background: #DFB544;
        }

        .otp-flash {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 13px 15px;
            margin-bottom: 20px;
            border-radius: var(--ss-radius-sm, 10px);
            background: #072B17;
            text-align: left;
            font-size: 13.5px;
            line-height: 1.5;
        }
        .otp-flash--success {
            border: 1px solid rgba(125, 212, 163, 0.48);
            border-left: 4px solid #52C58A;
            color: #E9FBF0;
        }
        .otp-flash--error {
            border: 1px solid rgba(242, 168, 158, 0.55);
            border-left: 4px solid #E57373;
            color: #FFF1EE;
        }

        .otp-resend-btn {
            min-height: 44px;
            padding: 0 16px;
            border-radius: var(--ss-radius-sm, 10px);
            background: #072B17;
            border: 1px solid rgba(233, 195, 88, 0.42);
            color: #F6DF93;
            font-size: 13.5px;
            font-weight: 700;
            transition: background-color 160ms ease, border-color 160ms ease, color 160ms ease;
        }
        .otp-resend-btn:hover {
            background: rgba(233, 195, 88, 0.14);
            border-color: #E9C358;
            color: #FFF4C7;
        }

        .otp-back-link {
            min-height: 44px;
            padding: 0 14px;
            border-radius: var(--ss-radius-sm, 10px);
            color: #D2E4D9;
            font-size: 13.5px;
            font-weight: 600;
            transition: background-color 160ms ease, color 160ms ease;
        }
        .otp-back-link:hover {
            background: rgba(255, 254, 252, 0.07);
            color: #FFFEFC;
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-4px); }
            50% { transform: translateX(4px); }
            75% { transform: translateX(-4px); }
        }

        @media (max-width: 799px) {
            body.admin-otp-page {
                padding-top: clamp(92px, 26vw, 132px);
                align-items: flex-start;
            }
            .otp-scene-art { object-position: top center; }
            .admin-card { border-radius: var(--ss-radius-md, 16px); }
        }

        @media (prefers-reduced-motion: reduce) {
            *, ::before, ::after { animation: none !important; transition: none !important; }
        }
    </style>
    <?= view('partials/ui_polish') ?>
</head>
<body class="admin-otp-page min-h-screen min-h-[100dvh] flex items-center justify-center p-4 sm:p-6 relative">

<div class="otp-scene" aria-hidden="true">
    <?php
        $campusMain = is_file(FCPATH . 'images/login-campus-quiet.webp') ? filemtime(FCPATH . 'images/login-campus-quiet.webp') : 1;
        $campusSmall = is_file(FCPATH . 'images/login-campus-quiet-small.webp') ? filemtime(FCPATH . 'images/login-campus-quiet-small.webp') : 1;
    ?>
    <img class="otp-scene-art"
         src="<?= base_url('images/login-campus-quiet.webp?v=' . $campusMain) ?>"
         srcset="<?= base_url('images/login-campus-quiet-small.webp?v=' . $campusSmall) ?> 800w, <?= base_url('images/login-campus-quiet.webp?v=' . $campusMain) ?> 1600w"
         sizes="100vw" width="1600" height="900" alt="" decoding="async" fetchpriority="high">
</div>

<div class="w-full max-w-[490px] z-10 animate-[fadeInUp_0.35s_ease-out] my-auto">
    <div class="admin-card p-6 sm:p-9 text-center">

        <!-- Header -->
        <div class="mb-6 pb-5 border-b border-[#D9E4C8]/25">
            <img src="<?= base_url('images/logo.png?v=6') ?>" alt="SVBSM Logo" class="otp-crest mx-auto mb-3"
                 onerror="this.onerror=null; this.src='data:image/svg+xml;utf8,<svg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 100 100\'><circle cx=\'50\' cy=\'50\' r=\'40\' fill=\'none\' stroke=\'%23E9C358\' stroke-width=\'6\'/></svg>';">
            <p class="text-[12.5px] font-semibold text-[#D6E6DC] tracking-wide mb-1">St. Vincent Blessed School of Manila, Inc.</p>
            <h1 class="text-[1.75rem] sm:text-[2rem] font-heading font-bold tracking-tight text-white mb-2 leading-tight">Security <span class="text-gold-light">Verification</span></h1>
            <p class="text-[#CBE0D3] text-[14px] leading-relaxed font-medium">To protect student data, we've sent a 6-digit verification code to <span class="text-[#F6DF93] font-semibold"><?= esc(session()->get('otp_masked_email') ?? 'your registered counselor email') ?></span>.</p>
            <div class="otp-badge inline-flex items-center gap-2 px-3.5 py-1 rounded-full mt-3.5">
                <svg class="w-3.5 h-3.5 text-[#E9C358] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                </svg>
                <span class="text-[11px] font-bold uppercase tracking-[0.11em]">Two-Factor Verification</span>
            </div>
        </div>

        <!-- Flash Alerts -->
        <?php if (session()->getFlashdata('message') || session()->getFlashdata('success')): ?>
            <div role="status" class="otp-flash otp-flash--success">
                <svg class="w-4 h-4 text-[#8BE3B5] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="20 6 9 17 4 12"></polyline>
                </svg>
                <p class="font-semibold m-0"><?= esc(session()->getFlashdata('message') ?? session()->getFlashdata('success')) ?></p>
            </div>
        <?php endif; ?>
        <?php if (session()->getFlashdata('error')): ?>
            <div role="alert" class="otp-flash otp-flash--error animate-[shake_0.45s_ease-in-out]">
                <svg class="w-4 h-4 text-[#F7B5AE] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
                <p class="font-semibold m-0"><?= esc(session()->getFlashdata('error')) ?></p>
            </div>
        <?php endif; ?>

        <!-- OTP Form -->
        <form action="<?= base_url('admin/verify-otp') ?>" method="POST" id="otpForm" class="space-y-5">
            <div class="hidden"><?= csrf_field() ?></div>
            <input type="hidden" name="otp" id="fullOtpInput">

            <fieldset class="border-0 p-0 m-0">
                <legend class="sr-only">Enter 6-digit verification code</legend>
                <div class="flex justify-center gap-2 sm:gap-2.5">
                    <input type="text" class="otp-input" inputmode="numeric" maxlength="1" pattern="\d*" autocomplete="one-time-code" aria-label="Verification code digit 1 of 6" required>
                    <input type="text" class="otp-input" inputmode="numeric" maxlength="1" pattern="\d*" autocomplete="off" aria-label="Verification code digit 2 of 6" required>
                    <input type="text" class="otp-input" inputmode="numeric" maxlength="1" pattern="\d*" autocomplete="off" aria-label="Verification code digit 3 of 6" required>
                    <input type="text" class="otp-input" inputmode="numeric" maxlength="1" pattern="\d*" autocomplete="off" aria-label="Verification code digit 4 of 6" required>
                    <input type="text" class="otp-input" inputmode="numeric" maxlength="1" pattern="\d*" autocomplete="off" aria-label="Verification code digit 5 of 6" required>
                    <input type="text" class="otp-input" inputmode="numeric" maxlength="1" pattern="\d*" autocomplete="off" aria-label="Verification code digit 6 of 6" required>
                </div>
            </fieldset>

            <div class="otp-trust-box p-3 text-left">
                <label for="trust_device" class="flex items-start gap-2.5 cursor-pointer select-none">
                    <input type="checkbox" id="trust_device" name="trust_device" value="1"
                           class="mt-0.5 w-5 h-5 bg-[#08341C] border-2 border-[#D9E4C8]/65 rounded-[6px] focus:ring-gold-light/50 focus:ring-2 cursor-pointer appearance-none checked:bg-[#E9C358] checked:border-[#E9C358] relative before:content-['✓'] before:absolute before:text-[#10331E] before:text-xs before:font-extrabold before:opacity-0 checked:before:opacity-100 before:top-1/2 before:left-1/2 before:-translate-x-1/2 before:-translate-y-1/2 before:transition-opacity shrink-0">
                    <div class="text-[13px] leading-snug">
                        <span class="font-semibold text-white block">Trust this device for 30 days</span>
                        <span class="flex items-start gap-1.5 text-[#C4DDD0] text-[12px] mt-1 font-normal leading-relaxed">
                            <svg class="w-3.5 h-3.5 text-[#E9C358] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                                <line x1="12" y1="9" x2="12" y2="13"></line>
                                <line x1="12" y1="17" x2="12.01" y2="17"></line>
                            </svg>
                            <span>For personal computers only. Never check this on shared school lab or library computers.</span>
                        </span>
                    </div>
                </label>
            </div>

            <button type="submit" id="submitBtn"
                class="otp-cta w-full font-extrabold py-3.5 px-5 min-h-[52px] focus:outline-none focus:ring-4 focus:ring-gold-light/35 flex items-center justify-center gap-2.5 cursor-pointer">
                <svg class="w-4 h-4 shrink-0" id="btnIcon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                    <polyline points="9 12 11 14 15 10"></polyline>
                </svg>
                <span id="btnText" class="text-[16px] tracking-[0.01em]">Verify &amp; Secure Login</span>
                <svg id="btnSpinner" class="animate-spin h-5 w-5 hidden" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-30" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
            </button>
        </form>

        <!-- Footer -->
        <div class="mt-6 pt-5 border-t border-[#D9E4C8]/22 text-center space-y-3">
            <div class="flex flex-col sm:flex-row items-center justify-center gap-2.5">
                <form action="<?= base_url('admin/resend-otp') ?>" method="POST" id="resendForm" class="inline-flex">
                    <?= csrf_field() ?>
                    <button type="submit" id="resendBtn" class="otp-resend-btn inline-flex items-center justify-center gap-2 cursor-pointer">
                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="23 4 23 10 17 10"></polyline>
                            <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path>
                        </svg>
                        <span>Resend Verification Code</span>
                    </button>
                </form>
                <a href="<?= base_url('admin/login') ?>" class="otp-back-link inline-flex items-center justify-center gap-1.5">
                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="19" y1="12" x2="5" y2="12"></line>
                        <polyline points="12 19 5 12 12 5"></polyline>
                    </svg>
                    <span>Back to Login</span>
                </a>
            </div>
            <p class="text-[12px] text-[#B8D4C5]">Resends are limited and codes expire in 5 minutes for security.</p>
        </div>
    </div>
</div>

<script>
    const inputs = document.querySelectorAll('.otp-input');
    const fullOtpInput = document.getElementById('fullOtpInput');

    inputs.forEach((input, index) => {
        input.addEventListener('input', (e) => {
            const digits = e.target.value.replace(/\D/g, '');
            if (digits.length > 1) {
                const sliced = digits.slice(0, 6);
                for (let i = 0; i < sliced.length && (index + i) < inputs.length; i++) {
                    inputs[index + i].value = sliced[i];
                }
                const nextFocus = Math.min(index + sliced.length, inputs.length - 1);
                inputs[nextFocus].focus();
            } else {
                e.target.value = digits;
                if (digits.length === 1 && index < inputs.length - 1) {
                    inputs[index + 1].focus();
                }
            }
            updateHiddenInput();
        });

        input.addEventListener('keydown', (e) => {
            if (e.key === 'Backspace' && !e.target.value && index > 0) {
                inputs[index - 1].focus();
            }
        });

        input.addEventListener('paste', (e) => {
            e.preventDefault();
            const pastedData = e.clipboardData.getData('text').replace(/\D/g, '').slice(0, 6);
            for (let i = 0; i < pastedData.length; i++) {
                if (i < inputs.length) {
                    inputs[i].value = pastedData[i];
                    if (i < inputs.length - 1) inputs[i + 1].focus();
                }
            }
            updateHiddenInput();
        });
    });

    function updateHiddenInput() {
        fullOtpInput.value = Array.from(inputs).map(input => input.value).join('');
    }

    document.getElementById('otpForm').addEventListener('submit', function() {
        const btn = document.getElementById('submitBtn');
        const text = document.getElementById('btnText');
        const icon = document.getElementById('btnIcon');
        const spinner = document.getElementById('btnSpinner');
        btn.disabled = true;
        btn.classList.add('opacity-80', 'cursor-wait');
        text.innerText = 'Verifying...';
        icon.classList.add('hidden');
        spinner.classList.remove('hidden');
    });

    window.addEventListener('pageshow', function() {
        const btn = document.getElementById('submitBtn');
        const text = document.getElementById('btnText');
        const icon = document.getElementById('btnIcon');
        const spinner = document.getElementById('btnSpinner');
        if (!btn) return;
        btn.disabled = false;
        btn.classList.remove('opacity-80', 'cursor-wait');
        if (text) text.innerText = 'Verify & Secure Login';
        if (icon) icon.classList.remove('hidden');
        if (spinner) spinner.classList.add('hidden');
    });
</script>

</body>
</html>
