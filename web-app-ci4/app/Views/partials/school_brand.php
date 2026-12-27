<?php
// Shared SVBSM StudentShield design tokens and school brand palette across every portal.
$schoolPrimary = [
    'DEFAULT' => '#0F8A3A',
    'light'   => '#249C4F',
    'dark'    => '#0B7533',
    'darker'  => '#09662C',
    'darkest' => '#075223',
];
$studentPalette = $studentPalette ?? false;
if ($studentPalette) {
    // Match the student login's sage palette while preserving SVBSM banner green in headers/sidebar.
    $schoolPrimary = [
        'DEFAULT' => '#235D3A',
        'light'   => '#2F754A',
        'dark'    => '#19452B',
        'darker'  => '#12331F',
        'darkest' => '#0A1C11',
    ];
}
?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Nunito:wght@400;500;600;700;800;900&display=swap">
<style>
    :root {
        /* Typography */
        --ss-font-display: 'Nunito', sans-serif;
        --ss-font-sans: 'Inter', sans-serif;

        /* SVBSM StudentShield palette */
        --ss-canvas: #F4F7F5;
        --ss-surface: #FFFFFF;
        --ss-surface-soft: #F4F7F5;
        --ss-surface-warm: #F6FAF7;
        --ss-surface-muted: #E6EBE8;
        --ss-forest: #235D3A;
        --ss-forest-light: #2F754A;
        --ss-forest-deep: #12331F;
        --ss-forest-night: #0A1C11;
        --ss-forest-soft: #EDF6F0;
        --ss-card-forest: #0B5F30;
        --ss-field-forest: #064923;
        --ss-well-forest: #06401E;
        --ss-gold: #D9AA2E;
        --ss-gold-bright: #EAC255;
        --ss-gold-soft: #FFF4C7;
        --ss-gold-tint: #FFF4C7;
        --ss-gold-ink: #164C2C;
        --ss-border: #CFD9D4;
        --ss-border-strong: #AAB8B1;
        --ss-card-border: #E1E8CA;
        --ss-ink: #212825;
        --ss-ink-secondary: #4D5D55;
        --ss-ink-muted: #61756B;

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

        /* Subtle shadows, focus & motion */
        --ss-shadow-sm: 0 1px 2px rgba(18, 51, 31, 0.05), 0 4px 12px -4px rgba(18, 51, 31, 0.06);
        --ss-shadow-md: 0 2px 4px -1px rgba(18, 51, 31, 0.05), 0 12px 28px -12px rgba(18, 51, 31, 0.11), inset 0 1px 0 rgba(255, 255, 255, 0.85);
        --ss-shadow-lg: 0 10px 24px -8px rgba(6, 26, 15, 0.28), 0 32px 72px -24px rgba(6, 26, 15, 0.44);
        --ss-focus-ring: 0 0 0 3px rgba(217, 170, 46, 0.35);
        --ss-ease: cubic-bezier(0.16, 1, 0.3, 1);

        /* School brand variables */
        --school-green: <?= $schoolPrimary['DEFAULT'] ?>;
        --school-green-hover: <?= $schoolPrimary['darker'] ?>;
        --school-green-input: <?= $schoolPrimary['darkest'] ?>;
        --school-gold: #D9AA2E;
        --school-gold-bright: #EAC255;
        --school-cream: #FFF4C7;
        --school-header-background: <?= $studentPalette
            ? 'radial-gradient(ellipse at 85% 85%, rgba(0, 0, 0, 0.15) 0%, transparent 60%), radial-gradient(ellipse at 70% 10%, rgba(217, 170, 46, 0.08) 0%, transparent 45%), linear-gradient(160deg, #128F42 0%, #0E7C38 55%, #09682D 100%)'
            : '#0F8A3A' ?>;
    }
</style>
<script>
    window.StudentShieldBrand = Object.freeze({
        primary: Object.freeze(<?= json_encode($schoolPrimary, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)
    });
</script>
<link rel="stylesheet" href="<?= base_url('css/school-brand.css?v=' . (file_exists(FCPATH . 'css/school-brand.css') ? filemtime(FCPATH . 'css/school-brand.css') : '3')) ?>">
