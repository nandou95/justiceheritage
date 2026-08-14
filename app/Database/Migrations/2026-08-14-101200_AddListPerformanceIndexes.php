<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Indexes for list filters, joins, and ORDER BY columns used by paginated screens.
 */
class AddListPerformanceIndexes extends Migration
{
    public function up()
    {
        $statements = [
            'CREATE INDEX IF NOT EXISTS idx_plainte_juridiction_depot ON plainte.plainte (juridiction_id, date_depot DESC)',
            'CREATE INDEX IF NOT EXISTS idx_plainte_niveau_depot ON plainte.plainte (niveau_juridiction_id, date_depot DESC)',
            'CREATE INDEX IF NOT EXISTS idx_plainte_statut ON plainte.plainte (statut_plainte_id)',
            'CREATE INDEX IF NOT EXISTS idx_plainte_etape ON plainte.plainte (etape_plainte_id)',
            'CREATE INDEX IF NOT EXISTS idx_plainte_parent ON plainte.plainte (plainte_parent_id)',
            'CREATE INDEX IF NOT EXISTS idx_plainte_numero ON plainte.plainte (numero_dossier)',
            'CREATE INDEX IF NOT EXISTS idx_prp_plainte ON plainte.plainte_role_personne (plainte_id, personne_id, role_personne_id)',
            'CREATE INDEX IF NOT EXISTS idx_prp_personne ON plainte.plainte_role_personne (personne_id, role_personne_id)',
            'CREATE INDEX IF NOT EXISTS idx_parcelle_plainte ON plainte.plainte_parcelle (plainte_id)',
            'CREATE INDEX IF NOT EXISTS idx_recours_juridiction_date ON recours.recours (juridiction_id, date_recours DESC)',
            'CREATE INDEX IF NOT EXISTS idx_recours_niveau_date ON recours.recours (niveau_juridiction_id, date_recours DESC)',
            'CREATE INDEX IF NOT EXISTS idx_audience_court_date ON audience.audience (juridiction_audience_id, date_audience DESC)',
            'CREATE INDEX IF NOT EXISTS idx_audience_province_date ON audience.audience (province_audience_id, date_audience DESC)',
            'CREATE INDEX IF NOT EXISTS idx_audience_statut ON audience.audience (statut_audience_id)',
            'CREATE INDEX IF NOT EXISTS idx_audience_plainte_audience ON audience.audience_plainte (audience_id)',
            'CREATE INDEX IF NOT EXISTS idx_audience_plainte_plainte ON audience.audience_plainte (plainte_id)',
            'CREATE INDEX IF NOT EXISTS idx_convocation_court_date ON convocation.convocation (juridiction_lieu_audience_id, date_audience DESC)',
            'CREATE INDEX IF NOT EXISTS idx_convocation_plainte ON convocation.convocation (plainte_id)',
            'CREATE INDEX IF NOT EXISTS idx_verdict_juridiction_date ON verdict.verdict (juridiction_id, date_verdict DESC)',
            'CREATE INDEX IF NOT EXISTS idx_verdict_audience_plainte ON verdict.verdict (audience_plainte_id)',
            'CREATE INDEX IF NOT EXISTS idx_transfert_source ON transfert.transfert_dossier (juridiction_source_id, date_transfert DESC)',
            'CREATE INDEX IF NOT EXISTS idx_transfert_dest ON transfert.transfert_dossier (juridiction_dest_id, date_transfert DESC)',
            'CREATE INDEX IF NOT EXISTS idx_transfert_plainte ON transfert.transfert_dossier (plainte_id)',
            'CREATE INDEX IF NOT EXISTS idx_utilisateur_juridiction ON administration.utilisateur (juridiction_id, profil_id)',
            'CREATE INDEX IF NOT EXISTS idx_utilisateur_profil ON administration.utilisateur (profil_id)',
            'CREATE INDEX IF NOT EXISTS idx_personne_naissance ON plaignant.personne (province_naissance_id, commune_naissance_id)',
            'CREATE INDEX IF NOT EXISTS idx_ntf_personne_created ON notification.notification_personne (personne_id, created_at DESC)',
            'CREATE INDEX IF NOT EXISTS idx_ntf_personne_status ON notification.notification_personne (statut_notification_id, created_at DESC)',
            'CREATE INDEX IF NOT EXISTS idx_ntf_user_created ON notification.notification_utilisateur (utilisateur_id, created_at DESC)',
            'CREATE INDEX IF NOT EXISTS idx_ntf_user_status ON notification.notification_utilisateur (utilisateur_id, statut_notification_id)',
            'CREATE INDEX IF NOT EXISTS idx_audit_created ON audit_log.audit_log (created_at DESC, utilisateur_id)',
            'CREATE INDEX IF NOT EXISTS idx_audit_personne_created ON audit_log.audit_log_personne (created_at DESC, personne_id)',
            'CREATE INDEX IF NOT EXISTS idx_juridiction_geo ON juridiction.juridiction (province_id, commune_id, niveau_juridiction_id)',
        ];

        foreach ($statements as $sql) {
            try {
                $this->db->query($sql);
            } catch (\Throwable $e) {
                log_message('error', 'List index skipped: {sql} ({message})', [
                    'sql'     => $sql,
                    'message' => $e->getMessage(),
                ]);
            }
        }
    }

    public function down()
    {
        $indexes = [
            'plainte.idx_plainte_juridiction_depot',
            'plainte.idx_plainte_niveau_depot',
            'plainte.idx_plainte_statut',
            'plainte.idx_plainte_etape',
            'plainte.idx_plainte_parent',
            'plainte.idx_plainte_numero',
            'plainte.idx_prp_plainte',
            'plainte.idx_prp_personne',
            'plainte.idx_parcelle_plainte',
            'recours.idx_recours_juridiction_date',
            'recours.idx_recours_niveau_date',
            'audience.idx_audience_court_date',
            'audience.idx_audience_province_date',
            'audience.idx_audience_statut',
            'audience.idx_audience_plainte_audience',
            'audience.idx_audience_plainte_plainte',
            'convocation.idx_convocation_court_date',
            'convocation.idx_convocation_plainte',
            'verdict.idx_verdict_juridiction_date',
            'verdict.idx_verdict_audience_plainte',
            'transfert.idx_transfert_source',
            'transfert.idx_transfert_dest',
            'transfert.idx_transfert_plainte',
            'administration.idx_utilisateur_juridiction',
            'administration.idx_utilisateur_profil',
            'plaignant.idx_personne_naissance',
            'notification.idx_ntf_personne_created',
            'notification.idx_ntf_personne_status',
            'notification.idx_ntf_user_created',
            'notification.idx_ntf_user_status',
            'audit_log.idx_audit_created',
            'audit_log.idx_audit_personne_created',
            'juridiction.idx_juridiction_geo',
        ];

        foreach ($indexes as $index) {
            try {
                $this->db->query('DROP INDEX IF EXISTS ' . $index);
            } catch (\Throwable $e) {
                // Keep rollback best-effort.
            }
        }
    }
}
