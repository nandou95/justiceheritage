<?= $this->extend('layouts/portal') ?>
<?= $this->section('content') ?>
<?= view('Modules\Administration\Views\partials\flash') ?>

<?php
$record       = $record ?? [];
$parcels      = $parcels ?? [];
$complainants = $complainants ?? [];
$defendants   = $defendants ?? [];
$witnesses    = $witnesses ?? [];
$documents    = $documents ?? [];
$summons      = $summons ?? [];
$hearings     = $hearings ?? [];
$verdicts     = $verdicts ?? [];
$appeals      = $appeals ?? [];
$transfers    = $transfers ?? [];
$history      = $history ?? [];
$numero = (string) ($record['numero_dossier'] ?? '');
?>

<a class="jh-case-back" href="<?= site_url('portal/complaints') ?>">← <?= esc(lang('Portal.case_back')) ?></a>

<section class="jh-new-hero">
    <div class="jh-new-hero-main">
        <p class="jh-new-kicker"><?= esc(lang('Portal.nav_complaints')) ?></p>
        <h1><?= esc(lang('Portal.case_details')) ?></h1>
        <p>
            <code class="bo-route-code"><?= esc($numero !== '' ? $numero : ('#' . (int) ($record['plainte_id'] ?? 0))) ?></code>
            — <?= esc($record['objet'] ?? '') ?>
        </p>
    </div>
</section>

<section class="jh-portal-panel bo-crud-panel bo-panel">
    <div class="bo-detail-grid">
        <article>
            <h2><?= esc(lang('Backoffice.cmp_section_general')) ?></h2>
            <dl class="bo-detail-list">
                <div><dt><?= esc(lang('Portal.list_ref')) ?></dt><dd><?= esc($numero !== '' ? $numero : '—') ?></dd></div>
                <div><dt><?= esc(lang('Backoffice.cmp_field_type')) ?></dt><dd><?= esc($record['description_type_plainte'] ?? '—') ?></dd></div>
                <div><dt><?= esc(lang('Backoffice.cmp_field_objet')) ?></dt><dd><?= esc($record['objet'] ?? '—') ?></dd></div>
                <div><dt><?= esc(lang('Backoffice.cmp_field_description')) ?></dt><dd><?= esc($record['description'] ?? '—') ?></dd></div>
                <div><dt><?= esc(lang('Backoffice.cmp_col_filing')) ?></dt><dd><?= esc($record['date_depot'] ?? '—') ?></dd></div>
            </dl>
        </article>
        <article>
            <h2><?= esc(lang('Backoffice.cmp_section_status')) ?></h2>
            <dl class="bo-detail-list">
                <div><dt><?= esc(lang('Backoffice.cmp_col_status')) ?></dt><dd><?= esc($record['description_statut_plainte'] ?? '—') ?></dd></div>
                <div><dt><?= esc(lang('Backoffice.cmp_col_stage')) ?></dt><dd><?= esc($record['description_etape_plainte'] ?? '—') ?></dd></div>
                <div><dt><?= esc(lang('Backoffice.cmp_field_level')) ?></dt><dd><?= esc($record['desc_niveau_juridiction'] ?? '—') ?></dd></div>
                <div><dt><?= esc(lang('Backoffice.cmp_field_court')) ?></dt><dd><?= esc($record['nom_juridiction'] ?? '—') ?></dd></div>
            </dl>
        </article>
    </div>
</section>

<?= view('partials/complaint_detail_tabs', [
    'isPortal' => true, 'record' => $record, 'parcels' => $parcels,
    'complainants' => $complainants, 'defendants' => $defendants, 'witnesses' => $witnesses,
    'documents' => $documents, 'summons' => $summons, 'hearings' => $hearings,
    'verdicts' => $verdicts, 'appeals' => $appeals, 'transfers' => $transfers, 'history' => $history,
]) ?>

<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<link rel="stylesheet" href="<?= public_asset('assets/css/backoffice.css') ?>">
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= public_asset('assets/js/portal-complaint.js') ?>"></script>
<?= $this->endSection() ?>
