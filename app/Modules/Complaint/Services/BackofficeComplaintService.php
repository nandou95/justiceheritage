<?php

namespace Modules\Complaint\Services;

use App\Libraries\ListPager;
use CodeIgniter\HTTP\Files\UploadedFile;
use Modules\Administration\Models\AuditLogModel;
use Modules\AuditLog\Models\AuditLogPersonneModel;
use Modules\Complaint\Models\ConfigurationEtapePlainteModel;
use Modules\Complaint\Models\DocumentPlainteModel;
use Modules\Complaint\Models\EtapePlainteModel;
use Modules\Complaint\Models\HistoriquePlainteModel;
use Modules\Complaint\Models\PlainteModel;
use Modules\Complaint\Models\PlainteParcelleModel;
use Modules\Complaint\Models\PlainteRolePersonneModel;
use Modules\Complaint\Models\RolePersonneModel;
use Modules\Complaint\Models\StatutPlainteModel;
use Modules\Complaint\Models\TypeDocumentModel;
use Modules\Complaint\Models\TypePlainteModel;
use Modules\CourtJurisdiction\Models\JuridictionModel;
use Modules\CourtJurisdiction\Models\ConfigurationJuridictionModel;
use Modules\CourtJurisdiction\Models\NiveauJuridictionModel;
use Modules\Notification\Models\NotificationPersonneModel;
use Modules\People\Models\PersonneModel;

class BackofficeComplaintService
{
    private const DOC_MAX_KB = 10240;
    private const DOC_EXTS   = ['pdf', 'jpg', 'jpeg', 'png'];

    /** Initial filing workflow keys used when creating a complaint. */
    private const FILING_STAGE_ID  = 1;
    private const FILING_ACTION_ID = 1;
    private const FILING_STATUS_ID = 1;

    private PlainteModel $plaintes;
    private PlainteParcelleModel $parcelles;
    private PlainteRolePersonneModel $roles;
    private DocumentPlainteModel $documents;
    private EtapePlainteModel $stages;
    private StatutPlainteModel $statuses;
    private TypeDocumentModel $docTypes;
    private RolePersonneModel $roleTypes;
    private JuridictionModel $courts;
    private NiveauJuridictionModel $levels;
    private PersonneModel $people;
    private AuditLogModel $audit;
    private ConfigurationEtapePlainteModel $stageConfig;
    private HistoriquePlainteModel $history;
    private AuditLogPersonneModel $personAudit;
    private NotificationPersonneModel $personNotifications;
    private TypePlainteModel $complaintTypes;
    private ConfigurationJuridictionModel $courtConfigs;

    public function __construct()
    {
        $this->plaintes    = new PlainteModel();
        $this->parcelles   = new PlainteParcelleModel();
        $this->roles       = new PlainteRolePersonneModel();
        $this->documents   = new DocumentPlainteModel();
        $this->stages      = new EtapePlainteModel();
        $this->statuses    = new StatutPlainteModel();
        $this->docTypes    = new TypeDocumentModel();
        $this->roleTypes   = new RolePersonneModel();
        $this->courts      = new JuridictionModel();
        $this->levels      = new NiveauJuridictionModel();
        $this->people      = new PersonneModel();
        $this->audit       = new AuditLogModel();
        $this->stageConfig = new ConfigurationEtapePlainteModel();
        $this->history     = new HistoriquePlainteModel();
        $this->personAudit = new AuditLogPersonneModel();
        $this->personNotifications = new NotificationPersonneModel();
        $this->complaintTypes = new TypePlainteModel();
        $this->courtConfigs = new ConfigurationJuridictionModel();
    }

