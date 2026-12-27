<?php
$phq9Items = $phq9Items ?? \App\Libraries\SafeSpaceScreening::PHQ9_ITEMS;
$gad7Items = $gad7Items ?? \App\Libraries\SafeSpaceScreening::GAD7_ITEMS;
$screeningOptions = $screeningOptions ?? \App\Libraries\SafeSpaceScreening::OPTIONS;
$oldVentText = function_exists('old') ? (string) (old('vent_text') ?? '') : '';
$oldEmotions = function_exists('old') ? (string) (old('emotions') ?? '') : '';
$oldEmotionsList = $oldEmotions !== '' ? array_map('trim', explode(',', $oldEmotions)) : [];
$oldConsent = function_exists('old') && old('screening_consent') === '1';
$oldPhq9 = function_exists('old') && is_array(old('phq9')) ? old('phq9') : [];
$oldGad7 = function_exists('old') && is_array(old('gad7')) ? old('gad7') : [];
$oldGuardianAnswer = function_exists('old') ? (string) (old('guardian_contact_unsafe') ?? '') : '';
$phq9Complete = count(array_filter(
    array_keys($phq9Items),
    static fn ($num): bool => isset($oldPhq9[$num]) && preg_match('/\A[0-3]\z/', (string) $oldPhq9[$num]) === 1
)) === count($phq9Items);
$gad7Complete = count(array_filter(
    array_keys($gad7Items),
    static fn ($num): bool => isset($oldGad7[$num]) && preg_match('/\A[0-3]\z/', (string) $oldGad7[$num]) === 1
)) === count($gad7Items);
$initialScreeningStep = ($oldConsent && $phq9Complete && !$gad7Complete) ? 2 : 1;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="<?= base_url('images/logo.png?v=3') ?>">
    <link rel="shortcut icon" type="image/png" href="<?= base_url('images/logo.png?v=3') ?>">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= csrf_hash() ?>">
    <title>StudentShield - Safe Space Portal</title>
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
                            400: '#A83A28',
                            500: '#A83A28',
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
    <link rel="stylesheet" href="<?= base_url('css/student-forms.css?v=' . filemtime(FCPATH . 'css/student-forms.css')) ?>">
    <link rel="stylesheet" href="<?= base_url('css/student-vent.css?v=' . filemtime(FCPATH . 'css/student-vent.css')) ?>">
    <link rel="stylesheet" href="<?= base_url('css/safe-space.css?v=' . filemtime(FCPATH . 'css/safe-space.css')) ?>">
