<?php

namespace Modules\Complaint\Services;

use Modules\Administration\Models\AuditLogModel;
use Modules\Complaint\Models\TypePlainteModel;

class ComplaintTypeService
{
    public function __construct(
        private ?TypePlainteModel $types = null,
        private ?AuditLogModel $audit = null
    ) {
        $this->types ??= new TypePlainteModel();
        $this->audit ??= new AuditLogModel();
    }

    /** @return list<array<string, mixed>> */
    public function list(?bool $isActive = null): array
    {
        return array_map(static function (array $row): array {
            $active = db_bool($row['is_active'] ?? false);

            return [
                'id'          => (int) $row['type_plainte_id'],
                'description' => (string) ($row['description_type_plainte'] ?? ''),
                'is_active'   => $active,
                'status'      => $active ? lang('Backoffice.status_active') : lang('Backoffice.status_inactive'),
            ];
        }, $this->types->listFiltered($isActive));
    }

    /** @return array{ok:bool,errors?:list<string>} */
    public function save(?int $id, array $input): array
    {
        $description = trim((string) ($input['description_type_plainte'] ?? ''));
        if ($description === '') {
            return ['ok' => false, 'errors' => [lang('Backoffice.ct_err_description')]];
        }
        if ($this->types->descriptionExists($description, $id)) {
            return ['ok' => false, 'errors' => [lang('Backoffice.ct_err_duplicate')]];
        }

        $data = ['description_type_plainte' => $description];
        try {
            if ($id === null) {
                $data['is_active'] = true;
                $newId = $this->types->insert($data, true);
                if (! $newId) {
                    throw new \RuntimeException('complaint type insert failed');
                }
                $this->audit->record('CREATE', 'plainte.type_plainte', (int) $newId, null, $data, $this->actorId());
            } else {
                $old = $this->types->find($id);
                if (! $old) {
                    return ['ok' => false, 'errors' => [lang('Backoffice.ct_err_not_found')]];
                }
                $this->types->update($id, $data);
                $this->audit->record('UPDATE', 'plainte.type_plainte', $id, $old, $data, $this->actorId());
            }
        } catch (\Throwable $e) {
            log_message('error', 'Complaint type save failed: {message}', ['message' => $e->getMessage()]);

            return ['ok' => false, 'errors' => [lang('Backoffice.ct_err_save')]];
        }

        return ['ok' => true];
    }

    /** @return array{ok:bool,errors?:list<string>,activated?:bool} */
    public function toggle(int $id): array
    {
        $row = $this->types->find($id);
        if (! $row) {
            return ['ok' => false, 'errors' => [lang('Backoffice.ct_err_not_found')]];
        }
        $active = ! db_bool($row['is_active'] ?? false);
        try {
            $this->types->update($id, ['is_active' => $active]);
        } catch (\Throwable $e) {
            return ['ok' => false, 'errors' => [lang('Backoffice.ct_err_save')]];
        }
        $this->audit->record($active ? 'ACTIVATE' : 'DEACTIVATE', 'plainte.type_plainte', $id, $row, ['is_active' => $active], $this->actorId());

        return ['ok' => true, 'activated' => $active];
    }

    private function actorId(): ?int
    {
        $id = session('backoffice_user_id');

        return $id ? (int) $id : null;
    }
}
