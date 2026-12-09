<?php
/**
 * Modèle LigneCommande : accès aux données des lignes de commande.
 */
require_once __DIR__ . '/../config/db.php';

class LigneCommandeModel {
    
    private PDO $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    public function findByCommandeId(int $commandeId): array {
        $stmt = $this->db->prepare("
            SELECT id_lc, commande_id, produit_id, quantite, prix_unitaire_ht, taux_tva,
                   total_ttc, frais_livraison
            FROM ligne_commande
            WHERE commande_id = :commande_id
        ");
        $stmt->execute(['commande_id' => $commandeId]);
        return $stmt->fetchAll();
    }
}