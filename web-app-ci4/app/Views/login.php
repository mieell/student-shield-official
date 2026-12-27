<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="<?= base_url('images/logo.png?v=3') ?>">
    <link rel="shortcut icon" type="image/png" href="<?= base_url('images/logo.png?v=3') ?>">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StudentShield - Sign in</title>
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
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet"
          integrity="sha384-DyZ88mC6Up2uqS4h/KRgHuoeGwBcD4Ng9SiP4dIRy0EXTlnuz47vAwmeGwVChigm"
          crossorigin="anonymous" referrerpolicy="no-referrer">
    <style>
        body {
            font-family: var(--ss-font-sans, 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif);
            background-color: var(--ss-forest-deep, #123621);
            overflow-x: hidden;
        }
        h1, h2, .font-heading {
            font-family: var(--ss-font-display, 'Fraunces', Georgia, serif);
            font-variation-settings: "SOFT" 50;
        }

        .bg-student {
            background: var(--school-header-background, linear-gradient(160deg, #1B4D30 0%, #123621 55%, #0A2214 100%));
        }

        .student-card {
            background: #0E4728;
            border: 1px solid rgba(217, 228, 200, 0.72);
            box-shadow: var(--ss-shadow-lg, 0 10px 24px -8px rgba(6, 26, 15, 0.34), 0 32px 72px -24px rgba(6, 26, 15, 0.56));
        }

        .input-dark {
            background: #08341C;
            border: 1.5px solid rgba(217, 228, 200, 0.46);
            color: #FFFEFC;
            transition: border-color 0.16s ease, background-color 0.16s ease, box-shadow 0.16s ease;
        }
        .input-dark:focus {
            background: #072F19;
            box-shadow: 0 0 0 3px rgba(233, 195, 88, 0.30);
            border-color: #E9C358;
            outline: none;
        }
        .input-dark::placeholder,
        #password::placeholder {
            color: #D8ECE0;
            opacity: 1;
        }

        .submit-btn {
            background: #E9C358;
            color: #10331E;
            border: 1px solid #F2D479;
            transition: background-color 0.16s ease, border-color 0.16s ease;
        }
        .submit-btn:hover {
            background: #F2D06B;
            border-color: #F7DE91;
        }

        /* Fit shorter screens through spacing while keeping controls comfortable. */
        body.student-login { padding: clamp(12px, 2vh, 24px) 16px; }
        .student-login .login-shell { padding-block: 0; flex-shrink: 0; }
        .student-login .student-card { padding: clamp(22px, 3vh, 34px) clamp(20px, 4vw, 40px); }
        .student-login .login-heading { margin-bottom: clamp(16px, 2.5vh, 24px); }
        .student-login .login-identity { margin-bottom: 12px; }
        .student-login .login-identity img { width: clamp(62px, 9.5vh, 84px); height: clamp(62px, 9.5vh, 84px); }
        .student-login .login-security { margin-top: 14px; }
        .student-login .login-form { display: flex; flex-direction: column; gap: 16px; }
        .student-login .login-form > * { margin-block: 0; }
        .student-login .input-dark { min-height: 48px; padding-block: 12px; }
        .student-login .submit-btn { height: 52px; min-height: 48px; padding-block: 12px; }
        @media (max-height: 700px) {
            .student-login .login-heading { margin-bottom: 14px; }
            .student-login .login-form { gap: 12px; }
            .student-login .login-identity { margin-bottom: 8px; }
        }

        /* Accessibility: Reduced Motion */
        @media (prefers-reduced-motion: reduce) {
            /* Remove entrance animations; pausing their first frame hides the form at opacity: 0. */
            *, ::before, ::after { animation: none !important; transition: none !important; }
        }
    </style>
    <link rel="stylesheet" href="<?= base_url('css/unified-login.css?v=' . filemtime(FCPATH . 'css/unified-login.css')) ?>">
    <?= view('partials/ui_polish') ?>
    <link rel="stylesheet" href="<?= base_url('css/login-illustrated.css?v=' . filemtime(FCPATH . 'css/login-illustrated.css')) ?>">
</head>
<body class="student-login login-illustrated bg-student min-h-[100dvh] w-full flex flex-col items-center justify-center p-3 sm:p-6 lg:p-8 relative overflow-x-hidden overflow-y-auto">

    <div class="login-scene" aria-hidden="true">
        <?php
            $campusMain = is_file(FCPATH . 'images/login-campus-quiet.webp') ? filemtime(FCPATH . 'images/login-campus-quiet.webp') : 1;
            $campusSmall = is_file(FCPATH . 'images/login-campus-quiet-small.webp') ? filemtime(FCPATH . 'images/login-campus-quiet-small.webp') : 1;
        ?>
        <img class="login-scene-art" src="<?= base_url('images/login-campus-quiet.webp?v=' . $campusMain) ?>"
             srcset="<?= base_url('images/login-campus-quiet-small.webp?v=' . $campusSmall) ?> 800w, <?= base_url('images/login-campus-quiet.webp?v=' . $campusMain) ?> 1600w"
             sizes="100vw" width="1600" height="900" alt="" decoding="async" fetchpriority="high">
    </div>

    <div class="login-shell w-full max-w-[480px] z-20 relative my-auto">

        <div class="student-card p-5 sm:p-8 md:p-10 rounded-[22px] relative overflow-hidden">

            <div class="login-heading text-center">
                <!-- Crest & Clean School Identity -->
                <div class="login-identity flex flex-col items-center justify-center">
                    <img src="<?= base_url('images/logo.png?v=6') ?>" alt="SVBSM Logo" class="w-20 h-20 sm:w-24 sm:h-24 object-contain mx-auto mb-2.5"
                         onerror="this.onerror=null; this.src='data:image/svg+xml;utf8,<svg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 100 100\'><circle cx=\'50\' cy=\'50\' r=\'40\' fill=\'none\' stroke=\'%23E9C358\' stroke-width=\'5\'/><path d=\'M35 55l10 10 25-25\' fill=\'none\' stroke=\'%23E9C358\' stroke-width=\'5\' stroke-linecap=\'round\' stroke-linejoin=\'round\'/></svg>';">
                    <p class="font-semibold text-[13px] sm:text-[14px] tracking-wide">St. Vincent Blessed School of Manila, Inc.</p>
                </div>

                <h1 class="text-[1.75rem] sm:text-[2.15rem] font-heading font-bold tracking-tight text-white mb-1.5 leading-tight">Student<span class="text-gold">Shield</span></h1>
                <p class="font-medium text-[14px] sm:text-[15.5px]">One sign-in for your school workspace</p>

                <div class="login-security inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full">
                    <svg class="security-icon w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                    <span class="text-[11px] sm:text-[11.5px] font-bold uppercase tracking-[0.11em] whitespace-nowrap">Secure &amp; Confidential</span>
                </div>
            </div>

            <div class="login-fields">
            <!-- Success / Notice Flash -->
            <?php $loginSuccess = session()->getFlashdata('success') ?? session()->getFlashdata('message'); ?>
            <?php if (session()->getFlashdata('registration_submitted')): ?>
                <section role="status" aria-labelledby="registrationReceiptTitle" class="registration-handoff text-sm leading-relaxed">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-[#E9C358] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                            <polyline points="22 4 12 14.01 9 11.01"></polyline>
                        </svg>
                        <h2 id="registrationReceiptTitle" class="font-heading font-bold">Registration submitted</h2>
                    </div>
                    <p class="mt-1.5 font-semibold text-white">Waiting for guardian contact verification</p>
                    <ol class="mt-2 list-decimal space-y-1 pl-5 text-[13.5px]">
                        <li>School staff verify your guardian's contact details.</li>
                        <li>Your guardian reviews and responds to the consent request.</li>
                        <li>The Guidance Office reviews the request. You can sign in once your account is approved.</li>
                    </ol>
                </section>
            <?php elseif ($loginSuccess): ?>
                <div role="status" class="auth-success">
                    <div class="flex items-start gap-3">
                        <div class="w-7 h-7 rounded-full bg-emerald-400/15 flex items-center justify-center shrink-0 mt-0.5 text-[#8BE3B5]">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <polyline points="20 6 9 17 4 12"></polyline>
                            </svg>
                        </div>
                        <p class="leading-snug pt-0.5 pr-1"><?= esc($loginSuccess) ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Error Flash -->
            <?php if (session()->getFlashdata('error')): ?>
                <div role="alert" class="auth-error">
                    <div class="flex items-start gap-3">
                        <div class="w-7 h-7 rounded-full bg-red-400/15 flex items-center justify-center shrink-0 mt-0.5 text-[#F7B5AE]">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="10"></circle>
                                <line x1="12" y1="8" x2="12" y2="12"></line>
                                <line x1="12" y1="16" x2="12.01" y2="16"></line>
                            </svg>
                        </div>
                        <p class="leading-snug pt-0.5 pr-1"><?= esc(session()->getFlashdata('error')) ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Login Form -->
            <form action="<?= base_url('login/authenticate') ?>" method="post" class="login-form relative z-10 w-full">
                <?= csrf_field() ?>

                <div class="space-y-1.5">
                    <label for="name" class="block text-[13.5px] font-bold ml-0.5">Username</label>
                    <div class="relative group/input">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <svg class="field-icon w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                        </div>
                        <input type="text" name="identifier" id="name" required autocomplete="username"
                               class="w-full pl-11 pr-4 py-3 input-dark rounded-[10px] text-[16px] font-semibold outline-none"
                               placeholder="Student ID, LRN, or username">
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label for="password" class="block text-[13.5px] font-bold ml-0.5">Password</label>
                    <div class="relative group/input">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <svg class="field-icon w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                            </svg>
                        </div>
                        <input type="password" name="password" id="password" required autocomplete="current-password"
                               class="w-full pl-11 pr-20 py-3 input-dark rounded-[10px] text-[16px] font-semibold outline-none tracking-[0.06em]"
                               placeholder="Enter your password">
                        <button type="button" id="togglePassword" class="password-toggle" aria-controls="password" aria-pressed="false" aria-label="Show password">Show</button>
                    </div>
                </div>

                <!-- Accessible Touch-Optimized Remember Me -->
                <div class="remember-box">
                    <label for="remember" class="flex items-start gap-3 p-2.5 rounded-[10px] cursor-pointer select-none hover:bg-white/5 transition-colors group">
                        <input id="remember" name="remember" type="checkbox"
                               class="mt-0.5 w-5 h-5 border-2 rounded-[6px] focus:ring-gold-light/60 focus:ring-2 focus:ring-offset-2 focus:ring-offset-[#072B17] focus-visible:outline-none cursor-pointer appearance-none relative before:content-['✓'] before:absolute before:text-[#10331E] before:text-xs before:font-extrabold before:opacity-0 checked:before:opacity-100 before:top-1/2 before:left-1/2 before:-translate-x-1/2 before:-translate-y-1/2 before:transition-opacity shrink-0">
                        <div class="text-[13px] leading-snug">
                            <span class="font-semibold group-hover:text-gold-bright transition-colors block">
                                Remember me on this device
                            </span>
                            <span class="flex items-start gap-1.5 mt-1 font-normal">
                                <svg class="w-3.5 h-3.5 text-[#E9C358] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                                    <line x1="12" y1="9" x2="12" y2="13"></line>
                                    <line x1="12" y1="17" x2="12.01" y2="17"></line>
                                </svg>
                                <span>Personal device only. Do not check on shared school lab or library computers.</span>
                            </span>
                        </div>
                    </label>
                </div>

                <button type="submit" id="submitBtn" class="submit-btn w-full font-extrabold py-3.5 px-5 rounded-[10px] focus:outline-none focus:ring-4 focus:ring-gold-light/35 flex items-center justify-center gap-2.5 h-[52px] mt-1 group/btn cursor-pointer">
                    <span id="btnText" class="text-[16px] tracking-[0.01em]">Sign in</span>
                    <svg id="btnIcon" class="w-4 h-4 transition-transform duration-200 group-hover/btn:translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                        <polyline points="12 5 19 12 12 19"></polyline>
                    </svg>
                    <svg id="btnSpinner" class="animate-spin h-5 w-5 hidden" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-30" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                </button>

                <div class="login-links text-center pt-1 space-y-0.5">
                    <p class="text-[13.5px]">
                        <button type="button" id="forgotPasswordBtn" class="inline-flex items-center justify-center py-2 px-2 font-semibold underline underline-offset-4 transition-colors duration-150 cursor-pointer bg-transparent border-0 min-h-[40px]">Forgot password?</button>
                    </p>
                    <p class="text-[13.5px]">
                        New student?
                        <a href="<?= base_url('register') ?>" class="inline-flex items-center py-2 px-1 font-bold underline underline-offset-4 transition-colors duration-150 min-h-[44px]">Register here</a>
                    </p>
                    <p class="text-[13.5px]">
                        Parent or guardian?
                        <a href="<?= base_url('guardian-consent') ?>" class="inline-flex items-center py-2 px-1 font-bold underline underline-offset-4 transition-colors duration-150 min-h-[44px]">Open Guardian Consent</a>
                    </p>
                </div>
            </form>
            </div>

        </div>

    </div>

    <!-- Forgot Password Guidance Modal -->
    <dialog id="forgotPasswordModal" closedby="any" aria-labelledby="forgotPasswordTitle">
        <form method="dialog" class="p-6 sm:p-7">
            <div class="flex items-start justify-between gap-3 mb-3">
                <div class="flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-full bg-[#072B17] border border-[#D9E4C8]/30 flex items-center justify-center text-[#E9C358] shrink-0">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"></circle>
                            <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"></path>
                            <line x1="12" y1="17" x2="12.01" y2="17"></line>
                        </svg>
                    </span>
                    <h2 id="forgotPasswordTitle" class="text-xl font-heading font-bold">Need a password reset?</h2>
                </div>
                <button type="submit" id="closeForgotPasswordModal" autofocus aria-label="Close password reset help" class="w-9 h-9 rounded-full bg-white/10 hover:bg-white/15 text-white flex items-center justify-center text-lg leading-none cursor-pointer border-0 transition-colors shrink-0">&times;</button>
            </div>
            <p class="text-sm leading-relaxed mb-4">
                For student safety and identity protection, StudentShield passwords are reset only after school verification:
            </p>
            <ul class="text-sm space-y-2.5 mb-5 p-4 pl-8 list-disc leading-relaxed">
                <li><strong class="text-white">Students:</strong> Visit or contact the <strong class="text-[#F6DF93]">SVBSM Guidance Office</strong> with your Student ID or LRN.</li>
                <li><strong class="text-white">Counselors &amp; Staff:</strong> Contact your <strong class="text-[#F6DF93]">System Administrator</strong> to reset your account password.</li>
            </ul>
            <button type="submit" id="dismissForgotPasswordModal" class="w-full py-3 px-4 rounded-[10px] bg-[#E9C358] hover:bg-[#F2D06B] text-[#10331E] font-extrabold text-sm transition-colors cursor-pointer min-h-[44px] border border-[#F2D479]">Understood</button>
        </form>
    </dialog>

<script>
    (function () {
        const pw = document.getElementById('password');
        const toggle = document.getElementById('togglePassword');
        if (!pw || !toggle) return;
        toggle.addEventListener('click', function () {
            const show = pw.type === 'password';
            pw.type = show ? 'text' : 'password';
            toggle.textContent = show ? 'Hide' : 'Show';
            toggle.setAttribute('aria-pressed', show ? 'true' : 'false');
            toggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        });
    })();

    (function () {
        const modal = document.getElementById('forgotPasswordModal');
        const openBtn = document.getElementById('forgotPasswordBtn');
        if (!modal || !openBtn) return;
        openBtn.addEventListener('click', () => modal.showModal());

        if (!('closedBy' in HTMLDialogElement.prototype)) {
            const isOutside = (event) => {
                const bounds = modal.getBoundingClientRect();
                return event.clientX < bounds.left || event.clientX > bounds.right
                    || event.clientY < bounds.top || event.clientY > bounds.bottom;
            };
            let pressedOutside = false;
            modal.addEventListener('pointerdown', (event) => { pressedOutside = isOutside(event); });
            modal.addEventListener('pointerup', (event) => {
                if (pressedOutside && isOutside(event)) modal.close();
                pressedOutside = false;
            });
        }
    })();

    document.querySelector('.login-form').addEventListener('submit', function(e) {
        const btn = document.getElementById('submitBtn');
        if (btn.disabled) {
            e.preventDefault();
            return;
        }
        const text = document.getElementById('btnText');
        const icon = document.getElementById('btnIcon');
        const spinner = document.getElementById('btnSpinner');
        btn.disabled = true;
        btn.classList.add('opacity-80', 'cursor-wait');
        text.innerText = 'Authenticating...';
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
        if (text) text.innerText = 'Sign in';
        if (icon) icon.classList.remove('hidden');
        if (spinner) spinner.classList.add('hidden');
    });
</script>
</body>
</html>
