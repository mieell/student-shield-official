<section class="student-meet-card" aria-label="Counseling meeting"
    data-status-url="<?= esc(base_url('student/api/meeting/status'), 'attr') ?>"
    data-request-url="<?= esc(base_url('student/meeting/request'), 'attr') ?>"
    data-cancel-url="<?= esc(base_url('student/meeting/cancel-request'), 'attr') ?>">
    <div class="meet-card-header">
        <div class="meet-icon-wrap">
            <?php if ($ventStyle ?? false): ?>
            <svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><rect x="2" y="5" width="14" height="14" rx="3"/><path d="m17 9 5-3v12l-5-3z"/></svg>
            <?php else: ?>
            <svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none"><rect x="2" y="5" width="14" height="14" rx="4" fill="#C8961E"/><path d="M17 9 22 6v12l-5-3V9Z" fill="#1B4D30"/><path d="M2 14h5v5H6a4 4 0 0 1-4-4v-1Z" fill="#3D7D56"/></svg>
            <?php endif; ?>
        </div>
        <div>
            <h3 class="meet-card-title"><?= ($ventStyle ?? false) ? 'Counselor video session' : 'Counselor Video Session' ?></h3>
            <p class="meet-card-subtitle"><?= ($ventStyle ?? false) ? 'Private one-to-one consultation' : 'Private 1-on-1 consultation' ?></p>
        </div>
    </div>
    <div class="meet-card-body">
        <p data-meet-status role="status" class="meet-status-text">Checking session…</p>
        <a data-meet-join hidden target="_blank" rel="noopener noreferrer" class="meet-btn meet-btn--join" aria-label="Join Google Meet (opens in a new tab)">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
            Join Google Meet
        </a>
        <button data-meet-request type="button" hidden class="meet-btn meet-btn--request">
            <?= ($ventStyle ?? false) ? 'Request a session' : 'Request Session' ?>
        </button>
        <button data-meet-cancel type="button" hidden class="meet-btn--cancel">
            Cancel session request
        </button>
        <p data-meet-error role="alert" hidden class="meet-error-text"></p>
    </div>
</section>
<style>
.student-meet-card {
    box-sizing: border-box;
    width: 100%;
    margin: 0;
    padding: 18px 20px;
    border: 1px solid var(--ss-border, #DCE4DE);
    border-radius: 16px;
    background: var(--ss-surface, #FFFEFC);
    color: var(--ss-ink, #17231C);
    text-align: left;
    font: 400 14px/1.5 var(--ss-font-sans, 'Plus Jakarta Sans', system-ui, sans-serif);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}
.meet-card-header {
    display: flex;
    align-items: center;
    gap: 14px;
    margin-bottom: 12px;
}
.meet-icon-wrap {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    background: var(--ss-forest-soft, #E9F2EC);
    border: 1px solid #C6DEC9;
    color: var(--ss-forest, #1B4D30);
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.meet-card-title {
    margin: 0;
    font: 700 15.5px/1.3 var(--ss-font-sans, 'Plus Jakarta Sans', system-ui, sans-serif);
    color: var(--ss-ink, #17231C);
}
.meet-card-subtitle {
    margin: 2px 0 0;
    font-size: 13px;
    color: var(--ss-ink-muted, #5A6D62);
}
.meet-card-body {
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.meet-status-text {
    margin: 0;
    font-size: 13px;
    color: var(--ss-ink-secondary, #43544A);
    font-weight: 600;
}
.meet-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    width: 100%;
    min-height: 44px;
    padding: 9px 18px;
    border-radius: 10px;
    font: 700 14px/1.35 var(--ss-font-sans, 'Plus Jakarta Sans', system-ui, sans-serif);
    text-decoration: none;
    cursor: pointer;
    box-sizing: border-box;
    transition: background-color 160ms ease, border-color 160ms ease, color 160ms ease, box-shadow 160ms ease;
}
.meet-btn--request {
    background: var(--ss-forest-soft, #E9F2EC);
    color: var(--ss-forest, #1B4D30);
    border: 1px solid var(--ss-forest, #1B4D30);
}
.meet-btn--request:hover {
    background: var(--ss-forest, #1B4D30);
    color: #FFFEFC;
    box-shadow: 0 4px 12px -4px rgba(18, 54, 33, 0.3);
}
.meet-btn--join {
    background: var(--ss-forest, #1B4D30);
    color: #FFFEFC;
    border: 1px solid var(--ss-forest, #1B4D30);
    box-shadow: 0 3px 10px -3px rgba(18, 54, 33, 0.28);
}
.meet-btn--join:hover {
    background: var(--ss-forest-deep, #123621);
    border-color: var(--ss-forest-deep, #123621);
}
.meet-btn--cancel {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 44px;
    background: #FDF3F2;
    border: 1px solid #EBC5C1;
    color: #96281F;
    font: 600 13.5px/1.35 var(--ss-font-sans, 'Plus Jakarta Sans', system-ui, sans-serif);
    padding: 8px 16px;
    border-radius: 10px;
    cursor: pointer;
    text-align: center;
    text-decoration: none;
    transition: background-color 150ms ease, border-color 150ms ease, color 150ms ease;
}
.meet-btn--cancel:hover {
    background: #FAE6E4;
    color: #7A1E16;
    border-color: #DDA8A2;
}
.student-meet-card :is(a, button):focus-visible {
    outline: 2px solid var(--ss-gold, #C8961E);
    outline-offset: 2px;
    box-shadow: 0 0 0 3px rgba(200, 150, 30, 0.35);
}
.meet-error-text {
    margin: 0;
    font-size: 12.5px;
    font-weight: 600;
    color: #96281F;
}
.student-meet-card [hidden] {
    display: none !important;
}
.student-meet-card button:disabled {
    opacity: .6;
    cursor: wait;
}
</style>
<script src="<?= base_url('js/student-meet.js') ?>" defer></script>
