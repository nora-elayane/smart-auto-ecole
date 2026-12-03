<?php
/**
 * Statistiques du tableau de bord.
 * Les dates sont calculées en PHP et passées en paramètres (pas de fonctions SQL propres à MySQL).
 */
class Dashboard {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    private function one($sql, $params = []) {
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    }

    private function all($sql, $params = []) {
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /* ---------------- Gestion (directeur / secrétaire) ---------------- */

    public function countCandidats() {
        return [
            'actifs' => (int)$this->one("SELECT COUNT(*) FROM utilisateur WHERE id_role = 4 AND etat = 'Actif'"),
            'total'  => (int)$this->one("SELECT COUNT(*) FROM utilisateur WHERE id_role = 4"),
        ];
    }

    public function countContratsEnCours() {
        return (int)$this->one("SELECT COUNT(*) FROM contrat WHERE statut = 'En cours'");
    }

    public function countSeancesBetween($from, $to) {
        return (int)$this->one("SELECT COUNT(*) FROM seance WHERE date >= :f AND date <= :t", [':f' => $from, ':t' => $to]);
    }

    /** Séances passées jamais validées par le moniteur */
    public function countSeancesAValider($today, $moniteurId = null) {
        $sql = "SELECT COUNT(*) FROM seance WHERE date < :d AND statut = 'Planifiée'";
        $params = [':d' => $today];
        if ($moniteurId) { $sql .= " AND id_moniteur = :m"; $params[':m'] = $moniteurId; }
        return (int)$this->one($sql, $params);
    }

    /** Séances d'un jour (avec moniteur, véhicule, nombre de candidats) */
    public function seancesDuJour($date, $moniteurId = null) {
        $sql = "SELECT s.*, m.nom AS moniteur_nom, m.prenom AS moniteur_prenom,
                       v.marque, v.immatriculation,
                       (SELECT COUNT(*) FROM participation p WHERE p.id_seance = s.id_seance) AS nb
                FROM seance s
                LEFT JOIN utilisateur m ON s.id_moniteur = m.id_user
                LEFT JOIN vehicule v ON s.id_vehicule = v.id_vehicule
                WHERE s.date = :d";
        $params = [':d' => $date];
        if ($moniteurId) { $sql .= " AND s.id_moniteur = :m"; $params[':m'] = $moniteurId; }
        return $this->all($sql . " ORDER BY s.heure_debut ASC", $params);
    }

    /** Séances à venir (après aujourd'hui) */
    public function prochainesSeances($after, $limit = 5, $moniteurId = null) {
        $sql = "SELECT s.*, m.nom AS moniteur_nom, m.prenom AS moniteur_prenom, v.marque,
                       (SELECT COUNT(*) FROM participation p WHERE p.id_seance = s.id_seance) AS nb
                FROM seance s
                LEFT JOIN utilisateur m ON s.id_moniteur = m.id_user
                LEFT JOIN vehicule v ON s.id_vehicule = v.id_vehicule
                WHERE s.date > :d";
        $params = [':d' => $after];
        if ($moniteurId) { $sql .= " AND s.id_moniteur = :m"; $params[':m'] = $moniteurId; }
        return $this->all($sql . " ORDER BY s.date ASC, s.heure_debut ASC LIMIT " . (int)$limit, $params);
    }

    public function vehicules() {
        return $this->all("SELECT id_vehicule, immatriculation, marque, modele, date_assurance, date_visite_technique, etat FROM vehicule");
    }

    /** Encaissements d'un intervalle [from, to[ */
    public function sumPaiements($from, $toExclusive) {
        return (float)$this->one("SELECT COALESCE(SUM(montant), 0) FROM paiement WHERE date_paiement >= :f AND date_paiement < :t",
            [':f' => $from, ':t' => $toExclusive]);
    }

    /** Paiements depuis une date (regroupés par mois côté PHP) */
    public function paiementsDepuis($from) {
        return $this->all("SELECT date_paiement, montant FROM paiement WHERE date_paiement >= :f", [':f' => $from]);
    }

    /** Reste à payer sur les contrats en cours */
    public function impayes() {
        $rows = $this->all("SELECT c.id_contrat, c.prix_final, COALESCE(SUM(p.montant), 0) AS paye
                            FROM contrat c LEFT JOIN paiement p ON p.id_contrat = c.id_contrat
                            WHERE c.statut = 'En cours'
                            GROUP BY c.id_contrat, c.prix_final");
        $reste = 0; $nb = 0;
        foreach ($rows as $r) {
            $d = max(0, (float)$r['prix_final'] - (float)$r['paye']);
            if ($d > 0) { $reste += $d; $nb++; }
        }
        return ['montant' => $reste, 'nb' => $nb];
    }

    public function contratsParCategorie() {
        return $this->all("SELECT cat.code AS code, COUNT(*) AS n
                           FROM contrat c LEFT JOIN categorie cat ON c.id_categorie = cat.id_categorie
                           WHERE c.statut = 'En cours'
                           GROUP BY cat.code ORDER BY n DESC");
    }

    public function derniersPaiements($limit = 5) {
        return $this->all("SELECT p.montant, p.date_paiement, p.mode_paiement, u.nom, u.prenom
                           FROM paiement p
                           JOIN contrat c ON p.id_contrat = c.id_contrat
                           JOIN utilisateur u ON c.id_user = u.id_user
                           ORDER BY p.id_paiement DESC LIMIT " . (int)$limit);
    }

    public function examensAVenir($today, $limit = 5) {
        return $this->all("SELECT e.type, e.date, u.nom, u.prenom
                           FROM examen e
                           JOIN contrat c ON e.id_contrat = c.id_contrat
                           JOIN utilisateur u ON c.id_user = u.id_user
                           WHERE e.date >= :d AND e.resultat IS NULL
                           ORDER BY e.date ASC LIMIT " . (int)$limit, [':d' => $today]);
    }

    public function resultatsExamens() {
        $out = ['Réussi' => 0, 'Échec' => 0];
        foreach ($this->all("SELECT resultat, COUNT(*) AS n FROM examen WHERE resultat IS NOT NULL GROUP BY resultat") as $r) {
            $out[$r['resultat']] = (int)$r['n'];
        }
        return $out;
    }

    /* ---------------- Candidat ---------------- */

    /** Contrats du candidat avec montant payé */
    public function contratsCandidat($idUser) {
        return $this->all("SELECT c.id_contrat, c.prix_final, c.statut, c.num_enregistrement, cat.code AS categorie,
                                  COALESCE((SELECT SUM(p.montant) FROM paiement p WHERE p.id_contrat = c.id_contrat), 0) AS paye
                           FROM contrat c LEFT JOIN categorie cat ON c.id_categorie = cat.id_categorie
                           WHERE c.id_user = :u ORDER BY c.id_contrat DESC", [':u' => $idUser]);
    }

    /** Séances d'un candidat (à partir d'une date, ou toutes les réalisées) */
    public function seancesCandidat($idUser, $fromDate, $limit = 5) {
        return $this->all("SELECT s.*, p.presence, m.nom AS moniteur_nom, m.prenom AS moniteur_prenom, v.marque
                           FROM participation p
                           JOIN contrat c ON p.id_contrat = c.id_contrat
                           JOIN seance s ON p.id_seance = s.id_seance
                           LEFT JOIN utilisateur m ON s.id_moniteur = m.id_user
                           LEFT JOIN vehicule v ON s.id_vehicule = v.id_vehicule
                           WHERE c.id_user = :u AND s.date >= :d
                           ORDER BY s.date ASC, s.heure_debut ASC LIMIT " . (int)$limit,
                           [':u' => $idUser, ':d' => $fromDate]);
    }

    public function progressionCandidat($idUser) {
        $row = $this->all("SELECT SUM(CASE WHEN s.statut = 'Réalisée' AND s.type = 'Conduite' THEN 1 ELSE 0 END) AS conduite,
                                  SUM(CASE WHEN s.statut = 'Réalisée' AND s.type = 'Code' THEN 1 ELSE 0 END) AS code,
                                  SUM(CASE WHEN p.presence = 'Absent' THEN 1 ELSE 0 END) AS absences
                           FROM participation p
                           JOIN contrat c ON p.id_contrat = c.id_contrat
                           JOIN seance s ON p.id_seance = s.id_seance
                           WHERE c.id_user = :u", [':u' => $idUser]);
        $r = $row[0] ?? [];
        return ['conduite' => (int)($r['conduite'] ?? 0), 'code' => (int)($r['code'] ?? 0), 'absences' => (int)($r['absences'] ?? 0)];
    }

    public function examensCandidat($idUser, $today) {
        return $this->all("SELECT e.type, e.date, e.resultat, e.numero_tentative
                           FROM examen e JOIN contrat c ON e.id_contrat = c.id_contrat
                           WHERE c.id_user = :u AND (e.date >= :d OR e.resultat IS NULL)
                           ORDER BY e.date ASC LIMIT 3", [':u' => $idUser, ':d' => $today]);
    }
}