</head>
<body class="student-form-page student-form-page--vent student-workspace-page antialiased min-h-screen">

    <?= view('partials/student_vent_header', ['page' => 'vent']) ?>
    <main class="student-form-content vent-content">
        <div class="student-form-body">
                <!-- Page heading stays ahead of the form on every screen size. -->
                <header class="student-page-header">
                    <div class="vent-heading-copy">
                    <span class="student-section-label">
                        <svg aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8M8 14h5M21 12a9 9 0 0 1-9 9H3l2-4a9 9 0 1 1 16-5Z" /></svg>
                        Safe Space
                        <svg class="vent-section-chevron" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 6 6 6-6 6"/></svg>
                    </span>
                    <h2>A space to say how you feel.</h2>
                    <p>Write at your own pace. Your guidance counselor can help you take the next step.</p>
                    </div>
                    <img class="vent-heading-illustration" src="<?= base_url('images/safe-space-journal.webp') ?>" alt="" aria-hidden="true" width="800" height="300" decoding="async">
                </header>

                <!-- Flash Messages -->
                <?php if (session()->getFlashdata('message')): ?>
                    <div class="bg-emerald-50 border-l-4 border-emerald-400 p-4 mb-5 rounded-r-xl flex items-center gap-3 animate-[shake_0.5s_ease-in-out]">
                        <svg class="h-5 w-5 text-emerald-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" /></svg>
                        <p class="font-medium text-sm text-emerald-700"><?= session()->getFlashdata('message') ?></p>
                    </div>
                <?php endif; ?>
                <?php if (session()->getFlashdata('error')): ?>
                    <div class="bg-red-50 border-l-4 border-red-400 p-4 mb-5 rounded-r-xl flex items-center gap-3 animate-[shake_0.5s_ease-in-out]">
                        <svg class="h-5 w-5 text-red-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" /></svg>
                        <p class="font-medium text-sm text-red-700"><?= session()->getFlashdata('error') ?></p>
                    </div>
                <?php endif; ?>

                <div class="vent-workspace">
                <div class="vent-composer">
                <!-- Vent Form -->
                <form action="<?= base_url('student/vent/submit') ?>" method="POST" id="ventForm" class="student-entry-form">
                    <div class="hidden"><?= csrf_field() ?></div>

                    <!-- Short heads-up before writing -->
                    <p id="ventCheckinHeadsUp" class="vent-checkin-headsup">
                        <svg class="vent-checkin-headsup-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 11v5m0-8h.01"/></svg>
                        <span>A 16-question check-in is required before you can submit your vent.</span>
                    </p>

                    <!-- Textarea — grows to fill space -->
                    <div class="vent-writing-field flex flex-col">
                        <div class="field-heading">
                            <label for="vent_text">What's on your mind?</label>
                            <span id="charCount" class="char-count">0 / 2,000 characters</span>
                        </div>
                        <textarea id="vent_text" name="vent_text" maxlength="2000" aria-describedby="ventStorageNote charCount" placeholder="Start wherever you feel comfortable…"
                                  class="textarea-field" required><?= esc($oldVentText) ?></textarea>
                    </div>

                    <!-- Mood Quick-Select -->
                    <div class="mood-picker" id="moodPicker">
                        <p id="moodPrompt" class="mood-prompt">How do you feel right now?</p>
                        <p id="moodHelp" class="mood-help">Optional. Select any feelings that fit.</p>
                        <input type="hidden" name="emotions" id="emotionsInput" value="<?= esc($oldEmotions, 'attr') ?>">
                        <details id="moodDisclosure" class="mood-disclosure">
                        <summary id="moodToggle" class="mood-toggle" aria-describedby="moodHelp">
                            <span>Choose feelings</span>
                            <span id="moodCount" class="mood-count" hidden></span>
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                        </summary>
                        <div id="moodPanel" class="mood-panel">
                        <div id="moodSelect" role="group" aria-labelledby="moodPrompt" aria-describedby="moodHelp">
                            <?php
                            $moodList = [
                                'Okay'        => '😐',
                                'Calm'        => '😌',
                                'Happy'       => '😊',
                                'Hopeful'     => '🙂',
                                'Sad'         => '😔',
                                'Angry'       => '😠',
                                'Anxious'     => '😰',
                                'Lonely'      => '🥺',
                                'Overwhelmed' => '😵',
                                'Hurt'        => '🤕',
                                'Numb'        => '😶',
                                'Scared'      => '😨',
                            ];
                            foreach ($moodList as $mood => $emoji):
                                $isMoodActive = in_array($mood, $oldEmotionsList, true); ?>
                                <button type="button" data-mood="<?= esc($mood, 'attr') ?>" aria-pressed="<?= $isMoodActive ? 'true' : 'false' ?>" class="mood-btn<?= $isMoodActive ? ' active' : '' ?>">
                                    <span class="mood-emoji" aria-hidden="true"><?= $emoji ?></span>
                                    <span><?= esc($mood) ?></span>
                                </button>
                            <?php endforeach; ?>
                        </div>
                        <button type="button" id="moodDone" class="mood-done">Done</button>
                        </div>
                        </details>
                        <div id="moodSelections" class="mood-selections" aria-label="Selected feelings" hidden></div>
                        <span id="moodSelectionStatus" class="sr-only" role="status"></span>
                    </div>

                    <!-- Short Check-In (PHQ-9 & GAD-7) -->
                    <section id="screeningSection" class="screening-section" aria-labelledby="screeningHeading">
                        <div class="screening-intro-header">
                            <div>
                                <h3 id="screeningHeading" class="screening-title">Brief Wellness Check-In (PHQ-9 &amp; GAD-7)</h3>
                                <p class="screening-intro">
                                    Along with what you wrote, these 16 short questions help your school counselor understand how your mood and stress levels have been over the past two weeks so they can support you better.
                                </p>
                            </div>
                            <span id="screeningProgress" class="screening-progress" aria-live="polite">0 / 16 answered</span>
                        </div>

                        <div class="screening-progress-track" aria-hidden="true">
                            <div id="screeningProgressFill" class="screening-progress-fill"></div>
                        </div>

                        <label for="screeningConsent" class="screening-consent-label">
                            <input type="checkbox" id="screeningConsent" name="screening_consent" value="1" class="screening-consent-checkbox" <?= $oldConsent ? 'checked' : '' ?>>
                            <span>I agree to answer the PHQ-9 and GAD-7 wellness check-in questions so my school counselor can review them with my message.</span>
                        </label>

                        <p id="screeningError" class="screening-error hidden" role="alert"></p>

                        <div id="screeningQuestions" class="screening-questions" <?= $oldConsent ? '' : 'hidden' ?>>
                            <div id="screeningStepHeader" class="screening-stepper" role="tablist" aria-label="Wellness check-in steps">
                                <button type="button" id="screeningStep1Tab" class="screening-step-pill<?= $initialScreeningStep === 1 ? ' active' : '' ?>" data-step-target="1" aria-current="<?= $initialScreeningStep === 1 ? 'step' : 'false' ?>">
                                    <span>Step 1 of 2 · PHQ-9</span>
                                    <span id="screeningStep1Count" class="screening-step-count">0 / 9</span>
                                </button>
                                <button type="button" id="screeningStep2Tab" class="screening-step-pill<?= $initialScreeningStep === 2 ? ' active' : '' ?>" data-step-target="2" aria-current="<?= $initialScreeningStep === 2 ? 'step' : 'false' ?>">
                                    <span>Step 2 of 2 · GAD-7</span>
                                    <span id="screeningStep2Count" class="screening-step-count">0 / 7</span>
                                </button>
                            </div>

                            <div class="screening-scale-note">
                                Over the <strong>last 2 weeks</strong>, how often have you been bothered by any of the following problems?
                            </div>

                            <div id="screeningStep1" data-screening-step="1" <?= $initialScreeningStep === 1 ? '' : 'hidden' ?>>
                                <fieldset class="screening-group" data-screening-group="phq9">
                                    <legend class="screening-group-legend">Step 1 of 2 · Mood Check-In (PHQ-9 · 9 questions)</legend>
                                    <?php foreach ($phq9Items as $num => $question):
                                        $oldVal = isset($oldPhq9[$num]) ? (string) $oldPhq9[$num] : ''; ?>
                                        <div class="screening-item" data-screening-item="phq9[<?= (int) $num ?>]">
                                            <p class="screening-item-text"><span class="screening-item-num"><?= (int) $num ?>.</span> <?= esc($question) ?></p>
                                            <div class="screening-options" role="radiogroup" aria-label="PHQ-9 question <?= (int) $num ?>">
                                                <?php foreach ($screeningOptions as $score => $label): ?>
                                                    <label class="screening-option-pill">
                                                        <input type="radio" name="phq9[<?= (int) $num ?>]" value="<?= (int) $score ?>" class="screening-radio" <?= $oldVal === (string) $score ? 'checked' : '' ?>>
                                                        <span><?= esc($label) ?></span>
                                                    </label>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </fieldset>
                                <div class="screening-step-nav screening-step-nav--end">
                                    <button type="button" id="screeningNextBtn" class="screening-nav-btn screening-nav-btn--primary">
                                        Next: GAD-7 →
                                    </button>
                                </div>
                            </div>

                            <div id="screeningStep2" data-screening-step="2" <?= $initialScreeningStep === 2 ? '' : 'hidden' ?>>
                                <fieldset class="screening-group" data-screening-group="gad7">
                                    <legend class="screening-group-legend">Step 2 of 2 · Anxiety &amp; Worry Check-In (GAD-7 · 7 questions)</legend>
                                    <?php foreach ($gad7Items as $num => $question):
                                        $oldVal = isset($oldGad7[$num]) ? (string) $oldGad7[$num] : ''; ?>
                                        <div class="screening-item" data-screening-item="gad7[<?= (int) $num ?>]">
                                            <p class="screening-item-text"><span class="screening-item-num"><?= (int) $num ?>.</span> <?= esc($question) ?></p>
                                            <div class="screening-options" role="radiogroup" aria-label="GAD-7 question <?= (int) $num ?>">
                                                <?php foreach ($screeningOptions as $score => $label): ?>
                                                    <label class="screening-option-pill">
                                                        <input type="radio" name="gad7[<?= (int) $num ?>]" value="<?= (int) $score ?>" class="screening-radio" <?= $oldVal === (string) $score ? 'checked' : '' ?>>
                                                        <span><?= esc($label) ?></span>
                                                    </label>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </fieldset>
                                <div class="screening-step-nav">
                                    <button type="button" id="screeningBackBtn" class="screening-nav-btn screening-nav-btn--secondary">
                                        ← Back to PHQ-9
                                    </button>
                                </div>
                            </div>

                            <div class="screening-urgent-bar" role="note" aria-label="Urgent support access">
                                <span><strong>Need urgent support right now?</strong> Call the NCMH Crisis Hotline:</span>
                                <span class="screening-urgent-links">
                                    <a href="tel:1553">1553</a>
                                    <a href="tel:09178998727">0917-899-8727</a>
                                    <a href="#meet-section">More support options</a>
                                </span>
                            </div>
                        </div>
                    </section>

                    <!-- Optional Guardian Safety Check -->
                    <section id="guardianSafetySection" class="guardian-safety-section" aria-labelledby="guardianSafetyHeading">
                        <h3 id="guardianSafetyHeading" class="guardian-safety-title">Guardian contact safety (Optional)</h3>
                        <p class="guardian-safety-help">Could contacting your parent or guardian make things unsafe for you at home? If you answer Yes, urgent alerts will go to your school counselor while any parent/guardian SMS or email alert is held for safety.</p>
                        <div class="guardian-safety-options" role="radiogroup" aria-labelledby="guardianSafetyHeading">
                            <label class="guardian-safety-pill">
                                <input type="radio" name="guardian_contact_unsafe" value="no" <?= $oldGuardianAnswer === 'no' ? 'checked' : '' ?>>
                                <span>No</span>
                            </label>
                            <label class="guardian-safety-pill">
                                <input type="radio" name="guardian_contact_unsafe" value="yes" <?= $oldGuardianAnswer === 'yes' ? 'checked' : '' ?>>
                                <span>Yes, contacting them could make me unsafe</span>
                            </label>
                            <label class="guardian-safety-pill">
                                <input type="radio" name="guardian_contact_unsafe" value="skip" <?= $oldGuardianAnswer === 'skip' ? 'checked' : '' ?>>
                                <span>Prefer not to say</span>
                            </label>
                        </div>
                    </section>

                    <div class="confidentiality-option">
                        <div class="confidentiality-copy">
                            <span class="confidentiality-title">Your safety and privacy</span>
                            <span class="confidentiality-help">Your school counselor can review what you share. For most entries, your parent or guardian won’t get an automatic alert. If the system detects a serious and urgent safety concern, it will try to alert your counselor and your registered parent or guardian. If contacting home could put you at risk, please speak directly with your counselor or a trusted adult.</span>
                        </div>
                    </div>

                    <div class="vent-submit-row">
                    <p id="ventStorageNote" class="vent-storage-note"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>Stored securely for counselor review.</p>
                    <!-- Submit -->
                    <button type="submit" id="submitBtn"
                        class="submit-btn w-full text-white font-bold py-3.5 px-6 rounded-[10px] flex items-center justify-center gap-3 group transition-all">
                        <span id="btnText" class="tracking-wide">Submit securely</span>
                        <svg id="btnIcon" class="h-5 w-5 text-gold-bright group-hover:-translate-y-0.5 transition-transform" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd" /></svg>
                        <svg id="btnSpinner" class="animate-spin h-5 w-5 text-white hidden" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                    </button>
                    </div>
                </form>

                </div>
                <aside class="vent-support" id="meet-section" aria-label="Student support">
                    <div class="vent-support-intro">
                        <h2>You can take your time.</h2>
                        <p>Share as much or as little as you feel comfortable with.</p>
                    </div>
                    <section class="vent-session-support" aria-labelledby="ventTalkHeading">
                        <h2 id="ventTalkHeading">Prefer to talk?</h2>
                        <?= view('partials/student_meet_card', ['ventStyle' => true]) ?>
                    </section>
                    <section class="vent-urgent-support" aria-labelledby="ventUrgentHeading">
                        <h2 id="ventUrgentHeading">Need urgent support?</h2>
                        <p>Find immediate support through the crisis helpline.</p>
                        <details class="vent-crisis-details">
                            <summary>View crisis support</summary>
                            <div>
                                <p>National Center for Mental Health</p>
                                <p class="vent-crisis-contacts"><span>Hotline:</span><a href="tel:1553">1553</a><a href="tel:09178998727">0917-899-8727</a></p>
                            </div>
                        </details>
                    </section>
                </aside>
                </div>
                <?= view('partials/student_form_footer') ?>
        </div>
    </main>

    <!-- Optional Follow-up Modal -->
    <div id="ventFollowUpModal" class="fixed inset-0 z-[105] hidden items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="followUpTitle">
        <div class="absolute inset-0 bg-[#17231C]/45 backdrop-blur-sm transition-opacity duration-200" id="followUpBackdrop"></div>
        <div class="followup-dialog p-6 sm:p-7 max-w-lg w-full relative z-10" id="followUpContent">
            <div class="flex items-start justify-between gap-3 mb-3">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#9A7214] mb-1">Optional check-in</p>
                    <h2 id="followUpTitle" class="text-xl sm:text-2xl font-heading font-semibold text-[#17231C] leading-snug">Anything else you'd like to add?</h2>
                </div>
                <button type="button" id="followUpCloseBtn" aria-label="Close and continue editing"
                    class="min-w-[40px] min-h-[40px] rounded-[10px] text-gray-500 hover:text-gray-900 hover:bg-[#F1F4EF] flex items-center justify-center transition-colors shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <p class="text-sm text-[#43544A] leading-relaxed mb-4">
                Optional. Sharing what happened, how long you've felt this way, or whether you'd like a counselor to check in helps your counselor understand your message.
            </p>

            <div class="mb-4">
                <p class="text-xs font-bold text-[#17231C] mb-2">Quick context (optional)</p>
                <div class="followup-chips" id="followUpChips" role="group" aria-label="Optional quick context">
                    <button type="button" class="followup-chip" data-followup-chip="Just letting off steam / lighthearted" aria-pressed="false">Just letting off steam / lighthearted</button>
                    <button type="button" class="followup-chip" data-followup-chip="Been feeling this way for days" aria-pressed="false">Been feeling this way for days</button>
                    <button type="button" class="followup-chip" data-followup-chip="I'd like a counselor to check in" aria-pressed="false">I'd like a counselor to check in</button>
                </div>
            </div>

            <div class="mb-4">
                <div class="flex items-center justify-between gap-2 mb-1.5">
                    <label for="followUpText" class="text-xs font-bold text-[#17231C]">Add a short note (optional)</label>
                    <span id="followUpCharCount" class="text-xs text-[#5A6D62] tabular-nums">0 / 600</span>
                </div>
                <textarea id="followUpText" rows="3" maxlength="600"
                    placeholder="For example: what happened, if it was a joke or exam rant, or how your counselor can support you…"
                    class="w-full rounded-[10px] border border-[#C2D0C6] bg-[#FCFDFB] px-3.5 py-2.5 text-sm text-[#17231C] leading-relaxed focus:outline-none focus:border-[#1B4D30] focus:bg-[#FFFEFC] focus:ring-2 focus:ring-[#C8961E]/35 resize-none"></textarea>
                <p id="followUpHint" class="text-xs font-semibold text-[#8A5700] mt-1.5 hidden" role="status">
                    Add a short note or select a quick option above, or choose Submit as is.
                </p>
            </div>

            <p class="text-xs text-[#5A6D62] mb-5">
                Any note you add is included in your message so it is reviewed together by your counselor.
            </p>

            <div class="flex flex-col-reverse sm:flex-row gap-2.5 sm:justify-end">
                <button type="button" id="followUpAsIsBtn"
                    class="w-full sm:w-auto min-h-[46px] px-5 py-2.5 rounded-[10px] border border-[#C2D0C6] bg-[#FFFEFC] hover:bg-[#F1F4EF] text-[#17231C] font-bold text-sm transition-colors">
                    Submit as is
                </button>
                <button type="button" id="followUpAddBtn"
                    class="w-full sm:w-auto min-h-[46px] px-5 py-2.5 rounded-[10px] submit-btn text-white font-bold text-sm shadow-sm">
                    Add to my message
                </button>
            </div>
        </div>
    </div>

    <!-- Empathy Modal -->
    <div id="empathyModal" class="fixed inset-0 z-[100] hidden items-center justify-center">
        <div class="absolute inset-0 bg-[#17231C]/45 backdrop-blur-sm transition-opacity duration-500 opacity-0" id="empathyBackdrop"></div>
        <div class="bg-[#FFFEFC] border border-[#DCE4DE] p-8 sm:p-10 max-w-md w-[90%] rounded-[22px] text-center shadow-2xl relative z-10 scale-95 opacity-0 transition-all duration-500" id="empathyContent">
            <div class="mx-auto flex items-center justify-center h-16 w-16 rounded-2xl bg-gradient-to-br from-calm-50 to-calm-100 border border-calm-200 mb-5">
                <svg class="h-8 w-8 text-calm-600" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M3.172 5.172a4 4 0 015.656 0L10 6.343l1.172-1.171a4 4 0 115.656 5.656L10 17.657l-6.828-6.829a4 4 0 010-5.656z" clip-rule="evenodd" /></svg>
            </div>
            <h2 class="text-2xl font-heading font-semibold text-gray-900 mb-2">We hear you.</h2>
            <p class="text-gray-500 leading-relaxed mb-2 text-sm">
                You've taken a brave step by sharing what you feel.
            </p>
            <p class="text-gray-600 leading-relaxed mb-6 text-sm">
                Remember — you don't have to carry this alone.<br>
                <span class="text-calm-700 font-semibold">Our counseling team has been notified and is ready to support you.</span>
            </p>
            <button id="closeModalBtn" class="w-full submit-btn text-white font-bold py-3.5 px-6 rounded-[10px] shadow-sm">I understand</button>
        </div>
    </div>

    <script>
        const textarea = document.getElementById('vent_text');
        const charCount = document.getElementById('charCount');
        function updateMainCharCount() {
            const len = textarea.value.length;
            charCount.textContent = len.toLocaleString('en-PH') + ' / 2,000 characters';
            if (len > 1800) charCount.style.color = '#B3261E';
            else if (len > 1200) charCount.style.color = '#8A5700';
            else charCount.style.color = '#526259';
        }
        textarea.addEventListener('input', updateMainCharCount);
        updateMainCharCount();

        const screeningConsent = document.getElementById('screeningConsent');
        const screeningQuestions = document.getElementById('screeningQuestions');
        const screeningProgress = document.getElementById('screeningProgress');
        const screeningProgressFill = document.getElementById('screeningProgressFill');
        const screeningError = document.getElementById('screeningError');
        const screeningStep1 = document.getElementById('screeningStep1');
        const screeningStep2 = document.getElementById('screeningStep2');
        const screeningStep1Tab = document.getElementById('screeningStep1Tab');
        const screeningStep2Tab = document.getElementById('screeningStep2Tab');
        const screeningStep1Count = document.getElementById('screeningStep1Count');
        const screeningStep2Count = document.getElementById('screeningStep2Count');
        const screeningNextBtn = document.getElementById('screeningNextBtn');
        const screeningBackBtn = document.getElementById('screeningBackBtn');
        const phq9ItemNames = Array.from({ length: 9 }, (_, idx) => `phq9[${idx + 1}]`);
        const gad7ItemNames = Array.from({ length: 7 }, (_, idx) => `gad7[${idx + 1}]`);
        const screeningItemNames = [...phq9ItemNames, ...gad7ItemNames];

        function setScreeningStep(stepNumber, scrollToTop = false) {
            const step = Number(stepNumber) === 2 ? 2 : 1;
            if (screeningStep1) screeningStep1.hidden = step !== 1;
            if (screeningStep2) screeningStep2.hidden = step !== 2;
            if (screeningStep1Tab) {
                screeningStep1Tab.classList.toggle('active', step === 1);
                screeningStep1Tab.setAttribute('aria-current', step === 1 ? 'step' : 'false');
            }
            if (screeningStep2Tab) {
                screeningStep2Tab.classList.toggle('active', step === 2);
                screeningStep2Tab.setAttribute('aria-current', step === 2 ? 'step' : 'false');
            }
            if (scrollToTop) {
                document.getElementById('screeningStepHeader')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        }

        screeningNextBtn?.addEventListener('click', () => setScreeningStep(2, true));
        screeningBackBtn?.addEventListener('click', () => setScreeningStep(1, true));
        screeningStep1Tab?.addEventListener('click', () => setScreeningStep(1, false));
        screeningStep2Tab?.addEventListener('click', () => setScreeningStep(2, false));

        function showScreeningValidationError(message) {
            if (!screeningError) return;
            screeningError.textContent = message;
            screeningError.classList.remove('hidden');
        }

        function clearScreeningValidationError() {
            if (!screeningError) return;
            screeningError.textContent = '';
            screeningError.classList.add('hidden');
            document.querySelectorAll('.screening-item--missing').forEach(el => el.classList.remove('screening-item--missing'));
        }

        function updateScreeningProgress() {
            const form = document.getElementById('ventForm');
            if (!form || !screeningProgress) return;
            const phq9Answered = phq9ItemNames.filter(name => Boolean(form.querySelector(`input[name="${name}"]:checked`))).length;
            const gad7Answered = gad7ItemNames.filter(name => Boolean(form.querySelector(`input[name="${name}"]:checked`))).length;
            const answered = phq9Answered + gad7Answered;
            screeningProgress.textContent = `${answered} / 16 answered`;
            if (screeningProgressFill) {
                screeningProgressFill.style.width = `${Math.round((answered / 16) * 100)}%`;
                screeningProgressFill.classList.toggle('is-complete', answered === 16);
            }
            if (screeningStep1Count) screeningStep1Count.textContent = `${phq9Answered} / 9`;
            if (screeningStep2Count) screeningStep2Count.textContent = `${gad7Answered} / 7`;
            if (answered === 16) {
                clearScreeningValidationError();
            }
            return answered;
        }

        function syncScreeningVisibility() {
            if (!screeningConsent || !screeningQuestions) return;
            const visible = Boolean(screeningConsent.checked);
            screeningQuestions.hidden = !visible;
            if (visible) {
                clearScreeningValidationError();
            }
        }

        if (screeningConsent) {
            screeningConsent.addEventListener('change', syncScreeningVisibility);
            syncScreeningVisibility();
        }
        document.querySelectorAll('.screening-radio').forEach(radio => {
            radio.addEventListener('change', event => {
                event.target.closest('.screening-item')?.classList.remove('screening-item--missing');
                updateScreeningProgress();
            });
        });
        setScreeningStep(<?= (int) $initialScreeningStep ?>);
        updateScreeningProgress();

        function validateScreeningBeforeFollowUp() {
            clearScreeningValidationError();
            if (!screeningConsent || !screeningConsent.checked) {
                const msg = 'Please agree to answer the check-in questions before sending. Your message is saved on this page while you decide.';
                showScreeningValidationError(msg);
                showVentErrorToast(msg);
                screeningConsent?.focus();
                screeningConsent?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return false;
            }
            const form = document.getElementById('ventForm');
            for (const name of screeningItemNames) {
                if (!form.querySelector(`input[name="${name}"]:checked`)) {
                    const msg = 'Please answer all 16 check-in questions before sending. Your draft is saved on this page.';
                    setScreeningStep(name.startsWith('phq9') ? 1 : 2);
                    showScreeningValidationError(msg);
                    showVentErrorToast(msg);
                    const itemCard = form.querySelector(`[data-screening-item="${name}"]`);
                    if (itemCard) {
                        itemCard.classList.add('screening-item--missing');
                        itemCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        itemCard.querySelector('input[type="radio"]')?.focus();
                    }
                    return false;
                }
            }
            return true;
        }

        const moodDisclosure = document.getElementById('moodDisclosure');
        const moodToggle = document.getElementById('moodToggle');
        const moodSelections = document.getElementById('moodSelections');
        const moodButtons = [...document.querySelectorAll('.mood-btn')];
        const syncFeelings = () => { moodDisclosure.open = false; };
        syncFeelings();
        function renderMoodPicker(announce = false) {
            const selected = moodButtons.filter(button => button.classList.contains('active'));
            document.getElementById('emotionsInput').value = selected.map(button => button.dataset.mood).join(',');
            const count = document.getElementById('moodCount');
            count.hidden = selected.length === 0;
            count.textContent = selected.length + ' selected';
            moodSelections.hidden = selected.length === 0;
            moodSelections.replaceChildren();
            // Keep the collapsed summary compact even when every feeling is selected.
            selected.slice(0, 2).forEach(button => {
                const chip = document.createElement('button');
                chip.type = 'button';
                chip.className = 'mood-selection-chip';
                chip.dataset.mood = button.dataset.mood;
                chip.setAttribute('aria-label', 'Remove ' + button.dataset.mood);
                chip.textContent = button.textContent.trim().replace(/\s+/g, ' ') + ' ×';
                chip.addEventListener('click', () => {
                    button.classList.remove('active');
                    button.setAttribute('aria-pressed', 'false');
                    renderMoodPicker(true);
                    (moodSelections.querySelector('button') || moodToggle).focus();
                });
                moodSelections.appendChild(chip);
            });
            if (selected.length > 2) {
                const more = document.createElement('button');
                more.type = 'button';
                more.className = 'mood-selection-more';
                more.textContent = '+' + (selected.length - 2) + ' more';
                more.setAttribute('aria-label', 'Review all ' + selected.length + ' selected feelings');
                more.addEventListener('click', () => {
                    moodDisclosure.open = true;
                    document.getElementById('moodDone').focus();
                });
                moodSelections.appendChild(more);
            }
            if (announce) document.getElementById('moodSelectionStatus').textContent = selected.length
                ? 'Selected feelings: ' + selected.map(button => button.dataset.mood).join(', ')
                : 'No feelings selected';
        }
        function closeMoodPicker() {
            moodDisclosure.open = false;
            moodToggle.focus();
        }
        document.getElementById('moodDone').addEventListener('click', closeMoodPicker);
        moodDisclosure.addEventListener('keydown', event => {
            if (event.key === 'Escape') {
                event.preventDefault();
                closeMoodPicker();
            }
        });
        document.addEventListener('click', event => {
            if (moodDisclosure.open && !moodDisclosure.contains(event.target) && !moodSelections.contains(event.target)) {
                syncFeelings();
            }
        });
        moodButtons.forEach(button => button.addEventListener('click', () => {
            button.classList.toggle('active');
            button.setAttribute('aria-pressed', String(button.classList.contains('active')));
            renderMoodPicker(true);
        }));
        renderMoodPicker();

        const followUpModal = document.getElementById('ventFollowUpModal');
        const followUpBackdrop = document.getElementById('followUpBackdrop');
        const followUpCloseBtn = document.getElementById('followUpCloseBtn');
        const followUpText = document.getElementById('followUpText');
        const followUpCharCount = document.getElementById('followUpCharCount');
        const followUpHint = document.getElementById('followUpHint');
        const followUpAddBtn = document.getElementById('followUpAddBtn');
        const followUpAsIsBtn = document.getElementById('followUpAsIsBtn');
        const followUpChips = [...document.querySelectorAll('.followup-chip')];

        function updateFollowUpCharCount() {
            const len = followUpText.value.length;
            followUpCharCount.textContent = len + ' / 600';
            if (len > 0) followUpHint.classList.add('hidden');
        }
        followUpText.addEventListener('input', updateFollowUpCharCount);
        followUpChips.forEach(chip => {
            chip.addEventListener('click', () => {
                const isActive = chip.classList.toggle('active');
                chip.setAttribute('aria-pressed', String(isActive));
                if (isActive) followUpHint.classList.add('hidden');
            });
        });

        function resetFollowUpFields() {
            followUpText.value = '';
            updateFollowUpCharCount();
            followUpHint.classList.add('hidden');
            followUpChips.forEach(chip => {
                chip.classList.remove('active');
                chip.setAttribute('aria-pressed', 'false');
            });
        }

        function openFollowUpModal() {
            followUpHint.classList.add('hidden');
            followUpModal.classList.remove('hidden');
            followUpModal.classList.add('flex');
            setTimeout(() => followUpText.focus(), 40);
        }

        function closeFollowUpModal(restoreFocus = false) {
            followUpModal.classList.add('hidden');
            followUpModal.classList.remove('flex');
            if (restoreFocus) document.getElementById('submitBtn')?.focus();
        }

        followUpCloseBtn.addEventListener('click', () => closeFollowUpModal(true));
        followUpBackdrop.addEventListener('click', () => closeFollowUpModal(true));
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && !followUpModal.classList.contains('hidden')) {
                event.preventDefault();
                closeFollowUpModal(true);
            }
        });

        function showVentErrorToast(message) {
            const errToast = document.createElement('div');
            errToast.setAttribute('role', 'alert');
            errToast.className = 'fixed bottom-6 left-1/2 -translate-x-1/2 bg-red-500 text-white px-6 py-3.5 rounded-xl shadow-xl shadow-red-500/20 text-sm font-semibold flex items-center gap-2.5 z-[110]';
            errToast.innerHTML = '<svg class="w-5 h-5 text-white shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>';
            const msgSpan = document.createElement('span');
            msgSpan.textContent = message;
            errToast.appendChild(msgSpan);
            document.body.appendChild(errToast);
            setTimeout(() => { errToast.style.opacity = '0'; errToast.style.transition = 'opacity 0.4s'; setTimeout(() => errToast.remove(), 400); }, 4500);
        }

        function submitVentEntry(extraContext = '') {
            const btn = document.getElementById('submitBtn');
            if (btn.disabled) return;
            const text = document.getElementById('btnText');
            const icon = document.getElementById('btnIcon');
            const spinner = document.getElementById('btnSpinner');
            const form = document.getElementById('ventForm');

            closeFollowUpModal(false);

            const baseText = textarea.value.trim();
            const cleanedExtra = String(extraContext || '').trim();
            const combinedText = cleanedExtra ? (baseText + '\n\nAdditional context: ' + cleanedExtra) : baseText;
            const formData = new FormData(form);
            formData.set('vent_text', combinedText);

            btn.disabled = true;
            btn.classList.add('opacity-90', 'cursor-wait');
            text.innerText = 'Encrypting & Sending...';
            icon.classList.add('hidden');
            spinner.classList.remove('hidden');

            fetch(form.action, {
                method: 'POST',
                headers: { 
                    'Content-Type': 'application/x-www-form-urlencoded', 
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                },
                body: new URLSearchParams(formData).toString()
            })
            .then(r => {
                // Session expired: server returned a non-JSON redirect or 401
                if (r.status === 401) {
                    btn.disabled = false;
                    btn.classList.remove('opacity-90', 'cursor-wait');
                    text.innerText = 'Submit securely';
                    spinner.classList.add('hidden');
                    icon.classList.remove('hidden');
                    const errToast = document.createElement('div');
                    errToast.setAttribute('role', 'alert');
                    errToast.className = 'fixed bottom-6 left-1/2 -translate-x-1/2 bg-amber-500 text-white px-6 py-3.5 rounded-xl shadow-xl text-sm font-semibold flex items-center gap-2.5 z-[110]';
                    errToast.innerHTML = '<svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg> Your session expired. <a href="<?= esc(base_url('login'), 'attr') ?>" class="underline font-bold ml-1">Click here to log in again</a>.';
                    document.body.appendChild(errToast);
                    setTimeout(() => { errToast.style.opacity = '0'; errToast.style.transition = 'opacity 0.4s'; setTimeout(() => errToast.remove(), 400); }, 7000);
                    throw new Error('session_expired'); // stop the chain
                }
                if (!r.ok) {
                    return r.text().then(t => {
                        let parsedMsg = '';
                        try {
                            const parsed = JSON.parse(t);
                            if (parsed && typeof parsed.message === 'string') {
                                parsedMsg = parsed.message.trim();
                            }
                        } catch (_) {}
                        const err = new Error(parsedMsg || 'Could not send your check-in. Please try again.');
                        err.isServerMessage = true;
                        throw err;
                    });
                }
                return r.json();
            })
            .then(data => {
                // QA BUG FIX: Do not clear textarea or show 'Success' if backend returns error/rate-limit!
                if (data.status === 'error') {
                    btn.disabled = false;
                    btn.classList.remove('opacity-90', 'cursor-wait');
                    text.innerText = 'Submit securely';
                    spinner.classList.add('hidden');
                    icon.classList.remove('hidden');
                    showVentErrorToast(data.message || 'Could not send your check-in. Please try again.');
                    return;
                }

                textarea.value = '';
                updateMainCharCount();
                resetFollowUpFields();
                if (screeningConsent) screeningConsent.checked = false;
                document.querySelectorAll('.screening-radio, input[name="guardian_contact_unsafe"]').forEach(input => {
                    input.checked = false;
                });
                clearScreeningValidationError();
                setScreeningStep(1);
                syncScreeningVisibility();
                updateScreeningProgress();
                btn.classList.remove('opacity-90', 'cursor-wait');
                btn.style.background = 'var(--form-primary)';
                text.innerText = 'Submitted Securely';
                spinner.classList.add('hidden');
                document.querySelectorAll('.mood-btn').forEach(b => {
                    b.classList.remove('active');
                    b.setAttribute('aria-pressed', 'false');
                });
                document.getElementById('emotionsInput').value = '';
                syncFeelings();
                renderMoodPicker();

                if (data.risk_level === 'HIGH' || data.risk_level === 'CRITICAL') {
                    const modal = document.getElementById('empathyModal');
                    const bd = document.getElementById('empathyBackdrop');
                    const ct = document.getElementById('empathyContent');
                    modal.classList.remove('hidden'); modal.classList.add('flex');
                    setTimeout(() => { bd.classList.replace('opacity-0','opacity-100'); ct.classList.remove('scale-95','opacity-0'); ct.classList.add('scale-100','opacity-100'); }, 50);
                    document.getElementById('closeModalBtn').onclick = () => {
                        bd.classList.replace('opacity-100','opacity-0'); ct.classList.remove('scale-100','opacity-100'); ct.classList.add('scale-95','opacity-0');
                        setTimeout(() => { modal.classList.add('hidden'); modal.classList.remove('flex'); }, 500);
                    };
                } else {
                    const toast = document.createElement('div');
                    toast.className = 'fixed bottom-6 left-1/2 -translate-x-1/2 bg-primary text-white px-6 py-3.5 rounded-xl shadow-xl shadow-primary/25 text-sm font-semibold flex items-center gap-2.5 z-50';
                    toast.innerHTML = '<svg class="w-5 h-5 text-gold" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg> Thank you for sharing. We hear you.';
                    document.body.appendChild(toast);
                    setTimeout(() => { toast.style.opacity = '0'; toast.style.transition = 'opacity 0.5s'; setTimeout(() => toast.remove(), 500); }, 3500);
                }
                setTimeout(() => { btn.disabled = false; btn.style.background = ''; text.innerText = 'Submit securely'; icon.classList.remove('hidden'); }, 3000);
            })
            .catch(err => {
                if (err.message === 'session_expired') return; // already handled above
                console.error('Vent submission error:', err);
                btn.disabled = false;
                text.innerText = 'Submit securely'; spinner.classList.add('hidden'); icon.classList.remove('hidden');
                btn.classList.remove('opacity-90', 'cursor-wait');
                let userMsg = err instanceof SyntaxError
                    ? 'Server error. Your vent was not sent. Please try again.'
                    : (err && err.isServerMessage && err.message
                        ? err.message
                        : 'Network error. Please check your connection and try again.');
                showVentErrorToast(userMsg);
            });
        }

        followUpAsIsBtn.addEventListener('click', () => {
            submitVentEntry('');
        });

        followUpAddBtn.addEventListener('click', () => {
            const selectedChips = followUpChips
                .filter(chip => chip.classList.contains('active'))
                .map(chip => chip.dataset.followupChip || '')
                .filter(Boolean);
            const note = followUpText.value.trim();

            if (selectedChips.length === 0 && note === '') {
                followUpHint.classList.remove('hidden');
                followUpText.focus();
                return;
            }

            let extraContext = '';
            if (selectedChips.length > 0 && note !== '') {
                extraContext = selectedChips.join('; ') + '. ' + note;
            } else if (selectedChips.length > 0) {
                extraContext = selectedChips.join('; ');
            } else {
                extraContext = note;
            }
            submitVentEntry(extraContext);
        });

        document.getElementById('ventForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const btn = document.getElementById('submitBtn');
            if (btn.disabled) return;
            if (!textarea.value.trim()) {
                showVentErrorToast('Please write a message before submitting.');
                textarea.focus();
                return;
            }
            if (!validateScreeningBeforeFollowUp()) {
                return;
            }
            openFollowUpModal();
        });

    </script>
    <?= view('partials/session_idle_modal') ?>
</body>
</html>
