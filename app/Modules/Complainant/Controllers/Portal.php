<?php

namespace Modules\Complainant\Controllers;

use App\Controllers\BaseController;
use App\Libraries\ComplaintFileAccess;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Appeals\Services\AppealService;
use Modules\Complainant\Services\CaseOverviewService;
use Modules\Complaint\Models\StatutPlainteModel;
use Modules\Complaint\Models\TypeDocumentModel;
use Modules\Complaint\Models\TypePlainteModel;
use Modules\Complaint\Services\BackofficeComplaintService;
use Modules\Complaint\Services\ComplaintService;
use Modules\CourtJurisdiction\Models\CommuneModel;
use Modules\CourtJurisdiction\Models\JuridictionModel;
use Modules\CourtJurisdiction\Models\NiveauJuridictionModel;
use Modules\CourtJurisdiction\Models\ProvinceModel;
use Modules\People\Models\PersonneModel;

class Portal extends BaseController
{
    private CaseOverviewService $overview;

    public function __construct()
    {
        $this->overview = \Modules\Complainant\Config\Services::caseOverview();
    }

    public function index(): string
    {
        $complaintService = new ComplaintService();
        $personneId       = $this->portalPersonneId();
        $widgetPager      = \App\Libraries\ListPager::firstPage(10);
        $communal         = $complaintService->listCommunalComplaints($personneId, $widgetPager);
        $provincial       = $complaintService->listProvincialComplaints($personneId, $widgetPager);
        $regional         = $complaintService->listRegionalComplaints($personneId, $widgetPager);
        $ministry         = $complaintService->listMinistryComplaints($personneId, $widgetPager);
        $cases            = [];
        $byLevel          = [
            'communal'   => [],
            'provincial' => [],
            'regional'   => [],
        ];

        $statsC = $complaintService->statsForJurisdictionLevel(1, $personneId);
        $statsP = $complaintService->statsForJurisdictionLevel(2, $personneId);
        $statsR = $complaintService->statsForJurisdictionLevel(3, $personneId);
        $statsM = $complaintService->statsForJurisdictionLevel(4, $personneId);
        $stats  = ['total' => 0, 'communal' => 0, 'provincial' => 0, 'regional' => 0, 'ministry' => 0, 'resolved' => 0, 'pending' => 0];
        $stats['communal']   = $statsC['total'];
        $stats['provincial'] = $statsP['total'];
        $stats['regional']   = $statsR['total'];
        $stats['ministry']   = $statsM['total'];
        $stats['total']      = $stats['communal'] + $stats['provincial'] + $stats['regional'] + $stats['ministry'];
        $stats['resolved']   = $statsC['resolved'] + $statsP['resolved'] + $statsR['resolved'] + $statsM['resolved'];
        $stats['pending']    = $statsC['pending'] + $statsC['in_progress']
            + $statsP['pending'] + $statsP['in_progress']
            + $statsR['pending'] + $statsR['in_progress']
            + $statsM['pending'] + $statsM['in_progress'];

        return view('Modules\Complainant\Views\dashboard', [
            'title'                => lang('Portal.dash_title'),
            'active'               => 'overview',
            'user'                 => $this->overview->user(),
            'cases'                => $cases,
            'casesByLevel'         => $byLevel,
            'communalComplaints'   => $communal['items'],
            'provincialComplaints' => $provincial['items'],
            'regionalComplaints'   => $regional['items'],
            'ministryComplaints'   => $ministry['items'],
            'stats'                => $stats,
            'activeCase'           => $cases[0] ?? null,
            'appealCase'           => $cases[1] ?? null,
        ]);
    }

