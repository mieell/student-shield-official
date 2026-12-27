<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="<?= base_url('images/logo.png?v=3') ?>">
    <link rel="shortcut icon" type="image/png" href="<?= base_url('images/logo.png?v=3') ?>">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StudentShield - Audit Logs</title>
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
                        white: '#FFFEFC',
                        black: '#17231C',
                        primary: StudentShieldBrand.primary,
                        gold: { DEFAULT: '#C8961E', light: '#E3B94C' }
                    }
                }
            }
        }
    </script>
    <style>
        body {
            font-family: var(--ss-font-sans, 'Plus Jakarta Sans', system-ui, sans-serif);
            background: var(--ss-canvas, #F6F5F0);
            color: var(--ss-ink, #17231C);
        }
        h1, .font-heading { font-family: var(--ss-font-display, 'Fraunces', Georgia, serif); }
        h2, h3 { font-family: var(--ss-font-sans, 'Plus Jakarta Sans', system-ui, sans-serif); }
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
            padding: 16px 22px;
            border-bottom: 1px solid var(--ss-border, #DCE4DE);
            border-left: 0;
            border-radius: var(--ss-radius-md, 16px) var(--ss-radius-md, 16px) 0 0;
        }
        .thead-green { background: var(--ss-surface-soft, #F1F4EF); color: var(--ss-ink-secondary, #43544A); }
        .thead-green th { color: var(--ss-ink-secondary, #43544A); font-weight: 700; letter-spacing: 0.02em; font-size: 0.75rem; }
        .audit-page-header {
            padding-bottom: 18px;
            border-bottom: 1px solid var(--ss-border, #DCE4DE);
        }
        .audit-page-symbol {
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
        #auditExportPanel {
            background: var(--ss-surface-soft, #F1F4EF);
            border-bottom: 1px solid var(--ss-border, #DCE4DE);
        }
        .export-cat-pill {
            background: var(--ss-surface, #FFFEFC);
            border-color: var(--ss-border, #DCE4DE);
            color: var(--ss-ink-secondary, #43544A);
        }
        .export-cat-pill:hover {
            border-color: var(--ss-border-strong, #C2D0C6);
            color: var(--ss-ink, #17231C);
        }
        .export-cat-pill:has(:checked) {
            background: var(--ss-forest-soft, #E9F2EC);
            border-color: #B4CEBC;
            color: var(--ss-forest, #1B4D30);
        }
    </style>
    <link rel="stylesheet" href="<?= base_url('css/staff-layout.css?v=' . filemtime(FCPATH . 'css/staff-layout.css')) ?>">
<?= view('partials/ui_polish') ?>
</head>
<?php $isCounselorView = !empty($isCounselorView); ?>
<body class="school-staff-page staff-layout min-h-screen">

    <?= view('partials/staff_navigation', ['staffPage' => 'audit-logs', 'staffPageLabel' => 'Audit Logs']) ?>

    <main id="staffMain" class="staff-main container mx-auto px-6 py-8">
        <?php
            $auditSuccess = session()->getFlashdata('success') ?? session()->getFlashdata('message');
            $auditError = session()->getFlashdata('error');
            $filterSearch = (string) ($filterSearch ?? '');
            $filterCategory = (string) ($filterCategory ?? 'all');
            $filterDate = (string) ($filterDate ?? '');
            $hasActiveServerFilters = ($filterSearch !== '' || $filterCategory !== 'all' || $filterDate !== '');
        ?>
        <?php if ($auditSuccess): ?>
        <div role="status" class="mb-5 flex items-start justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900 shadow-sm">
            <span><?= esc($auditSuccess) ?></span>
            <button type="button" onclick="this.parentElement.remove()" aria-label="Dismiss notification" class="text-emerald-700 hover:text-emerald-950 font-bold leading-none px-1 cursor-pointer bg-transparent border-0">&times;</button>
        </div>
        <?php endif; ?>
        <?php if ($auditError): ?>
        <div role="alert" class="mb-5 flex items-start justify-between gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-900 shadow-sm">
            <span><?= esc($auditError) ?></span>
            <button type="button" onclick="this.parentElement.remove()" aria-label="Dismiss error" class="text-red-700 hover:text-red-950 font-bold leading-none px-1 cursor-pointer bg-transparent border-0">&times;</button>
        </div>
        <?php endif; ?>
        <div class="staff-page-heading audit-page-header flex items-center justify-between mb-6">
            <div class="flex items-center gap-4 min-w-0">
                <span class="audit-page-symbol" aria-hidden="true">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </span>
                <div class="min-w-0">
                    <h1 class="text-[clamp(26px,2.4vw,32px)] font-heading font-bold text-[#17231C] leading-tight tracking-tight"><?= $isCounselorView ? 'Guidance Audit Logs' : 'System Audit Logs' ?></h1>
                    <p class="text-[#43544A] text-sm mt-1">
                        <?= $isCounselorView
                            ? 'Chronological trail of student case reviews, safety reports, counseling sessions, and registration decisions (Philippine Standard Time, UTC+8).'
                            : 'Account and security activity (Philippine Standard Time, UTC+8). IP addresses reflect the connection observed by the server or a configured trusted proxy.' ?>
                    </p>
                </div>
            </div>
        </div>

        <div class="dashboard-card overflow-hidden">
            <div class="section-header flex justify-between items-center sm:flex-row flex-col gap-3">
                <h2 class="text-base font-bold text-[#17231C] flex items-center gap-2.5">
                    <svg class="h-5 w-5 text-[#1B4D30]" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>Action History</span>
                    <span id="visibleCount" class="text-xs font-bold tabular-nums px-2.5 py-0.5 rounded-full bg-[#E9F2EC] text-[#1B4D30] border border-[#C8DDD0]"><?= count($logs) === 1 ? '1 entry' : count($logs) . ' entries' ?></span>
                </h2>
                <button type="button" id="toggleExportPanelBtn" aria-expanded="true" aria-controls="auditExportPanel" class="inline-flex items-center gap-2 text-xs font-semibold px-3.5 py-2 rounded-[10px] border border-[#C2D0C6] bg-[#FFFEFC] text-[#1B4D30] hover:bg-[#E9F2EC] hover:border-[#1B4D30] transition-colors cursor-pointer">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    <span>Export tray</span>
                </button>
            </div>

            <?php $exportCategories = $exportCategories ?? []; ?>
            <section id="auditExportPanel" aria-label="Download audit logs by category" class="px-5 py-3">
                <form id="auditExportForm" method="get" action="<?= esc(base_url('admin/audit-logs/export'), 'attr') ?>" class="flex flex-col gap-2">
                    <input type="hidden" name="date" id="exportDateHidden" value="">
                    <div class="flex flex-wrap items-center justify-between gap-2.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-[#43544A]">Export</span>
                            <span id="exportSelectedCount" class="text-[11px] font-bold tabular-nums px-2 py-0.5 rounded-full bg-[#FFFEFC] text-[#1B4D30] border border-[#DCE4DE]"><?= count($exportCategories) ?> selected</span>
                            <span class="text-[#C2D0C6]" aria-hidden="true">·</span>
                            <button type="button" id="exportSelectAll" class="text-xs font-semibold text-[#1B4D30] hover:underline px-1 cursor-pointer bg-transparent border-0">All</button>
                            <button type="button" id="exportClearAll" class="text-xs font-semibold text-[#5A6D62] hover:text-[#17231C] hover:underline px-1 cursor-pointer bg-transparent border-0">None</button>
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5 flex-1 min-w-[240px]" role="group" aria-label="Audit log categories to download">
                            <?php
                                $dotMap = [
                                    'orange' => 'bg-amber-600',
                                    'blue' => 'bg-blue-600',
                                    'purple' => 'bg-purple-600',
                                    'emerald' => 'bg-[#1B4D30]',
                                    'teal' => 'bg-teal-600',
                                    'indigo' => 'bg-indigo-600',
                                ];
                            ?>
                            <?php foreach ($exportCategories as $catKey => $catMeta): ?>
                            <?php $dotClass = $dotMap[$catMeta['badge'] ?? 'emerald'] ?? 'bg-[#1B4D30]'; ?>
                            <label class="export-cat-pill inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border text-xs font-semibold cursor-pointer select-none transition-colors">
                                <input type="checkbox" name="categories[]" value="<?= esc($catKey, 'attr') ?>" checked class="export-category-checkbox h-3.5 w-3.5 rounded border-[#C2D0C6] text-[#1B4D30] accent-[#1B4D30] cursor-pointer">
                                <span class="w-1.5 h-1.5 rounded-full <?= $dotClass ?>" aria-hidden="true"></span>
                                <span><?= esc($catMeta['label']) ?></span>
                            </label>
                            <?php endforeach; ?>
                        </div>

                        <div class="flex items-center shrink-0">
                            <button type="submit" id="downloadAuditLogsBtn" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 min-h-[36px] rounded-[10px] bg-[#1B4D30] hover:bg-[#123621] disabled:bg-[#C2D0C6] disabled:cursor-not-allowed text-white text-xs font-bold tracking-wide shadow-2xs transition-colors cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                <span>Download .xlsx</span>
                            </button>
                        </div>
                    </div>
                    <p id="exportEmptyHint" class="hidden text-xs text-[#825605] font-medium">Select at least one category checkbox above to download audit logs.</p>
                </form>
            </section>
            <form method="get" action="<?= esc(base_url('admin/audit-logs'), 'attr') ?>" id="auditFilterForm" class="staff-filter-bar px-5 py-3 flex justify-between items-center bg-[#FFFEFC] border-b border-[#DCE4DE] flex-wrap gap-2.5">
                <div class="flex items-center gap-2 flex-1 min-w-[200px] max-w-sm relative">
                    <svg class="w-4 h-4 text-[#5A6D62] absolute left-3 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                    <input type="text" name="q" id="searchLogs" value="<?= esc($filterSearch, 'attr') ?>" aria-label="Search logs" placeholder="<?= $isCounselorView ? 'Search actor, action, or ID...' : 'Search actor, action, IP, or ID...' ?>" class="w-full min-h-[40px] pl-9 pr-4 py-1.5 text-sm border border-[#C2D0C6] rounded-[10px] bg-[#FFFEFC] text-[#17231C] outline-none focus:border-[#1B4D30] transition-all">
                </div>
                <div class="staff-filter-controls flex items-center gap-2 flex-wrap">
                    <select name="category" id="filterCategoryLogs" aria-label="Filter audit category" class="min-h-[40px] text-sm px-3 py-1.5 border border-[#C2D0C6] rounded-[10px] outline-none focus:border-[#1B4D30] bg-[#FFFEFC] text-[#17231C] cursor-pointer transition-all">
                        <option value="all" <?= $filterCategory === 'all' ? 'selected' : '' ?>>All Categories</option>
                        <option value="INCIDENT" <?= $filterCategory === 'INCIDENT' ? 'selected' : '' ?>>Incident</option>
                        <option value="VENT" <?= $filterCategory === 'VENT' ? 'selected' : '' ?>>Vent</option>
                        <option value="STUDENT" <?= $filterCategory === 'STUDENT' ? 'selected' : '' ?>>Case &amp; Student</option>
                        <option value="MEETING" <?= $filterCategory === 'MEETING' ? 'selected' : '' ?>>Session</option>
                        <option value="COUNSELOR_NOTE" <?= $filterCategory === 'COUNSELOR_NOTE' ? 'selected' : '' ?>>Counselor Note</option>
                        <option value="USER" <?= $filterCategory === 'USER' ? 'selected' : '' ?>><?= $isCounselorView ? 'Registration &amp; Consent' : 'User' ?></option>
                        <?php if (!$isCounselorView): ?>
                        <option value="SYSTEM" <?= $filterCategory === 'SYSTEM' ? 'selected' : '' ?>>System (Login/Logout)</option>
                        <?php endif; ?>
                    </select>
                    <input type="date" name="date" id="filterDateLogs" value="<?= esc($filterDate, 'attr') ?>" aria-label="Filter audit date" class="min-h-[40px] text-sm px-3 py-1.5 border border-[#C2D0C6] rounded-[10px] outline-none focus:border-[#1B4D30] text-[#17231C] bg-[#FFFEFC] cursor-pointer transition-all">
                    <button type="submit" id="applyFiltersLogs" class="text-xs font-bold text-white bg-[#1B4D30] hover:bg-[#123621] px-4 py-2 min-h-[40px] rounded-[10px] transition-colors cursor-pointer">Filter all pages</button>
                    <a href="<?= esc(base_url('admin/audit-logs'), 'attr') ?>" id="clearFiltersLogs" class="inline-flex items-center justify-center text-xs font-semibold text-[#43544A] hover:text-[#17231C] bg-[#F1F4EF] hover:bg-[#E9F2EC] px-3.5 py-2 min-h-[40px] rounded-[10px] border border-[#DCE4DE] transition-colors cursor-pointer">Clear</a>
                </div>
            </form>
            
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse" id="logsTable">
                    <thead>
                        <tr class="thead-green text-xs uppercase tracking-wider">
                            <th class="px-6 py-4 border-b border-gray-200">Timestamp (PHT)</th>
                            <th class="px-6 py-4 border-b border-gray-200">Actor</th>
                            <th class="px-6 py-4 border-b border-gray-200">Summary</th>
                            <th class="px-6 py-4 border-b border-gray-200">Category</th>
                            <?php if (!$isCounselorView): ?>
                            <th class="px-6 py-4 border-b border-gray-200">IP address</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E7EDE9]">
                        <?php foreach ($logs as $log): ?>
                        <?php $logDt = \App\Libraries\ManilaTime::parse($log['created_at'] ?? ''); ?>
                        <tr class="hover:bg-[#F8FAF7] transition-colors" data-category="<?= esc(strtoupper($log['entity_type']), 'attr') ?>" data-date="<?= esc($logDt ? $logDt->format('Y-m-d') : '', 'attr') ?>">
                            <td data-label="Time" class="px-6 py-3.5 text-xs text-[#5A6D62] whitespace-nowrap tabular-nums">
                                <time datetime="<?= esc($logDt ? $logDt->format(DateTimeInterface::ATOM) : '', 'attr') ?>" title="<?= esc($logDt ? $logDt->format('Y-m-d H:i:s \P\H\T') : '', 'attr') ?>">
                                    <span class="font-semibold text-[#17231C]"><?= esc($logDt ? $logDt->format('M d, Y') : '—') ?></span>
                                    <?php if ($logDt): ?>
                                    <span class="block text-[11px] text-[#5A6D62]"><?= esc($logDt->format('g:i:s A')) ?> PHT</span>
                                    <?php endif; ?>
                                </time>
                            </td>
                            <td data-label="Actor" class="px-6 py-3.5">
                                <div class="flex items-center gap-3">
                                    <div class="h-8 w-8 rounded-full bg-[#E9F2EC] border border-[#C8DDD0] text-[#1B4D30] flex items-center justify-center font-bold text-xs shrink-0">
                                        <?= strtoupper(substr($log['actor_name'] ?? 'U', 0, 1)) ?>
                                    </div>
                                    <div>
                                        <p class="font-semibold text-[#17231C] text-sm"><?= esc($log['actor_name'] ?? 'System / Unknown') ?></p>
                                        <p class="text-xs text-[#5A6D62]">
                                            <?php 
                                                if (isset($log['actor_role'])) {
                                                    echo esc(\App\Libraries\RoleAccess::NAMES[(int) $log['actor_role']] ?? 'Unknown');
                                                } else {
                                                    echo 'Unknown Role';
                                                }
                                            ?>
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td data-label="Summary" class="px-6 py-3.5">
                                <?php 
                                    $entityId = (int) $log['entity_id'];
                                    $actionStr = ucfirst(strtolower(str_replace('_', ' ', $log['action'])));
                                    $summary = $actionStr . ($entityId ? ' (reference #' . $entityId . ')' : '');
                                    echo "<p class='text-sm text-[#17231C]'>" . esc($summary) . "</p>";
                                ?>
                            </td>
                            <td data-label="Category" class="px-6 py-3.5">
                                <?php 
                                    $entity = strtoupper($log['entity_type']);
                                    $bgClass = 'bg-[#F1F4EF] text-[#43544A] border-[#DCE4DE]';
                                    
                                    if ($entity == 'INCIDENT') {
                                        $bgClass = 'bg-[#FDF6E2] text-[#825605] border-[#E8D5A3]';
                                    } elseif ($entity == 'VENT') {
                                        $bgClass = 'bg-[#EBF2FC] text-[#1E4B85] border-[#C6DBF5]';
                                    } elseif ($entity == 'MEETING') {
                                        $bgClass = 'bg-[#E9F2EC] text-[#1B4D30] border-[#C2D9CA]';
                                    } elseif ($entity == 'COUNSELOR_NOTE') {
                                        $bgClass = 'bg-[#E8F6F4] text-[#135D56] border-[#BCE0DC]';
                                    } elseif ($entity == 'STUDENT' || $entity == 'USER') {
                                        $bgClass = 'bg-[#F4EFFA] text-[#5C3A7C] border-[#DDD0EE]';
                                    } elseif ($entity == 'SYSTEM') {
                                        $bgClass = 'bg-[#EEF1FA] text-[#354482] border-[#CCD4EC]';
                                    }
                                ?>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full border text-[11px] font-bold tracking-wide <?= $bgClass ?>">
                                    <?= esc($entity) ?>
                                </span>
                            </td>
                            <?php if (!$isCounselorView): ?>
                            <td data-label="IP address" class="px-6 py-3.5 text-sm text-[#43544A]"><code class="px-2 py-0.5 rounded-md bg-[#F1F4EF] border border-[#DCE4DE] text-xs font-mono text-[#17231C]"><?= esc(($log['ip_address'] ?? '') ?: 'Not recorded') ?></code></td>
                            <?php endif; ?>
                        </tr>
                        <?php endforeach; ?>
                        <tr id="noLogsFound" style="display:none;"><td colspan="<?= $isCounselorView ? 4 : 5 ?>" class="px-6 py-12 text-center text-[#5A6D62] font-medium">No matching audit logs found.</td></tr>
                        <?php if (empty($logs)): ?>
                        <tr><td colspan="<?= $isCounselorView ? 4 : 5 ?>" class="px-6 py-12 text-center text-[#5A6D62]">No audit logs found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if (isset($pager) && $pager->getPageCount() > 1): ?>
            <style>
                .pagination { display: flex; align-items: center; list-style: none; padding: 0; margin: 0; gap: 0.375rem; flex-wrap: wrap; }
                .pagination > li > a, .pagination > li > span {
                    min-width: 40px;
                    min-height: 40px;
                    display: inline-flex;
                    align-items: center;
                    justify-content: center;
                    padding: 0.45rem 0.85rem;
                    border: 1px solid var(--ss-border, #DCE4DE);
                    border-radius: var(--ss-radius-sm, 10px);
                    font-size: 0.8125rem;
                    font-weight: 600;
                    font-variant-numeric: tabular-nums;
                    color: var(--ss-ink-secondary, #43544A);
                    text-decoration: none;
                    background: var(--ss-surface, #FFFEFC);
                    transition: background-color 0.16s ease, border-color 0.16s ease, color 0.16s ease, box-shadow 0.16s ease;
                }
                .pagination > li.active > a, .pagination > li.active > span {
                    background-color: var(--ss-forest, #1B4D30);
                    color: #fff;
                    border-color: var(--ss-forest, #1B4D30);
                    font-weight: 700;
                    box-shadow: 0 3px 10px -4px rgba(27, 77, 48, 0.45);
                }
                .pagination > li:not(.active) > a:hover {
                    background-color: var(--ss-forest-soft, #E9F2EC);
                    border-color: var(--ss-forest, #1B4D30);
                    color: var(--ss-forest, #1B4D30);
                }
            </style>
            <div class="px-6 py-3.5 bg-[#F1F4EF]/80 border-t border-[#DCE4DE] flex items-center justify-between flex-wrap gap-4">
                <span class="text-xs font-medium text-[#5A6D62] tabular-nums">
                    Showing <?= ($pager->getCurrentPage() - 1) * 50 + 1 ?> to <?= min($pager->getCurrentPage() * 50, $pager->getTotal()) ?> of <?= $pager->getTotal() ?> entries
                </span>
                <div class="flex items-center overflow-x-auto max-w-full py-0.5">
                    <?= $pager->links() ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </main>

    <script>
        function applyAuditFilters() {
            const search = document.getElementById('searchLogs').value.toLowerCase().trim();
            const category = document.getElementById('filterCategoryLogs').value;
            const dateVal = document.getElementById('filterDateLogs').value;
            const rows = document.querySelectorAll('#logsTable tbody tr:not(#noLogsFound)');
            let visibleCount = 0;

            rows.forEach(row => {
                const matchSearch = !search || row.innerText.toLowerCase().includes(search);
                const matchCategory = category === 'all' || row.getAttribute('data-category') === category;
                const matchDate = !dateVal || row.getAttribute('data-date') === dateVal;

                if (matchSearch && matchCategory && matchDate) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });

            const noLogs = document.getElementById('noLogsFound');
            if (noLogs) {
                noLogs.style.display = (visibleCount === 0 && rows.length > 0) ? '' : 'none';
            }

            // Update visible count badge
            const badge = document.getElementById('visibleCount');
            if (badge) badge.textContent = visibleCount === 1 ? '1 entry' : visibleCount + ' entries';
        }

        document.getElementById('searchLogs').addEventListener('input', applyAuditFilters);
        document.getElementById('filterCategoryLogs').addEventListener('change', function() {
            document.getElementById('auditFilterForm').submit();
        });
        document.getElementById('filterDateLogs').addEventListener('change', function() {
            document.getElementById('auditFilterForm').submit();
        });

        (function initAuditExportControls() {
            const panel = document.getElementById('auditExportPanel');
            const toggleBtn = document.getElementById('toggleExportPanelBtn');
            const checkboxes = Array.from(document.querySelectorAll('.export-category-checkbox'));
            const countBadge = document.getElementById('exportSelectedCount');
            const downloadBtn = document.getElementById('downloadAuditLogsBtn');
            const emptyHint = document.getElementById('exportEmptyHint');
            const selectAllBtn = document.getElementById('exportSelectAll');
            const clearAllBtn = document.getElementById('exportClearAll');
            const exportForm = document.getElementById('auditExportForm');
            const exportDateHidden = document.getElementById('exportDateHidden');
            const filterDateInput = document.getElementById('filterDateLogs');

            function syncExportState() {
                const checkedCount = checkboxes.filter(cb => cb.checked).length;
                if (countBadge) countBadge.textContent = checkedCount + ' selected';
                if (downloadBtn) downloadBtn.disabled = checkedCount === 0;
                if (emptyHint) emptyHint.classList.toggle('hidden', checkedCount > 0);
            }

            if (toggleBtn && panel) {
                toggleBtn.addEventListener('click', function () {
                    const willShow = panel.classList.contains('hidden');
                    panel.classList.toggle('hidden', !willShow);
                    toggleBtn.setAttribute('aria-expanded', willShow ? 'true' : 'false');
                });
            }

            checkboxes.forEach(cb => cb.addEventListener('change', syncExportState));

            if (selectAllBtn) {
                selectAllBtn.addEventListener('click', function () {
                    checkboxes.forEach(cb => { cb.checked = true; });
                    syncExportState();
                });
            }

            if (clearAllBtn) {
                clearAllBtn.addEventListener('click', function () {
                    checkboxes.forEach(cb => { cb.checked = false; });
                    syncExportState();
                });
            }

            if (exportForm && exportDateHidden && filterDateInput) {
                exportForm.addEventListener('submit', function () {
                    exportDateHidden.value = filterDateInput.value || '';
                });
            }

            syncExportState();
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
    })();
    </script>
</body>
</html>
