<?php
$reportStatuses = [
    'pending_review' => ['Submitted', 'Your report was received and is awaiting counselor review.'],
    'verified' => ['Under review', 'Your counselor is reviewing the report. Further follow-up may be needed.'],
    'resolved' => ['Closed by counselor', 'The counselor has marked this report as closed. If the concern continues, please contact the Guidance Office.'],
    'closed_unverified' => ['Review completed', 'The counselor could not verify this report. Contact the Guidance Office if you have more information or need support.'],
    'confirmed_false' => ['Review completed', 'The counselor confirmed this report was false. Contact the Guidance Office for clarification.'],
    'rejected_fake' => ['Review completed', 'The counselor did not verify this report. Contact the Guidance Office for clarification.'],
];
?>
<section id="my-reports" class="student-report-tracker" aria-label="Submitted report statuses">
    <div class="student-report-tracker-body">
        <p>Your latest 50 submissions. Refresh this page to check for updates.</p>
        <a href="<?= base_url('report/bullying') ?>?view=reports">Refresh report status</a>
        <?php if (!$studentReports): ?>
            <div class="student-tracker-empty">
                <div class="student-tracker-empty-icon" aria-hidden="true">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H5v16h14V5h-4M9 3h6v4H9zM8 12h8M8 16h5"/></svg>
                </div>
                <p>You have not submitted any reports yet.</p>
            </div>
        <?php else: ?>
            <ul>
                <?php foreach ($studentReports as $report): ?>
                <?php [$label, $description] = $reportStatuses[$report['status']] ?? ['Awaiting update', 'Contact the Guidance Office for an update.']; ?>
                <li>
                    <div><strong>Report #<?= esc($report['id']) ?></strong><span class="student-report-status student-report-status--<?= esc($report['status'] ?? 'unknown', 'attr') ?>"><?= esc($label) ?></span></div>
                    <p><?= esc($description) ?></p>
                    <?php
                    $progressStep = ['pending_review' => 0, 'verified' => 1, 'resolved' => 2, 'closed_unverified' => 1, 'confirmed_false' => 1, 'rejected_fake' => 1][$report['status']] ?? null;
                    $progressLabels = in_array($report['status'], ['closed_unverified', 'confirmed_false', 'rejected_fake'], true)
                        ? ['Submitted', 'Review completed'] : ['Submitted', 'Under review', 'Closed'];
                    ?>
                    <?php if ($progressStep !== null): ?>
                    <ol class="report-progress" aria-label="Review progress for report <?= esc($report['id'], 'attr') ?>">
                        <?php foreach ($progressLabels as $step => $stepLabel): ?>
                        <li class="<?= $step <= $progressStep ? 'report-progress-reached' : '' ?>" <?= $step === $progressStep ? 'aria-current="step"' : '' ?>>
                            <span class="report-progress-dot" aria-hidden="true"><?= $step < $progressStep ? '✓' : $step + 1 ?></span>
                            <span><?= esc($stepLabel) ?></span>
                        </li>
                        <?php endforeach; ?>
                    </ol>
                    <?php endif; ?>
                    <?php $submittedDt = \App\Libraries\ManilaTime::parse($report['created_at'] ?? ''); ?>
                    <span class="student-report-date" title="<?= esc((string) ($report['created_at'] ?? ''), 'attr') ?>">Submitted: <?= $submittedDt ? esc($submittedDt->format('M j, Y \a\t g:i A') . ' PHT') : esc((string) ($report['created_at'] ?? '')) ?></span>
                </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</section>
