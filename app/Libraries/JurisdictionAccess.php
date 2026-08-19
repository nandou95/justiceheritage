<?php

namespace App\Libraries;

/**
 * Record-level jurisdiction authorization for authenticated back-office users.
 *
 * Administrators may access every jurisdiction. Other users are restricted to
 * the jurisdiction assigned on administration.utilisateur.
 */
class JurisdictionAccess
{
    /** @var array{user_id:int,jurisdiction_id:int,is_admin:bool}|null */
    private static ?array $sharedContext = null;

    /** @var array{user_id:int,jurisdiction_id:int,is_admin:bool}|null */
    private ?array $context = null;

    /**
     * @return array{user_id:int,jurisdiction_id:int,is_admin:bool}
     */
    public function context(): array
    {
        if ($this->context !== null) {
            return $this->context;
        }
        if (self::$sharedContext !== null) {
            return $this->context = self::$sharedContext;
        }

        $userId = (int) (session(BackofficeAuth::SESSION_USER_ID) ?? 0);
        if ($userId < 1) {
            return $this->context = ['user_id' => 0, 'jurisdiction_id' => 0, 'is_admin' => false];
        }

        try {
            $row = db_connect()->table('administration.utilisateur u')
                ->select('u.juridiction_id, p.code_profil, p.libelle_profil')
                ->join('administration.profil p', 'p.profil_id = u.profil_id', 'left')
                ->where('u.utilisateur_id', $userId)
                ->get()
                ->getFirstRow('array');
        } catch (\Throwable $e) {
            log_message('error', 'Jurisdiction context load failed: {message}', ['message' => $e->getMessage()]);
            $row = null;
        }

        $profile = mb_strtolower(trim(
            (string) ($row['code_profil'] ?? '') . ' ' . (string) ($row['libelle_profil'] ?? '')
        ));
        $isAdmin = preg_match('/\b(admin|administrator|administrateur)\b/u', $profile) === 1;

        return $this->context = self::$sharedContext = [
            'user_id'         => $userId,
            'jurisdiction_id' => (int) ($row['juridiction_id'] ?? 0),
            'is_admin'        => $isAdmin,
        ];
    }

    public function isAdministrator(): bool
    {
        return $this->context()['is_admin'];
    }

    public function jurisdictionId(): int
    {
        return $this->context()['jurisdiction_id'];
    }

    public function canAccessJurisdiction(int $jurisdictionId): bool
    {
        $context = $this->context();

        return $context['user_id'] > 0
            && ($context['is_admin']
                || ($context['jurisdiction_id'] > 0 && $context['jurisdiction_id'] === $jurisdictionId));
    }

    /**
     * Force a list filter to the user's jurisdiction. Administrators retain
     * the requested filter.
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function scopeFilters(array $filters, string $key = 'juridiction_id'): array
    {
        if (! $this->isAdministrator()) {
            $jurisdictionId = $this->jurisdictionId();
            $filters[$key] = $jurisdictionId > 0 ? $jurisdictionId : -1;
        }

        return $filters;
    }

    /**
     * @param list<array<string, mixed>> $options
     * @return list<array<string, mixed>>
     */
    public function scopeJurisdictionOptions(array $options): array
    {
        if ($this->isAdministrator()) {
            return $options;
        }

        $jurisdictionId = $this->jurisdictionId();

        return array_values(array_filter(
            $options,
            static fn (array $option): bool => (int) ($option['id'] ?? 0) === $jurisdictionId
        ));
    }

    public function canAccessComplaint(int $id): bool
    {
        return $this->canAccessEntity('plainte.plainte', 'plainte_id', 'juridiction_id', $id);
    }

    public function canUseComplaintAsAppealParent(int $complaintId): bool
    {
        if ($this->isAdministrator() || $complaintId < 1) {
            return $this->isAdministrator();
        }

        try {
            $row = db_connect()->query(
                'SELECT p.juridiction_id,
                        EXISTS (
                            SELECT 1
                            FROM juridiction.configuration_juridiction cj
                            WHERE cj.juridiction_id = p.juridiction_id
                              AND cj.juridiction_parent_id = ?
                              AND cj.type_plainte_id = p.type_plainte_id
                              AND (cj.is_active IS NULL OR cj.is_active = TRUE)
                        ) AS routes_to_user
                 FROM plainte.plainte p
                 WHERE p.plainte_id = ? LIMIT 1',
                [$this->jurisdictionId(), $complaintId]
            )->getRowArray();
        } catch (\Throwable $e) {
            return false;
        }

        return $this->canAccessJurisdiction((int) ($row['juridiction_id'] ?? 0))
            || db_bool($row['routes_to_user'] ?? false);
    }

    public function canAccessAppeal(int $id): bool
    {
        return $this->canAccessEntity('recours.recours', 'recours_id', 'juridiction_id', $id);
    }

    public function canAccessHearing(int $id): bool
    {
        return $this->canAccessEntity('audience.audience', 'audience_id', 'juridiction_audience_id', $id);
    }

    public function canAccessSummons(int $id): bool
    {
        return $this->canAccessEntity(
            'convocation.convocation',
            'convocation_id',
            'juridiction_lieu_audience_id',
            $id
        );
    }

    public function canAccessVerdict(int $id): bool
    {
        return $this->canAccessEntity('verdict.verdict', 'verdict_id', 'juridiction_id', $id);
    }

    public function canAccessTransfer(int $id): bool
    {
        if ($this->isAdministrator()) {
            return true;
        }

        try {
            $row = db_connect()->table('transfert.transfert_dossier')
                ->select('juridiction_source_id, juridiction_dest_id')
                ->where('transfert_dossier_id', $id)
                ->get()
                ->getFirstRow('array');
        } catch (\Throwable $e) {
            return false;
        }

        return $this->canAccessJurisdiction((int) ($row['juridiction_source_id'] ?? 0))
            || $this->canAccessJurisdiction((int) ($row['juridiction_dest_id'] ?? 0));
    }

    public function canReceiveTransfer(int $id): bool
    {
        if ($this->isAdministrator()) {
            return true;
        }

        try {
            $row = db_connect()->table('transfert.transfert_dossier')
                ->select('juridiction_dest_id')
                ->where('transfert_dossier_id', $id)
                ->get()
                ->getFirstRow('array');
        } catch (\Throwable $e) {
            return false;
        }

        return $this->canAccessJurisdiction((int) ($row['juridiction_dest_id'] ?? 0));
    }

    public function canAccessComplaintDocument(int $documentId): bool
    {
        if ($this->isAdministrator()) {
            return true;
        }

        try {
            $row = db_connect()->query(
                'SELECT p.juridiction_id
                 FROM plainte.document_plainte d
                 JOIN plainte.plainte p ON p.plainte_id = d.plainte_id
                 WHERE d.document_plainte_id = ? LIMIT 1',
                [$documentId]
            )->getRowArray();
        } catch (\Throwable $e) {
            return false;
        }

        return $this->canAccessJurisdiction((int) ($row['juridiction_id'] ?? 0));
    }

    private function canAccessEntity(
        string $table,
        string $primaryKey,
        string $jurisdictionField,
        int $id
    ): bool {
        if ($this->isAdministrator()) {
            return true;
        }

        if ($id < 1 || $this->jurisdictionId() < 1) {
            return false;
        }

        try {
            $row = db_connect()->table($table)
                ->select($jurisdictionField)
                ->where($primaryKey, $id)
                ->get()
                ->getFirstRow('array');
        } catch (\Throwable $e) {
            return false;
        }

        return $this->canAccessJurisdiction((int) ($row[$jurisdictionField] ?? 0));
    }
}
