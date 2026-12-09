<?php
/**
 * Modèle Commande : accès aux données des commandes.
 */
require_once __DIR__ . '/../config/db.php';

class CommandeModel {
    
    private PDO $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    public function findByUserId(int $userId): array {
        $stmt = $this->db->prepare("
            SELECT id_c, numero_c, user_id, statut_c, adresse_livraison, telephone,
                   date_c, total_ht, tva, total_ttc, frais_livraison, mode_paiement
            FROM commande
            WHERE user_id = :user_id
            ORDER BY date_c DESC
        ");
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }
}
