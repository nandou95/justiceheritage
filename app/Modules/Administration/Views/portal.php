<?= $this->extend('layouts/backoffice') ?>

<?= $this->section('content') ?>

<?php
$sessionUser = session('backoffice_user');
$firstName   = '';
if (is_array($sessionUser)) {
    $firstName = trim((string) ($sessionUser['first_name'] ?? $sessionUser['name'] ?? ''));
    $firstName = explode(' ', $firstName)[0];
}
if ($firstName === '') {
    $firstName = lang('Backoffice.user_sample');
}

$moduleIcon = static function (string $key): string {
    $icons = [
        'users'          => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><path d="M16 19v-1a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v1"/><circle cx="9.5" cy="9" r="3"/><path d="M22 19v-1a4 4 0 0 0-3-3.87M17 5.13a4 4 0 0 1 0 7.75"/></svg>',
        'profiles'       => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><path d="M12 3 4.5 6.5v4.8c0 4.7 3.2 8.2 7.5 9.7 4.3-1.5 7.5-5 7.5-9.7V6.5L12 3Z"/><path d="m9 12 2 2 4-4"/></svg>',
        'people'         => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><path d="M8.5 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm9 1a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5ZM3.5 19a5 5 0 0 1 10 0m2-1a4 4 0 0 1 5 0"/></svg>',
        'complaints'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><path d="M4 13h5l1.5 2h3L15 13h5v5a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-5Zm0 0 2.5-7h11L20 13"/></svg>',
        'appeals'        => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><path d="m8 14 4-8 4 8M6 18h12"/></svg>',
        'summons'        => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><path d="M4 7.5 12 13l8-5.5M5 19h14a1 1 0 0 0 1-1V7a1 1 0 0 0-1-1H5a1 1 0 0 0-1 1v11a1 1 0 0 0 1 1Z"/></svg>',
        'hearings'       => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><path d="M7 4v3M17 4v3M4 9h16M6 6h12a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2Z"/></svg>',
        'verdicts'       => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v18M8 21h8M6 8h12M7.5 8 5 14h5L7.5 8Zm9 0L14 14h5l-2.5-6Z"/></svg>',
        'transfers'      => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M7 7h11m0 0-3-3m3 3-3 3M17 17H6m0 0 3-3m-3 3 3 3"/></svg>',
        'notifications'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><path d="M15 18a3 3 0 0 1-6 0m9 0H6a2 2 0 0 1-1.6-3.2C5.5 13.2 7 11.8 7 9a5 5 0 1 1 10 0c0 2.8 1.5 4.2 2.6 5.8A2 2 0 0 1 18 18Z"/></svg>',
        'jurisdictions'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><path d="M4 20h16M6 20V6l6-2 6 2v14M9 10h.01M12 10h.01M15 10h.01M9 14h.01M12 14h.01M15 14h.01"/></svg>',
        'logs'           => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><path d="M8 7h12M8 12h12M8 17h12M4 7h.01M4 12h.01M4 17h.01"/></svg>',
    ];
    return $icons[$key] ?? $icons['complaints'];
};
?>

<div class="jh-modules-page">

    <header class="jh-modules-header">
        <div>
            <p class="jh-modules-greeting"><?= esc(lang('Backoffice.modules_greeting', [$firstName])) ?></p>
            <h1 class="jh-modules-title"><?= esc(lang('Backoffice.modules_title')) ?></h1>
            <p class="jh-modules-lead"><?= esc(lang('Backoffice.modules_lead')) ?></p>
        </div>
        <div class="jh-modules-meta">
            <span><i class="bi bi-calendar3" aria-hidden="true"></i> <?= esc(date('d/m/Y')) ?></span>
            <span><i class="bi bi-clock" aria-hidden="true"></i> <?= esc(date('H:i')) ?></span>
        </div>
    </header>

    <?php foreach ($moduleGroups as $group): ?>
        <section class="jh-modules-section" aria-label="<?= esc($group['label']) ?>">
            <h2 class="jh-modules-section-title">
                <span class="jh-modules-section-icon" aria-hidden="true"><?= $moduleIcon($group['icon']) ?></span>
                <?= esc($group['label']) ?>
            </h2>
            <div class="jh-modules-grid">
                <?php foreach ($group['items'] as $mod): ?>
                    <a class="jh-module-card" href="<?= esc($mod['url']) ?>">
                        <span class="jh-module-card-icon jh-mc-color-<?= esc($mod['color']) ?>" aria-hidden="true">
                            <?= $moduleIcon($mod['icon']) ?>
                        </span>
                        <div class="jh-module-card-body">
                            <strong class="jh-module-card-title"><?= esc($mod['title']) ?></strong>
                            <p class="jh-module-card-desc"><?= esc($mod['desc']) ?></p>
                        </div>
                        <span class="jh-module-card-cta" aria-hidden="true">
                            <?= esc(lang('Backoffice.modules_cta')) ?>
                            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 10h12M11 5l5 5-5 5"/></svg>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endforeach; ?>

