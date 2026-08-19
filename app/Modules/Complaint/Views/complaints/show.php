<?= $this->extend('layouts/backoffice') ?>
<?= $this->section('content') ?>
<?= view('Modules\Administration\Views\partials\flash') ?>

<section class="bo-crud-head">
    <div>
        <p class="bo-crud-kicker"><?= esc(lang('Backoffice.nav_complaints_list')) ?></p>
        <h1><?= esc(lang('Backoffice.cmp_details_title')) ?></h1>
        <p><code class="bo-route-code"><?= esc($record['numero_dossier'] ?? '') ?></code> — <?= esc($record['objet'] ?? '') ?></p>
    </div>
    <div class="bo-crud-head-actions">
        <a class="btn btn-bo-secondary" href="<?= site_url('backoffice/complaints') ?>"><i class="bi bi-arrow-left"></i> <?= esc(lang('Backoffice.cmp_back_list')) ?></a>
        <?php if (can_access('backoffice/complaints/edit')): ?>
        <a class="btn btn-bo-primary" href="<?= site_url('backoffice/complaints/' . (int) $record['plainte_id'] . '/edit') ?>"><i class="bi bi-pencil-square"></i> <?= esc(lang('Backoffice.cmp_action_edit')) ?></a>
        <?php endif; ?>
    </div>
</section>

<section class="bo-panel bo-crud-panel">
    <div class="bo-detail-grid">
        <article>
            <h2><?= esc(lang('Backoffice.cmp_section_general')) ?></h2>
            <dl class="bo-detail-list">
                <div><dt><?= esc(lang('Backoffice.cmp_col_case')) ?></dt><dd><?= esc($record['numero_dossier'] ?? '—') ?></dd></div>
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
    'isPortal' => false, 'record' => $record, 'parcels' => $parcels,
    'complainants' => $complainants, 'defendants' => $defendants, 'witnesses' => $witnesses,
    'documents' => $documents, 'summons' => $summons, 'hearings' => $hearings,
    'verdicts' => $verdicts, 'appeals' => $appeals, 'transfers' => $transfers, 'history' => $history,
]) ?>
<?= $this->endSection() ?>
