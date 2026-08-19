<?php

namespace Modules\Complaint\Models;

use CodeIgniter\Model;

class TypePlainteModel extends Model
{
    protected $table            = 'plainte.type_plainte';
    protected $primaryKey       = 'type_plainte_id';
    protected $returnType       = 'array';
    protected $useAutoIncrement = true;
    protected $useTimestamps    = false;
    protected $allowedFields    = ['description_type_plainte', 'is_active'];

    /**
     * @return list<array<string, mixed>>
     */
    public function listFiltered(?bool $isActive = null): array
    {
        $builder = $this->builder()->orderBy('description_type_plainte', 'ASC');
        if ($isActive === true) {
            $builder->where('is_active', true);
        } elseif ($isActive === false) {
            $builder->where('(is_active = FALSE OR is_active IS NULL)', null, false);
        }

        return $builder->get()->getResultArray();
    }

    /**
     * @return list<array{id:int|string,label:string}>
     */
    public function options(bool $activeOnly = true): array
    {
        $builder = $this->builder()
            ->select('type_plainte_id, description_type_plainte')
            ->orderBy('description_type_plainte', 'ASC');
        if ($activeOnly) {
            $builder->where('is_active', true);
        }

        return array_map(static fn (array $row): array => [
            'id'    => $row['type_plainte_id'],
            'label' => $row['description_type_plainte'],
        ], $builder->get()->getResultArray());
    }

    public function descriptionExists(string $description, ?int $ignoreId = null): bool
    {
        $builder = $this->builder()
            ->where('LOWER(description_type_plainte)', mb_strtolower(trim($description)));
        if ($ignoreId) {
            $builder->where('type_plainte_id !=', $ignoreId);
        }

        return $builder->countAllResults() > 0;
    }
}
