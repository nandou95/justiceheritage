<?php

namespace Modules\Administration\Controllers;

use App\Libraries\BackofficeAccess;

class Backoffice extends \App\Controllers\BaseController
{
    public function index()
    {
        $moduleGroups = $this->buildModuleGroups();

        $sessionUser = session('backoffice_user');
        $user = is_array($sessionUser) ? $sessionUser : [];

        return view('Modules\Administration\Views\portal', [
            'title'        => lang('Backoffice.modules_page_title'),
            'active'       => 'dashboard',
            'moduleGroups' => $moduleGroups,
            'user'         => $user,
        ]);
    }

    /**
     * Build the grouped list of all system modules, filtering by the
     * authenticated user's permissions so that unauthorized sections are hidden.
     *
     * @return list<array{label:string,icon:string,items:list<array<string,string>>}>
     */
    private function buildModuleGroups(): array
    {
        $isAdmin = $this->isAdministratorProfile();

        $all = [
            [
                'label' => lang('Backoffice.nav_administration'),
                'icon'  => 'users',
                'items' => [
                    [
                        'icon'       => 'users',
                        'color'      => 'teal',
                        'title'      => lang('Backoffice.nav_users'),
                        'desc'       => lang('Backoffice.svc_users_desc'),
                        'url'        => site_url('backoffice/users'),
                        'permission' => 'backoffice/users',
                    ],
                    [
                        'icon'       => 'profiles',
                        'color'      => 'purple',
                        'title'      => lang('Backoffice.nav_profiles'),
                        'desc'       => lang('Backoffice.modules_desc_profiles'),
                        'url'        => site_url('backoffice/profiles'),
                        'permission' => 'backoffice/profiles',
                    ],
                    [
                        'icon'       => 'logs',
                        'color'      => 'slate',
                        'title'      => lang('Backoffice.nav_permissions'),
                        'desc'       => lang('Backoffice.modules_desc_permissions'),
                        'url'        => site_url('backoffice/permissions'),
                        'permission' => 'backoffice/permissions',
                    ],
                ],
            ],
            [
                'label' => lang('Backoffice.nav_people'),
                'icon'  => 'people',
                'items' => [
                    [
                        'icon'       => 'people',
                        'color'      => 'blue',
                        'title'      => lang('Backoffice.nav_people'),
                        'desc'       => lang('Backoffice.modules_desc_people'),
                        'url'        => site_url('backoffice/people'),
                        'permission' => 'backoffice/people',
                    ],
                ],
            ],
            [
                'label' => lang('Backoffice.nav_complaints'),
                'icon'  => 'complaints',
                'items' => [
                    [
                        'icon'       => 'complaints',
                        'color'      => 'teal',
                        'title'      => lang('Backoffice.nav_complaints_list'),
                        'desc'       => lang('Backoffice.svc_reception_desc'),
                        'url'        => site_url('backoffice/complaints'),
                        'permission' => 'backoffice/complaints',
                    ],
                    [
                        'icon'       => 'complaints',
                        'color'      => 'amber',
                        'title'      => lang('Backoffice.nav_complaint_types'),
                        'desc'       => lang('Backoffice.modules_desc_complaint_types'),
                        'url'        => site_url('backoffice/complaint-types'),
                        'permission' => 'backoffice/complaint-stages',
                    ],
                    [
                        'icon'       => 'complaints',
                        'color'      => 'slate',
                        'title'      => lang('Backoffice.nav_complaint_stages'),
                        'desc'       => lang('Backoffice.modules_desc_stages'),
                        'url'        => site_url('backoffice/complaint-stages'),
                        'permission' => 'backoffice/complaint-stages',
                    ],
                    [
                        'icon'       => 'complaints',
                        'color'      => 'slate',
                        'title'      => lang('Backoffice.nav_complaint_stage_config'),
                        'desc'       => lang('Backoffice.modules_desc_stage_config'),
                        'url'        => site_url('backoffice/complaint-stage-configs'),
                        'permission' => 'backoffice/complaint-stage-configs',
                    ],
                    [
                        'icon'       => 'complaints',
                        'color'      => 'green',
                        'title'      => lang('Backoffice.nav_complaint_statuses'),
                        'desc'       => lang('Backoffice.modules_desc_complaint_statuses'),
                        'url'        => site_url('backoffice/complaint-statuses'),
                        'permission' => 'backoffice/complaint-statuses',
                    ],
                    [
                        'icon'       => 'complaints',
                        'color'      => 'blue',
                        'title'      => lang('Backoffice.nav_document_types'),
                        'desc'       => lang('Backoffice.modules_desc_document_types'),
                        'url'        => site_url('backoffice/document-types'),
                        'permission' => 'backoffice/document-types',
                    ],
                ],
            ],
            [
                'label' => lang('Backoffice.nav_appeals'),
                'icon'  => 'appeals',
                'items' => [
                    [
                        'icon'       => 'appeals',
                        'color'      => 'purple',
                        'title'      => lang('Backoffice.nav_appeals'),
                        'desc'       => lang('Backoffice.svc_appeal_desc'),
                        'url'        => site_url('backoffice/appeals'),
                        'permission' => 'backoffice/appeals',
                    ],
                ],
            ],
            [
                'label' => lang('Backoffice.nav_summons'),
                'icon'  => 'summons',
                'items' => [
                    [
                        'icon'       => 'summons',
                        'color'      => 'orange',
                        'title'      => lang('Backoffice.nav_summons_list'),
                        'desc'       => lang('Backoffice.svc_summons_desc'),
                        'url'        => site_url('backoffice/summons'),
                        'permission' => 'backoffice/summons',
                    ],
                    [
                        'icon'       => 'summons',
                        'color'      => 'slate',
                        'title'      => lang('Backoffice.nav_summons_statuses'),
                        'desc'       => lang('Backoffice.modules_desc_summons_statuses'),
                        'url'        => site_url('backoffice/summons-statuses'),
                        'permission' => 'backoffice/summons-statuses',
                    ],
                ],
            ],
            [
                'label' => lang('Backoffice.nav_hearings'),
                'icon'  => 'hearings',
                'items' => [
                    [
                        'icon'       => 'hearings',
                        'color'      => 'blue',
                        'title'      => lang('Backoffice.nav_hearings_list'),
                        'desc'       => lang('Backoffice.svc_hearing_desc'),
                        'url'        => site_url('backoffice/hearings'),
                        'permission' => 'backoffice/hearings',
                    ],
                    [
                        'icon'       => 'hearings',
                        'color'      => 'slate',
                        'title'      => lang('Backoffice.nav_hearing_statuses'),
                        'desc'       => lang('Backoffice.modules_desc_hearing_statuses'),
                        'url'        => site_url('backoffice/hearing-statuses'),
                        'permission' => 'backoffice/hearing-statuses',
                    ],
                ],
            ],
            [
                'label' => lang('Backoffice.nav_verdicts'),
                'icon'  => 'verdicts',
                'items' => [
                    [
                        'icon'       => 'verdicts',
                        'color'      => 'rose',
                        'title'      => lang('Backoffice.nav_verdicts_list'),
                        'desc'       => lang('Backoffice.svc_judgment_desc'),
                        'url'        => site_url('backoffice/verdicts'),
                        'permission' => 'backoffice/verdicts',
                    ],
                    [
                        'icon'       => 'verdicts',
                        'color'      => 'slate',
                        'title'      => lang('Backoffice.nav_verdict_types'),
                        'desc'       => lang('Backoffice.modules_desc_verdict_types'),
                        'url'        => site_url('backoffice/verdict-types'),
                        'permission' => 'backoffice/verdict-types',
                    ],
                ],
            ],
            [
                'label' => lang('Backoffice.nav_case_transfers'),
                'icon'  => 'transfers',
                'items' => [
                    [
                        'icon'       => 'transfers',
                        'color'      => 'amber',
                        'title'      => lang('Backoffice.nav_case_transfers_list'),
                        'desc'       => lang('Backoffice.modules_desc_transfers'),
                        'url'        => site_url('backoffice/transfers'),
                        'permission' => 'backoffice/transfers',
                    ],
                    [
                        'icon'       => 'transfers',
                        'color'      => 'slate',
                        'title'      => lang('Backoffice.nav_transfer_statuses'),
                        'desc'       => lang('Backoffice.modules_desc_transfer_statuses'),
                        'url'        => site_url('backoffice/transfer-statuses'),
                        'permission' => 'backoffice/transfer-statuses',
                    ],
                ],
            ],
            [
                'label' => lang('Backoffice.nav_court_jurisdiction'),
                'icon'  => 'jurisdictions',
                'items' => [
                    [
                        'icon'       => 'jurisdictions',
                        'color'      => 'green',
                        'title'      => lang('Backoffice.nav_court_jurisdictions'),
                        'desc'       => lang('Backoffice.svc_juris_desc'),
                        'url'        => site_url('backoffice/court-jurisdictions'),
                        'permission' => 'backoffice/court-jurisdictions',
                    ],
                    [
                        'icon'       => 'jurisdictions',
                        'color'      => 'slate',
                        'title'      => lang('Backoffice.nav_court_jurisdiction_config'),
                        'desc'       => lang('Backoffice.modules_desc_jurisdiction_config'),
                        'url'        => site_url('backoffice/court-jurisdiction-configs'),
                        'permission' => 'backoffice/court-jurisdiction-configs',
                    ],
                    [
                        'icon'       => 'jurisdictions',
                        'color'      => 'blue',
                        'title'      => lang('Backoffice.nav_jurisdiction_levels'),
                        'desc'       => lang('Backoffice.modules_desc_jurisdiction_levels'),
                        'url'        => site_url('backoffice/jurisdiction-levels'),
                        'permission' => 'backoffice/jurisdiction-levels',
                    ],
                    [
                        'icon'       => 'jurisdictions',
                        'color'      => 'slate',
                        'title'      => lang('Backoffice.nav_jurisdiction_level_config'),
                        'desc'       => lang('Backoffice.modules_desc_jurisdiction_level_config'),
                        'url'        => site_url('backoffice/jurisdiction-level-configs'),
                        'permission' => 'backoffice/jurisdiction-level-configs',
                    ],
                ],
            ],
            [
                'label' => lang('Backoffice.nav_notifications'),
                'icon'  => 'notifications',
                'items' => [
                    [
                        'icon'       => 'notifications',
                        'color'      => 'teal',
                        'title'      => lang('Backoffice.nav_ntf_complainants'),
                        'desc'       => lang('Backoffice.modules_desc_ntf_complainants'),
                        'url'        => site_url('backoffice/notifications/complainants'),
                        'permission' => 'backoffice/notifications/complainants',
                    ],
                    [
                        'icon'       => 'notifications',
                        'color'      => 'blue',
                        'title'      => lang('Backoffice.nav_ntf_users'),
                        'desc'       => lang('Backoffice.modules_desc_ntf_users'),
                        'url'        => site_url('backoffice/notifications/users'),
                        'permission' => 'backoffice/notifications/users',
                    ],
                ],
            ],
            [
                'label' => lang('Backoffice.nav_logs'),
                'icon'  => 'logs',
                'items' => [
                    [
                        'icon'       => 'logs',
                        'color'      => 'slate',
                        'title'      => lang('Backoffice.nav_logs_complainants'),
                        'desc'       => lang('Backoffice.modules_desc_logs_complainants'),
                        'url'        => site_url('backoffice/system-logs/complainants'),
                        'permission' => 'backoffice/system-logs/complainants',
                    ],
                    [
                        'icon'       => 'logs',
                        'color'      => 'slate',
                        'title'      => lang('Backoffice.nav_logs_users'),
                        'desc'       => lang('Backoffice.modules_desc_logs_users'),
                        'url'        => site_url('backoffice/system-logs/users'),
                        'permission' => 'backoffice/system-logs/users',
                    ],
                ],
            ],
        ];

        // Filter each group's items by permission; remove empty groups.
        $filtered = [];
        foreach ($all as $group) {
            $items = [];
            foreach ($group['items'] as $item) {
                $perm = (string) ($item['permission'] ?? '');
                if ($isAdmin || $perm === '' || BackofficeAccess::can($perm)) {
                    $items[] = $item;
                }
            }
            if ($items !== []) {
                $group['items'] = $items;
                $filtered[]     = $group;
            }
        }

        return $filtered;
    }

    /**
     * Administrator profiles can always see all home modules.
     */
    private function isAdministratorProfile(): bool
    {
        $profileId = (int) (session(BackofficeAccess::SESSION_PROFIL_ID) ?? 0);
        if ($profileId < 1) {
            return false;
        }

        try {
            $row = db_connect()
                ->table('administration.profil')
                ->select('code_profil, libelle_profil')
                ->where('profil_id', $profileId)
                ->get()
                ->getRowArray();
        } catch (\Throwable $e) {
            return false;
        }

        $code  = mb_strtolower(trim((string) ($row['code_profil'] ?? '')));
        $label = mb_strtolower(trim((string) ($row['libelle_profil'] ?? '')));

        return $code === 'administrator'
            || $code === 'admin'
            || str_contains($label, 'administrator')
            || str_contains($label, 'administrateur')
            || str_contains($label, 'admin');
    }
}
