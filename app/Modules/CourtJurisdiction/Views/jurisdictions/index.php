<?= $this->extend('layouts/backoffice') ?>
<?= $this->section('content') ?>
<?= view('Modules\Administration\Views\partials\flash') ?>

<section class="bo-crud-head">
    <div>
        <p class="bo-crud-kicker"><?= esc(lang('Backoffice.nav_court_jurisdiction')) ?></p>
        <h1><?= esc(lang('Backoffice.cj_title')) ?></h1>
        <p><?= esc(lang('Backoffice.cj_lead')) ?></p>
    </div>
    <?php if (can_access('backoffice/court-jurisdictions/create')): ?>
    <a class="btn btn-bo-primary" href="<?= site_url('backoffice/court-jurisdictions/create') ?>">
        <i class="bi bi-plus-lg" aria-hidden="true"></i> <?= esc(lang('Backoffice.cj_new')) ?>
    </a>
    <?php endif; ?>
</section>

<section class="bo-panel bo-crud-panel">
    <form class="bo-filters" method="get" action="<?= site_url('backoffice/court-jurisdictions') ?>" data-bo-cj-filters
          data-api-communes="<?= esc(site_url('api/communes'), 'attr') ?>">
        <?= view('partials/bo_filters_head', [
            'filters' => $filters,
            'filterKeys' => ['province_id', 'commune_id', 'niveau_juridiction_id', 'status'],
            'resetUrl' => site_url('backoffice/court-jurisdictions'),
            'lead' => lang('Backoffice.filters_lead'),
        ]) ?>
        <div class="bo-filters-body">
            <div class="bo-filter-group">
                <p class="bo-filter-group-title"><i class="bi bi-geo-alt" aria-hidden="true"></i> <?= esc(lang('Backoffice.filter_group_location')) ?></p>
                <div class="bo-filter-fields">
                    <div class="bo-filter-field">
                        <label class="form-label" for="f_province"><?= esc(lang('Backoffice.filter_province')) ?></label>
                        <select class="form-select" id="f_province" name="province_id" data-filter="province">
                            <option value=""><?= esc(lang('Backoffice.filter_all')) ?></option>
                            <?php foreach ($provinces as $opt): ?>
                                <option value="<?= esc($opt['id']) ?>" <?= (string) ($filters['province_id'] ?? '') === (string) $opt['id'] ? 'selected' : '' ?>><?= esc($opt['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="bo-filter-field">
                        <label class="form-label" for="f_commune"><?= esc(lang('Backoffice.filter_commune')) ?></label>
                        <select class="form-select" id="f_commune" name="commune_id" data-filter="commune">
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
                        <label class="form-label" for="f_niveau"><?= esc(lang('Backoffice.filter_jurisdiction_level')) ?></label>
                        <select class="form-select" id="f_niveau" name="niveau_juridiction_id">
                            <option value=""><?= esc(lang('Backoffice.filter_all')) ?></option>
                            <?php foreach ($niveaux as $opt): ?>
                                <option value="<?= esc($opt['id']) ?>" <?= (string) ($filters['niveau_juridiction_id'] ?? '') === (string) $opt['id'] ? 'selected' : '' ?>><?= esc($opt['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
            <div class="bo-filter-group">
                <p class="bo-filter-group-title"><i class="bi bi-toggle2-on" aria-hidden="true"></i> <?= esc(lang('Backoffice.filter_group_status')) ?></p>
                <div class="bo-filter-fields">
                    <div class="bo-filter-field">
                        <label class="form-label" for="f_status"><?= esc(lang('Backoffice.filter_status')) ?></label>
                        <select class="form-select" id="f_status" name="status">
                            <option value=""><?= esc(lang('Backoffice.filter_all')) ?></option>
                            <option value="true" <?= ($filters['status'] ?? '') === 'true' || ($filters['status'] ?? '') === '1' ? 'selected' : '' ?>><?= esc(lang('Backoffice.status_active')) ?></option>
                            <option value="false" <?= ($filters['status'] ?? '') === 'false' || ($filters['status'] ?? '') === '0' ? 'selected' : '' ?>><?= esc(lang('Backoffice.status_inactive')) ?></option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <div class="bo-table-toolbar">
        <label class="bo-table-search">
            <i class="bi bi-search" aria-hidden="true"></i>
            <input type="search" class="form-control" name="q" id="cj-table-search" value="<?= esc($pager['q'] ?? '') ?>" placeholder="<?= esc(lang('Backoffice.search_placeholder'), 'attr') ?>" autocomplete="off">
        </label>
    </div>

    <div class="bo-table-wrap">
        <div class="table-responsive">
        <table class="table table-hover bo-table jh-datatable w-100" id="cj-table" data-server-page="1" data-page-length="10" data-order-col="1" data-order-dir="asc" data-dom="t">
            <thead>
                <tr>
                    <th><?= esc(lang('Backoffice.cj_col_code')) ?></th>
                    <th><?= esc(lang('Backoffice.cj_col_name')) ?></th>
                    <th><?= esc(lang('Backoffice.cj_col_level')) ?></th>
                    <th><?= esc(lang('Backoffice.cj_col_contact')) ?></th>
                    <th><?= esc(lang('Backoffice.cj_col_address')) ?></th>
                    <th><?= esc(lang('Backoffice.cj_col_status')) ?></th>
                    <th data-orderable="false" data-searchable="false"><?= esc(lang('Backoffice.col_actions')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $row): ?>
                    <tr>
                        <td><code class="bo-route-code"><?= esc($row['code']) ?></code></td>
                        <td><?= esc($row['name']) ?></td>
                        <td><?= esc($row['level']) ?></td>
                        <td>
                            <div class="bo-contact-cell">
                                <span><?= esc($row['email']) ?></span>
                                <small><?= esc($row['phone']) ?></small>
                            </div>
                        </td>
                        <td><?= esc($row['address']) ?></td>
                        <td><span class="bo-status-pill <?= $row['is_active'] ? 'is-active' : 'is-inactive' ?>"><?= esc($row['status']) ?></span></td>
                        <td>
                            <div class="bo-action-group">
                                <?php if (can_access('backoffice/court-jurisdictions/edit')): ?>
                                <a class="btn btn-bo-icon" href="<?= site_url('backoffice/court-jurisdictions/' . $row['id'] . '/edit') ?>" data-bs-toggle="tooltip" title="<?= esc(lang('Backoffice.cj_action_edit'), 'attr') ?>"><i class="bi bi-pencil-square"></i></a>
                                <?php endif; ?>
                                <?php if (can_access('backoffice/court-jurisdictions/toggle-status')): ?>
                                <button class="btn btn-bo-icon <?= $row['is_active'] ? 'is-danger' : 'is-success' ?>" type="button" data-bo-toggle-cj data-id="<?= esc($row['id']) ?>" data-name="<?= esc($row['name'], 'attr') ?>" data-activate="<?= $row['is_active'] ? '0' : '1' ?>" data-bs-toggle="tooltip" title="<?= esc($row['is_active'] ? lang('Backoffice.cj_action_deactivate') : lang('Backoffice.cj_action_activate'), 'attr') ?>">
                                    <i class="bi <?= $row['is_active'] ? 'bi-toggle-off' : 'bi-toggle-on' ?>"></i>
                                </button>
                                <?php endif; ?>
                                <?php if (can_access('backoffice/court-jurisdictions/show')): ?>
                                <a class="btn btn-bo-icon" href="<?= site_url('backoffice/court-jurisdictions/' . $row['id']) ?>" data-bs-toggle="tooltip" title="<?= esc(lang('Backoffice.cj_action_view'), 'attr') ?>"><i class="bi bi-eye"></i></a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?= view('partials/bo_pager', ['pager' => $pager ?? []]) ?>
    </div>
</section>

<div class="modal fade" id="cjStatusModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <form method="post" id="cjStatusForm"><?= csrf_field() ?>
            <div class="modal-header"><h2 class="modal-title fs-5" id="cjStatusModalTitle"></h2><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body"><p class="mb-0" id="cjStatusModalMessage"></p></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?= esc(lang('Backoffice.btn_cancel')) ?></button>
                <button type="submit" class="btn" id="cjStatusModalConfirm"></button>
            </div>
        </form>
    </div></div>
</div>
<script>
window.JH_CJ_I18N = {
    activateTitle: <?= json_encode(lang('Backoffice.cj_activate_title')) ?>,
    activateMessage: <?= json_encode(lang('Backoffice.cj_activate_message')) ?>,
    activateBtn: <?= json_encode(lang('Backoffice.cj_activate_btn')) ?>,
    deactivateTitle: <?= json_encode(lang('Backoffice.cj_deactivate_title')) ?>,
    deactivateMessage: <?= json_encode(lang('Backoffice.cj_deactivate_message')) ?>,
    deactivateBtn: <?= json_encode(lang('Backoffice.cj_deactivate_btn')) ?>,
    toggleUrl: <?= json_encode(site_url('backoffice/court-jurisdictions/__ID__/toggle-status')) ?>
};
</script>
<?= $this->endSection() ?>
