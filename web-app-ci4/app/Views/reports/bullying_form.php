<?php $showReportHistory = $showReportHistory ?? false; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="<?= base_url('images/logo.png?v=3') ?>">
    <link rel="shortcut icon" type="image/png" href="<?= base_url('images/logo.png?v=3') ?>">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StudentShield - Incident Report</title>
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
    <link rel="stylesheet" href="<?= base_url('css/student-report.css?v=' . filemtime(FCPATH . 'css/student-report.css')) ?>">
</head>
<body class="student-form-page student-form-page--report student-workspace-page antialiased min-h-screen">

    <?= view('partials/student_vent_header', ['page' => $showReportHistory ? 'reports' : 'report']) ?>
    <main class="student-form-content vent-content">
        <div class="student-form-body">
                <!-- Page heading stays ahead of the form on every screen size. -->
                <header class="student-page-header">
                    <span class="student-section-label">
                        <svg aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="m10.3 3.9-8 14a2 2 0 0 0 1.7 3h16a2 2 0 0 0 1.7-3l-8-14a2 2 0 0 0-3.4 0ZM12 9v4m0 4h.01" /></svg>
                        Incident Report
                    </span>
                    <h2><?= $showReportHistory ? 'My reports' : 'Tell us what happened.' ?></h2>
                    <p><?= $showReportHistory ? 'Check the status of your submitted bullying reports.' : 'Your guidance counselor will review your report and help with the next steps.' ?></p>
                </header>

                <div class="report-notices<?= $showReportHistory ? ' report-notices--history' : '' ?>">
                    <p class="report-urgent-note"><strong>If you are in immediate danger,</strong> seek help from a trusted adult or school staff right away.</p>
                    <p class="report-expectation-note"><?= $showReportHistory ? '' : 'Your report will be submitted for counselor review. You can check its progress in My reports. ' ?>If you need help while waiting, please approach the Guidance Office or a trusted school staff member.</p>
                </div>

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


                <div <?= !$showReportHistory ? 'hidden' : '' ?> class="student-report-panel">
                    <?= view('reports/student_report_status', ['studentReports' => $studentReports ?? []]) ?>
                </div>

                <div class="student-report-panel" <?= $showReportHistory ? 'hidden' : '' ?>>
                <div class="vent-workspace">
                <div class="vent-composer">
                <div id="bullyingClientError" role="alert" hidden class="bg-red-50 border-l-4 border-red-400 p-4 mb-5 rounded-r-xl flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <svg class="h-5 w-5 text-red-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" /></svg>
                        <p id="bullyingClientErrorText" class="font-medium text-sm text-red-700"></p>
                    </div>
                    <button type="button" onclick="document.getElementById('bullyingClientError').hidden = true" aria-label="Dismiss error" class="text-red-600 hover:text-red-900 font-bold leading-none px-1 cursor-pointer bg-transparent border-0">&times;</button>
                </div>

                <!-- Incident Report Form -->
                <form action="<?= base_url('report-bullying/submit') ?>" method="POST" id="bullyingForm" enctype="multipart/form-data" class="student-entry-form">
                    <div class="hidden"><?= csrf_field() ?></div>

                    
                    <!-- Compact Form Layout -->
                    <div class="report-fields">
                        
                        <!-- Role Toggle -->
                        <div>
                            <p class="role-prompt mb-2.5">I am reporting as:</p>
                            <input type="hidden" name="reporter_type" id="roleInput" value="self">
                            <div class="role-options">
                                <button type="button" onclick="setRole('self', this)" data-role="self" aria-pressed="true" class="role-btn active flex items-center gap-2">
                                    <svg class="w-4 h-4 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                    I am the victim
                                </button>
                                <button type="button" onclick="setRole('bystander', this)" data-role="bystander" aria-pressed="false" class="role-btn flex items-center gap-2">
                                    <svg class="w-4 h-4 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    I am a bystander
                                </button>
                            </div>
                        </div>

                        <!-- Who is involved? -->
                        <div class="report-people grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div id="victimNameBox" class="hidden" style="display:none;">
                                <label for="victim-search" class="block text-xs font-semibold text-gray-800 mb-2">Who is being bullied? <span class="text-red-400">*</span></label>
                                <?= view('reports/partials/student_picker', ['kind' => 'victim']) ?>
                            </div>
                            <div id="aggressorNameBox" class="md:col-span-2">
                                <label for="bully-search" class="block text-xs font-semibold text-gray-800 mb-2">Who is doing the bullying? <span class="text-red-400">*</span></label>
                                <?= view('reports/partials/student_picker', ['kind' => 'bully']) ?>
                            </div>
                        </div>

                        <!-- Incident Details -->
                        <div class="report-description">
                            <div class="field-heading">
                                <label for="incident_details" class="block text-xs font-semibold text-gray-800">What happened? <span class="text-red-400">*</span></label>
                                <span id="charCount" class="char-count text-[11px] font-mono font-semibold text-gray-500 bg-gray-50 px-2.5 py-1 rounded-lg border border-gray-100">0 / 2000</span>
                            </div>
                            <p id="incidentHelp" class="field-help mb-2 flex items-center gap-1.5">
                                <svg class="w-3 h-3 text-gray-300 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                Include who was involved, what happened, where and when it occurred.
                            </p>
                            <textarea id="incident_details" name="incident_details" aria-describedby="incidentHelp" maxlength="2000" class="w-full flex-1 textarea-field" placeholder="Describe the incident in your own words…" required></textarea>
                        </div>
                        
                        <div class="report-evidence">
                            <div class="flex items-center justify-between gap-2">
                                <label id="evidenceLabel" for="evidence_file">Attach evidence (optional)</label>
                                <button type="button" id="clearEvidenceBtn" hidden class="text-xs font-semibold text-red-600 hover:text-red-800 hover:underline bg-transparent border-0 cursor-pointer">Remove file</button>
                            </div>
                            <div id="evidenceDropzone" class="report-upload">
                                <span class="report-upload-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3M12 16V3m-5 5 5-5 5 5"/></svg>
                                </span>
                                <span class="report-upload-copy"><span id="evidenceFileName" role="status">Choose a photo or video</span><span id="evidenceHelp">Maximum file size: 10 MB</span></span>
                                <span class="report-upload-button" aria-hidden="true">Choose file</span>
                                <input type="file" name="evidence_file" id="evidence_file" accept="image/*,video/*" aria-labelledby="evidenceLabel" aria-describedby="evidenceHelp">
                            </div>
                        </div>
                    </div>
                    <div class="report-actions">
                    <!-- Save as Draft -->
                    <button type="button" id="saveDraftBtn" class="group flex items-center justify-center gap-2 text-center text-calm-700 hover:text-calm-800 transition-colors cursor-pointer">
                        <svg class="w-4 h-4 text-calm-600 group-hover:text-calm-800 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/></svg>
                        <span id="saveDraftText">Save as draft</span>
                    </button>