</div>

<?= $this->section('styles') ?>
<style>
/* ── Module overview page ─────────────────────────────────────────────── */
.jh-modules-page {
    padding: 2rem 2.25rem 3rem;
    max-width: 1400px;
}

/* Header */
.jh-modules-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 1rem;
    margin-bottom: 2.25rem;
}
.jh-modules-greeting {
    font-size: .875rem;
    color: var(--bo-muted, #6b7280);
    margin: 0 0 .2rem;
}
.jh-modules-title {
    font-size: 1.6rem;
    font-weight: 700;
    margin: 0 0 .4rem;
    color: var(--bo-fg, #0f172a);
    line-height: 1.2;
}
.jh-modules-lead {
    font-size: .9rem;
    color: var(--bo-muted, #6b7280);
    margin: 0;
}
.jh-modules-meta {
    display: flex;
    gap: .75rem;
    font-size: .8rem;
    color: var(--bo-muted, #6b7280);
    white-space: nowrap;
    padding-top: .25rem;
    flex-shrink: 0;
}
.jh-modules-meta span {
    display: flex;
    align-items: center;
    gap: .3rem;
    background: var(--bo-surface, #f8fafc);
    border: 1px solid var(--bo-border, #e2e8f0);
    border-radius: 6px;
    padding: .3rem .65rem;
}

/* Section */
.jh-modules-section { margin-bottom: 2rem; }
.jh-modules-section-title {
    display: flex;
    align-items: center;
    gap: .55rem;
    font-size: 1rem;
    font-weight: 600;
    color: var(--bo-fg, #0f172a);
    margin: 0 0 .9rem;
    padding-bottom: .55rem;
    border-bottom: 2px solid var(--bo-border, #e2e8f0);
}
.jh-modules-section-icon {
    width: 22px;
    height: 22px;
    color: var(--bo-primary, #0d6960);
    flex-shrink: 0;
}
.jh-modules-section-icon svg { width: 100%; height: 100%; display: block; }

/* Card grid */
.jh-modules-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
    gap: 1rem;
}

/* Card */
.jh-module-card {
    display: flex;
    flex-direction: column;
    gap: .65rem;
    background: #fff;
    border: 1px solid var(--bo-border, #e2e8f0);
    border-radius: 12px;
    padding: 1.25rem 1.25rem 1rem;
    text-decoration: none;
    color: inherit;
    transition: box-shadow .18s, border-color .18s, transform .15s;
    cursor: pointer;
}
.jh-module-card:hover {
    box-shadow: 0 4px 20px rgba(0,0,0,.1);
    border-color: var(--bo-primary, #0d6960);
    transform: translateY(-2px);
    text-decoration: none;
    color: inherit;
}

/* Icon chip */
.jh-module-card-icon {
    width: 46px;
    height: 46px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.jh-module-card-icon svg { width: 22px; height: 22px; }

/* Color palette */
.jh-mc-color-teal    { background: #e6f4f1; color: #0d6960; }
.jh-mc-color-blue    { background: #e0eeff; color: #1d4ed8; }
.jh-mc-color-purple  { background: #ede9fe; color: #7c3aed; }
.jh-mc-color-green   { background: #dcfce7; color: #16a34a; }
.jh-mc-color-orange  { background: #fff7ed; color: #ea580c; }
.jh-mc-color-rose    { background: #ffe4e6; color: #e11d48; }
.jh-mc-color-amber   { background: #fef9c3; color: #b45309; }
.jh-mc-color-slate   { background: #f1f5f9; color: #475569; }

/* Body */
.jh-module-card-body { flex: 1; }
.jh-module-card-title {
    display: block;
    font-size: .92rem;
    font-weight: 600;
    color: var(--bo-fg, #0f172a);
    margin-bottom: .2rem;
    line-height: 1.3;
}
.jh-module-card-desc {
    font-size: .8rem;
    color: var(--bo-muted, #6b7280);
    margin: 0;
    line-height: 1.5;
}

/* CTA row */
.jh-module-card-cta {
    display: flex;
    align-items: center;
    gap: .3rem;
    font-size: .78rem;
    font-weight: 600;
    color: var(--bo-primary, #0d6960);
    margin-top: .15rem;
}
.jh-module-card-cta svg { width: 15px; height: 15px; }
.jh-module-card:hover .jh-module-card-cta svg { transform: translateX(3px); transition: transform .18s; }

@media (max-width: 640px) {
    .jh-modules-page { padding: 1.25rem 1rem 2rem; }
    .jh-modules-header { flex-direction: column; }
    .jh-modules-grid { grid-template-columns: 1fr 1fr; }
}
@media (max-width: 440px) {
    .jh-modules-grid { grid-template-columns: 1fr; }
}
</style>
<?= $this->endSection() ?>

<?= $this->endSection() ?>