    public function complaints(): string
    {
        $personneId = $this->portalPersonneId();
        $filters    = [
            'province_id'           => $this->request->getGet('province_id'),
            'commune_id'            => $this->request->getGet('commune_id'),
            'niveau_juridiction_id' => $this->request->getGet('niveau_juridiction_id'),
            'juridiction_id'        => $this->request->getGet('juridiction_id'),
            'statut_plainte_id'     => $this->request->getGet('statut_plainte_id'),
            'type_plainte_id'       => $this->request->getGet('type_plainte_id'),
            'date_depot'            => $this->request->getGet('date_depot'),
            'personne_id'           => $personneId,
        ];

        $provinceId = (int) ($filters['province_id'] ?? 0);
        $niveauId   = (int) ($filters['niveau_juridiction_id'] ?? 0);
        $listing    = $personneId > 0
            ? (new BackofficeComplaintService())->list($filters)
            : \App\Libraries\ListPager::empty();
        $items      = $listing['items'];
        $listStats  = ['total' => 0, 'pending' => 0, 'in_progress' => 0, 'resolved' => 0];
        if ($personneId > 0) {
            $svc = new ComplaintService();
            foreach ([1, 2, 3, 4] as $level) {
                $levelStats = $svc->statsForJurisdictionLevel($level, $personneId);
                foreach ($listStats as $key => $_) {
                    $listStats[$key] += $levelStats[$key];
                }
            }
        }

        return view('Modules\Complainant\Views\complaints', [
            'title'         => lang('Portal.list_title'),
            'active'        => 'complaints',
            'user'          => $this->overview->user(),
            'items'         => $items,
            'pager'         => $listing,
            'listStats'     => $listStats,
            'filters'       => $filters,
            'provinces'     => (new ProvinceModel())->options(),
            'communes'      => $provinceId ? (new CommuneModel())->optionsByProvince($provinceId) : [],
            'levels'        => (new NiveauJuridictionModel())->options(),
            'jurisdictions' => (new JuridictionModel())->options([
                'niveau_juridiction_id' => $niveauId ?: null,
                'province_id'           => $provinceId ?: null,
                'commune_id'            => ! empty($filters['commune_id']) ? (int) $filters['commune_id'] : null,
            ]),
            'statuses' => (new StatutPlainteModel())->options($niveauId > 0 ? $niveauId : null, false),
            'complaintTypes' => (new TypePlainteModel())->options(false),
        ]);
    }

    public function createComplaint()
    {
        $user       = $this->overview->user();
        $personneId = (int) ($user['personne_id'] ?? 0);

        if ($this->request->is('post')) {
            if ($personneId < 1) {
                return redirect()->back()->withInput()->with('errors', [lang('Portal.new_err_session')]);
            }

            $filesByType = $this->collectDocuments();
            $result      = (new BackofficeComplaintService())->create(
                $this->request->getPost(),
                $filesByType,
                [
                    'source'      => 'portal',
                    'personne_id' => $personneId,
                ],
                $this->collectParcelFiles()
            );

            if (! ($result['ok'] ?? false)) {
                return redirect()->back()->withInput()->with('errors', $result['errors'] ?? [lang('Backoffice.cmp_err_save')]);
            }

            $numero  = (string) ($result['numero'] ?? '');
            $subject = trim((string) $this->request->getPost('objet'));
            if ($user['email'] !== '') {
                service('notifications')->sendComplaintSubmitted(
                    (string) $user['email'],
                    (string) $user['name'],
                    $numero !== '' ? $numero : ('#' . (int) ($result['id'] ?? 0)),
                    $subject !== '' ? $subject : lang('Portal.sample_subject')
                );
            }

            return redirect()->to('portal/complaints')->with(
                'success',
                lang('Portal.new_success', [$numero !== '' ? $numero : (string) ($result['id'] ?? '')])
            );
        }

        $provinceId = (int) (old('province_id') ?: 0);
        $communeId  = (int) (old('commune_id') ?: 0);
        $niveauId   = (int) (old('niveau_juridiction_id') ?: 0);

        $ids = array_values(array_unique(array_filter(array_map('intval', array_merge(
            (array) (old('complainant_ids') ?: []),
            (array) (old('defendant_ids') ?: []),
            (array) (old('witness_ids') ?: [])
        )))));
        $people = (new PersonneModel())->optionsForForm($ids);
        $peopleForParties = array_values(array_filter(
            $people,
            static fn (array $opt): bool => (int) $opt['id'] !== $personneId
        ));

        return view('Modules\Complainant\Views\complaint_new', [
            'title'         => lang('Portal.new_title'),
            'active'        => 'new',
            'user'          => $user,
            'record'        => [
                'objet'                 => old('objet'),
                'description'           => old('description'),
                'niveau_juridiction_id' => old('niveau_juridiction_id'),
                'province_id'           => old('province_id'),
                'commune_id'            => old('commune_id'),
                'juridiction_id'        => old('juridiction_id'),
                'type_plainte_id'       => old('type_plainte_id'),
                'complainant_ids'       => old('complainant_ids') ?: [],
                'defendant_ids'         => old('defendant_ids') ?: [],
                'witness_ids'           => old('witness_ids') ?: [],
            ],
            'parcels' => old('parcels') ?: [[
                'localisation_parcelle'     => '',
                'superficie_maitre_carreau' => '',
                'province_parcelle_id'      => '',
                'commune_parcelle_id'       => '',
                'zone_parcelle_id'          => '',
                'colline_parcelle_id'       => '',
            ]],
            'levels'        => (new NiveauJuridictionModel())->options(false),
            'provinces'     => (new ProvinceModel())->options(),
            'communes'      => $provinceId ? (new CommuneModel())->optionsByProvince($provinceId) : [],
            'jurisdictions' => (new JuridictionModel())->options([
                'niveau_juridiction_id' => $niveauId ?: null,
                'province_id'           => $provinceId ?: null,
                'commune_id'            => $communeId ?: null,
                'type_plainte_id'        => old('type_plainte_id') ? (int) old('type_plainte_id') : null,
                'active_only'           => true,
            ]),
            'people'     => $peopleForParties,
            'hasWitness' => false,
            'docTypes'   => $niveauId ? (new TypeDocumentModel())->listByNiveau($niveauId, true) : [],
            'complaintTypes' => (new TypePlainteModel())->options(true),
        ]);
    }

