<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="<?= base_url('images/logo.png?v=3') ?>">
    <link rel="shortcut icon" type="image/png" href="<?= base_url('images/logo.png?v=3') ?>">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= csrf_hash() ?>">
    <title>My vents | StudentShield</title>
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
    <link rel="stylesheet" href="<?= base_url('css/student-report.css?v=' . filemtime(FCPATH . 'css/student-report.css')) ?>">
</head>
<body class="student-form-page student-form-page--vent student-workspace-page antialiased min-h-screen">
    <?= view('partials/student_vent_header', ['page' => 'vent-tracking']) ?>
    <main class="student-form-content vent-content">
        <div class="student-form-body">
            <header class="student-page-header">
                <div class="vent-heading-copy">
                    <span class="student-section-label">Safe Space · Journal History</span>
                    <h1>My vents</h1>
                    <p>See the progress of your Safe Space entries and updates from your counselor.</p>
                </div>
            </header>
            <section class="student-report-tracker student-vent-tracker" aria-label="Your submitted vents">
                <div class="student-report-tracker-body">
                    <?php if (!$entries): ?>
                        <div class="student-tracker-empty">
                            <div class="student-tracker-empty-icon" aria-hidden="true">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8M8 14h5M21 12a9 9 0 0 1-9 9H3l2-4a9 9 0 1 1 16-5Z"/></svg>
                            </div>
                            <p>No vents to show.</p>
                            <a href="<?= site_url('student/vent') ?>">Open Safe Space</a>
                        </div>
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
                                <li class="student-vent-entry<?= $isUnread ? ' student-vent-entry--unread' : '' ?>">
                                    <div>
                                        <strong>Vent #<?= (int) $entry['id'] ?></strong>
                                        <div class="student-vent-badges">
                                            <span class="student-report-status student-report-status--<?= $outcome === 'Solved' ? 'resolved' : 'pending_review' ?>"><?= esc($label) ?></span>
                                            <?php if ($isUnread): ?>
                                                <span class="student-nav-count"><span class="student-unread-dot" aria-hidden="true"></span>New update</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php if ($entry['student_update'] !== null): ?>
                                        <p class="student-vent-update"><?= esc($entry['student_update']) ?></p>
                                    <?php elseif ($outcome !== null || $historical): ?>
                                        <p>Contact the Guidance Office if you need an update or further support.</p>
                                    <?php else: ?>
                                        <p>The Guidance Office is reviewing or following up on this concern.</p>
                                    <?php endif; ?>
                                    <div class="student-vent-meta">
                                        <span class="student-report-date"><?= $submitted ? esc($submitted->format('M j, Y \a\t g:i A') . ' PHT') : '' ?></span>
                                        <?php if ($isUnread && $entry['student_update'] !== null): ?>
                                            <form action="<?= site_url('student/vent/tracking/read/' . (int) $entry['id']) ?>" method="post">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="student-mark-read">Mark update as read</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <?php if ($hasMore): ?>
                            <div class="student-tracker-pagination">
                                <a href="<?= site_url('student/vent/tracking') ?>?before=<?= (int) $entries[array_key_last($entries)]['id'] ?>">View older vents</a>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </section>
            <?= view('partials/student_form_footer') ?>
        </div>
    </main>
    <?= view('partials/session_idle_modal') ?>
</body>
</html>