<!-- Submit -->
                    <button type="submit" id="submitBtn"
                        class="submit-btn w-full text-white font-bold py-3.5 px-6 rounded-[10px] flex items-center justify-center gap-3 group transition-all">
                        <span id="btnText" class="tracking-wide">Submit report securely</span>
                        <svg id="btnIcon" class="h-5 w-5 text-gold-bright group-hover:-translate-y-0.5 transition-transform" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd" /></svg>
                        <svg id="btnSpinner" class="animate-spin h-5 w-5 text-white hidden" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                    </button>
                    
                    </div>
                    <p class="report-review-note">Drafts are saved on this device.</p>
                </form>

                </div>
                <aside class="vent-support report-support" aria-label="Reporting guidance">
                    <section class="report-guidance-card">
                        <h2>A few details can help</h2>
                        <p>Sharing clear and complete details helps your guidance counselor understand what happened and provide the right support.</p>
                        <ul class="report-guidance-list">
                            <li><span class="report-tip-icon"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="9" cy="8" r="3"/><path d="M3 21v-3a6 6 0 0 1 12 0v3m1-16a3 3 0 0 1 0 6m3 10v-3a6 6 0 0 0-3-5"/></svg></span><strong>Who was involved</strong><span>Include the people who were involved (e.g., names or descriptions).</span></li>
                            <li><span class="report-tip-icon"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg></span><strong>Where and when</strong><span>Tell us where it happened and when (date and time, if you know).</span></li>
                            <li><span class="report-tip-icon"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/></svg></span><strong>What happened</strong><span>Describe what happened in your own words.</span></li>
                        </ul>
                        <div class="report-guidance-note">
                            <h2>What happens next?</h2>
                            <p>Your report will be reviewed by your guidance counselor. They may contact you for more information and will help with the next steps.</p>
                        </div>
                        <div class="report-urgent">
                            <h3>Need urgent support?</h3>
                            <details class="vent-crisis-details">
                                <summary>View crisis support</summary>
                                <div><p>National Center for Mental Health</p><p class="vent-crisis-contacts"><span>Hotline:</span><a href="tel:1553">1553</a><a href="tel:09178998727">0917-899-8727</a></p></div>
                            </details>
                        </div>
                    </section>
                </aside>
                </div>
                </div>
                <?= view('partials/student_form_footer') ?>
        </div>
    </main>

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
        const directorySections = <?= json_encode($directorySections ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        const studentDirectoryUrl = <?= json_encode(site_url('report/bullying/directory')) ?>;
        // --- Save As Draft LocalStorage Implementation ---
        const DRAFT_KEY = 'studentshield_bullying_report_draft';
        
        function loadDraft() {
            const draft = localStorage.getItem(DRAFT_KEY);
            if (draft) {
                try {
                    const data = JSON.parse(draft);
                    if (data.role) {
                        const btn = document.querySelector(`.role-btn[data-role="${data.role}"]`);
                        if (btn) setRole(data.role, btn);
                    }
                    if (data.victimName) { document.getElementById('victim-student').value = 'unknown'; document.getElementById('victim-student').dispatchEvent(new Event('change')); document.getElementById('victim_name').value = data.victimName; }
                    if (data.aggressorName) { document.getElementById('bully-student').value = 'unknown'; document.getElementById('bully-student').dispatchEvent(new Event('change')); document.getElementById('aggressor_name').value = data.aggressorName; }
                    if (data.incidentDetails) {
                        const ta = document.getElementById('incident_details');
                        ta.value = data.incidentDetails;
                        // Trigger input event to update char counter
                        ta.dispatchEvent(new Event('input'));
                    }
                    console.log('Draft loaded successfully');
                } catch (e) {
                    console.error('Failed to parse draft', e);
                }
            }
        }

        document.getElementById('saveDraftBtn').addEventListener('click', function() {
            const data = {
                role: document.getElementById('roleInput').value,
                victimName: document.getElementById('victim_name').value,
                aggressorName: document.getElementById('aggressor_name').value,
                incidentDetails: document.getElementById('incident_details').value
            };
            localStorage.setItem(DRAFT_KEY, JSON.stringify(data));
            
            const btnText = document.getElementById('saveDraftText');
            const originalText = btnText.innerText;
            btnText.innerText = 'Draft saved on this device ✓';
            btnText.classList.add('text-emerald-600');
            
            setTimeout(() => {
                btnText.innerText = originalText;
                btnText.classList.remove('text-emerald-600');
            }, 3000);
        });

        // Load draft on page load
        document.addEventListener('DOMContentLoaded', loadDraft);

        // Role Toggle Logic
        function setRole(role, btnElement) {
            const activeRoleClasses = "role-btn active flex items-center gap-2";
            const inactiveRoleClasses = "role-btn flex items-center gap-2";

            // Reset all buttons
            document.querySelectorAll('.role-btn').forEach(b => {
                b.className = inactiveRoleClasses;
                b.setAttribute('aria-pressed', 'false');
            });
            
            // Set the clicked button to active
            btnElement.className = activeRoleClasses;
            btnElement.setAttribute('aria-pressed', 'true');
            
            // Set the hidden input value
            document.getElementById('roleInput').value = role;

            // Toggle visibility of victim/aggressor fields
            const victimBox = document.getElementById('victimNameBox');
            const aggBox = document.getElementById('aggressorNameBox');
            const victimInput = document.getElementById('victim_name');

            if(role === 'bystander') {
                victimBox.classList.remove('hidden');
                victimBox.style.display = 'block';
                aggBox.className = ''; // remove col-span-2 so it takes 1 column
                victimInput.required = document.getElementById('victim-student').value === 'unknown';
            } else {
                victimBox.classList.add('hidden');
                victimBox.style.display = 'none';
                aggBox.className = 'md:col-span-2';
                victimInput.required = false;
                victimInput.value = ''; // clear if self
            }
        }

        // Character Counter
        const textarea = document.getElementById('incident_details');
        const charCount = document.getElementById('charCount');
        textarea.addEventListener('input', function() {
            const len = this.value.length;
            charCount.innerText = len + ' / 2000';
            if (len > 1800) {
                charCount.style.color = '#B3261E';
            } else if (len > 1000) {
                charCount.style.color = '#8A5700';
            } else {
                charCount.style.color = '';
            }
        });

        function showBullyingValidationError(message) {
            const box = document.getElementById('bullyingClientError');
            const textEl = document.getElementById('bullyingClientErrorText');
            if (!box || !textEl) return;
            textEl.textContent = message;
            box.hidden = false;
            box.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }

        const evidenceInput = document.getElementById('evidence_file');
        const evidenceDropzone = document.getElementById('evidenceDropzone');
        const evidenceFileName = document.getElementById('evidenceFileName');
        const clearEvidenceBtn = document.getElementById('clearEvidenceBtn');
        const MAX_EVIDENCE_BYTES = 10 * 1024 * 1024;

        evidenceInput.addEventListener('change', function () {
            const file = this.files[0];
            if (!file) {
                evidenceFileName.textContent = 'Choose a photo or video';
                evidenceDropzone?.classList.remove('report-upload--has-file');
                if (clearEvidenceBtn) clearEvidenceBtn.hidden = true;
                return;
            }
            if (file.size > MAX_EVIDENCE_BYTES) {
                this.value = '';
                evidenceFileName.textContent = 'Choose a photo or video';
                evidenceDropzone?.classList.remove('report-upload--has-file');
                if (clearEvidenceBtn) clearEvidenceBtn.hidden = true;
                showBullyingValidationError('Evidence file must be 10 MB or smaller.');
                return;
            }
            evidenceFileName.textContent = file.name;
            evidenceDropzone?.classList.add('report-upload--has-file');
            if (clearEvidenceBtn) clearEvidenceBtn.hidden = false;
            const box = document.getElementById('bullyingClientError');
            if (box) box.hidden = true;
        });

        clearEvidenceBtn?.addEventListener('click', function () {
            evidenceInput.value = '';
            evidenceFileName.textContent = 'Choose a photo or video';
            evidenceDropzone?.classList.remove('report-upload--has-file');
            clearEvidenceBtn.hidden = true;
        });

        // Form Submit Handler
        document.getElementById('bullyingForm').addEventListener('submit', function(e) {
            const btn = document.getElementById('submitBtn');
            if (btn.disabled) {
                e.preventDefault();
                return;
            }
            const text = document.getElementById('btnText');
            const icon = document.getElementById('btnIcon');
            const spinner = document.getElementById('btnSpinner');
            const errBox = document.getElementById('bullyingClientError');
            if (errBox) errBox.hidden = true;

            // Client-side validation
            const aggressor = document.getElementById('aggressor_name').value.trim();
            const details = document.getElementById('incident_details').value.trim();
            const role = document.getElementById('roleInput').value;
            const victimName = document.getElementById('victim_name').value.trim();

            if (!document.getElementById('bully-student').value || (document.getElementById('bully-student').value === 'unknown' && !aggressor)) { e.preventDefault(); showBullyingValidationError('Please tell us who is doing the bullying.'); const picker = document.querySelector('.student-picker[data-person=bully]'); (picker.querySelector('.directory-description:not([hidden])') || picker.querySelector('.directory-search:not(:disabled)') || picker.querySelector('.directory-grade')).focus(); return; }
            if (!details) { e.preventDefault(); showBullyingValidationError('Please describe what happened.'); document.getElementById('incident_details').focus(); return; }
            if (role === 'bystander' && (!document.getElementById('victim-student').value || (document.getElementById('victim-student').value === 'unknown' && !victimName))) { e.preventDefault(); showBullyingValidationError("Please enter the victim's name."); const picker = document.querySelector('.student-picker[data-person=victim]'); (picker.querySelector('.directory-description:not([hidden])') || picker.querySelector('.directory-search:not(:disabled)') || picker.querySelector('.directory-grade')).focus(); return; }

            // Show loading state — form will submit natively via POST redirect
            btn.disabled = true;
            btn.classList.add('opacity-80', 'cursor-not-allowed');
            text.innerText = 'Encrypting & Sending...';
            icon.classList.add('hidden');
            spinner.classList.remove('hidden');
        });

        window.addEventListener('pageshow', function () {
            const btn = document.getElementById('submitBtn');
            const text = document.getElementById('btnText');
            const icon = document.getElementById('btnIcon');
            const spinner = document.getElementById('btnSpinner');
            if (!btn) return;
            btn.disabled = false;
            btn.classList.remove('opacity-80', 'cursor-not-allowed');
            if (text) text.innerText = 'Submit report securely';
            if (icon) icon.classList.remove('hidden');
            if (spinner) spinner.classList.add('hidden');
        });
    </script>
    <script src="<?= base_url('js/student-directory.js?v=' . filemtime(FCPATH . 'js/student-directory.js')) ?>"></script>
    <?= view('partials/session_idle_modal') ?>
</body>
</html>
