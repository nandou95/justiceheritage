<?= $this->extend('layouts/backoffice') ?>
<?= $this->section('content') ?>
<?= view('Modules\Administration\Views\partials\flash') ?>

<section class="bo-crud-head">
    <div>
        <p class="bo-crud-kicker"><?= esc(lang('Backoffice.nav_complaints')) ?></p>
        <h1><?= esc(lang('Backoffice.ct_title')) ?></h1>
        <p><?= esc(lang('Backoffice.ct_lead')) ?></p>
    </div>
    <?php if (can_access('backoffice/complaint-stages/create')): ?>
    <button class="btn btn-bo-primary" type="button" data-bs-toggle="modal" data-bs-target="#ctFormModal" data-ct-create>
        <i class="bi bi-plus-lg"></i> <?= esc(lang('Backoffice.ct_new')) ?>
    </button>
    <?php endif; ?>
</section>

<section class="bo-panel bo-crud-panel">
    <form class="bo-filters" method="get" action="<?= site_url('backoffice/complaint-types') ?>" data-live-filter-form>
        <?= view('partials/bo_filters_head', [
            'filters' => $filters, 'filterKeys' => ['status'],
            'resetUrl' => site_url('backoffice/complaint-types'), 'lead' => lang('Backoffice.filters_lead'),
        ]) ?>
        <div class="bo-filters-body">
            <div class="bo-filter-field">
                <label class="form-label"><?= esc(lang('Backoffice.filter_status')) ?></label>
                <select class="form-select" name="status">
                    <option value=""><?= esc(lang('Backoffice.filter_all')) ?></option>
                    <option value="true" <?= ($filters['status'] ?? '') === 'true' ? 'selected' : '' ?>><?= esc(lang('Backoffice.status_active')) ?></option>
                    <option value="false" <?= ($filters['status'] ?? '') === 'false' ? 'selected' : '' ?>><?= esc(lang('Backoffice.status_inactive')) ?></option>
                </select>
            </div>
        </div>
    </form>

    <div class="bo-table-toolbar">
        <label class="bo-table-search"><i class="bi bi-search"></i>
            <input type="search" class="form-control" id="ct-table-search" placeholder="<?= esc(lang('Backoffice.search_placeholder'), 'attr') ?>">
        </label>
    </div>
    <div class="table-responsive bo-table-wrap">
        <table class="table table-hover bo-table jh-datatable w-100" id="ct-table" data-page-length="10" data-dom="lrtip">
            <thead><tr>
                <th><?= esc(lang('Backoffice.ct_col_description')) ?></th>
                <th><?= esc(lang('Backoffice.ct_col_status')) ?></th>
                <th data-orderable="false" data-searchable="false"><?= esc(lang('Backoffice.col_actions')) ?></th>
            </tr></thead>
            <tbody>
            <?php foreach ($items as $row): ?>
                <tr>
                    <td><?= esc($row['description']) ?></td>
                    <td><span class="bo-status-pill <?= $row['is_active'] ? 'is-active' : 'is-inactive' ?>"><?= esc($row['status']) ?></span></td>
                    <td><div class="bo-action-group">
                        <?php if (can_access('backoffice/complaint-stages/edit')): ?>
                        <button class="btn btn-bo-icon" type="button" data-ct-edit data-id="<?= $row['id'] ?>"
                                data-description="<?= esc($row['description'], 'attr') ?>" title="<?= esc(lang('Backoffice.ct_action_edit'), 'attr') ?>">
                            <i class="bi bi-pencil-square"></i>
                        </button>
                        <?php endif; ?>
                        <?php if (can_access('backoffice/complaint-stages/toggle-status')): ?>
                        <form method="post" action="<?= site_url('backoffice/complaint-types/' . $row['id'] . '/toggle-status') ?>">
                            <?= csrf_field() ?>
                            <button class="btn btn-bo-icon <?= $row['is_active'] ? 'is-danger' : 'is-success' ?>" type="submit"
                                    title="<?= esc($row['is_active'] ? lang('Backoffice.ct_action_deactivate') : lang('Backoffice.ct_action_activate'), 'attr') ?>">
                                <i class="bi <?= $row['is_active'] ? 'bi-toggle-off' : 'bi-toggle-on' ?>"></i>
                            </button>
                        </form>
                        <?php endif; ?>
                    </div></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<div class="modal fade" id="ctFormModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <form method="post" id="ctForm"><?= csrf_field() ?>
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="ctFormTitle"><?= esc(lang('Backoffice.ct_new')) ?></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <label class="form-label" for="description_type_plainte"><?= esc(lang('Backoffice.ct_field_description')) ?> *</label>
                <input class="form-control" id="description_type_plainte" name="description_type_plainte" maxlength="255" required>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?= esc(lang('Backoffice.btn_cancel')) ?></button>
                <button type="submit" class="btn btn-bo-primary"><?= esc(lang('Backoffice.ct_save')) ?></button>
            </div>
        </form>
    </div></div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('ctForm');
  const title = document.getElementById('ctFormTitle');
  const input = document.getElementById('description_type_plainte');
  const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('ctFormModal'));
  document.querySelector('[data-ct-create]')?.addEventListener('click', () => {
    form.action = <?= json_encode(site_url('backoffice/complaint-types')) ?>;
    form.reset();
    title.textContent = <?= json_encode(lang('Backoffice.ct_new')) ?>;
  });
  document.querySelectorAll('[data-ct-edit]').forEach((button) => button.addEventListener('click', () => {
    form.action = <?= json_encode(site_url('backoffice/complaint-types')) ?> + '/' + button.dataset.id;
    input.value = button.dataset.description || '';
    title.textContent = <?= json_encode(lang('Backoffice.ct_edit_title')) ?>;
    modal.show();
  }));
  document.querySelector('select[name="status"]')?.addEventListener('change', (event) => event.target.form.submit());
});
</script>
<?= $this->endSection() ?>
