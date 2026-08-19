<?php

namespace Modules\Complaint\Models;

use CodeIgniter\Model;

class ConfigurationEtapePlainteModel extends Model
{
    protected $table            = 'plainte.configuration_etape_plainte';
    protected $primaryKey       = 'configuration_etape_plainte_id';
    protected $returnType       = 'array';
    protected $useAutoIncrement = true;
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'etape_plainte_actuel_id',
        'etape_plainte_suivant_id',
        'etape_plainte_action_id',
        'url_route',
        'is_active',
        'type_plainte_id',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function listFiltered(?int $niveauActuelId = null, ?bool $isActive = null, ?int $typePlainteId = null): array
    {
        $sql = <<<'SQL'
            SELECT
                c.configuration_etape_plainte_id,
                c.etape_plainte_actuel_id,
                c.etape_plainte_suivant_id,
                c.etape_plainte_action_id,
                c.url_route,
                c.is_active,
                c.type_plainte_id,
                tp.description_type_plainte,
                ea.description_etape_plainte AS etape_actuel,
                ea.niveau_juridiction_id AS niveau_actuel_id,
                nja.desc_niveau_juridiction AS niveau_actuel,
                es.description_etape_plainte AS etape_suivant,
                es.niveau_juridiction_id AS niveau_suivant_id,
                njs.desc_niveau_juridiction AS niveau_suivant,
                acta.desc_etape_plainte_action AS action_actuel
            FROM plainte.configuration_etape_plainte AS c
            JOIN plainte.etape_plainte AS ea
                ON ea.etape_plainte_id = c.etape_plainte_actuel_id
            LEFT JOIN juridiction.niveau_juridiction AS nja
                ON nja.niveau_juridiction_id = ea.niveau_juridiction_id
            JOIN plainte.etape_plainte AS es
                ON es.etape_plainte_id = c.etape_plainte_suivant_id
            LEFT JOIN juridiction.niveau_juridiction AS njs
                ON njs.niveau_juridiction_id = es.niveau_juridiction_id
            LEFT JOIN plainte.etape_plainte_action AS acta
                ON acta.etape_plainte_action_id = c.etape_plainte_action_id
            LEFT JOIN plainte.type_plainte AS tp ON tp.type_plainte_id = c.type_plainte_id
            WHERE 1 = 1
        SQL;

        $params = [];
        if ($niveauActuelId) {
            $sql .= ' AND ea.niveau_juridiction_id = ?';
            $params[] = $niveauActuelId;
        }
        if ($isActive === true) {
            $sql .= ' AND c.is_active = TRUE';
        } elseif ($isActive === false) {
            $sql .= ' AND (c.is_active = FALSE OR c.is_active IS NULL)';
        }
        if ($typePlainteId) {
            $sql .= ' AND c.type_plainte_id = ?';
            $params[] = $typePlainteId;
        }

        $sql .= ' ORDER BY nja.desc_niveau_juridiction ASC NULLS LAST, ea.description_etape_plainte ASC';

        return $this->db->query($sql, $params)->getResultArray();
    }

    public function transitionExists(int $actuelId, int $actionId, int $suivantId, int $typePlainteId, ?int $ignoreId = null): bool
    {
        $builder = $this->builder()
            ->where('etape_plainte_actuel_id', $actuelId)
            ->where('etape_plainte_action_id', $actionId)
            ->where('etape_plainte_suivant_id', $suivantId);
        $builder->where('type_plainte_id', $typePlainteId);
        if ($ignoreId) {
            $builder->where('configuration_etape_plainte_id !=', $ignoreId);
        }

        return $builder->countAllResults() > 0;
    }

    /**
     * Resolve the next stage for a current stage + action transition.
     */
    public function findNextStageId(int $actuelId, int $actionId, int $typePlainteId): ?int
    {
        $row = $this->builder()
            ->select('etape_plainte_suivant_id')
            ->where('etape_plainte_actuel_id', $actuelId)
            ->where('etape_plainte_action_id', $actionId)
            ->where('type_plainte_id', $typePlainteId)
            ->where('(is_active IS NULL OR is_active = TRUE)', null, false)
            ->orderBy('configuration_etape_plainte_id', 'ASC')
            ->get(1)
            ->getRowArray();

        if (! $row || empty($row['etape_plainte_suivant_id'])) {
            return null;
        }

        return (int) $row['etape_plainte_suivant_id'];
    }

    public function findInitialNextStageId(int $typePlainteId, int $actionId, int $niveauJuridictionId): ?int
    {
        $row = $this->db->table($this->table . ' AS c')
            ->select('c.etape_plainte_suivant_id')
            ->join('plainte.etape_plainte AS e', 'e.etape_plainte_id = c.etape_plainte_actuel_id')
            ->join('plainte.etape_plainte AS next_e', 'next_e.etape_plainte_id = c.etape_plainte_suivant_id')
            ->where('c.type_plainte_id', $typePlainteId)
            ->where('e.type_plainte_id', $typePlainteId)
            ->where('next_e.type_plainte_id', $typePlainteId)
            ->where('e.niveau_juridiction_id', $niveauJuridictionId)
            ->where('c.etape_plainte_action_id', $actionId)
            ->where('(c.is_active IS NULL OR c.is_active = TRUE)', null, false)
            ->orderBy('c.configuration_etape_plainte_id', 'ASC')
            ->get(1)
            ->getRowArray();

        return ! empty($row['etape_plainte_suivant_id']) ? (int) $row['etape_plainte_suivant_id'] : null;
    }

    /**
     * @deprecated Use transitionExists()
     */
    public function pairExists(int $actuelId, int $suivantId, ?int $ignoreId = null): bool
    {
        $builder = $this->builder()
            ->where('etape_plainte_actuel_id', $actuelId)
            ->where('etape_plainte_suivant_id', $suivantId);
        if ($ignoreId) {
            $builder->where('configuration_etape_plainte_id !=', $ignoreId);
        }

        return $builder->countAllResults() > 0;
    }
}
