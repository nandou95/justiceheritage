<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Give every commune a stable four-character code derived from its primary key.
 */
class BackfillCommuneCodes extends Migration
{
    public function up()
    {
        $stats = $this->db->query(
            'SELECT COUNT(*)::int AS total, MAX(commune_id)::int AS max_id
             FROM localite.localite_commune'
        )->getRowArray();

        if ((int) ($stats['max_id'] ?? 0) > 9999) {
            throw new \RuntimeException(
                'Cannot create four-character commune codes: commune_id exceeds 9999.'
            );
        }

        $this->db->query(
            "UPDATE localite.localite_commune
             SET code_commune = LPAD(commune_id::text, 4, '0')
             WHERE code_commune IS DISTINCT FROM LPAD(commune_id::text, 4, '0')"
        );

        $this->db->query(
            'ALTER TABLE localite.localite_commune
             ALTER COLUMN code_commune SET NOT NULL'
        );

        $this->db->query(
            <<<'SQL'
                DO $$
                BEGIN
                    IF NOT EXISTS (
                        SELECT 1
                        FROM pg_constraint
                        WHERE conname = 'chk_localite_commune_code_length'
                          AND conrelid = 'localite.localite_commune'::regclass
                    ) THEN
                        ALTER TABLE localite.localite_commune
                        ADD CONSTRAINT chk_localite_commune_code_length
                        CHECK (char_length(code_commune) = 4);
                    END IF;
                END
                $$
            SQL
        );

        $this->db->query(
            'CREATE UNIQUE INDEX IF NOT EXISTS uq_localite_commune_code
             ON localite.localite_commune (code_commune)'
        );
    }

    public function down()
    {
        $this->db->query(
            'DROP INDEX IF EXISTS localite.uq_localite_commune_code'
        );
        $this->db->query(
            'ALTER TABLE localite.localite_commune
             DROP CONSTRAINT IF EXISTS chk_localite_commune_code_length'
        );
        $this->db->query(
            'ALTER TABLE localite.localite_commune
             ALTER COLUMN code_commune DROP NOT NULL'
        );
    }
}
