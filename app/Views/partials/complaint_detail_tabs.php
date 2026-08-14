<?php
/**
 * Shared, authorization-neutral complaint tabs. Controllers must authorize the
 * complaint before rendering this partial; file URLs re-authorize every request.
 *
 * @var bool $isPortal
 */
$isPortal = $isPortal ?? false;
$complaintId = (int) ($record['plainte_id'] ?? 0);
$routePrefix = $isPortal ? 'portal/complaints/' : 'backoffice/complaints/';
$fileUrl = static fn (string $kind, int $id, string $mode): string => site_url(
    $routePrefix . $complaintId . '/files/' . $kind . '/' . $id . '/' . $mode
);
$storedFileExists = static function (?string $relative): bool {
    $relative = ltrim(str_replace(['\\', "\0"], ['/', ''], (string) $relative), '/');
    if ($relative === '' || str_contains($relative, '..') || ! str_starts_with($relative, 'uploads/')) {
        return false;
    }

    return is_file(WRITEPATH . str_replace('/', DIRECTORY_SEPARATOR, $relative));
};
$actions = static function (string $kind, int $id, string $path) use ($fileUrl, $storedFileExists): string {
    if ($id < 1 || ! $storedFileExists($path)) {
        return '<span class="text-muted">—</span>';
    }

    return '<div class="cmp-file-actions">'
        . '<a class="btn btn-bo-icon" href="' . esc($fileUrl($kind, $id, 'view'), 'attr')
        . '" target="_blank" rel="noopener" data-bs-toggle="tooltip" title="'
        . esc(lang('Backoffice.cmp_file_view'), 'attr') . '" aria-label="'
        . esc(lang('Backoffice.cmp_file_view'), 'attr') . '"><i class="bi bi-eye"></i></a>'
        . '<a class="btn btn-bo-icon" href="' . esc($fileUrl($kind, $id, 'download'), 'attr')
        . '" data-bs-toggle="tooltip" title="' . esc(lang('Backoffice.cmp_file_download'), 'attr')
        . '" aria-label="' . esc(lang('Backoffice.cmp_file_download'), 'attr')
        . '"><i class="bi bi-download"></i></a></div>';
};
$personRows = static function (array $people) use ($actions): array {
    return array_map(static fn (array $r): array => [
        esc(trim(($r['prenom_personne'] ?? '') . ' ' . ($r['nom_personne'] ?? '')) ?: '—'),
        esc($r['numero_cni'] ?? '—'),
        esc(trim(($r['email'] ?? '') . ' / ' . ($r['telephone'] ?? ''), ' /') ?: '—'),
        $actions('person', (int) ($r['personne_id'] ?? 0), (string) ($r['upload_cni'] ?? '')),
    ], $people);
};

