<?php
helper(['form', 'url']);
$sectionsByGrade = $sectionsByGrade ?? ['7' => [], '8' => [], '9' => [], '10' => []];
$selectedGrade = (string) set_value('grade_level');
$selectedSection = (string) set_value('section');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="<?= base_url('images/logo.png?v=3') ?>">
    <link rel="shortcut icon" type="image/png" href="<?= base_url('images/logo.png?v=3') ?>">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Portal - Registration</title>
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
        }
        .input-dark::placeholder { color: #D8ECE0; opacity: 1; }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(6px); }
            to { opacity: 1; transform: translateY(0); }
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

        @media (prefers-reduced-motion: reduce) {
            /* Remove entrance animations; pausing their first frame hides the form at opacity: 0. */
            *, ::before, ::after { animation: none !important; transition: none !important; }
        }
    </style>
    <?= view('partials/ui_polish') ?>
    <link rel="stylesheet" href="<?= base_url('css/registration.css?v=' . filemtime(FCPATH . 'css/registration.css')) ?>">
</head>
<body class="student-registration registration-illustrated bg-student min-h-[100dvh] w-full flex flex-col items-center justify-center p-3 sm:p-6 lg:p-8 relative overflow-x-hidden overflow-y-auto">

    <div class="login-scene" aria-hidden="true">
        <?php
            $campusMain = is_file(FCPATH . 'images/login-campus-quiet.webp') ? filemtime(FCPATH . 'images/login-campus-quiet.webp') : 1;
            $campusSmall = is_file(FCPATH . 'images/login-campus-quiet-small.webp') ? filemtime(FCPATH . 'images/login-campus-quiet-small.webp') : 1;
        ?>
        <img class="login-scene-art"
             src="<?= base_url('images/login-campus-quiet.webp?v=' . $campusMain) ?>"
             srcset="<?= base_url('images/login-campus-quiet-small.webp?v=' . $campusSmall) ?> 800w, <?= base_url('images/login-campus-quiet.webp?v=' . $campusMain) ?> 1600w"
             sizes="100vw" width="1600" height="900" alt="" decoding="async" fetchpriority="high">
    </div>

    <div class="registration-shell w-full z-20 relative animate-[fadeInUp_0.28s_ease-out] my-auto">

        <div class="student-card p-5 sm:p-8 md:p-10 rounded-[22px] relative overflow-hidden">

            <div class="registration-heading">
                <img src="<?= base_url('images/logo.png?v=6') ?>" alt="SVBSM Logo" class="registration-logo object-contain">
                <div class="registration-heading-copy">
                    <p class="registration-school font-semibold tracking-wide">St. Vincent Blessed School of Manila, Inc.</p>
                    <h1 class="font-heading font-bold tracking-tight text-white leading-tight">Student <span class="text-gold">Registration</span></h1>
                    <p class="registration-subtitle font-medium">Use your school details. Guardian consent and Guidance Office approval are needed before you can sign in.</p>
                    <div class="registration-security inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full mt-3">
                        <svg class="security-icon w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                        </svg>
                        <span class="text-[11px] font-bold uppercase tracking-[0.11em] whitespace-nowrap">Secure &amp; Confidential</span>
                    </div>
                </div>
            </div>

            <!-- Error/Success Flash -->
            <?php if (session()->getFlashdata('error')): ?>
                <div role="alert" class="reg-flash reg-flash--error">
                    <span class="reg-flash-icon" aria-hidden="true">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    </span>
                    <p class="font-semibold m-0 pt-0.5"><?= esc(session()->getFlashdata('error')) ?></p>
                </div>
            <?php endif; ?>
            <?php if (session()->getFlashdata('success')): ?>
                <div role="status" class="reg-flash reg-flash--success">
                    <span class="reg-flash-icon" aria-hidden="true">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                    </span>
                    <p class="font-semibold m-0 pt-0.5"><?= esc(session()->getFlashdata('success')) ?></p>
                </div>
            <?php endif; ?>
            <?php if (isset($validation)): ?>
                <div role="alert" class="reg-flash reg-flash--error">
                    <span class="reg-flash-icon" aria-hidden="true">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    </span>
                    <div class="text-sm font-medium pt-0.5"><?= $validation->listErrors() ?></div>
                </div>
            <?php endif; ?>

            <!-- Registration Form -->
            <form action="<?= base_url('register/process') ?>" method="post" class="registration-form relative z-10 w-full">
                <?= csrf_field() ?>

                <div class="registration-section-divider"><span>Student information</span></div>

                <div class="registration-field">
                    <label for="name" class="registration-label">Full Name</label>
                    <div class="relative group/input">
                        <div class="registration-input-icon pointer-events-none">
                            <i class="fas fa-user text-[15px]" aria-hidden="true"></i>
                        </div>
                        <input type="text" name="name" id="name" required maxlength="255" autocomplete="name" value="<?= set_value('name') ?>"
                               class="w-full pl-11 pr-4 input-dark registration-control rounded-[10px] text-[15px] font-semibold outline-none"
                               placeholder="Juan Dela Cruz">
                    </div>
                </div>

                <div class="registration-field">
                    <label for="lrn" class="registration-label">Learner Reference Number (LRN)</label>
                    <div class="relative group/input">
                        <div class="registration-input-icon pointer-events-none">
                            <i class="fas fa-id-card text-[15px]" aria-hidden="true"></i>
                        </div>
                        <input type="text" name="lrn" id="lrn" required inputmode="numeric" pattern="[0-9]{12}" minlength="12" maxlength="12" value="<?= set_value('lrn') ?>" aria-describedby="lrnHelp"
                               class="w-full pl-11 pr-16 input-dark registration-control rounded-[10px] text-[15px] font-semibold outline-none tabular-nums"
                               placeholder="12-digit numeric LRN">
                        <span id="lrnCount" class="registration-lrn-badge" aria-hidden="true">0/12</span>
                    </div>
                    <p id="lrnHelp" class="registration-help">Use the 12-digit numeric LRN on your school record or report card.</p>
                </div>

                <div class="registration-school-fields">
                    <div class="registration-field">
                        <label for="grade_level" class="registration-label">Grade Level</label>
                        <div class="relative group/input">
                            <div class="registration-input-icon pointer-events-none">
                                <i class="fas fa-layer-group text-[15px]" aria-hidden="true"></i>
                            </div>
                            <select name="grade_level" id="grade_level" required class="w-full pl-10 pr-8 input-dark registration-control registration-select rounded-[10px] text-[14.5px] font-semibold outline-none" aria-controls="section">
                                <option value="">Choose grade</option>
                                <?php foreach (['7','8','9','10'] as $grade): ?><option value="<?= $grade ?>" <?= $selectedGrade === $grade ? 'selected' : '' ?>>Grade <?= $grade ?></option><?php endforeach; ?>
                            </select>
                            <span class="registration-select-chevron pointer-events-none" aria-hidden="true">
                                <svg width="16" height="16" viewBox="0 0 20 20" fill="none"><path d="M5 7.5l5 5 5-5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </span>
                        </div>
                    </div>

                    <div class="registration-field">
                        <label for="section" class="registration-label">Section</label>
                        <div class="relative group/input">
                            <div class="registration-input-icon pointer-events-none">
                                <i class="fas fa-chalkboard-teacher text-[15px]" aria-hidden="true"></i>
                            </div>
                            <select name="section" id="section" required aria-describedby="sectionHelp" class="w-full pl-10 pr-8 input-dark registration-control registration-select rounded-[10px] text-[14.5px] font-semibold outline-none">
                                <option value="">Choose section</option>
                                <?php foreach ($sectionsByGrade[$selectedGrade] ?? [] as $section): ?><option value="<?= esc($section, 'attr') ?>" <?= $selectedSection === $section ? 'selected' : '' ?>><?= esc($section) ?></option><?php endforeach; ?>
                            </select>
                            <span class="registration-select-chevron pointer-events-none" aria-hidden="true">
                                <svg width="16" height="16" viewBox="0 0 20 20" fill="none"><path d="M5 7.5l5 5 5-5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </span>
                        </div>
                        <p id="sectionHelp" class="registration-help" role="status">Choose your grade first.</p>
                    </div>
                </div>

                <div class="registration-section-divider"><span>Parent or guardian contact</span></div>

                <div class="registration-guardian-fields">
                    <div class="registration-guardian registration-field">
                        <label for="parent_contact" class="registration-label">Parent or guardian mobile (required)</label>
                        <div class="relative group/input">
                            <div class="registration-input-icon pointer-events-none">
                                <i class="fas fa-phone-alt text-[15px]" aria-hidden="true"></i>
                            </div>
                            <input type="tel" inputmode="tel" name="parent_contact" id="parent_contact" required maxlength="32" aria-describedby="guardian-contact-help" value="<?= set_value('parent_contact') ?>"
                                   class="w-full pl-11 pr-4 input-dark registration-control rounded-[10px] text-[15px] font-semibold outline-none tabular-nums"
                                   placeholder="09123456789">
                        </div>
                        <p id="guardian-contact-error" role="status" class="mt-1 text-[13px] font-semibold text-[#F7B5AE] empty:mt-0"></p>
                        <p id="guardian-contact-help" class="registration-help">Enter your parent or guardian’s current mobile number. School staff check it against school records before requesting consent. If you cannot safely provide a number, contact the Guidance Office.</p>
                    </div>

                    <div class="registration-guardian-email registration-field">
                        <label for="parent_email" class="registration-label">Parent or guardian email <span class="registration-optional">(optional)</span></label>
                        <div class="relative group/input">
                            <div class="registration-input-icon pointer-events-none">
                                <i class="fas fa-envelope text-[15px]" aria-hidden="true"></i>
                            </div>
                            <input type="email" name="parent_email" id="parent_email" maxlength="254" autocomplete="email" aria-describedby="guardian-email-help" value="<?= set_value('parent_email') ?>"
                                   class="w-full pl-11 pr-4 input-dark registration-control rounded-[10px] text-[15px] font-semibold outline-none"
                                   placeholder="parent@example.com">
                        </div>
                        <p id="guardian-email-help" class="registration-help">Optional. If entered, Guidance staff can also email the consent link and safety alerts.</p>
                    </div>
                </div>

                <div class="registration-section-divider"><span>Account security</span></div>

                <div class="registration-password-fields grid grid-cols-1 md:grid-cols-2">
                    <div class="registration-field">
                        <label for="password" class="registration-label">Create Password</label>
                        <div class="relative group/input">
                            <div class="registration-input-icon pointer-events-none" aria-hidden="true">
                                <i class="fas fa-lock text-[15px]"></i>
                            </div>
                            <input type="password" data-password-toggle maxlength="72" autocomplete="new-password" name="password" id="password" required aria-describedby="password-criteria"
                                   class="w-full pl-11 pr-4 input-dark registration-control rounded-[10px] text-[15px] font-semibold outline-none"
                                   placeholder="At least 8 characters">
                        </div>
                    </div>

                    <div class="registration-field">
                        <label for="password_confirm" class="registration-label">Confirm Password</label>
                        <div class="relative group/input">
                            <div class="registration-input-icon pointer-events-none" aria-hidden="true">
                                <i class="fas fa-lock text-[15px]"></i>
                            </div>
                            <input type="password" data-password-toggle maxlength="72" autocomplete="new-password" name="password_confirm" id="password_confirm" required
                                   class="w-full pl-11 pr-4 input-dark registration-control rounded-[10px] text-[15px] font-semibold outline-none"
                                   placeholder="Re-enter password">
                        </div>
                        <p aria-live="polite" id="password-match-msg" class="text-[13px] text-[#F7B5AE] mt-1 hidden font-semibold flex items-center gap-1.5"><i class="fas fa-exclamation-circle" aria-hidden="true"></i> Passwords do not match</p>
                    </div>

                    <!-- Anti-CLS Password Requirement Chips spanning cleanly under both password fields -->
                    <div class="registration-criteria" id="password-criteria">
                        <div id="req-length" class="registration-chip"><i class="far fa-circle text-[13px] text-[#A8CBB6]" aria-hidden="true"></i><span>8+ characters</span></div>
                        <div id="req-upper" class="registration-chip"><i class="far fa-circle text-[13px] text-[#A8CBB6]" aria-hidden="true"></i><span>1 uppercase</span></div>
                        <div id="req-lower" class="registration-chip"><i class="far fa-circle text-[13px] text-[#A8CBB6]" aria-hidden="true"></i><span>1 lowercase</span></div>
                        <div id="req-number" class="registration-chip"><i class="far fa-circle text-[13px] text-[#A8CBB6]" aria-hidden="true"></i><span>1 number</span></div>
                        <div id="req-special" class="registration-chip"><i class="far fa-circle text-[13px] text-[#A8CBB6]" aria-hidden="true"></i><span>1 special char</span></div>
                    </div>
                </div>

                <!-- Touch-Optimized Terms & Privacy Checkbox (Min 44px height) -->
                <div class="registration-consent">
                    <label class="flex items-center gap-3 px-3 py-2 rounded-[10px] cursor-pointer min-h-[44px] select-none hover:bg-white/5 transition-colors group/checkbox">
                        <div class="relative flex items-center justify-center shrink-0">
                            <input type="checkbox" name="terms" id="terms" value="1" required class="peer sr-only" <?= set_checkbox('terms', '1') ?>>
                            <div class="consent-checkbox-box"></div>
                            <i class="fas fa-check absolute text-[11px] text-[#10331E] opacity-0 peer-checked:opacity-100 transition-opacity duration-200 pointer-events-none" aria-hidden="true"></i>
                        </div>
                        <span class="text-sm sm:text-[14.5px] text-[#EEF5F0] leading-snug">
                            I agree to the <button type="button" onclick="openTermsModal('terms')" class="font-bold underline underline-offset-4 transition-colors py-1 bg-transparent border-0 cursor-pointer">Terms and Conditions</button> &amp; <button type="button" onclick="openTermsModal('privacy')" class="font-bold underline underline-offset-4 transition-colors py-1 bg-transparent border-0 cursor-pointer">Data Privacy Policy</button>.
                        </span>
                    </label>
                </div>

                <p id="registrationFeedback" role="alert" class="registration-feedback" hidden></p>
                <button type="submit" id="submitBtn" class="submit-btn w-full font-extrabold py-3.5 px-6 rounded-[10px] focus:outline-none focus:ring-4 focus:ring-gold-light/35 flex items-center justify-center gap-2.5 h-[52px] group/btn cursor-pointer">
                    <span id="btnText" class="text-[16px] font-extrabold tracking-[0.01em] text-[#10331E]">Submit Registration</span>
                    <i id="btnIcon" class="fas fa-paper-plane text-[#10331E] text-sm transition-transform duration-200 group-hover/btn:translate-x-0.5" aria-hidden="true"></i>
                    <svg id="btnSpinner" class="animate-spin h-5 w-5 text-[#10331E] hidden" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-30" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                </button>
            </form>

            <!-- Instant Direct Navigation to Login (Isolated from Form Events with 44px Touch Target) -->
            <div class="registration-footer text-center relative z-20">
                <a href="<?= base_url('login') ?>" class="inline-flex items-center gap-2 text-[14.5px] font-semibold transition-colors py-2 px-4 rounded-[10px] hover:bg-white/5 min-h-[44px]">
                    <i class="fas fa-arrow-left text-[13px]" aria-hidden="true"></i> Back to Login
                </a>
            </div>

        </div>
    </div>

    <!-- Terms and Conditions Modal (Harmonized Botanical #0E4728 + Antique Gold #E9C358) -->
    <div id="termsModal" role="dialog" aria-modal="true" aria-label="Terms and data privacy" class="fixed inset-0 z-[100] hidden flex items-center justify-center p-3 sm:p-4">
        <div class="absolute inset-0 bg-[#06180E]/75 backdrop-blur-sm transition-opacity opacity-0" id="termsBackdrop" onclick="closeTermsModal()"></div>

        <div class="reg-modal-box w-full max-w-2xl max-h-[90vh] flex flex-col relative z-10 transform scale-95 opacity-0 transition-all duration-200 overflow-hidden" id="termsContentBox">
            <div class="reg-modal-header p-4 sm:p-6 flex items-center justify-between sticky top-0 z-20 shrink-0">
                <h2 class="text-lg sm:text-2xl font-heading font-bold flex items-center gap-2.5">
                    <svg class="w-5 h-5 text-[#E9C358] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                    </svg>
                    <span>Terms &amp; Data Privacy</span>
                </h2>
                <button type="button" onclick="closeTermsModal()" aria-label="Close terms and data privacy" class="w-9 h-9 rounded-full bg-white/10 hover:bg-white/15 text-white flex items-center justify-center transition-colors min-h-[36px] min-w-[36px] cursor-pointer border-0">
                    <i class="fas fa-times text-base" aria-hidden="true"></i>
                </button>
            </div>

            <div class="p-4 sm:p-6 overflow-y-auto flex-1 custom-scrollbar text-white space-y-4 text-sm sm:text-[15px] leading-relaxed">
                <p>StudentShield is not monitored 24/7. Approach the Guidance Office if you need help while waiting for a response.</p>
                <p>Welcome to Student Shield! By registering an account, you agree to the following terms regarding your usage and how we handle your data.</p>

                <h3 id="terms-section-terms" class="font-semibold text-base sm:text-lg mt-4">1. Purpose of the Portal</h3>
                <p>Student Shield is a secure platform designed for St. Vincent Blessed School of Manila (SVBSM) students to report incidents (such as bullying or conflicts) and to express concerns ("Vents") to the Guidance Counselor. This platform is strictly for school-related well-being and disciplinary matters.</p>

                <h3 id="terms-section-privacy" class="font-semibold text-base sm:text-lg mt-4">2. Data Collection and Privacy</h3>
                <p>The school handles your information under its privacy policy and the <strong>Data Privacy Act of 2012 (R.A. 10173)</strong>.</p>
                <ul class="list-disc pl-5 space-y-1.5">
                    <li>The school uses your school details and guardian contact information to verify your registration, request guardian consent, and decide whether to activate your account.</li>
                    <li>Safe Space messages are screened to help prioritize counselor review. Message text may be processed by configured external services. Stored vent text is encrypted, and access follows assigned staff roles.</li>
                    <li>School staff may contact a verified guardian or a school-approved emergency contact when a safety concern requires protective action.</li>
                </ul>

                <h3 class="font-semibold text-base sm:text-lg mt-4">3. Honest Reporting</h3>
                <p>You agree to provide true, accurate, and complete information when reporting incidents. Submitting false reports or fabricating evidence with the intent to harm another student's reputation is a violation of school policy and may result in disciplinary action.</p>

                <h3 class="font-semibold text-base sm:text-lg mt-4">4. Account Security</h3>
                <p>You are responsible for maintaining the confidentiality of your password. Do not share your account credentials with anyone. If you suspect your account has been compromised, notify the guidance office immediately.</p>
            </div>

            <div class="reg-modal-footer p-3.5 sm:p-5 sticky bottom-0 z-20 flex justify-end shrink-0">
                <button type="button" onclick="closeTermsModal()" class="bg-[#E9C358] hover:bg-[#F2D06B] text-[#10331E] font-extrabold py-2.5 sm:py-3 px-6 sm:px-8 rounded-[10px] border border-[#F2D479] transition-colors min-h-[44px] cursor-pointer">
                    I Understand
                </button>
            </div>
        </div>
    </div>

    <!-- Review Registration Details Confirmation Modal (Harmonized Botanical #0E4728 + Antique Gold #E9C358) -->
    <div id="confirmRegistrationModal" role="dialog" aria-modal="true" aria-labelledby="confirmRegistrationTitle" class="fixed inset-0 z-[105] hidden flex items-center justify-center p-3 sm:p-4">
        <div class="absolute inset-0 bg-[#06180E]/75 backdrop-blur-sm transition-opacity opacity-0" id="confirmRegistrationBackdrop"></div>

        <div class="reg-modal-box w-full max-w-lg max-h-[92dvh] flex flex-col relative z-10 transform scale-95 opacity-0 transition-all duration-200 overflow-hidden" id="confirmRegistrationBox">
            <div class="reg-modal-header p-4 sm:p-5 flex items-center justify-between gap-3 sticky top-0 z-20 shrink-0">
                <div class="min-w-0">
                    <h2 id="confirmRegistrationTitle" class="text-[18px] sm:text-xl font-heading font-bold flex items-center gap-2.5">
                        <svg class="w-5 h-5 text-[#E9C358] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M9 11l3 3L22 4"></path>
                            <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
                        </svg>
                        <span>Confirm Your Details</span>
                    </h2>
                    <p class="text-xs sm:text-[13px] mt-0.5 leading-snug">Double-check your school record and guardian mobile before submitting.</p>
                </div>
                <button type="button" id="confirmCloseBtn" aria-label="Close registration confirmation" class="w-9 h-9 rounded-full bg-white/10 hover:bg-white/15 text-white flex items-center justify-center transition-colors min-h-[36px] min-w-[36px] shrink-0 cursor-pointer border-0">
                    <i class="fas fa-times text-base" aria-hidden="true"></i>
                </button>
            </div>

            <div class="p-4 sm:p-6 overflow-y-auto flex-1 custom-scrollbar text-white space-y-3 sm:space-y-4">
                <dl class="confirm-summary-list" aria-label="Registration summary">
                    <div class="confirm-summary-row">
                        <dt>Full Name</dt>
                        <dd id="confirmName">-</dd>
                    </div>
                    <div class="confirm-summary-row">
                        <dt>12-Digit LRN</dt>
                        <dd id="confirmLrn" class="tabular-nums font-bold tracking-wide text-[#F6DF93]">-</dd>
                    </div>
                    <div class="confirm-summary-row">
                        <dt>Grade &amp; Section</dt>
                        <dd id="confirmPlacement">-</dd>
                    </div>
                    <div class="confirm-summary-row">
                        <dt>Parent / Guardian Mobile</dt>
                        <dd id="confirmParentContact" class="tabular-nums font-bold text-[#F6DF93]">-</dd>
                    </div>
                    <div class="confirm-summary-row">
                        <dt>Parent / Guardian Email</dt>
                        <dd id="confirmParentEmail" class="font-bold text-[#F6DF93] break-all">Not provided</dd>
                    </div>
                </dl>

                <p class="confirm-modal-note">
                    <svg class="w-4 h-4 text-[#E9C358] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="16" x2="12" y2="12"></line>
                        <line x1="12" y1="8" x2="12.01" y2="8"></line>
                    </svg>
                    <span>Guardian consent (SMS or email) and Guidance Office approval will use these details. You can still edit them if anything looks wrong.</span>
                </p>
            </div>

            <div class="reg-modal-footer confirm-modal-footer p-3.5 sm:p-5 sticky bottom-0 z-20 flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5 sm:gap-3 shrink-0">
                <button type="button" id="confirmCancelBtn" class="confirm-btn-secondary font-bold py-2.5 px-5 min-h-[44px] w-full sm:w-auto cursor-pointer">
                    Edit Details
                </button>
                <button type="button" id="confirmSubmitBtn" class="submit-btn font-extrabold py-2.5 px-6 flex items-center justify-center gap-2 min-h-[44px] w-full sm:w-auto text-[#10331E] cursor-pointer">
                    <span>Confirm &amp; Submit</span>
                    <i class="fas fa-check text-xs" aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </div>

    <style>
        #termsContentBox :is(button,a):focus-visible,
        #confirmRegistrationBox :is(button,a):focus-visible { outline: 2px solid #E9C358; outline-offset: 2px; box-shadow: 0 0 0 3px rgba(233, 195, 88, 0.35); }
        #termsContentBox .custom-scrollbar,
        #confirmRegistrationBox .custom-scrollbar { scrollbar-color: rgba(217, 228, 200, 0.45) #0E4728; }
        .custom-scrollbar::-webkit-scrollbar { width: 6px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: rgba(255, 255, 255, 0.03); border-radius: 10px; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(217, 228, 200, 0.38); border-radius: 10px; }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: rgba(233, 195, 88, 0.6); }
    </style>

<script>
    let termsTrigger = null;
    function openTermsModal(section) {
        termsTrigger = document.activeElement;
        const modal    = document.getElementById('termsModal');
        const backdrop = document.getElementById('termsBackdrop');
        const content  = document.getElementById('termsContentBox');
        const body     = content.querySelector('.overflow-y-auto');

        modal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
        modal.querySelector('button').focus();

        setTimeout(() => {
            backdrop.classList.remove('opacity-0');
            content.classList.remove('opacity-0', 'scale-95');
            content.classList.add('opacity-100', 'scale-100');

            if (section) {
                requestAnimationFrame(() => {
                    const target = document.getElementById('terms-section-' + section);
                    if (target && body) {
                        const offset = target.offsetTop - body.offsetTop - 12;
                        body.scrollTo({ top: offset, behavior: 'smooth' });
                    }
                });
            } else {
                if (body) body.scrollTop = 0;
            }
        }, 10);
    }

    function closeTermsModal() {
        const modal    = document.getElementById('termsModal');
        const backdrop = document.getElementById('termsBackdrop');
        const content  = document.getElementById('termsContentBox');

        backdrop.classList.add('opacity-0');
        content.classList.remove('opacity-100', 'scale-100');
        content.classList.add('opacity-0', 'scale-95');

        setTimeout(() => {
            modal.classList.add('hidden');
            document.body.style.overflow = '';
            termsTrigger?.focus();
            const body = content.querySelector('.overflow-y-auto');
            if (body) body.scrollTop = 0;
        }, 200);
    }

    const registrationForm = document.querySelector('form.registration-form');
    let registrationConfirmed = false;
    let confirmModalTrigger = null;

    function openConfirmRegistrationModal() {
        const modal = document.getElementById('confirmRegistrationModal');
        const backdrop = document.getElementById('confirmRegistrationBackdrop');
        const box = document.getElementById('confirmRegistrationBox');
        const gradeSelect = document.getElementById('grade_level');
        const sectionSelect = document.getElementById('section');
        const gradeLabel = gradeSelect.value ? ('Grade ' + gradeSelect.value) : '';
        const sectionLabel = sectionSelect.value ? sectionSelect.options[sectionSelect.selectedIndex]?.text || sectionSelect.value : '';

        const parentEmailValue = document.getElementById('parent_email')?.value.trim() || '';
        document.getElementById('confirmName').textContent = document.getElementById('name').value.trim();
        document.getElementById('confirmLrn').textContent = document.getElementById('lrn').value.trim();
        document.getElementById('confirmPlacement').textContent = [gradeLabel, sectionLabel].filter(Boolean).join(' · ');
        document.getElementById('confirmParentContact').textContent = document.getElementById('parent_contact').value.trim();
        document.getElementById('confirmParentEmail').textContent = parentEmailValue || 'Not provided';

        const cancelBtn = document.getElementById('confirmCancelBtn');
        const submitModalBtn = document.getElementById('confirmSubmitBtn');
        const closeBtn = document.getElementById('confirmCloseBtn');
        cancelBtn.disabled = false;
        submitModalBtn.disabled = false;
        closeBtn.disabled = false;

        confirmModalTrigger = document.activeElement;
        modal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';

        setTimeout(() => {
            backdrop.classList.remove('opacity-0');
            box.classList.remove('opacity-0', 'scale-95');
            box.classList.add('opacity-100', 'scale-100');
            cancelBtn.focus();
        }, 10);
    }

    function closeConfirmRegistrationModal(restoreFocus = true) {
        const modal = document.getElementById('confirmRegistrationModal');
        if (modal.classList.contains('hidden')) return;
        const backdrop = document.getElementById('confirmRegistrationBackdrop');
        const box = document.getElementById('confirmRegistrationBox');

        backdrop.classList.add('opacity-0');
        box.classList.remove('opacity-100', 'scale-100');
        box.classList.add('opacity-0', 'scale-95');

        setTimeout(() => {
            modal.classList.add('hidden');
            document.body.style.overflow = '';
            if (restoreFocus) {
                (confirmModalTrigger && typeof confirmModalTrigger.focus === 'function'
                    ? confirmModalTrigger
                    : document.getElementById('submitBtn')).focus();
            }
        }, 200);
    }

    window.addEventListener('pageshow', () => {
        registrationConfirmed = false;
        const button = document.getElementById('submitBtn');
        button.disabled = false;
        button.classList.remove('opacity-80', 'cursor-wait');
        document.getElementById('btnText').textContent = 'Submit Registration';
        document.getElementById('btnIcon').classList.remove('hidden');
        document.getElementById('btnSpinner').classList.add('hidden');
        const confirmModal = document.getElementById('confirmRegistrationModal');
        if (confirmModal && !confirmModal.classList.contains('hidden')) {
            confirmModal.classList.add('hidden');
            document.body.style.overflow = '';
        }
        document.getElementById('confirmCancelBtn').disabled = false;
        document.getElementById('confirmSubmitBtn').disabled = false;
        document.getElementById('confirmCloseBtn').disabled = false;
    });

    document.getElementById('termsModal').addEventListener('keydown', event => {
        if (event.key === 'Escape') { closeTermsModal(); return; }
        if (event.key === 'Tab') {
            const buttons = event.currentTarget.querySelectorAll('button');
            const first = buttons[0], last = buttons[buttons.length - 1];
            if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
            else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
        }
    });

    document.getElementById('confirmRegistrationBackdrop').addEventListener('click', () => closeConfirmRegistrationModal(true));
    document.getElementById('confirmCloseBtn').addEventListener('click', () => closeConfirmRegistrationModal(true));
    document.getElementById('confirmCancelBtn').addEventListener('click', () => closeConfirmRegistrationModal(true));
    document.getElementById('confirmSubmitBtn').addEventListener('click', () => {
        const cancelBtn = document.getElementById('confirmCancelBtn');
        const submitModalBtn = document.getElementById('confirmSubmitBtn');
        const closeBtn = document.getElementById('confirmCloseBtn');
        cancelBtn.disabled = true;
        submitModalBtn.disabled = true;
        closeBtn.disabled = true;
        registrationConfirmed = true;

        const modal = document.getElementById('confirmRegistrationModal');
        modal.classList.add('hidden');
        document.body.style.overflow = '';

        if (typeof registrationForm.requestSubmit === 'function') {
            registrationForm.requestSubmit();
        } else {
            const btn = document.getElementById('submitBtn');
            btn.disabled = true;
            btn.classList.add('opacity-80', 'cursor-wait');
            document.getElementById('btnText').innerText = 'Processing...';
            document.getElementById('btnIcon').classList.add('hidden');
            document.getElementById('btnSpinner').classList.remove('hidden');
            registrationForm.submit();
        }
    });
    document.getElementById('confirmRegistrationModal').addEventListener('keydown', event => {
        if (event.key === 'Escape') { closeConfirmRegistrationModal(true); return; }
        if (event.key === 'Tab') {
            const buttons = Array.from(event.currentTarget.querySelectorAll('button:not(:disabled)'));
            if (buttons.length === 0) return;
            const first = buttons[0], last = buttons[buttons.length - 1];
            if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
            else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
        }
    });

    registrationForm.addEventListener('input', () => { registrationConfirmed = false; });
    registrationForm.addEventListener('change', () => { registrationConfirmed = false; });

    const guardianPhone = document.getElementById('parent_contact');
    const invalidPhoneCharacters = /[^0-9+\s\p{Z}\p{Cf}\p{Pd}\u2212\u2043()]/gu;

    guardianPhone.addEventListener('beforeinput', (event) => {
        if (event.inputType === 'insertText' && event.data && !event.data.replace(invalidPhoneCharacters, '')) {
            event.preventDefault();
        }
    });
    guardianPhone.addEventListener('input', () => {
        const value = guardianPhone.value;
        const filtered = value.replace(invalidPhoneCharacters, '');
        if (filtered === value) return;

        const caret = value.slice(0, guardianPhone.selectionStart).replace(invalidPhoneCharacters, '').length;
        guardianPhone.value = filtered;
        guardianPhone.setSelectionRange(caret, caret);
    });
    const guardianPhoneError = document.getElementById('guardian-contact-error');

    function validateGuardianPhone() {
        const phone = guardianPhone.value.replace(/[\s\p{Z}\p{Cf}\p{Pd}\u2212\u2043()-]+/gu, '');
        const hasRepeatedDigits = /([0-9])\1{5}/.test(phone);
        const message = hasRepeatedDigits ? 'Use a mobile number without 6 or more identical digits in a row.' : '';
        guardianPhone.setCustomValidity(message);
        if (guardianPhoneError.textContent !== message) {
            guardianPhoneError.textContent = message;
            guardianPhone.setAttribute('aria-describedby', hasRepeatedDigits
                ? 'guardian-contact-help guardian-contact-error'
                : 'guardian-contact-help');
            if (hasRepeatedDigits) {
                guardianPhone.setAttribute('aria-invalid', 'true');
            } else {
                guardianPhone.removeAttribute('aria-invalid');
            }
        }
        return !hasRepeatedDigits;
    }

    guardianPhone.addEventListener('input', validateGuardianPhone);
    guardianPhone.addEventListener('change', validateGuardianPhone);
    validateGuardianPhone();

    function passwordRequirements(value) {
        return {
            'req-length': value.length >= 8,
            'req-upper': /[A-Z]/.test(value),
            'req-lower': /[a-z]/.test(value),
            'req-number': /[0-9]/.test(value),
            'req-special': /[^A-Za-z0-9]/.test(value)
        };
    }

    registrationForm.addEventListener('submit', function(e) {
        if (!validateGuardianPhone()) {
            e.preventDefault();
            guardianPhone.reportValidity();
            return;
        }

        const pass = document.getElementById('password').value;
        const confirmPass = document.getElementById('password_confirm').value;
        const feedback = document.getElementById('registrationFeedback');

        if (!Object.values(passwordRequirements(pass)).every(Boolean) || pass !== confirmPass) {
            e.preventDefault();
            registrationConfirmed = false;
            feedback.textContent = 'Check the password requirements and make sure both passwords match.';
            feedback.hidden = false;
            document.getElementById('password').focus();
            return;
        }

        feedback.hidden = true;

        if (!registrationConfirmed) {
            e.preventDefault();
            openConfirmRegistrationModal();
            return;
        }

        const btn = document.getElementById('submitBtn');
        const text = document.getElementById('btnText');
        const icon = document.getElementById('btnIcon');
        const spinner = document.getElementById('btnSpinner');
        btn.disabled = true;
        btn.classList.add('opacity-80', 'cursor-wait');
        text.innerText = 'Processing...';
        icon.classList.add('hidden');
        spinner.classList.remove('hidden');
    });

    document.getElementById('password').addEventListener('input', function(e) {
        for (const [id, isValid] of Object.entries(passwordRequirements(e.target.value))) {
            const el = document.getElementById(id);
            const icon = el.querySelector('i');

            if (isValid) {
                el.classList.add('is-met');
                icon.className = 'fas fa-check-circle text-[13px] text-emerald-300';
            } else {
                el.classList.remove('is-met');
                icon.className = 'far fa-circle text-[13px] text-[#A8CBB6]';
            }
        }
        checkPasswordMatch();
    });

    document.getElementById('password_confirm').addEventListener('input', checkPasswordMatch);

    function checkPasswordMatch() {
        const pass = document.getElementById('password').value;
        const confirm = document.getElementById('password_confirm').value;
        const msg = document.getElementById('password-match-msg');
        const mismatch = confirm.length > 0 && pass !== confirm;
        document.getElementById('password_confirm').setCustomValidity(mismatch ? 'Passwords do not match.' : '');
        document.getElementById('password_confirm').setAttribute('aria-invalid', String(mismatch));
        msg.classList.toggle('hidden', !mismatch);
    }
</script>
<?= view('partials/password_visibility') ?>
<script>
const sectionsByGrade = <?= json_encode($sectionsByGrade, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const gradeField = document.getElementById('grade_level');
const sectionField = document.getElementById('section');
function updateSections() {
    const previous = sectionField.value;
    sectionField.replaceChildren(new Option(gradeField.value ? 'Choose section' : 'Choose grade first', ''));
    const sections = sectionsByGrade[gradeField.value] || [];
    sections.forEach(section => sectionField.add(new Option(section, section, false, section === previous)));
    document.getElementById('sectionHelp').textContent = !gradeField.value ? 'Choose your grade first.'
        : sections.length ? 'Choose the section on your school record.'
        : 'No sections are listed yet. Please contact the Guidance Office.';
}
gradeField.addEventListener('change', updateSections);
updateSections();
const lrnField = document.getElementById('lrn');
const lrnCount = document.getElementById('lrnCount');
function syncLrnCounter() {
    const len = lrnField.value.length;
    if (!lrnCount) return;
    lrnCount.textContent = len + '/12';
    lrnCount.classList.toggle('is-complete', len === 12);
}
lrnField.addEventListener('input', () => {
    lrnField.value = lrnField.value.replace(/[^0-9]/g, '').slice(0, 12);
    syncLrnCounter();
});
lrnField.addEventListener('paste', event => {
    event.preventDefault();
    const digits = event.clipboardData.getData('text').replace(/[^0-9]/g, '');
    lrnField.value = (lrnField.value.slice(0, lrnField.selectionStart) + digits + lrnField.value.slice(lrnField.selectionEnd)).slice(0, 12);
    syncLrnCounter();
});
syncLrnCounter();
</script>
</body>
</html>
