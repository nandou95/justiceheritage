<?= $this->extend('layouts/portal') ?>
<?= $this->section('content') ?>
<?= view('Modules\Administration\Views\partials\flash') ?>

<?php
$items     = $items ?? [];
$filters   = $filters ?? [];
$listStats = $listStats ?? [];
?>

<section class="jh-new-hero">
    <div class="jh-new-hero-main">
        <p class="jh-new-kicker"><?= esc(lang('Portal.nav_complaints')) ?></p>
        <h1><?= esc(lang('Portal.list_h1')) ?></h1>
        <p><?= esc(lang('Portal.list_lead')) ?></p>
    </div>
    <a class="btn btn-jh-primary" href="<?= site_url('portal/complaints/new') ?>">
        <i class="bi bi-plus-lg" aria-hidden="true"></i> <?= esc(lang('Portal.list_new')) ?>
    </a>
</section>

<?= view('Modules\Complainant\Views\partials\list_stats', [
    'listStats' => $listStats,
]) ?>

<section class="jh-portal-panel bo-crud-panel bo-panel">
    <form class="bo-filters" method="get" action="<?= site_url('portal/complaints') ?>" id="portal-cmp-list-filters" data-portal-cmp-filters
          data-api-communes="<?= esc(site_url('api/communes'), 'attr') ?>"
          data-api-jurisdictions="<?= esc(site_url('portal/api/court-jurisdictions'), 'attr') ?>"
          data-api-statuses="<?= esc(site_url('portal/api/complaint-statuses'), 'attr') ?>">
        <?= view('partials/bo_filters_head', [
            'filters'    => $filters,
            'filterKeys' => ['type_plainte_id', 'province_id', 'commune_id', 'niveau_juridiction_id', 'juridiction_id', 'statut_plainte_id', 'date_depot'],
            'resetUrl'   => site_url('portal/complaints'),
            'lead'       => lang('Portal.list_filters_lead'),
        ]) ?>
        <div class="bo-filters-body">
            <div class="bo-filter-group">
                <p class="bo-filter-group-title"><i class="bi bi-geo-alt" aria-hidden="true"></i> <?= esc(lang('Backoffice.filter_group_location')) ?></p>
                <div class="bo-filter-fields">
                    <div class="bo-filter-field">
                        <label class="form-label" for="cmp_filter_type"><?= esc(lang('Backoffice.cmp_field_type')) ?></label>
                        <select class="form-select" id="cmp_filter_type" name="type_plainte_id">
                            <option value=""><?= esc(lang('Backoffice.filter_all')) ?></option>
                            <?php foreach ($complaintTypes as $opt): ?><option value="<?= esc($opt['id']) ?>" <?= (string) ($filters['type_plainte_id'] ?? '') === (string) $opt['id'] ? 'selected' : '' ?>><?= esc($opt['label']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="bo-filter-field">
                        <label class="form-label" for="cmp_filter_province"><?= esc(lang('Backoffice.filter_province')) ?></label>
                        <select class="form-select" id="cmp_filter_province" name="province_id" data-filter="province">
                            <option value=""><?= esc(lang('Backoffice.filter_all')) ?></option>
                            <?php foreach ($provinces as $opt): ?>
                                <option value="<?= esc($opt['id']) ?>" <?= (string) ($filters['province_id'] ?? '') === (string) $opt['id'] ? 'selected' : '' ?>><?= esc($opt['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="bo-filter-field">
                        <label class="form-label" for="cmp_filter_commune"><?= esc(lang('Backoffice.filter_commune')) ?></label>
                        <select class="form-select" id="cmp_filter_commune" name="commune_id" data-filter="commune">
                            <option value=""><?= esc(lang('Backoffice.filter_all')) ?></option>
                            <?php foreach ($communes as $opt): ?>
                                <option value="<?= esc($opt['id']) ?>" <?= (string) ($filters['commune_id'] ?? '') === (string) $opt['id'] ? 'selected' : '' ?>><?= esc($opt['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <div class="bo-filter-group">
                <p class="bo-filter-group-title"><i class="bi bi-building" aria-hidden="true"></i> <?= esc(lang('Backoffice.filter_group_court')) ?></p>
                <div class="bo-filter-fields">
                    <div class="bo-filter-field">
                        <label class="form-label" for="cmp_filter_niveau"><?= esc(lang('Backoffice.filter_jurisdiction_level')) ?></label>
                        <select class="form-select" id="cmp_filter_niveau" name="niveau_juridiction_id" data-filter="niveau">
                            <option value=""><?= esc(lang('Backoffice.filter_all')) ?></option>
                            <?php foreach ($levels as $opt): ?>
                                <option value="<?= esc($opt['id']) ?>" <?= (string) ($filters['niveau_juridiction_id'] ?? '') === (string) $opt['id'] ? 'selected' : '' ?>><?= esc($opt['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="bo-filter-field">
                        <label class="form-label" for="cmp_filter_juridiction"><?= esc(lang('Backoffice.filter_court_jurisdiction')) ?></label>
                        <select class="form-select" id="cmp_filter_juridiction" name="juridiction_id" data-filter="juridiction">
                            <option value=""><?= esc(lang('Backoffice.filter_all')) ?></option>
                            <?php foreach ($jurisdictions as $opt): ?>
                                <option value="<?= esc($opt['id']) ?>" <?= (string) ($filters['juridiction_id'] ?? '') === (string) $opt['id'] ? 'selected' : '' ?>><?= esc($opt['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <div class="bo-filter-group">
                <p class="bo-filter-group-title"><i class="bi bi-folder2-open" aria-hidden="true"></i> <?= esc(lang('Backoffice.filter_group_case')) ?></p>
                <div class="bo-filter-fields">
                    <div class="bo-filter-field">
                        <label class="form-label" for="cmp_filter_status"><?= esc(lang('Backoffice.cmp_filter_status')) ?></label>
                        <select class="form-select" id="cmp_filter_status" name="statut_plainte_id" data-filter="status">
                            <option value=""><?= esc(lang('Backoffice.filter_all')) ?></option>
                            <?php foreach ($statuses as $opt): ?>
                                <option value="<?= esc($opt['id']) ?>" <?= (string) ($filters['statut_plainte_id'] ?? '') === (string) $opt['id'] ? 'selected' : '' ?>><?= esc($opt['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="bo-filter-field">
                        <label class="form-label" for="cmp_filter_filing"><?= esc(lang('Backoffice.cmp_filter_filing')) ?></label>
                        <input class="form-control" type="date" id="cmp_filter_filing" name="date_depot" value="<?= esc($filters['date_depot'] ?? '') ?>">
                    </div>
                </div>
            </div>
        </div>
    </form>

    <div class="bo-table-toolbar">
        <label class="bo-table-search"><i class="bi bi-search"></i>
            <input type="search" class="form-control" name="q" id="portal-cmp-table-search" form="portal-cmp-list-filters" value="<?= esc($pager['q'] ?? '') ?>" placeholder="<?= esc(lang('Portal.list_search_placeholder'), 'attr') ?>" autocomplete="off">
        </label>
    </div>

    <div class="bo-table-wrap">
        <div class="table-responsive">
        <table class="table table-hover bo-table jh-table jh-datatable w-100" id="portal-cmp-table"
               data-server-page="1" data-page-length="10" data-order-col="5" data-order-dir="desc" data-searching="false"
               data-empty-table="<?= esc(lang('Portal.list_empty_message')) ?>"
               data-zero-records="<?= esc(lang('Portal.list_empty_message')) ?>">
            <thead>
                <tr>
                    <th><?= esc(lang('Portal.list_ref')) ?></th>
                    <th><?= esc(lang('Portal.list_subject')) ?></th>
                    <th><?= esc(lang('Backoffice.cmp_field_type')) ?></th>
                    <th><?= esc(lang('Portal.list_col_people')) ?></th>
                    <th><?= esc(lang('Portal.list_col_parcels')) ?></th>
                    <th><?= esc(lang('Portal.list_jurisdiction')) ?></th>
                    <th><?= esc(lang('Portal.list_filed')) ?></th>
                    <th><?= esc(lang('Portal.col_complaint_stage')) ?></th>
                    <th><?= esc(lang('Portal.col_complaint_status')) ?></th>
                    <th data-orderable="false" data-searchable="false"><?= esc(lang('Portal.list_actions')) ?></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($items as $row): ?>
                <tr>
                    <td>
                        <a class="jh-case-ref" href="<?= site_url('portal/complaints/' . (int) $row['id']) ?>">
                            <?= esc($row['case_number'] !== '' ? $row['case_number'] : ('#' . $row['id'])) ?>
                        </a>
                    </td>
                    <td><?= esc($row['subject']) ?></td>
                    <td><?= esc($row['complaint_type']) ?></td>
                    <td><?= (int) $row['people_count'] ?></td>
                    <td><?= (int) $row['parcels_count'] ?></td>
                    <td><?= esc($row['court']) ?></td>
                    <td><?= esc($row['filing_date']) ?></td>
                    <td><span class="jh-stage-badge"><?= esc($row['stage']) ?></span></td>
                    <td><span class="jh-status"><?= esc($row['status']) ?></span></td>
                    <td>
                        <a class="jh-action-btn" href="<?= site_url('portal/complaints/' . (int) $row['id']) ?>"
                           data-bs-toggle="tooltip" title="<?= esc(lang('Portal.list_open'), 'attr') ?>"
                           aria-label="<?= esc(lang('Portal.list_open')) ?>">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.5-6.5 9.5-6.5S21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z" fill="none" stroke="currentColor" stroke-width="1.7"/><circle cx="12" cy="12" r="2.6" fill="none" stroke="currentColor" stroke-width="1.7"/></svg>
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?= view('partials/bo_pager', ['pager' => $pager ?? []]) ?>
    </div>
</section>

<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<link rel="stylesheet" href="<?= public_asset('assets/css/backoffice.css') ?>">
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= public_asset('assets/js/portal-complaint.js') ?>"></script>
<?= $this->endSection() ?>