    public function courtJurisdictionOptions(): ResponseInterface
    {
        $options = (new JuridictionModel())->options([
            'niveau_juridiction_id' => $this->request->getGet('niveau_juridiction_id') ? (int) $this->request->getGet('niveau_juridiction_id') : null,
            'province_id'           => $this->request->getGet('province_id') ? (int) $this->request->getGet('province_id') : null,
            'commune_id'            => $this->request->getGet('commune_id') ? (int) $this->request->getGet('commune_id') : null,
            'type_plainte_id'        => $this->request->getGet('type_plainte_id') ? (int) $this->request->getGet('type_plainte_id') : null,
            'active_only'           => true,
        ]);

        return $this->response->setJSON(['ok' => true, 'options' => $options]);
    }

    public function peopleOptions(): ResponseInterface
    {
        $q        = trim((string) $this->request->getGet('q'));
        $exclude  = $this->portalPersonneId();
        $model    = new PersonneModel();
        $options  = array_values(array_filter(
            $model->searchOptions($q, 30),
            static fn (array $opt): bool => (int) $opt['id'] !== $exclude
        ));

        return $this->response->setJSON(['ok' => true, 'options' => $options]);
    }

    public function documentTypes(): ResponseInterface
    {
        $niveauId = (int) ($this->request->getGet('niveau_juridiction_id') ?? 0);

        return $this->response->setJSON([
            'ok'    => true,
            'types' => $niveauId ? (new TypeDocumentModel())->listByNiveau($niveauId, true) : [],
        ]);
    }

    public function complaintStatusOptions(): ResponseInterface
    {
        $niveauId   = (int) ($this->request->getGet('niveau_juridiction_id') ?? 0);
        $active     = $this->request->getGet('active');
        $activeOnly = ! ($active === '0' || $active === 'false');

        return $this->response->setJSON([
            'ok'      => true,
            'options' => (new StatutPlainteModel())->options($niveauId > 0 ? $niveauId : null, $activeOnly),
        ]);
    }

    /**
     * @return array<int, list<\CodeIgniter\HTTP\Files\UploadedFile|null>>
     */
    private function collectDocuments(): array
    {
        $files = $this->request->getFiles();
        $docs  = $files['documents'] ?? [];
        if (! is_array($docs)) {
            return [];
        }

        $out = [];
        foreach ($docs as $typeId => $fileOrList) {
            $list = is_array($fileOrList) ? $fileOrList : [$fileOrList];
            $out[(int) $typeId] = $list;
        }

        return $out;
    }