$tabs = [
    'parcels' => [
        'icon' => 'bi-geo-alt', 'title' => lang('Backoffice.cmp_section_parcels'), 'headers' => [
            lang('Backoffice.cmp_field_localisation'), lang('Backoffice.cmp_field_superficie'),
            lang('Backoffice.cmp_parcel_col_location'), lang('Backoffice.cmp_parcel_land_title'),
            lang('Backoffice.cmp_col_actions'),
        ],
        'rows' => array_map(static fn (array $r): array => [
            esc($r['localisation_parcelle'] ?? '—'),
            esc($r['superficie_maitre_carreau'] ?? '—'),
            esc(implode(' / ', array_filter([
                $r['province_name'] ?? null, $r['commune_name'] ?? null,
                $r['zone_name'] ?? null, $r['colline_name'] ?? null,
            ])) ?: '—'),
            esc(! empty($r['upload_titre_foncier']) ? basename((string) $r['upload_titre_foncier']) : '—'),
            $actions('parcel', (int) ($r['plainte_parcelle_id'] ?? 0), (string) ($r['upload_titre_foncier'] ?? '')),
        ], $parcels ?? []),
    ],
    'plaintiffs' => [
        'icon' => 'bi-person-check', 'title' => lang('Backoffice.cmp_field_complainants'),
        'headers' => [lang('Backoffice.people_col_name'), lang('Backoffice.people_col_cni'), lang('Backoffice.people_col_contact'), lang('Backoffice.cmp_col_actions')],
        'rows' => $personRows($complainants ?? []),
    ],
    'defendants' => [
        'icon' => 'bi-person-dash', 'title' => lang('Backoffice.cmp_field_defendants'),
        'headers' => [lang('Backoffice.people_col_name'), lang('Backoffice.people_col_cni'), lang('Backoffice.people_col_contact'), lang('Backoffice.cmp_col_actions')],
        'rows' => $personRows($defendants ?? []),
    ],
    'witnesses' => [
        'icon' => 'bi-people', 'title' => lang('Backoffice.cmp_field_witnesses'),
        'headers' => [lang('Backoffice.people_col_name'), lang('Backoffice.people_col_cni'), lang('Backoffice.people_col_contact'), lang('Backoffice.cmp_col_actions')],
        'rows' => $personRows($witnesses ?? []),
    ],
    'documents' => [
        'icon' => 'bi-paperclip', 'title' => lang('Backoffice.cmp_section_documents'),
        'headers' => [lang('Backoffice.dt_col_code'), lang('Backoffice.dt_col_description'), lang('Backoffice.cmp_col_filing'), lang('Backoffice.cmp_col_actions')],
        'rows' => array_map(static fn (array $r): array => [
            esc($r['code_type_document'] ?? '—'),
            esc($r['nom_fichier'] ?? ($r['libelle_type_document'] ?? '—')),
            esc($r['date_depot'] ?? '—'),
            $actions('document', (int) ($r['document_plainte_id'] ?? 0), (string) ($r['fichier_chemin_stockage'] ?? '')),
        ], $documents ?? []),
    ],
    'summons' => [
        'icon' => 'bi-envelope-paper', 'title' => lang('Backoffice.cmp_section_summons'),
        'headers' => [lang('Backoffice.cmp_col_filing'), lang('Backoffice.cmp_field_court'), lang('Backoffice.cmp_col_status'), lang('Backoffice.cmp_col_actions')],
        'rows' => array_map(static function (array $r) use ($isPortal): array {
            $id = (int) ($r['convocation_id'] ?? 0);
            $details = $isPortal
                ? '<button type="button" class="btn btn-bo-icon" data-bs-toggle="modal" data-bs-target="#cmp-summons-' . $id
                    . '" title="' . esc(lang('Backoffice.cmp_file_view'), 'attr') . '"><i class="bi bi-eye"></i></button>'
                : '<a class="btn btn-bo-icon" href="' . esc(site_url('backoffice/summons/' . $id), 'attr')
                    . '" title="' . esc(lang('Backoffice.cmp_file_view'), 'attr') . '"><i class="bi bi-eye"></i></a>';

            return [
                esc(trim(($r['emise_le'] ?? '') . ' / ' . ($r['date_audience'] ?? ''), ' /') ?: '—'),
                esc($r['nom_juridiction'] ?? ($r['lieu_audience'] ?? '—')),
                esc($r['description_statut_convocation'] ?? '—'),
                $id > 0 ? '<div class="cmp-file-actions">' . $details . '</div>' : '<span class="text-muted">—</span>',
            ];
        }, $summons ?? []),
    ],
    'hearings' => [
        'icon' => 'bi-calendar-event', 'title' => lang('Backoffice.cmp_section_hearings'),
        'headers' => [lang('Backoffice.cmp_col_filing'), lang('Backoffice.cmp_field_court'), lang('Backoffice.cmp_col_status')],
        'rows' => array_map(static fn (array $r): array => [
            esc(trim(($r['date_audience'] ?? '') . ' ' . ($r['heure_audience'] ?? '')) ?: '—'),
            esc($r['nom_juridiction'] ?? ($r['lieu_audience'] ?? '—')),
            esc($r['description_statut_audience'] ?? '—'),
        ], $hearings ?? []),
    ],
    'verdicts' => [
        'icon' => 'bi-hammer', 'title' => lang('Backoffice.cmp_section_verdicts'),
        'headers' => [lang('Backoffice.cmp_col_filing'), lang('Backoffice.cmp_field_court'), lang('Backoffice.cmp_field_description'), lang('Backoffice.cmp_col_actions')],
        'rows' => array_map(static fn (array $r): array => [
            esc($r['date_verdict'] ?? '—'),
            esc($r['nom_juridiction'] ?? '—'),
            esc($r['resume'] ?? ($r['description_type_verdict'] ?? '—')),
            $actions(
                'verdict',
                (int) ($r['verdict_id'] ?? 0),
                ($r['can_access_document'] ?? true) ? (string) ($r['upload_rapport_verdict'] ?? '') : ''
            ),
        ], $verdicts ?? []),
    ],
    'appeals' => [
        'icon' => 'bi-arrow-repeat', 'title' => lang('Backoffice.cmp_section_appeals'),
        'headers' => [lang('Backoffice.cmp_col_filing'), lang('Backoffice.cmp_field_level'), lang('Backoffice.cmp_col_case'), lang('Backoffice.cmp_col_actions')],
        'rows' => array_map(static fn (array $r): array => [
            esc($r['date_recours'] ?? '—'),
            esc($r['desc_niveau_juridiction'] ?? '—'),
            esc($r['nouvelle_plainte_numero'] ?? '—'),
            $actions(
                'appeal',
                (int) ($r['recours_id'] ?? 0),
                ($r['can_access_document'] ?? true) ? (string) ($r['appeal_document_path'] ?? '') : ''
            ),
        ], $appeals ?? []),
    ],
    'transfers' => [
        'icon' => 'bi-box-arrow-right', 'title' => lang('Backoffice.cmp_section_transfers'),
        'headers' => [lang('Backoffice.cmp_col_filing'), lang('Backoffice.cmp_field_court'), lang('Backoffice.cmp_col_case')],
        'rows' => array_map(static fn (array $r): array => [
            esc($r['date_transfert'] ?? '—'),
            esc(trim(($r['juridiction_source'] ?? '') . ' → ' . ($r['juridiction_dest'] ?? ''), ' →') ?: '—'),
            esc($r['numero_dossier_dest'] ?? '—'),
        ], $transfers ?? []),
    ],
    'history' => [
        'icon' => 'bi-clock-history', 'title' => lang('Backoffice.cmp_section_history'),
        'headers' => [lang('Backoffice.cmp_col_filing'), lang('Backoffice.cmp_history_action'), lang('Backoffice.cmp_history_source')],
        'rows' => array_map(static fn (array $r): array => [
            esc($r['created_at'] ?? ($r['date_evenement'] ?? '—')),
            esc($r['action'] ?? ($r['description_etape_plainte'] ?? '—')),
            esc($r['table_cible'] ?? ($r['description_statut_plainte'] ?? '—')),
        ], $history ?? []),
    ],
];
?>

