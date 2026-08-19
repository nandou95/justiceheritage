<?php

namespace Modules\Complaint\Controllers;

use Modules\Complaint\Services\ComplaintTypeService;

class ComplaintTypes extends \App\Controllers\BaseController
{
    private ComplaintTypeService $service;

    public function __construct()
    {
        $this->service = new ComplaintTypeService();
    }

    public function index()
    {
        if (! can_access('backoffice/complaint-stages')) {
            return redirect()->to(site_url('backoffice'))->with('error', lang('Backoffice.login_err_unauthorized_access'));
        }
        $status = $this->request->getGet('status');
        $active = $status === 'true' ? true : ($status === 'false' ? false : null);

        return view('Modules\Complaint\Views\complaint_types\index', [
            'title'   => lang('Backoffice.ct_title'),
            'active'  => 'complaint-types',
            'items'   => $this->service->list($active),
            'filters' => ['status' => $status],
            'user'    => ['name' => lang('Backoffice.user_sample'), 'role' => lang('Backoffice.role_sample')],
        ]);
    }

    public function store()
    {
        if (! can_access('backoffice/complaint-stages/create')) {
            return redirect()->to(site_url('backoffice'))->with('error', lang('Backoffice.login_err_unauthorized_access'));
        }
        $result = $this->service->save(null, $this->request->getPost());

        return $this->finish($result, lang('Backoffice.ct_created'));
    }

    public function update(int $id)
    {
        if (! can_access('backoffice/complaint-stages/edit')) {
            return redirect()->to(site_url('backoffice'))->with('error', lang('Backoffice.login_err_unauthorized_access'));
        }
        $result = $this->service->save($id, $this->request->getPost());

        return $this->finish($result, lang('Backoffice.ct_updated'));
    }

    public function toggleStatus(int $id)
    {
        if (! can_access('backoffice/complaint-stages/toggle-status')) {
            return redirect()->to(site_url('backoffice'))->with('error', lang('Backoffice.login_err_unauthorized_access'));
        }
        $result = $this->service->toggle($id);
        if (! ($result['ok'] ?? false)) {
            return redirect()->back()->with('error', $result['errors'][0] ?? lang('Backoffice.ct_err_save'));
        }

        return redirect()->back()->with(
            'success',
            ($result['activated'] ?? false) ? lang('Backoffice.ct_activated') : lang('Backoffice.ct_deactivated')
        );
    }

    private function finish(array $result, string $success)
    {
        if (! ($result['ok'] ?? false)) {
            return redirect()->back()->withInput()->with('errors', $result['errors'] ?? [lang('Backoffice.ct_err_save')]);
        }

        return redirect()->to(site_url('backoffice/complaint-types'))->with('success', $success);
    }
}
