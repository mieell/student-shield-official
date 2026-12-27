<!-- Student Wellness Profile Modal -->
<style>
    .modal-backdrop {
        background: rgba(14, 34, 22, 0.56);
        backdrop-filter: blur(6px);
        -webkit-backdrop-filter: blur(6px);
    }
    #studentProfileModal .school-profile-banner {
        background: linear-gradient(160deg, #164128 0%, #0E2B1A 100%);
        border-bottom: 3px solid var(--ss-gold, #C8961E);
    }
    #studentProfileModal .sp-display-name {
        font-family: var(--ss-font-display, 'Fraunces', Georgia, serif);
        font-weight: 600;
        letter-spacing: -0.02em;
    }
</style>
<div id="studentProfileModal" class="fixed inset-0 z-[100] hidden items-center justify-center modal-backdrop p-3 sm:p-5" role="dialog" aria-modal="true" aria-label="Student Wellness Profile">
    <!-- Backdrop click to close -->
    <div class="absolute inset-0" onclick="closeStudentProfile()" aria-hidden="true"></div>
    <div
        class="bg-[#F6F5F0] rounded-2xl p-0 w-[96%] max-w-4xl shadow-[0_24px_80px_-14px_rgba(10,28,17,0.52)] flex flex-col max-h-[90dvh] overflow-hidden border border-[#DCE4DE] relative z-10">

        <!-- Header Profile Info -->
        <div
            class="school-profile-banner text-white px-5 sm:px-7 py-5 sm:py-6 flex shrink-0 flex-wrap justify-between items-start gap-4">
            <div class="flex gap-4 items-center min-w-0">
                <div
                    class="h-14 w-14 sm:h-16 sm:w-16 bg-white/10 rounded-2xl flex items-center justify-center border border-[#E9C358]/45 text-xl sm:text-2xl font-bold text-[#FBF1CF] shadow-inner shrink-0">
                    <span id="spInitials">ST</span>
                </div>
                <div class="min-w-0">
                    <h2 class="sp-display-name text-xl sm:text-2xl text-[#FFFEFC] flex flex-wrap items-center gap-2">
                        <span id="spName">Loading...</span>
                        <span id="spCriticalBadge"
                            class="hidden px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#FDF1F0]/15 text-[#FFD8D6] border border-[#F1C4C1]/45">High
                            Risk Pattern</span>
                        <span id="spReportingLockedBadge"
                            class="hidden px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#E9C358]/20 text-[#FBF1CF] border border-[#E9C358]/45">Reporting
                            Locked</span>
                    </h2>
                    <div class="flex flex-wrap gap-2.5 mt-2.5 text-xs font-medium">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white/10 border border-white/15 text-[#ECF5EF] tabular-nums">
                            <svg class="w-3.5 h-3.5 text-[#E9C358]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2" />
                            </svg>
                            <span id="spId">ID</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white/10 border border-white/15 text-[#ECF5EF]">
                            <svg class="w-3.5 h-3.5 text-[#E9C358]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                            <span id="spSection">Section</span>
                        </span>
                    </div>
                </div>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a id="spViewCaseSummaryBtn" href="#"
                   class="px-3.5 py-2 min-h-[40px] bg-[#E9C358] hover:bg-[#D8AF3F] text-[#123621] font-bold rounded-xl text-xs transition-colors flex items-center gap-1.5 shadow-sm whitespace-nowrap">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span class="hidden sm:inline">View Case Summary</span>
                    <span class="sm:hidden">Case</span>
                </a>
                <button type="button" onclick="closeStudentProfile()" aria-label="Close profile"
                    class="p-2 min-w-[40px] min-h-[40px] bg-white/10 hover:bg-white/20 active:bg-white/25 rounded-xl border border-white/15 transition-colors text-white/85 hover:text-white flex items-center justify-center cursor-pointer">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>


        <div class="flex-1 overflow-y-auto p-5 sm:p-7 space-y-6 bg-[#F6F5F0]">
            <!-- Parent Info Mini-cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="p-4 rounded-xl border border-[#DCE4DE] bg-[#FFFEFC] flex items-center gap-3.5 shadow-[0_1px_2px_rgba(18,54,33,0.04)]">
                    <div class="w-10 h-10 rounded-xl bg-[#F1F4EF] border border-[#DCE4DE] flex items-center justify-center text-[#1B4D30] shrink-0">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs text-[#43544A] font-semibold mb-0.5">Parent/Guardian Email</p>
                        <p class="text-sm font-semibold text-[#17231C] truncate">
                            <span id="spParentEmail">N/A</span>
                        </p>
                    </div>
                </div>
                <div class="p-4 rounded-xl border border-[#DCE4DE] bg-[#FFFEFC] flex items-center gap-3.5 shadow-[0_1px_2px_rgba(18,54,33,0.04)]">
                    <div class="w-10 h-10 rounded-xl bg-[#F1F4EF] border border-[#DCE4DE] flex items-center justify-center text-[#1B4D30] shrink-0">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs text-[#43544A] font-semibold mb-0.5">Parent/Guardian Phone</p>
                        <p class="text-sm font-semibold text-[#17231C] tabular-nums">
                            <span id="spParentPhone">N/A</span>
                        </p>
                    </div>
                </div>
            </div>


            <section class="bg-[#FFFEFC] p-5 rounded-xl border border-[#DCE4DE] shadow-[0_1px_2px_rgba(18,54,33,0.04)]" aria-labelledby="reportingAccessHeading">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 id="reportingAccessHeading" class="text-base font-bold text-[#17231C]">Incident reporting access</h3>
                        <p id="spReportingLockNote" class="text-sm text-[#43544A] mt-1">Loading reporting access status...</p>
                    </div>
                    <button type="button" id="spReportingLockBtn" disabled class="hidden px-4 py-2 min-h-[40px] rounded-xl text-xs font-bold transition-colors cursor-pointer">
                        Unlock reporting
                    </button>
                </div>
                <p id="spReportingLockStatus" class="text-sm text-[#43544A] mt-2" role="status" aria-live="polite"></p>
            </section>

            <section class="bg-[#FFFEFC] p-5 rounded-xl border border-[#DCE4DE] shadow-[0_1px_2px_rgba(18,54,33,0.04)]" aria-labelledby="guardianSafetyHeading">
                <h3 id="guardianSafetyHeading" class="text-base font-bold text-[#17231C]">Guardian alert routing</h3>
                <p class="text-sm text-[#43544A] mt-1">Choose a safe contact for automated guardian alerts. Counselor alerts continue for urgent entries.</p>
                <p id="spGuardianRouteNote" class="text-xs font-semibold text-[#1B4D30] bg-[#F1F4EF] border border-[#DCE4DE] rounded-lg px-3 py-2 mt-3" role="status" aria-live="polite">Loading contact settings...</p>
                <form id="guardianSafetyForm" class="mt-4">
                    <fieldset id="guardianSafetyFields" disabled class="space-y-4">
                        <label class="flex gap-3 items-start text-sm font-semibold text-[#17231C]">
                            <input type="checkbox" id="spUnsafeGuardian" name="unsafe_guardian" value="1" class="mt-1 accent-[#1B4D30]">
                            <span>Mark the registered guardian contact as unsafe to notify</span>
                        </label>
                        <div id="spAlternateFields" hidden class="p-4 rounded-xl bg-[#F1F4EF] border border-[#DCE4DE] space-y-3">
                            <p class="text-xs text-[#43544A] leading-relaxed">Leave all alternate details blank if a safe contact is still being arranged. Automated guardian alerts will pause and urgent entries will require counselor outreach.</p>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                <div class="sm:col-span-2">
                                    <label for="spAlternateName" class="block text-xs font-semibold text-[#43544A] mb-1">Alternate contact name</label>
                                    <input id="spAlternateName" name="alternate_name" type="text" maxlength="120" class="w-full bg-[#FFFEFC] border border-[#C2D0C6] rounded-lg px-3 py-2 text-sm text-[#17231C]">
                                </div>
                                <div>
                                    <label for="spAlternatePhone" class="block text-xs font-semibold text-[#43544A] mb-1">Mobile number</label>
                                    <input id="spAlternatePhone" name="alternate_phone" type="tel" maxlength="32" placeholder="09XXXXXXXXX" class="w-full bg-[#FFFEFC] border border-[#C2D0C6] rounded-lg px-3 py-2 text-sm text-[#17231C]">
                                </div>
                                <div>
                                    <label for="spAlternateEmail" class="block text-xs font-semibold text-[#43544A] mb-1">Email address</label>
                                    <input id="spAlternateEmail" name="alternate_email" type="email" maxlength="254" class="w-full bg-[#FFFEFC] border border-[#C2D0C6] rounded-lg px-3 py-2 text-sm text-[#17231C]">
                                </div>
                            </div>
                            <label class="flex gap-3 items-start text-xs font-medium text-[#17231C] pt-1"><input type="checkbox" name="school_approved" id="spAlternateApproved" value="1" class="mt-0.5 accent-[#1B4D30]"><span>I verified this alternate contact and their school approval for emergency outreach.</span></label>
                        </div>
                        <button type="submit" class="bg-[#1B4D30] hover:bg-[#123621] text-white px-4 py-2.5 min-h-[40px] rounded-xl text-sm font-semibold transition-colors cursor-pointer">Save contact routing</button>
                    </fieldset>
                    <p id="spGuardianSaveStatus" class="text-sm text-[#43544A] mt-3" role="status" aria-live="polite"></p>
                </form>
            </section>

            <!-- Student Wellness Trend Graph -->
            <div class="bg-[#FFFEFC] p-5 sm:p-6 rounded-2xl border border-[#DCE4DE] shadow-[0_1px_2px_rgba(18,54,33,0.04)] relative overflow-hidden">
                <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h3 class="text-base font-bold text-[#17231C] flex items-center gap-2">
                            <svg class="w-5 h-5 text-[#1B4D30]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z" />
                            </svg>
                            Vent Screening History
                        </h3>
                        <p class="text-xs text-[#5A6D62] font-medium mt-0.5">Screening levels for up to 30 recent Safe Space entries.</p>
                    </div>
                    <div class="flex flex-wrap gap-3 text-xs font-semibold text-[#43544A]">
                        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#1B6B3D]"></span>Low</span>
                        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#2558A8]"></span>Medium</span>
                        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#D97706]"></span>High</span>
                        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#C4322B]"></span>Critical</span>
                    </div>
                </div>
                <p id="spTrajectoryBadge" class="hidden text-xs font-medium text-[#17231C] bg-[#F1F4EF] border border-[#DCE4DE] rounded-lg px-3 py-2 mb-3"></p>
                <!-- Chart Container -->
                <div id="studentRiskChart" style="width:100%; min-height:280px; height:280px;"></div>
            </div>

            <!-- History Feed: Vents & Incidents -->
            <div>
                <h3 class="text-base font-bold text-[#17231C] mb-4 border-b border-[#DCE4DE] pb-2.5">
                    Chronological History</h3>
                <div id="spHistoryFeed" class="space-y-4">
                    <!-- Javascript will populate timeline here -->
                    <div class="text-center py-6 text-[#5A6D62] text-sm">Loading history...</div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
<script>
    var studentRiskChart = null;
    var guardianProfileId = null;
    var guardianSafetyCsrf = '';
    var guardianSettingsLoaded = false;
    var profileReportingLocked = false;
    var profileStrikeCount = 0;

    function syncProfileReportingLockUi() {
        var badge = document.getElementById('spReportingLockedBadge');
        var note = document.getElementById('spReportingLockNote');
        var btn = document.getElementById('spReportingLockBtn');
        if (badge) badge.classList.toggle('hidden', !profileReportingLocked);
        if (note) {
            var strikeText = profileStrikeCount > 0 ? ' (' + profileStrikeCount + '/3 active false-report strikes)' : '';
            note.textContent = profileReportingLocked
                ? 'Bullying incident reporting is currently locked for this student' + strikeText + '. Safe Space remains available.'
                : 'Bullying incident reporting is active for this student' + strikeText + '.';
        }
        if (btn) {
            btn.classList.remove('hidden');
            btn.disabled = !guardianProfileId || !guardianSafetyCsrf;
            if (profileReportingLocked) {
                btn.textContent = 'Unlock reporting';
                btn.className = 'px-4 py-2 min-h-[40px] rounded-xl text-xs font-bold bg-[#1B4D30] hover:bg-[#123621] text-white transition-colors cursor-pointer';
            } else {
                btn.textContent = 'Pause reporting';
                btn.className = 'px-4 py-2 min-h-[40px] rounded-xl text-xs font-semibold bg-[#FDF1F0] hover:bg-[#FCE2E0] text-[#A62620] border border-[#F1C4C1] transition-colors cursor-pointer';
            }
        }
    }

    document.getElementById('spReportingLockBtn').addEventListener('click', async function () {
        if (!guardianProfileId || !guardianSafetyCsrf) return;
        var targetId = guardianProfileId;
        var nextLocked = profileReportingLocked ? '0' : '1';
        var btn = this;
        var status = document.getElementById('spReportingLockStatus');
        btn.disabled = true;
        status.textContent = 'Updating reporting access...';
        try {
            var body = new FormData();
            body.set('<?= csrf_token() ?>', guardianSafetyCsrf);
            body.set('locked', nextLocked);
            var res = await fetch("<?= base_url('admin/students') ?>/" + targetId + '/reporting-lock', {
                method: 'POST',
                body: body,
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            var data = await res.json();
            if (data.csrf) guardianSafetyCsrf = data.csrf;
            if (guardianProfileId !== targetId) return;
            status.textContent = data.error || data.message || '';
            if (res.ok && data.status === 'success') {
                profileReportingLocked = Number(data.is_locked) === 1;
                syncProfileReportingLockUi();
                if (typeof fetchLiveIncidents === 'function') {
                    previousIncidentsDataString = '';
                    fetchLiveIncidents();
                }
            }
        } catch (err) {
            if (guardianProfileId === targetId) status.textContent = 'Unable to update reporting access. Try again.';
        } finally {
            if (guardianProfileId === targetId) btn.disabled = false;
        }
    });
    document.getElementById('spUnsafeGuardian').addEventListener('change', function () {
        document.getElementById('spAlternateFields').hidden = !this.checked;
    });
    document.getElementById('guardianSafetyForm').addEventListener('submit', async function (event) {
        event.preventDefault();
        if (!guardianSettingsLoaded || !guardianProfileId) return;
        var savingId = guardianProfileId;
        var body = new FormData(this);
        body.set('<?= csrf_token() ?>', guardianSafetyCsrf);
        document.getElementById('guardianSafetyFields').disabled = true;
        var status = document.getElementById('spGuardianSaveStatus');
        status.textContent = 'Saving...';
        try {
            var result = await fetch("<?= base_url('admin/students') ?>/" + savingId + '/guardian-safety', {
                method: 'POST', body: body, headers: {'X-Requested-With': 'XMLHttpRequest'}
            });
            var data = await result.json();
            if (data.csrf) guardianSafetyCsrf = data.csrf;
            if (guardianProfileId !== savingId) return;
            status.textContent = data.error || data.message;
            if (result.ok) {
                var unsafe = document.getElementById('spUnsafeGuardian').checked;
                var alternate = document.getElementById('spAlternatePhone').value.trim() || document.getElementById('spAlternateEmail').value.trim();
                document.getElementById('spGuardianRouteNote').textContent = unsafe
                    ? (alternate ? 'Guardian alerts use the school-approved alternate contact.' : 'Guardian alerts are paused. Arrange safe outreach immediately for urgent entries.')
                    : 'Guardian alerts use the registered guardian contact.';
            }
        } catch (error) {
            if (guardianProfileId === savingId) status.textContent = 'Unable to confirm the save. Reopen the profile to check the current settings.';
        } finally {
            if (guardianProfileId === savingId) document.getElementById('guardianSafetyFields').disabled = false;
        }
    });


    function openStudentProfile(userId) {
        guardianProfileId = userId;
        guardianSettingsLoaded = false;
        document.getElementById('guardianSafetyFields').disabled = true;
        document.getElementById('guardianSafetyForm').reset();
        document.getElementById('spAlternateFields').hidden = true;
        document.getElementById('spGuardianSaveStatus').textContent = '';
        document.getElementById('spGuardianRouteNote').textContent = 'Loading contact settings...';
        profileReportingLocked = false;
        profileStrikeCount = 0;
        document.getElementById('spReportingLockedBadge').classList.add('hidden');
        document.getElementById('spReportingLockBtn').classList.add('hidden');
        document.getElementById('spReportingLockBtn').disabled = true;
        document.getElementById('spReportingLockNote').textContent = 'Loading reporting access status...';
        document.getElementById('spReportingLockStatus').textContent = '';

        document.getElementById('studentProfileModal').classList.remove('hidden');
        document.getElementById('studentProfileModal').classList.add('flex');
        
        document.getElementById('spViewCaseSummaryBtn').href = "<?= base_url('admin/case-summary') ?>/" + userId;


        // Skeleton loading experience
        document.getElementById('spInitials').innerHTML = '<div class="h-7 w-7 bg-white/20 rounded-lg animate-pulse"></div>';
        document.getElementById('spName').innerHTML = '<div class="h-7 bg-white/20 rounded w-48 animate-pulse"></div>';
        document.getElementById('spId').innerHTML = '<div class="h-3.5 bg-white/20 rounded w-20 animate-pulse"></div>';
        document.getElementById('spSection').innerHTML = '<div class="h-3.5 bg-white/20 rounded w-24 animate-pulse"></div>';
        document.getElementById('spParentEmail').innerHTML = '<div class="h-4 bg-[#E6ECE8] rounded w-40 animate-pulse"></div>';
        document.getElementById('spParentPhone').innerHTML = '<div class="h-4 bg-[#E6ECE8] rounded w-32 animate-pulse"></div>';

        // Skeleton for the history feed
        document.getElementById('spHistoryFeed').innerHTML = '<div class="space-y-3.5"><div class="h-24 bg-[#FFFEFC] rounded-xl w-full animate-pulse border border-[#DCE4DE]"></div><div class="h-24 bg-[#FFFEFC] rounded-xl w-full animate-pulse border border-[#DCE4DE]"></div></div>';

        // Skeleton for the chart
        document.getElementById('studentRiskChart').innerHTML = '<div style="height:280px;width:100%;" class="bg-[#F1F4EF] rounded-xl animate-pulse border border-[#DCE4DE] flex items-center justify-center text-[#5A6D62] font-medium text-sm">Loading wellness data...</div>';

        document.getElementById('spCriticalBadge').classList.add('hidden');
        document.getElementById('spTrajectoryBadge').classList.add('hidden');

        var PROFILE_API_BASE = "<?= base_url('admin/api/student-profile') ?>";
        fetch(PROFILE_API_BASE + '/' + userId, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': '<?= csrf_hash() ?>'
            }
        })
            .then(function (res) {
                if (!res.ok) {
                    return res.text().then(function (txt) { throw new Error('HTTP ' + res.status + ': ' + txt.substring(0, 200)); });
                }
                return res.json();
            })
            .then(function (data) {
                if (guardianProfileId !== userId) return;
                var settings = data.guardian_safety;
                guardianSafetyCsrf = data.csrf || '';
                guardianSettingsLoaded = settings !== null && !!guardianSafetyCsrf;
                document.getElementById('guardianSafetyFields').disabled = !guardianSettingsLoaded;
                document.getElementById('spGuardianRouteNote').textContent = data.guardian_route_note || 'Guardian alerts use the registered guardian contact.';
                if (settings) {
                    document.getElementById('spUnsafeGuardian').checked = !!Number(settings.unsafe_guardian);
                    document.getElementById('spAlternateFields').hidden = !Number(settings.unsafe_guardian);
                    document.getElementById('spAlternateName').value = settings.alternate_name || '';
                    document.getElementById('spAlternatePhone').value = settings.alternate_phone || '';
                    document.getElementById('spAlternateEmail').value = settings.alternate_email || '';
                    document.getElementById('spAlternateApproved').checked = !!settings.verified_by && !!settings.verified_at;
                }
                var u = data.user;
                profileReportingLocked = Number(u.is_locked) === 1;
                profileStrikeCount = Number(data.false_report_strikes || 0);
                syncProfileReportingLockUi();
                document.getElementById('spName').innerText = u.name;

                // Get initials
                var names = u.name.split(' ');
                var initials = names[0].charAt(0);
                if (names.length > 1) initials += names[names.length - 1].charAt(0);
                document.getElementById('spInitials').innerText = initials.toUpperCase();

                document.getElementById('spId').innerText = u.student_id || 'No ID';
                document.getElementById('spSection').innerText = u.section || 'Unassigned';
                document.getElementById('spParentEmail').innerText = u.parent_email || 'N/A';
                document.getElementById('spParentPhone').innerText = u.parent_phone || 'N/A';

                // Show the trend saved when the latest entry was screened.
                var trajectoryBadge = document.getElementById('spTrajectoryBadge');
                var traj = (data.current_trajectory || 'INSUFFICIENT_DATA').toUpperCase();
                var latest = data.timeline[data.timeline.length - 1];
                if (latest) {
                    var trendLabels = {
                        ESCALATING: 'escalating distress pattern (EWMA / repeated high-risk)',
                        IMPROVING: 'downward / improving trend',
                        STABLE: 'steady baseline (no acute escalation)'
                    };
                    trajectoryBadge.textContent = 'Latest entry: ' + latest.risk_label + '. ' +
                        (trendLabels[traj]
                            ? '14-day trend at that entry: ' + trendLabels[traj] + '.'
                            : 'No trend estimate was recorded for that entry.');
                    trajectoryBadge.classList.remove('hidden');
                }

                // Render Chart
                renderWellnessChart(data.timeline);

                // Check if last two vents mark a critical rising pattern
                if (data.timeline.length >= 2) {
                    var last = data.timeline[data.timeline.length - 1].y;
                    var prev = data.timeline[data.timeline.length - 2].y;
                    if (last >= 75 && prev >= 50) {
                        document.getElementById('spCriticalBadge').classList.remove('hidden');
                    }
                }

                // Render Feed
                renderHistoryFeed(data.vents, data.incidents);
            })
            .catch(function (err) {
                console.error('Profile API Error:', err);
                var feed = document.getElementById('spHistoryFeed');
                feed.replaceChildren();
                var errDiv = document.createElement('div');
                errDiv.className = 'text-center py-6 text-[#A62620] text-xs font-mono break-all px-4';
                errDiv.textContent = err && err.message ? err.message : 'Unable to load profile data.';
                feed.appendChild(errDiv);
            });
    }

    function closeStudentProfile() {
        guardianProfileId = null;
        guardianSettingsLoaded = false;
        document.getElementById('studentProfileModal').classList.add('hidden');
        document.getElementById('studentProfileModal').classList.remove('flex');
        if (studentRiskChart) {
            try { studentRiskChart.destroy(); } catch (e) { }
            studentRiskChart = null;
        }
    }

    // Escape key closes modal
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            var modal = document.getElementById('studentProfileModal');
            if (modal && !modal.classList.contains('hidden')) {
                closeStudentProfile();
            }
        }
    });

    function renderWellnessChart(timelineData) {
        // Destroy any previous chart instance
        if (studentRiskChart) {
            try { studentRiskChart.destroy(); } catch (e) { }
            studentRiskChart = null;
        }

        var chartEl = document.getElementById('studentRiskChart');

        if (!timelineData || timelineData.length === 0) {
            chartEl.innerHTML = '<div style="height:280px;" class="w-full flex items-center justify-center text-[#5A6D62] text-sm font-medium">No entries yet — trend will appear after the student uses the Safe Space.</div>';
            return;
        }

        // Snap raw percentage to one of 4 clean levels
        function snapToLevel(val) {
            if (val >= 88) return 100;  // Critical
            if (val >= 63) return 75;   // High
            if (val >= 38) return 50;   // Medium
            return 25;                 // Low
        }

        // Sanitize data and snap to stepped values
        var cleanData = [];
        for (var i = 0; i < timelineData.length; i++) {
            var pt = timelineData[i];
            if (pt && typeof pt.x === 'number' && typeof pt.y === 'number') {
                cleanData.push({
                    x: pt.x,
                    y: snapToLevel(pt.y),
                    risk_label: pt.risk_label || '',
                    sentiment: pt.sentiment || '0'
                });
            }
        }

        if (cleanData.length === 0) {
            chartEl.innerHTML = '<div style="height:280px;" class="w-full flex items-center justify-center text-[#5A6D62] text-sm font-medium">No valid data points to plot.</div>';
            return;
        }

        // Clear container
        chartEl.replaceChildren();

        // Helper: map stepped value to human-readable status
        function getRiskName(val) {
            if (val >= 100) return 'Critical';
            if (val >= 75) return 'High';
            if (val >= 50) return 'Medium';
            return 'Low';
        }

        var options = {
            series: [{
                name: 'Wellness',
                data: cleanData
            }],
            chart: {
                type: 'area',
                height: 280,
                fontFamily: "'Plus Jakarta Sans', 'Inter', system-ui, sans-serif",
                toolbar: { show: false },
                zoom: { enabled: false },
                animations: { enabled: true, easing: 'easeinout', speed: 700 }
            },
            colors: ['#1B4D30'],
            fill: {
                type: 'gradient',
                gradient: {
                    shadeIntensity: 1,
                    gradientToColors: ['#2F855A'],
                    opacityFrom: 0.28,
                    opacityTo: 0.03,
                    stops: [0, 100]
                }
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
                tooltip: { enabled: false },
                axisBorder: { show: false },
                axisTicks: { show: false },
                labels: {
                    style: { colors: '#5A6D62', fontSize: '11px', fontWeight: 500 },
                    formatter: function (value, timestamp) {
                        var ts = typeof timestamp === 'number' ? timestamp : value;
                        return formatPHDate(ts, { month: 'short', day: 'numeric' });
                    }
                }
            },
            yaxis: {
                min: 12.5,
                max: 112.5,
                tickAmount: 4,
                labels: {
                    style: { colors: '#43544A', fontSize: '11px', fontWeight: 600 },
                    offsetX: -5,
                    formatter: function (val) {
                        if (Math.abs(val - 100) < 5) return 'Critical';
                        if (Math.abs(val - 75) < 5) return 'High';
                        if (Math.abs(val - 50) < 5) return 'Medium';
                        if (Math.abs(val - 25) < 5) return 'Low';
                        return '';
                    }
                }
            },
            grid: {
                borderColor: '#E3EAE5',
                strokeDashArray: 3,
                padding: { left: 15, right: 15, top: 0, bottom: 0 },
                yaxis: { lines: { show: true } }
            },
            tooltip: {
                theme: 'light',
                style: { fontSize: '13px' },
                x: {
                    formatter: function (val) {
                        return formatPHDate(val, { month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit', hour12: true });
                    }
                },
                y: {
                    formatter: function (val) {
                        return getRiskName(val);
                    },
                    title: { formatter: function () { return 'Status:'; } }
                }
            },
            annotations: {
                yaxis: [
                    { y: 12.5, y2: 37.5, fillColor: '#1B6B3D', opacity: 0.05 },
                    { y: 37.5, y2: 62.5, fillColor: '#2558A8', opacity: 0.05 },
                    { y: 62.5, y2: 87.5, fillColor: '#D97706', opacity: 0.06 },
                    { y: 87.5, y2: 112.5, fillColor: '#C4322B', opacity: 0.07 }
                ]
            }
        };

        // Use requestAnimationFrame to guarantee container has painted dimensions
        requestAnimationFrame(function () {
            try {
                studentRiskChart = new ApexCharts(chartEl, options);
                studentRiskChart.render();
            } catch (e) {
                console.error('Wellness chart render error:', e);
                chartEl.innerHTML = '<div style="height:280px;" class="w-full flex items-center justify-center text-[#A62620] text-sm font-medium">Chart failed to load. Try refreshing the page.</div>';
            }
        });
    }

    function renderHistoryFeed(vents, incidents) {
        var feed = document.getElementById('spHistoryFeed');
        feed.replaceChildren();

        var allItems = [];

        // Normalize Vents
        vents.forEach(function (v) {
            allItems.push({
                type: 'vent',
                date: parsePHDate(v.created_at),
                raw_date: v.created_at,
                data: v
            });
        });

        // Normalize Incidents
        incidents.forEach(function (i) {
            allItems.push({
                type: 'incident',
                date: parsePHDate(i.created_at),
                raw_date: i.created_at,
                data: i
            });
        });

        // Sort descending
        allItems.sort(function (a, b) { return b.date - a.date; });

        if (allItems.length === 0) {
            feed.innerHTML = '<div class="text-center py-6 text-[#5A6D62] text-sm">No recorded history.</div>';
            return;
        }

        var escapeProfileText = function (val) {
            return String(val || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        };

        var html = '';
        allItems.forEach(function (item) {
            var dateStr = formatPHDate(item.date, { month: 'short', day: 'numeric', hour: 'numeric', minute: 'numeric', hour12: true }, 'en-US');

            if (item.type === 'vent') {
                var v = item.data;
                var rl = (v.risk_level || 'LOW').toUpperCase();
                var riskColor = rl === 'CRITICAL' ? 'bg-[#FDF1F0] text-[#A62620] border-[#F1C4C1]' :
                    rl === 'HIGH' ? 'bg-[#FEF5EB] text-[#9A4D09] border-[#F2D2AE]' :
                        rl === 'MEDIUM' ? 'bg-[#EFF5FC] text-[#1F4B91] border-[#C3D7F2]' : 'bg-[#ECF7F0] text-[#165932] border-[#BFE2CC]';

                var dotColor = rl === 'CRITICAL' ? 'bg-[#C4322B]' :
                    rl === 'HIGH' ? 'bg-[#D97706]' :
                        rl === 'MEDIUM' ? 'bg-[#2558A8]' : 'bg-[#1B6B3D]';

                var isVentDone = v.status === 'Resolved' || v.status === 'Reviewed';
                var feelingsHtml = '';
                if (typeof parseStudentEmotions === 'function') {
                    var feelingsList = parseStudentEmotions(v.emotions);
                    if (feelingsList.length > 0) {
                        feelingsHtml = '<div class="mt-2.5 flex flex-wrap gap-1.5">' + feelingsList.map(function (f) {
                            return '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#FCF5DE] text-[#17231C] border border-[#E7D49A]">' +
                                (f.emoji ? '<span aria-hidden="true">' + f.emoji + '</span>' : '') +
                                escapeProfileText(f.label) + '</span>';
                        }).join('') + '</div>';
                    }
                }

                html += '<div class="relative pl-6 pb-5 border-l-2 border-[#DCE4DE] last:border-0 last:pb-0">' +
                    '<div class="absolute -left-[6px] top-1.5 w-2.5 h-2.5 rounded-full ' + dotColor + ' ring-4 ring-[#F6F5F0]"></div>' +
                    '<div class="bg-[#FFFEFC] rounded-xl p-4 border border-[#DCE4DE] shadow-[0_1px_2px_rgba(18,54,33,0.04)]">' +
                    '<div class="flex flex-wrap justify-between items-center gap-2 mb-2.5">' +
                    '<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold border ' + riskColor + '"><span class="w-1.5 h-1.5 rounded-full ' + dotColor + '" aria-hidden="true"></span>Safe Space · ' + rl + '</span>' +
                    '<span class="text-xs text-[#5A6D62] font-medium tabular-nums">' + dateStr + '</span>' +
                    '</div>' +
                    '<p class="text-sm text-[#17231C] line-clamp-3 whitespace-pre-wrap leading-relaxed">"' + escapeProfileText(v.raw_text) + '"</p>' +
                    feelingsHtml +
                    '<div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-[#EBF0EC] pt-2.5">' +
                    '<span class="text-xs text-[#5A6D62] font-medium tabular-nums" title="Rule-adjusted screening severity indicator (not calibrated clinical probability)">Screening Indicator: <strong class="text-[#17231C]">' + escapeProfileText(v.risk_percent || '0') + '%</strong></span>' +
                    '<span class="text-xs font-bold ' + (isVentDone ? 'text-[#1B6B3D]' : 'text-[#9A4D09]') + '">' +
                    (isVentDone ? '✓ Reviewed' : '• Pending Review') +
                    '</span>' +
                    '</div>' +
                    '</div>' +
                    '</div>';
            } else {
                var inc = item.data;
                var incRole = 'Involved';
                if (Number(inc.reporter_student_id) === Number(guardianProfileId)) incRole = 'Reporter';
                else if (Number(inc.victim_student_id) === Number(guardianProfileId)) incRole = 'Victim';
                else if (Number(inc.bully_student_id) === Number(guardianProfileId)) incRole = 'Accused';
                var incStatusLabel = String(inc.status || 'pending_review').replace(/_/g, ' ');
                html += '<div class="relative pl-6 pb-5 border-l-2 border-[#DCE4DE] last:border-0 last:pb-0">' +
                    '<div class="absolute -left-[6px] top-1.5 w-2.5 h-2.5 rounded-full bg-[#2558A8] ring-4 ring-[#F6F5F0]"></div>' +
                    '<div class="bg-[#EFF5FC]/65 rounded-xl p-4 border border-[#C3D7F2] shadow-[0_1px_2px_rgba(37,88,168,0.04)]">' +
                    '<div class="flex flex-wrap justify-between items-center gap-2 mb-2">' +
                    '<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#EFF5FC] text-[#1F4B91] border border-[#C3D7F2]"><span class="w-1.5 h-1.5 rounded-full bg-[#2558A8]" aria-hidden="true"></span>Incident · ' + escapeProfileText(incRole) + '</span>' +
                    '<span class="text-xs text-[#43544A] font-medium tabular-nums">' + dateStr + '</span>' +
                    '</div>' +
                    '<p class="text-sm font-semibold text-[#17231C] mb-1">Bullying Report</p>' +
                    '<p class="text-xs text-[#43544A]">Recorded role: ' + escapeProfileText(incRole) + '.</p>' +
                    '<div class="mt-3 pt-2 border-t border-[#C3D7F2]/60 flex justify-end">' +
                    '<span class="text-xs uppercase font-bold tracking-wide text-[#1F4B91] tabular-nums">ID: #' + escapeProfileText(inc.id) + ' · ' + escapeProfileText(incStatusLabel) + '</span>' +
                    '</div>' +
                    '</div>' +
                    '</div>';
            }
        });

        feed.innerHTML = html;
    }
</script>