    /**
     * @return array<int, \CodeIgniter\HTTP\Files\UploadedFile|null>
     */
    private function collectParcelFiles(): array
    {
        $files   = $this->request->getFiles();
        $parcels = $files['parcels'] ?? [];
        if (! is_array($parcels)) {
            return [];
        }

        $out = [];
        foreach ($parcels as $index => $row) {
            if (! is_array($row)) {
                continue;
            }
            $file = $row['upload_titre_foncier'] ?? null;
            if ($file instanceof \CodeIgniter\HTTP\Files\UploadedFile) {
                $out[(int) $index] = $file;
            }
        }

        return $out;
    }

    public function showComplaint(int $id)
    {
        $personneId = $this->portalPersonneId();
        if ($personneId < 1) {
            return redirect()->to('portal/complaints')->with('error', lang('Portal.case_forbidden'));
        }

        $details = (new BackofficeComplaintService())->detailsForPortal($id, $personneId);
        if ($details === null) {
            return redirect()->to('portal/complaints')->with('error', lang('Portal.case_forbidden'));
        }

        return view('Modules\Complainant\Views\complaint_show', array_merge($details, [
            'title'  => lang('Portal.case_title'),
            'active' => 'complaints',
            'user'   => $this->overview->user(),
        ]));
    }

    public function complaintFile(int $complaintId, string $kind, int $resourceId, string $mode): ResponseInterface
    {
        $personneId = $this->portalPersonneId();
        $complaints = new BackofficeComplaintService();
        if ($personneId < 1 || ! $complaints->personneCanAccess($complaintId, $personneId)) {
            return $this->response->setStatusCode(404)->setBody(lang('Portal.case_file_not_found'));
        }

        $file = (new ComplaintFileAccess())->resolve($complaintId, $kind, $resourceId);
        if ($file === null || ! in_array($mode, ['view', 'download'], true)) {
            return $this->response->setStatusCode(404)->setBody(lang('Portal.case_file_not_found'));
        }

        if ($mode === 'download') {
            return $this->response
                ->setHeader('Cache-Control', 'private, no-store')
                ->setHeader('X-Content-Type-Options', 'nosniff')
                ->download($file['path'], null)
                ->setFileName($file['name']);
        }

        $mime = mime_content_type($file['path']) ?: 'application/octet-stream';
        $name = str_replace(['"', "\r", "\n"], '', $file['name']);

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Cache-Control', 'private, no-store')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('X-Frame-Options', 'SAMEORIGIN')
            ->setHeader('Content-Disposition', 'inline; filename="' . $name . '"')
            ->setBody((string) file_get_contents($file['path']));
    }

    public function provincialAppeal()
    {
        $complaintService     = new ComplaintService();
        $personneId           = $this->portalPersonneId();
        $provincial           = $complaintService->listProvincialComplaints($personneId);

        $cases = $this->appealCasesFromComplaints(
            $complaintService->listCommunalComplaints($personneId)['items']
        );

        if ($this->request->is('post')) {
            $user = $this->overview->user();
            $caseId = (string) $this->request->getPost('case_id');
            if (! $this->personCanAccessComplaint($caseId, $personneId)) {
                return redirect()->to('portal/appeals/provincial')->with('error', lang('Portal.case_forbidden'));
            }

            (new AppealService())->submitProvincial([
                'case_id' => $caseId,
                'user'    => $user,
            ]);

            service('notifications')->sendAppealSubmitted(
                (string) $user['email'],
                (string) $user['name'],
                lang('Portal.nav_provincial'),
                $caseId !== '' ? $caseId : 'N/A'
            );

            return redirect()->to('portal/appeals/provincial')->with('success', lang('Portal.prov_submit'));
        }

        return view('Modules\Complainant\Views\appeal_provincial', [
            'title'                => lang('Portal.prov_title'),
            'active'               => 'provincial',
            'user'                 => $this->overview->user(),
            'cases'                => $cases,
            'provincialComplaints' => $provincial['items'],
            'pager'                => $provincial,
            'listStats'            => $complaintService->statsForJurisdictionLevel(2, $personneId),
        ]);
    }

