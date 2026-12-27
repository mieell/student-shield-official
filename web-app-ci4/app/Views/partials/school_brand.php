<?php
// Shared Botanical Sanctuary design tokens and school brand palette across every portal.
$schoolPrimary = [
    'DEFAULT' => '#1B4D30',
    'light'   => '#276942',
    'dark'    => '#153F27',
    'darker'  => '#123621',
    'darkest' => '#0A2214',
];
$studentPalette = $studentPalette ?? false;
if ($studentPalette) {
    $schoolPrimary = [
        'DEFAULT' => '#1B4D30',
        'light'   => '#276942',
        'dark'    => '#143D25',
        'darker'  => '#123621',
        'darkest' => '#0A2214',
    ];
}
?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
<style>
    :root {
        /* Typography */
        --ss-font-display: 'Fraunces', Georgia, serif;
        --ss-font-sans: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;

        /* Botanical Sanctuary palette */
        --ss-canvas: #F6F5F0;
        --ss-surface: #FFFEFC;
        --ss-surface-soft: #F1F4EF;
        --ss-surface-warm: #FCF9F0;
        --ss-surface-muted: #EFEFE8;
        --ss-forest: #1B4D30;
        --ss-forest-light: #276942;
        --ss-forest-deep: #123621;
        --ss-forest-night: #0A2214;
        --ss-forest-soft: #E9F2EC;
        --ss-card-forest: #0E4728;
        --ss-field-forest: #08341C;
        --ss-well-forest: #072B17;
        --ss-gold: #C8961E;
        --ss-gold-bright: #E9C358;
        --ss-gold-soft: #FDF6E2;
        --ss-gold-tint: #FDF6E2;
        --ss-gold-ink: #10331E;
        --ss-border: #DCE4DE;
        --ss-border-strong: #C2D0C6;
        --ss-card-border: #D9E4C8;
        --ss-ink: #17231C;
        --ss-ink-secondary: #43544A;
        --ss-ink-muted: #5A6D62;

        /* Canonical clinical risk palette */
        --ss-critical: #C4322B;
        --ss-critical-soft: #FDF1F0;
        --ss-high: #B85D0C;
        --ss-high-soft: #FEF5EB;
        --ss-medium: #2558A8;
        --ss-medium-soft: #EFF5FC;
        --ss-low: #1B6B3D;
        --ss-low-soft: #ECF7F0;

        /* Disciplined 3-tier radii */
        --ss-radius-sm: 10px;
        --ss-radius-md: 16px;
        --ss-radius-lg: 22px;

        /* Narrative shadows, focus & motion */
        --ss-shadow-sm: 0 1px 2px rgba(18, 54, 33, 0.05), 0 4px 12px -4px rgba(18, 54, 33, 0.06);
        --ss-shadow-md: 0 2px 4px -1px rgba(18, 54, 33, 0.05), 0 12px 28px -12px rgba(18, 54, 33, 0.11), inset 0 1px 0 rgba(255, 255, 255, 0.85);
        --ss-shadow-lg: 0 10px 24px -8px rgba(6, 26, 15, 0.28), 0 32px 72px -24px rgba(6, 26, 15, 0.44);
        --ss-focus-ring: 0 0 0 3px rgba(200, 150, 30, 0.35);
        --ss-ease: cubic-bezier(0.16, 1, 0.3, 1);

        /* Legacy-compatible school brand variables */
        --school-green: <?= $schoolPrimary['DEFAULT'] ?>;
        --school-green-hover: <?= $schoolPrimary['darker'] ?>;
        --school-green-input: <?= $schoolPrimary['darkest'] ?>;
        --school-gold: #C8961E;
        --school-gold-bright: #E9C358;
        --school-cream: #FFF4C7;
        --school-header-background: <?= $studentPalette
            ? 'radial-gradient(ellipse at 85% 85%, rgba(6, 26, 15, 0.36) 0%, transparent 60%), radial-gradient(ellipse at 70% 10%, rgba(200, 150, 30, 0.12) 0%, transparent 48%), linear-gradient(160deg, #1B4D30 0%, #123621 55%, #0A2214 100%)'
            : 'linear-gradient(135deg, #1B4D30 0%, #123621 100%)' ?>;
    }
</style>
<script>
    window.StudentShieldBrand = Object.freeze({
        primary: Object.freeze(<?= json_encode($schoolPrimary, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)
    });
</script>
<link rel="stylesheet" href="<?= base_url('css/school-brand.css?v=' . (file_exists(FCPATH . 'css/school-brand.css') ? filemtime(FCPATH . 'css/school-brand.css') : '3')) ?>">
