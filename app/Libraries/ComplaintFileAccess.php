<?php

namespace App\Libraries;

/**
 * Resolves complaint-related files only after proving that the requested
 * resource belongs to the complaint in the URL.
 */
class ComplaintFileAccess
{
    /**
     * @return array{path:string,name:string}|null
     */
    public function resolve(int $complaintId, string $kind, int $resourceId): ?array
    {
        if ($complaintId < 1 || $resourceId < 1) {
            return null;
        }

        $record = match ($kind) {
            'parcel'   => $this->parcel($complaintId, $resourceId),
            'person'   => $this->person($complaintId, $resourceId),
            'document' => $this->document($complaintId, $resourceId),
            'verdict'  => $this->verdict($complaintId, $resourceId),
            'appeal'   => $this->appeal($complaintId, $resourceId),
            default    => null,
        };

        if (! is_array($record)) {
            return null;
        }

        $relative = ltrim(str_replace(['\\', "\0"], ['/', ''], (string) ($record['path'] ?? '')), '/');
        if ($relative === '' || str_contains($relative, '..') || ! $this->allowedPrefix($kind, $relative)) {
            return null;
        }

        $absolute = realpath(WRITEPATH . str_replace('/', DIRECTORY_SEPARATOR, $relative));
        $writeRoot = realpath(WRITEPATH);
        if ($absolute === false || $writeRoot === false || ! is_file($absolute)) {
            return null;
        }

        $rootPrefix = rtrim($writeRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (! str_starts_with($absolute, $rootPrefix)) {
            return null;
        }

        $name = trim((string) ($record['name'] ?? ''));

        return ['path' => $absolute, 'name' => $name !== '' ? basename($name) : basename($absolute)];
    }

    private function parcel(int $complaintId, int $id): ?array
    {
        return $this->row(
            'SELECT upload_titre_foncier AS path, upload_titre_foncier AS name
             FROM plainte.plainte_parcelle
             WHERE plainte_id = ? AND plainte_parcelle_id = ? LIMIT 1',
            [$complaintId, $id]
        );
    }

    private function person(int $complaintId, int $id): ?array
    {
        return $this->row(
            'SELECT pe.upload_cni AS path,
                    CONCAT(\'CNI_\', pe.numero_cni, \'_\', pe.upload_cni) AS name
             FROM plainte.plainte_role_personne prp
             JOIN plaignant.personne pe ON pe.personne_id = prp.personne_id
             WHERE prp.plainte_id = ? AND pe.personne_id = ? LIMIT 1',
            [$complaintId, $id]
        );
    }

    private function document(int $complaintId, int $id): ?array
    {
        return $this->row(
            'SELECT fichier_chemin_stockage AS path, nom_fichier AS name
             FROM plainte.document_plainte
             WHERE plainte_id = ? AND document_plainte_id = ? LIMIT 1',
            [$complaintId, $id]
        );
    }

    private function verdict(int $complaintId, int $id): ?array
    {
        return $this->row(
            'SELECT v.upload_rapport_verdict AS path, v.upload_rapport_verdict AS name
             FROM verdict.verdict v
             JOIN audience.audience_plainte ap ON ap.audience_plainte_id = v.audience_plainte_id
             WHERE ap.plainte_id = ? AND v.verdict_id = ? LIMIT 1',
            [$complaintId, $id]
        );
    }

    private function appeal(int $complaintId, int $id): ?array
    {
        return $this->row(
            'SELECT d.fichier_chemin_stockage AS path, d.nom_fichier AS name
             FROM recours.recours r
             JOIN plainte.document_plainte d ON d.plainte_id = r.nouvelle_plainte_id
             WHERE r.recours_id = ?
               AND (r.plainte_parent_id = ? OR r.nouvelle_plainte_id = ?)
             ORDER BY d.document_plainte_id ASC
             LIMIT 1',
            [$id, $complaintId, $complaintId]
        );
    }

    private function allowedPrefix(string $kind, string $relative): bool
    {
        return match ($kind) {
            'parcel'   => str_starts_with($relative, 'uploads/complaints/parcels/'),
            'person'   => str_starts_with($relative, 'uploads/cni/'),
            'document', 'appeal' => str_starts_with($relative, 'uploads/complaints/')
                || str_starts_with($relative, 'uploads/appeals/'),
            'verdict'  => str_starts_with($relative, 'uploads/verdicts/'),
            default    => false,
        };
    }

    /**
     * @param list<mixed> $params
     * @return array<string, mixed>|null
     */
    private function row(string $sql, array $params): ?array
    {
        try {
            $row = db_connect()->query($sql, $params)->getRowArray();
        } catch (\Throwable $e) {
            log_message('error', 'Complaint file lookup failed: {message}', ['message' => $e->getMessage()]);

            return null;
        }

        return is_array($row) ? $row : null;
    }
}