    public function regionalAppeal()
    {
        $complaintService   = new ComplaintService();
        $personneId         = $this->portalPersonneId();
        $regional           = $complaintService->listRegionalComplaints($personneId);

        $cases = $this->appealCasesFromComplaints(
            $complaintService->listProvincialComplaints($personneId)['items']
        );

        if ($this->request->is('post')) {
            $user = $this->overview->user();
            $caseId = (string) $this->request->getPost('case_id');
            if (! $this->personCanAccessComplaint($caseId, $personneId)) {
                return redirect()->to('portal/appeals/regional')->with('error', lang('Portal.case_forbidden'));
            }

            (new AppealService())->submitRegional([
                'case_id' => $caseId,
                'user'    => $user,
            ]);

            service('notifications')->sendAppealSubmitted(
                (string) $user['email'],
                (string) $user['name'],
                lang('Portal.nav_regional'),
                $caseId !== '' ? $caseId : 'N/A'
            );

            return redirect()->to('portal/appeals/regional')->with('success', lang('Portal.reg_submit'));
        }

        return view('Modules\Complainant\Views\appeal_regional', [
            'title'              => lang('Portal.reg_title'),
            'active'             => 'regional',
            'user'               => $this->overview->user(),
            'cases'              => $cases,
            'regionalComplaints' => $regional['items'],
            'pager'              => $regional,
            'listStats'          => $complaintService->statsForJurisdictionLevel(3, $personneId),
        ]);
    }

    public function ministry(): string
    {
        $complaintService = new ComplaintService();
        $personneId       = $this->portalPersonneId();

        $ministry = $complaintService->listMinistryComplaints($personneId);

        return view('Modules\Complainant\Views\ministry', [
            'title'              => lang('Portal.ministry_title'),
            'active'             => 'ministry',
            'user'               => $this->overview->user(),
            'ministryComplaints' => $ministry['items'],
            'pager'              => $ministry,
            'listStats'          => $complaintService->statsForJurisdictionLevel(4, $personneId),
        ]);
    }

    public function profile(): string
    {
        return view('Modules\Complainant\Views\profile', [
            'title'  => lang('Portal.profile_title'),
            'active' => 'profile',
            'user'   => $this->overview->user(),
        ]);
    }

    private function portalPersonneId(): int
    {
        return (int) ($this->overview->user()['personne_id'] ?? 0);
    }

    private function personCanAccessComplaint(string $identifier, int $personneId): bool
    {
        if ($personneId < 1 || trim($identifier) === '') {
            return false;
        }

        try {
            $builder = db_connect()->table('plainte.plainte');
            if (ctype_digit($identifier)) {
                $builder->where('plainte_id', (int) $identifier);
            } else {
                $builder->where('numero_dossier', trim($identifier));
            }
            $row = $builder->select('plainte_id')->get()->getFirstRow('array');
        } catch (\Throwable $e) {
            return false;
        }

        return is_array($row)
            && (new \Modules\Complaint\Models\PlainteRolePersonneModel())->isPersonneLinked(
                (int) $row['plainte_id'],
                $personneId
            );
    }

    /**
     * @param list<array<string, mixed>> $complaints
     * @return list<array<string, mixed>>
     */
    private function appealCasesFromComplaints(array $complaints): array
    {
        return array_map(static fn (array $complaint): array => [
            'id'           => (string) ($complaint['id'] ?? ''),
            'subject'      => (string) ($complaint['subject'] ?? ''),
            'court_label'  => (string) ($complaint['court_jurisdiction'] ?? ''),
            'status_label' => (string) ($complaint['status'] ?? ''),
            'status'       => (string) ($complaint['status'] ?? ''),
            'location'     => (string) ($complaint['court_jurisdiction'] ?? ''),
            'filed'        => (string) ($complaint['submission_date'] ?? ''),
            'appeal_days'  => 0,
        ], $complaints);
    }
}