<section class="bo-panel bo-crud-panel mt-3 cmp-tabs-card">
    <nav class="cmp-tabs-nav" role="tablist" aria-label="<?= esc(lang('Backoffice.cmp_details_tabs'), 'attr') ?>">
        <?php $first = true; foreach ($tabs as $key => $tab): ?>
            <button class="cmp-tab-button <?= $first ? 'active' : '' ?>" id="cmp-tab-<?= esc($key) ?>"
                    data-bs-toggle="tab" data-bs-target="#cmp-panel-<?= esc($key) ?>" type="button"
                    role="tab" aria-controls="cmp-panel-<?= esc($key) ?>" aria-selected="<?= $first ? 'true' : 'false' ?>">
                <i class="bi <?= esc($tab['icon']) ?>"></i>
                <span><?= esc($tab['title']) ?></span>
                <span class="cmp-tab-count"><?= count($tab['rows']) ?></span>
            </button>
        <?php $first = false; endforeach; ?>
    </nav>

    <div class="tab-content cmp-tab-content">
        <?php $first = true; foreach ($tabs as $key => $tab): ?>
            <div class="tab-pane fade <?= $first ? 'show active' : '' ?>" id="cmp-panel-<?= esc($key) ?>"
                 role="tabpanel" aria-labelledby="cmp-tab-<?= esc($key) ?>" tabindex="0">
                <div class="cmp-tab-heading">
                    <h2><?= esc($tab['title']) ?></h2>
                    <span><?= count($tab['rows']) ?></span>
                </div>
                <div class="table-responsive bo-table-wrap">
                    <table class="table table-hover bo-table jh-table align-middle mb-0">
                        <thead><tr><?php foreach ($tab['headers'] as $header): ?><th><?= esc($header) ?></th><?php endforeach; ?></tr></thead>
                        <tbody>
                        <?php if ($tab['rows'] === []): ?>
                            <tr><td colspan="<?= count($tab['headers']) ?>" class="cmp-empty"><?= esc(lang('Backoffice.cmp_tab_empty')) ?></td></tr>
                        <?php else: ?>
                            <?php foreach ($tab['rows'] as $row): ?>
                                <tr><?php foreach ($row as $cell): ?><td><?= $cell ?></td><?php endforeach; ?></tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php $first = false; endforeach; ?>
    </div>