    /**
     * @param array<string, mixed> $query
     * @return array{items:list<array<string, mixed>>,total:int,page:int,per_page:int,pages:int,q:string}
     */
    public function list(array $query = []): array
    {
        try {
            $page = $this->plaintes->listForBackoffice([
                'province_id'           => ! empty($query['province_id']) ? (int) $query['province_id'] : null,
                'commune_id'            => ! empty($query['commune_id']) ? (int) $query['commune_id'] : null,
                'niveau_juridiction_id' => ! empty($query['niveau_juridiction_id']) ? (int) $query['niveau_juridiction_id'] : null,
                'juridiction_id'        => ! empty($query['juridiction_id']) ? (int) $query['juridiction_id'] : null,
                'statut_plainte_id'     => ! empty($query['statut_plainte_id']) ? (int) $query['statut_plainte_id'] : null,
                'type_plainte_id'       => ! empty($query['type_plainte_id']) ? (int) $query['type_plainte_id'] : null,
                'date_depot'            => ! empty($query['date_depot']) ? (string) $query['date_depot'] : null,
                'personne_id'           => ! empty($query['personne_id']) ? (int) $query['personne_id'] : null,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Failed to list complaints: {message}', ['message' => $e->getMessage()]);

            return ListPager::empty();
        }

        return ListPager::mapItems($page, static function (array $row): array {
            $level = $row['desc_niveau_juridiction'] ?? '';
            $court = $row['nom_juridiction'] ?? '';

            return [
                'id'           => (int) $row['plainte_id'],
                'case_number'  => $row['numero_dossier'] ?? '',
                'subject'      => $row['objet'] ?? '',
                'complaint_type' => $row['description_type_plainte'] ?? '—',
                'people_count' => (int) ($row['people_count'] ?? 0),
                'parcels_count'=> (int) ($row['parcels_count'] ?? 0),
                'court'        => trim(($level ? $level . ' / ' : '') . $court, ' /'),
                'filing_date'  => $row['date_depot'] ?? '',
                'stage'        => $row['description_etape_plainte'] ?? '—',
                'status'       => $row['description_statut_plainte'] ?? '—',
            ];
        });
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        try {
            $row = $this->plaintes->findForBackoffice($id);
        } catch (\Throwable $e) {
            return null;
        }

        return $row ?: null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function details(int $id): ?array
    {
        $record = $this->find($id);
        if (! $record) {
            return null;
        }

        $witnessId = $this->roleTypes->findWitnessId();

        return [
            'record'     => $record,
            'parcels'    => $this->safe(fn () => $this->parcelles->listByPlainte($id)),
            'complainants' => $this->safe(fn () => $this->roles->listByPlainte($id, RolePersonneModel::ROLE_PLAIGNANT)),
            'defendants' => $this->safe(fn () => $this->roles->listByPlainte($id, RolePersonneModel::ROLE_DEFENDANT)),
            'witnesses'  => $witnessId ? $this->safe(fn () => $this->roles->listByPlainte($id, $witnessId)) : [],
            'documents'  => $this->safe(fn () => $this->documents->listByPlainte($id)),
            'summons'    => $this->safe(fn () => $this->plaintes->relatedSummons($id)),
            'hearings'   => $this->safe(fn () => $this->plaintes->relatedHearings($id)),
            'verdicts'   => $this->safe(fn () => $this->plaintes->relatedVerdicts($id)),
            'appeals'    => $this->safe(fn () => $this->plaintes->relatedAppeals($id)),
            'transfers'  => $this->safe(fn () => $this->plaintes->relatedTransfers($id)),
            'history'    => $this->safe(fn () => $this->plaintes->workflowHistory($id)),
        ];
    }

    public function personneCanAccess(int $plainteId, int $personneId): bool
    {
        return $this->roles->isPersonneLinked($plainteId, $personneId);
    }

    /**
     * Portal details: returns null when the person is not a party on the complaint.
     *
     * @return array<string, mixed>|null
     */
    public function detailsForPortal(int $id, int $personneId): ?array
    {
        if (! $this->personneCanAccess($id, $personneId)) {
            return null;
        }

        return $this->details($id);
    }

    /**
     * @param array<string, mixed> $input
     * @param array<string, list<UploadedFile|null>> $filesByType
     * @param array{source?:string,personne_id?:int|null} $context
     * @param array<int, UploadedFile|null> $parcelFiles
     * @return array{ok:bool,errors?:list<string>,id?:int,numero?:string}
     */
    public function create(array $input, array $filesByType = [], array $context = [], array $parcelFiles = []): array
    {
        $source     = ($context['source'] ?? 'backoffice') === 'portal' ? 'portal' : 'backoffice';
        $fromPortal = $source === 'portal';
        $personneId = isset($context['personne_id']) ? (int) $context['personne_id'] : 0;

        if ($fromPortal && $personneId > 0) {
            $complainants = $this->ids($input['complainant_ids'] ?? []);
            if (! in_array($personneId, $complainants, true)) {
                $complainants[] = $personneId;
            }
            $input['complainant_ids'] = $complainants;
        }

        $errors = $this->validate($input, $filesByType, true, ! $fromPortal);
        if ($errors) {
            return ['ok' => false, 'errors' => $errors];
        }

        $niveauId = (int) $input['niveau_juridiction_id'];
        $typeId   = (int) $input['type_plainte_id'];
        $statusId = self::FILING_STATUS_ID;
        $stageId  = $this->stageConfig->findInitialNextStageId($typeId, self::FILING_ACTION_ID, $niveauId);

        if (! $stageId) {
            return ['ok' => false, 'errors' => [lang('Backoffice.cmp_err_stage_config')]];
        }

        $status = $this->statuses->find($statusId);
        $stage  = $this->stages->find($stageId);
        if (! $status || ! $stage) {
            return ['ok' => false, 'errors' => [lang('Backoffice.cmp_err_defaults')]];
        }

        $actorUserId = $fromPortal ? null : $this->actorId();
        $effectiveUserId = $actorUserId ?? $this->portalSystemUserId((int) $input['juridiction_id']);
        $plaintiffIds = $this->ids($input['complainant_ids'] ?? []);
        $primaryPlaintiffId = $fromPortal ? $personneId : (int) ($plaintiffIds[0] ?? 0);
        if ($effectiveUserId < 1 || $primaryPlaintiffId < 1) {
            return ['ok' => false, 'errors' => [lang('Backoffice.cmp_err_save')]];
        }

        $db = db_connect();
        if (! $db->transBegin()) {
            return ['ok' => false, 'errors' => [lang('Backoffice.cmp_err_save')]];
        }
        $db->transException(true);

        $storedFiles = [];
        $storedParcelFiles = [];
        $data = [];
        $id = null;

        try {
            $now = date('Y-m-d H:i:s');
            $data = [
                'numero_dossier'         => $this->plaintes->nextCaseNumber(
                    (int) $input['juridiction_id'],
                    (int) $input['commune_id']
                ),
                'objet'                  => trim((string) $input['objet']),
                'description'            => trim((string) $input['description']),
                'niveau_juridiction_id'  => $niveauId,
                'juridiction_id'         => (int) $input['juridiction_id'],
                'statut_plainte_id'      => $statusId,
                'etape_plainte_id'       => $stageId,
                'date_depot'             => date('Y-m-d'),
                'enregistre_par'         => $effectiveUserId,
                'est_cree_par_plaigant'  => $fromPortal,
                'is_recours'             => false,
                'type_plainte_id'        => $typeId,
                'created_at'             => $now,
                'updated_at'             => $now,
            ];

            $id = $this->plaintes->insert($data, true);
            if (! $id) {
                throw new \RuntimeException('plainte insert failed');
            }

            $primaryPlaintiffRoleId = $this->syncParties(
                (int) $id,
                $input,
                $effectiveUserId,
                $primaryPlaintiffId
            );
            $this->syncParcels((int) $id, $input, $parcelFiles, $storedParcelFiles);
            $this->storeDocuments(
                (int) $id,
                $niveauId,
                $filesByType,
                $storedFiles,
                $effectiveUserId,
                $primaryPlaintiffRoleId
            );

            if (! $this->history->recordEvent([
                'plainte_id'              => (int) $id,
                'etape_plainte_id'        => self::FILING_STAGE_ID,
                'etape_plainte_action_id' => self::FILING_ACTION_ID,
                'statut_plainte_id'       => self::FILING_STATUS_ID,
                'is_utilisateur'          => ! $fromPortal,
                'utilisateur_id'          => $effectiveUserId,
                'personne_id'             => $primaryPlaintiffId,
            ])) {
                throw new \RuntimeException('historique_plainte insert failed');
            }

            if ($fromPortal) {
                $this->recordPortalAudit($personneId, (int) $id, $data);
                $this->insertPortalSuccessNotification(
                    $personneId,
                    (int) $id,
                    (string) $data['numero_dossier'],
                    (string) $data['objet'],
                    (string) ($status['description_statut_plainte'] ?? ''),
                    (string) ($stage['description_etape_plainte'] ?? ''),
                    $now
                );
            }

            if ($db->transStatus() === false || ! $db->transCommit()) {
                throw new \RuntimeException('complaint transaction commit failed');
            }
        } catch (\Throwable $e) {
            if ($db->transDepth > 0) {
                $db->transRollback();
            }
            foreach ($storedFiles as $path) {
                $this->deleteFile($path);
            }
            foreach ($storedParcelFiles as $path) {
                $this->deleteFile($path);
            }
            log_message('error', 'Failed to create complaint: {message}', ['message' => $e->getMessage()]);

            return ['ok' => false, 'errors' => [lang('Backoffice.cmp_err_save')]];
        }

        if (! $fromPortal) {
            $this->audit->record('CREATE', 'plainte.plainte', (int) $id, null, $data, $this->actorId());
        }

        return [
            'ok'     => true,
            'id'     => (int) $id,
            'numero' => (string) $data['numero_dossier'],
        ];
    }

    /**
     * @param array<string, mixed> $input
     * @param array<string, list<UploadedFile|null>> $filesByType
     * @param array<int, UploadedFile|null> $parcelFiles
     * @return array{ok:bool,errors?:list<string>}
     */
    public function update(int $id, array $input, array $filesByType = [], array $parcelFiles = []): array
    {
        $existing = $this->plaintes->find($id);
        if (! $existing) {
            return ['ok' => false, 'errors' => [lang('Backoffice.cmp_err_not_found')]];
        }
        if ((int) ($input['type_plainte_id'] ?? 0) !== (int) ($existing['type_plainte_id'] ?? 0)) {
            return ['ok' => false, 'errors' => [lang('Backoffice.cmp_err_type_immutable')]];
        }

        $errors = $this->validate($input, $filesByType, false, true, true);
        if ($errors) {
            return ['ok' => false, 'errors' => $errors];
        }

        $niveauId = (int) $input['niveau_juridiction_id'];
        $data     = [
            'objet'                 => trim((string) $input['objet']),
            'description'           => trim((string) $input['description']),
            'niveau_juridiction_id' => $niveauId,
            'juridiction_id'        => (int) $input['juridiction_id'],
            'type_plainte_id'       => (int) $input['type_plainte_id'],
            'updated_at'            => date('Y-m-d H:i:s'),
        ];

        $db = db_connect();
        $db->transStart();
        $storedFiles = [];
        $storedParcelFiles = [];

        try {
            $this->plaintes->update($id, $data);
            $this->roles->deleteByPlainte($id);
            $primaryPlaintiffId = (int) ($this->ids($input['complainant_ids'] ?? [])[0] ?? 0);
            $primaryPlaintiffRoleId = $this->syncParties(
                $id,
                $input,
                $this->actorId(),
                $primaryPlaintiffId
            );
            $this->parcelles->deleteByPlainte($id);
            $this->syncParcels($id, $input, $parcelFiles, $storedParcelFiles);
            $this->storeDocuments(
                $id,
                $niveauId,
                $filesByType,
                $storedFiles,
                $this->actorId(),
                $primaryPlaintiffRoleId
            );
            $db->transComplete();
        } catch (\Throwable $e) {
            $db->transRollback();
            foreach ($storedFiles as $path) {
                $this->deleteFile($path);
            }
            foreach ($storedParcelFiles as $path) {
                $this->deleteFile($path);
            }
            log_message('error', 'Failed to update complaint: {message}', ['message' => $e->getMessage()]);

            return ['ok' => false, 'errors' => [lang('Backoffice.cmp_err_save')]];
        }

        if ($db->transStatus() === false) {
            foreach ($storedFiles as $path) {
                $this->deleteFile($path);
            }
            foreach ($storedParcelFiles as $path) {
                $this->deleteFile($path);
            }

            return ['ok' => false, 'errors' => [lang('Backoffice.cmp_err_save')]];
        }

        $this->audit->record('UPDATE', 'plainte.plainte', $id, $existing, $data, $this->actorId());

        return ['ok' => true];
    }

    /**
     * @param array<string, mixed> $input
     * @param array<string, list<UploadedFile|null>> $filesByType
     * @return list<string>
     */
    private function validate(array $input, array $filesByType, bool $requireMandatoryDocs, bool $requireParties = true, bool $allowInactiveType = false): array
    {
        $errors = [];
        $requiredLabels = [
            'objet'                 => lang('Backoffice.cmp_field_objet'),
            'description'           => lang('Backoffice.cmp_field_description'),
            'niveau_juridiction_id' => lang('Backoffice.cmp_field_level'),
            'province_id'           => lang('Backoffice.cmp_field_province'),
            'commune_id'            => lang('Backoffice.cmp_field_commune'),
            'juridiction_id'        => lang('Backoffice.cmp_field_court'),
            'type_plainte_id'       => lang('Backoffice.cmp_field_type'),
        ];
        foreach ($requiredLabels as $key => $label) {
            if (trim((string) ($input[$key] ?? '')) === '') {
                $errors[] = lang('Backoffice.cmp_err_required', [$label]);
            }
        }

        $niveauId = (int) ($input['niveau_juridiction_id'] ?? 0);
        $courtId  = (int) ($input['juridiction_id'] ?? 0);
        $level    = $niveauId > 0 ? $this->levels->find($niveauId) : null;
        if ($niveauId && ! $level) {
            $errors[] = lang('Backoffice.cmp_err_level');
        } elseif ($requireMandatoryDocs && $level && db_bool($level['is_recours'] ?? false)) {
            $errors[] = lang('Backoffice.cmp_err_level_filing');
        }
        if ($courtId && ! $this->courts->find($courtId)) {
            $errors[] = lang('Backoffice.cmp_err_court');
        }
        $typeId = (int) ($input['type_plainte_id'] ?? 0);
        $type = $typeId > 0 ? $this->complaintTypes->find($typeId) : null;
        if (! $type || (! $allowInactiveType && ! db_bool($type['is_active'] ?? false))) {
            $errors[] = lang('Backoffice.cmp_err_type');
        } elseif ($courtId > 0 && ! $allowInactiveType) {
            $configured = $this->courtConfigs->builder()
                ->where('juridiction_id', $courtId)
                ->where('type_plainte_id', $typeId)
                ->where('(is_active IS NULL OR is_active = TRUE)', null, false)
                ->countAllResults() > 0;
            if (! $configured) {
                $errors[] = lang('Backoffice.cmp_err_type_court');
            }
        }

        if ($requireParties) {
            $complainants = $this->ids($input['complainant_ids'] ?? []);
            $defendants   = $this->ids($input['defendant_ids'] ?? []);
            if ($complainants === []) {
                $errors[] = lang('Backoffice.cmp_err_complainants');
            }
            if ($defendants === []) {
                $errors[] = lang('Backoffice.cmp_err_defendants');
            }
        } else {
            $complainants = $this->ids($input['complainant_ids'] ?? []);
            $defendants   = $this->ids($input['defendant_ids'] ?? []);
        }

        if ($complainants !== [] && $defendants !== [] && array_intersect($complainants, $defendants) !== []) {
            $errors[] = lang('Backoffice.cmp_err_party_overlap');
        }

        $parcels = $input['parcels'] ?? [];
        if (! is_array($parcels) || $parcels === []) {
            $errors[] = lang('Backoffice.cmp_err_parcels');
        } else {
            $validParcelCount = 0;
            foreach ($parcels as $parcel) {
                if (! is_array($parcel)) {
                    continue;
                }
                if (
                    trim((string) ($parcel['localisation_parcelle'] ?? '')) !== ''
                    && (int) ($parcel['province_parcelle_id'] ?? 0) > 0
                    && (int) ($parcel['commune_parcelle_id'] ?? 0) > 0
                ) {
                    $validParcelCount++;
                }
            }
            if ($validParcelCount === 0) {
                $errors[] = lang('Backoffice.cmp_err_parcels');
            }
        }

        if ($requireMandatoryDocs && $niveauId > 0) {
            foreach ($this->docTypes->listByNiveau($niveauId, true) as $type) {
                if (! db_bool($type['is_obligatoire'] ?? false)) {
                    continue;
                }
                $typeId = (int) $type['type_document_id'];
                $files  = $filesByType[$typeId] ?? [];
                $hasValid = false;
                foreach ($files as $file) {
                    if ($file instanceof UploadedFile && $file->isValid() && ! $file->hasMoved()) {
                        $hasValid = true;
                        break;
                    }
                }
                if (! $hasValid) {
                    $errors[] = lang('Backoffice.cmp_err_doc_required', [$type['libelle_type_document'] ?? $type['code_type_document']]);
                }
            }
        }

        return $errors;
    }

    /**
     * @param array<string, mixed> $input
     */
    private function syncParties(
        int $plainteId,
        array $input,
        ?int $utilisateurId = null,
        ?int $primaryPlaintiffId = null
    ): int {
        $now = date('Y-m-d H:i:s');
        $map = [
            RolePersonneModel::ROLE_PLAIGNANT => $this->ids($input['complainant_ids'] ?? []),
            RolePersonneModel::ROLE_DEFENDANT => $this->ids($input['defendant_ids'] ?? []),
        ];
        $witnessId = $this->roleTypes->findWitnessId();
        if ($witnessId) {
            $map[$witnessId] = $this->ids($input['witness_ids'] ?? []);
        }

        $plaintiffCount = 0;
        $primaryPlaintiffRoleId = 0;
        foreach ($map as $roleId => $personneIds) {
            foreach (array_values(array_unique($personneIds)) as $personneId) {
                if (! $this->people->find($personneId)) {
                    throw new \RuntimeException('Complaint party does not exist.');
                }
                $linkId = $this->roles->insert([
                    'plainte_id'       => $plainteId,
                    'personne_id'      => $personneId,
                    'role_personne_id' => $roleId,
                    'est_recourant'    => false,
                    'utilisateur_id'   => $utilisateurId,
                    'date_ajout'       => $now,
                    'created_at'       => $now,
                ], true);
                if (! $linkId) {
                    throw new \RuntimeException('Complaint party insert failed.');
                }
                if ((int) $roleId === RolePersonneModel::ROLE_PLAIGNANT) {
                    $plaintiffCount++;
                    if (
                        $primaryPlaintiffRoleId < 1
                        || ($primaryPlaintiffId !== null && $personneId === $primaryPlaintiffId)
                    ) {
                        $primaryPlaintiffRoleId = (int) $linkId;
                    }
                }
            }
        }

        if ($plaintiffCount < 1 || $primaryPlaintiffRoleId < 1) {
            throw new \RuntimeException('Complaint requires at least one plaintiff.');
        }

        return $primaryPlaintiffRoleId;
    }

    /**
     * @param array<string, mixed> $input
     * @param array<int, UploadedFile|null> $parcelFiles
     * @param list<string> $stored
     */
    private function syncParcels(
        int $plainteId,
        array $input,
        array $parcelFiles,
        array &$stored
    ): void
    {
        $parcels = $input['parcels'] ?? [];
        if (! is_array($parcels)) {
            throw new \RuntimeException('Complaint parcels payload is invalid.');
        }

        $inserted = 0;
        foreach (array_values($parcels) as $index => $parcel) {
            if (! is_array($parcel)) {
                continue;
            }
            $localisation = trim((string) ($parcel['localisation_parcelle'] ?? ''));
            $provinceId   = (int) ($parcel['province_parcelle_id'] ?? 0);
            $communeId    = (int) ($parcel['commune_parcelle_id'] ?? 0);
            if ($localisation === '' || $provinceId < 1 || $communeId < 1) {
                continue;
            }

            $uploadPath = trim((string) ($parcel['existing_upload_titre_foncier'] ?? ''));
            $file       = $parcelFiles[$index] ?? null;
            if ($file instanceof UploadedFile && $file->isValid() && ! $file->hasMoved()) {
                $storedPath = $this->storeParcelTitle($file);
                if ($storedPath === null) {
                    throw new \RuntimeException('Complaint parcel title storage failed.');
                }
                $uploadPath = $storedPath;
                $stored[]   = $storedPath;
            } elseif ($file instanceof UploadedFile && $file->getError() !== UPLOAD_ERR_NO_FILE) {
                throw new \RuntimeException('Complaint parcel title upload is invalid.');
            }

            $parcelId = $this->parcelles->insert([
                'plainte_id'                => $plainteId,
                'localisation_parcelle'     => $localisation,
                'superficie_maitre_carreau' => $parcel['superficie_maitre_carreau'] !== '' && $parcel['superficie_maitre_carreau'] !== null
                    ? (float) $parcel['superficie_maitre_carreau']
                    : null,
                'province_parcelle_id'      => $provinceId,
                'commune_parcelle_id'       => $communeId,
                'zone_parcelle_id'          => ! empty($parcel['zone_parcelle_id']) ? (int) $parcel['zone_parcelle_id'] : null,
                'colline_parcelle_id'       => ! empty($parcel['colline_parcelle_id']) ? (int) $parcel['colline_parcelle_id'] : null,
                'upload_titre_foncier'      => $uploadPath,
                'created_at'                => date('Y-m-d H:i:s'),
            ], true);
            if (! $parcelId) {
                throw new \RuntimeException('Complaint parcel insert failed.');
            }
            $inserted++;
        }

        if ($inserted < 1) {
            throw new \RuntimeException('Complaint requires at least one parcel.');
        }
    }

    private function storeParcelTitle(UploadedFile $file): ?string
    {
        $ext = strtolower((string) $file->getExtension());
        if (! in_array($ext, self::DOC_EXTS, true) || $file->getSize() > self::DOC_MAX_KB * 1024) {
            return null;
        }

        $dir = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'complaints' . DIRECTORY_SEPARATOR . 'parcels';
        if (! is_dir($dir) && ! mkdir($dir, 0750, true) && ! is_dir($dir)) {
            return null;
        }

        $name = $file->getRandomName();
        if (! $file->move($dir, $name)) {
            return null;
        }

        return 'uploads/complaints/parcels/' . $name;
    }

    /**
     * @param array<string, list<UploadedFile|null>> $filesByType
     * @param list<string> $stored
     */
    private function storeDocuments(
        int $plainteId,
        int $niveauId,
        array $filesByType,
        array &$stored,
        ?int $deposeParUtilisateur,
        int $plainteRolePersonneId
    ): void
    {
        foreach ($filesByType as $typeId => $files) {
            foreach ($files as $file) {
                if (! $file instanceof UploadedFile) {
                    continue;
                }
                if (! $file->isValid() || $file->hasMoved()) {
                    if ($file->getError() === UPLOAD_ERR_NO_FILE) {
                        continue;
                    }
                    throw new \RuntimeException('Complaint document upload is invalid.');
                }
                $ext = strtolower((string) $file->getExtension());
                if (! in_array($ext, self::DOC_EXTS, true) || $file->getSize() > self::DOC_MAX_KB * 1024) {
                    throw new \RuntimeException('Complaint document type or size is invalid.');
                }

                $dir = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'complaints';
                if (! is_dir($dir) && ! mkdir($dir, 0750, true) && ! is_dir($dir)) {
                    throw new \RuntimeException('Complaint document directory could not be created.');
                }
                $name = $file->getRandomName();
                if (! $file->move($dir, $name)) {
                    throw new \RuntimeException('Complaint document storage failed.');
                }
                $relative = 'uploads/complaints/' . $name;
                $stored[] = $relative;
                $full     = $dir . DIRECTORY_SEPARATOR . $name;

                $documentId = $this->documents->insert([
                    'plainte_id'              => $plainteId,
                    'type_document_id'        => (int) $typeId,
                    'plainte_role_personne_id'=> $plainteRolePersonneId,
                    'nom_fichier'             => $file->getClientName() ?: $name,
                    'fichier_chemin_stockage' => $relative,
                    'taille_octets'           => is_file($full) ? filesize($full) : null,
                    'hash_sha256'             => is_file($full) ? hash_file('sha256', $full) : null,
                    'niveau_juridiction_id'   => $niveauId,
                    'date_depot'              => date('Y-m-d'),
                    'depose_par_utilisateur'  => $deposeParUtilisateur,
                    'created_at'              => date('Y-m-d H:i:s'),
                ], true);
                if (! $documentId) {
                    throw new \RuntimeException('Complaint document insert failed.');
                }
            }
        }
    }

    /**
     * Persist the portal audit in the same transaction as the complaint.
     *
     * @param array<string, mixed> $complaintData
     */
    private function recordPortalAudit(int $personneId, int $plainteId, array $complaintData): void
    {
        $request   = service('request');
        $ip        = null;
        $userAgent = null;
        if ($request instanceof \CodeIgniter\HTTP\IncomingRequest) {
            $ip        = $request->getIPAddress() ?: null;
            $userAgent = substr((string) $request->getUserAgent(), 0, 500) ?: null;
        }

        $auditId = $this->personAudit->insert([
            'personne_id'       => $personneId,
            'action'            => 'CREATE',
            'table_cible'       => 'plainte.plainte',
            'enregistrement_id' => $plainteId,
            'anciennes_valeurs' => null,
            'nouvelles_valeurs' => json_encode($complaintData, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'adresse_ip'        => $ip,
            'user_agent'        => $userAgent,
            'created_at'        => date('Y-m-d H:i:s'),
        ], true);

        if (! $auditId) {
            throw new \RuntimeException('Portal complaint audit insert failed.');
        }
    }

    /**
     * French confirmation stored for the plaintiff in the same transaction.
     */
    private function insertPortalSuccessNotification(
        int $personneId,
        int $plainteId,
        string $numero,
        string $objet,
        string $status,
        string $stage,
        string $registeredAt
    ): void {
        $db = db_connect();

        // Prefer an in-app channel when the administrator has enabled one,
        // otherwise fall back to any active channel (e-mail today).
        $channel = $db->query(
            <<<'SQL'
                SELECT canal_notification_id
                FROM notification.canal_notification
                ORDER BY CASE
                    WHEN COALESCE(is_active, TRUE) = TRUE
                         AND LOWER(description_canal_notification) ~ '(plateforme|application|interne|in.?app)' THEN 0
                    WHEN COALESCE(is_active, TRUE) = TRUE THEN 1
                    ELSE 2
                END,
                canal_notification_id
                LIMIT 1
            SQL
        )->getRowArray();

        $notificationStatus = $db->query(
            <<<'SQL'
                SELECT statut_notification_id
                FROM notification.statut_notification
                ORDER BY CASE
                    WHEN LOWER(description_statut_notification) ~
                         '(non.?lu|nouveau|new|pending|attente)' THEN 0
                    WHEN LOWER(description_statut_notification) ~
                         '(envoy|sent)' THEN 1
                    ELSE 2
                END,
                statut_notification_id
                LIMIT 1
            SQL
        )->getRowArray();

        $channelId = (int) ($channel['canal_notification_id'] ?? 0);
        $statusId  = (int) ($notificationStatus['statut_notification_id'] ?? 0);
        if ($channelId < 1 || $statusId < 1) {
            throw new \RuntimeException('Portal notification configuration is missing.');
        }

        $date  = date('d/m/Y à H:i', strtotime($registeredAt) ?: time());
        $lines = [
            sprintf('Votre plainte a été enregistrée avec succès le %s.', $date),
            'Numéro de dossier : ' . $numero . '.',
        ];
        if ($objet !== '') {
            $lines[] = 'Objet : ' . $objet . '.';
        }
        if ($stage !== '') {
            $lines[] = 'Étape en cours : ' . $stage . '.';
        }
        if ($status !== '') {
            $lines[] = 'Statut : ' . $status . '.';
        }
        $lines[] = 'Vous serez informé(e) de l’évolution de votre dossier.';

        $notificationId = $this->personNotifications->insert([
            'personne_id'            => $personneId,
            'canal_notification_id'  => $channelId,
            'sujet'                  => 'Plainte ' . $numero . ' enregistrée avec succès',
            'corps'                  => implode("\n", $lines),
            'plainte_id'             => $plainteId,
            'statut_notification_id' => $statusId,
            'envoye_le'              => $registeredAt,
            'lu_le'                  => null,
            'created_at'             => $registeredAt,
        ], true);

        if (! $notificationId) {
            throw new \RuntimeException('Portal success notification insert failed.');
        }
    }

    /**
     * @param mixed $raw
     * @return list<int>
     */
    private function ids(mixed $raw): array
    {
        if (! is_array($raw)) {
            $raw = [$raw];
        }

        return array_values(array_unique(array_filter(array_map('intval', $raw), static fn (int $id): bool => $id > 0)));
    }

    /**
     * @param callable():mixed $callback
     * @return mixed
     */
    private function safe(callable $callback): mixed
    {
        try {
            return $callback();
        } catch (\Throwable $e) {
            log_message('error', 'Complaint detail query failed: {message}', ['message' => $e->getMessage()]);

            return [];
        }
    }

    private function deleteFile(string $relative): void
    {
        $full = WRITEPATH . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, ltrim($relative, '/\\'));
        if (is_file($full)) {
            @unlink($full);
        }
    }

    private function actorId(): ?int
    {
        $id = session('backoffice_user_id');

        return $id ? (int) $id : null;
    }

    /**
     * Legacy complaint tables require a back-office utilisateur_id even when
     * the real actor is a portal person. Prefer a user assigned to the selected
     * court and fall back to the configured system administrator.
     */
    private function portalSystemUserId(int $juridictionId): int
    {
        $row = db_connect()->query(
            <<<'SQL'
                SELECT utilisateur_id
                FROM administration.utilisateur
                ORDER BY CASE WHEN juridiction_id = ? THEN 0 ELSE 1 END,
                         utilisateur_id
                LIMIT 1
            SQL,
            [$juridictionId]
        )->getRowArray();

        return (int) ($row['utilisateur_id'] ?? 0);
    }
}
