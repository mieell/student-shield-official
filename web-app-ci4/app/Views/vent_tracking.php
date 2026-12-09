<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My vents | StudentShield</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <?= view('partials/school_brand') ?>
    <link rel="stylesheet" href="<?= base_url('css/student-forms.css?v=' . filemtime(FCPATH . 'css/student-forms.css')) ?>">
    <link rel="stylesheet" href="<?= base_url('css/student-vent.css?v=' . filemtime(FCPATH . 'css/student-vent.css')) ?>">
    <link rel="stylesheet" href="<?= base_url('css/safe-space.css?v=' . filemtime(FCPATH . 'css/safe-space.css')) ?>">
    <link rel="stylesheet" href="<?= base_url('css/student-report.css?v=' . filemtime(FCPATH . 'css/student-report.css')) ?>">
    <?= view('partials/ui_polish') ?>
</head>
<body class="student-form-page student-form-page--vent student-workspace-page">
    <?= view('partials/student_vent_header', ['page' => 'vent-tracking']) ?>
    <main class="student-form-content vent-content">
        <div class="student-form-body">
            <header class="student-page-header">
                <div class="vent-heading-copy">
                    <h1>My vents</h1>
                    <p>See the progress of your Safe Space entries and updates from your counselor.</p>
                </div>
            </header>
            <section class="student-report-tracker" aria-label="Your submitted vents">
                <div class="student-report-tracker-body">
                    <?php if (!$entries): ?>
                        <p>No vents to show.</p>
                        <a href="<?= site_url('student/vent') ?>">Open Safe Space</a>
                    <?php else: ?>
                        <ul>
                            <?php foreach ($entries as $entry): ?>
                                <?php
                                $outcome = $entry['resolution_status'];
                                $historical = $outcome === null && in_array($entry['status'], ['Reviewed', 'Resolved'], true);
                                $label = $outcome ?? ($historical ? 'Closed · No update recorded' : 'Still Processing');
                                $submitted = \App\Libraries\ManilaTime::parse($entry['created_at']);
                                $isUnread = $outcome !== null && $entry['student_update_read_at'] === null;
                                ?>
                                <li>
                                    <div>
                                        <strong>Vent #<?= (int) $entry['id'] ?></strong>
                                        <span class="student-report-status student-report-status--<?= $outcome === 'Solved' ? 'resolved' : 'pending_review' ?>"><?= esc($label) ?></span>
                                        <?php if ($isUnread): ?><span class="student-nav-count">New update</span><?php endif; ?>
                                    </div>
                                    <?php if ($entry['student_update'] !== null): ?>
                                        <p class="student-vent-update"><?= esc($entry['student_update']) ?></p>
                                    <?php elseif ($outcome !== null || $historical): ?>
                                        <p>Contact the Guidance Office if you need an update or further support.</p>
                                    <?php else: ?>
                                        <p>The Guidance Office is reviewing or following up on this concern.</p>
                                    <?php endif; ?>
                                    <span class="student-report-date"><?= $submitted ? esc($submitted->format('M j, Y \a\t g:i A') . ' PHT') : '' ?></span>
                                    <?php if ($isUnread && $entry['student_update'] !== null): ?>
                                        <form action="<?= site_url('student/vent/tracking/read/' . (int) $entry['id']) ?>" method="post">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="student-mark-read">Mark update as read</button>
                                        </form>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <?php if ($hasMore): ?>
                            <a href="<?= site_url('student/vent/tracking') ?>?before=<?= (int) $entries[array_key_last($entries)]['id'] ?>">View older vents</a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </main>
    <?= view('partials/session_idle_modal') ?>
</body>
</html>