</section>

<?php if ($isPortal): foreach ($summons ?? [] as $item):
    $summonsId = (int) ($item['convocation_id'] ?? 0);
    if ($summonsId < 1) {
        continue;
    }
?>
<div class="modal fade" id="cmp-summons-<?= $summonsId ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5"><?= esc(lang('Backoffice.cmp_summons_details')) ?></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= esc(lang('Backoffice.cmp_close'), 'attr') ?>"></button>
            </div>
            <div class="modal-body">
                <dl class="bo-detail-list">
                    <div><dt><?= esc(lang('Backoffice.cmp_col_filing')) ?></dt><dd><?= esc($item['emise_le'] ?? '—') ?></dd></div>
                    <div><dt><?= esc(lang('Backoffice.sum_field_hearing_date')) ?></dt><dd><?= esc(trim(($item['date_audience'] ?? '') . ' ' . ($item['heure_audience'] ?? '')) ?: '—') ?></dd></div>
                    <div><dt><?= esc(lang('Backoffice.cmp_field_court')) ?></dt><dd><?= esc($item['nom_juridiction'] ?? '—') ?></dd></div>
                    <div><dt><?= esc(lang('Backoffice.sum_field_venue')) ?></dt><dd><?= esc($item['lieu_audience'] ?? '—') ?></dd></div>
                    <div><dt><?= esc(lang('Backoffice.cmp_col_status')) ?></dt><dd><?= esc($item['description_statut_convocation'] ?? '—') ?></dd></div>
                    <div><dt><?= esc(lang('Backoffice.sum_field_observations')) ?></dt><dd><?= esc($item['observations'] ?? '—') ?></dd></div>
                </dl>
            </div>
        </div>
    </div>
</div>
<?php endforeach; endif; ?>

<script>
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => bootstrap.Tooltip.getOrCreateInstance(el));
  const trigger = document.querySelector('.cmp-tabs-nav [data-bs-toggle="tab"]');
  if (!trigger) return;
  const hash = window.location.hash;
  const hashTrigger = hash
    ? [...document.querySelectorAll('.cmp-tab-button')].find((button) => button.dataset.bsTarget === hash)
    : null;
  if (hashTrigger) bootstrap.Tab.getOrCreateInstance(hashTrigger).show();
  document.querySelectorAll('.cmp-tab-button').forEach((button) => {
    button.addEventListener('shown.bs.tab', () => history.replaceState(null, '', button.dataset.bsTarget));
  });
});
</script>
