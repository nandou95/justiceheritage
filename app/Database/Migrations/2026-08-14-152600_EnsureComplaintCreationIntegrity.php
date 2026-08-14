<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Database safeguards used by the atomic complaint creation workflow.
 */
class EnsureComplaintCreationIntegrity extends Migration
{
    public function up()
    {
        $this->db->query(
            'CREATE UNIQUE INDEX IF NOT EXISTS uq_plainte_numero_dossier
             ON plainte.plainte (numero_dossier)
             WHERE numero_dossier IS NOT NULL'
        );
        $this->db->query(
            'CREATE INDEX IF NOT EXISTS idx_plainte_role_plainte
             ON plainte.plainte_role_personne (plainte_id, role_personne_id, personne_id)'
        );
        $this->db->query(
            'CREATE INDEX IF NOT EXISTS idx_plainte_role_personne
             ON plainte.plainte_role_personne (personne_id, plainte_id)'
        );
    }

    public function down()
    {
        $this->db->query('DROP INDEX IF EXISTS plainte.uq_plainte_numero_dossier');
        $this->db->query('DROP INDEX IF EXISTS plainte.idx_plainte_role_plainte');
        $this->db->query('DROP INDEX IF EXISTS plainte.idx_plainte_role_personne');
    }
}
