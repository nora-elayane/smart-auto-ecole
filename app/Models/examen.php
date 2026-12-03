<?php
/**
 * Modèle Examen — table `examen`
 * (id_examen, type ENUM('Code','Conduite'), date, resultat ENUM('Réussi','Échec') NULL,
 *  numero_tentative, id_contrat)
 * resultat NULL = examen programmé, résultat pas encore saisi.
 */
class Examen {
    private $conn;
    private $table = 'examen';

    public function __construct($db) {
        $this->conn = $db;
    }

    /** Requête de base : examen + candidat + catégorie de permis du contrat */
    private function baseSelect(): string {
        return "SELECT e.id_examen, e.type, e.date, e.resultat, e.numero_tentative, e.id_contrat,
                       c.num_enregistrement, c.statut AS statut_contrat,
                       u.nom, u.prenom, u.telephone,
                       cat.code AS categorie
                FROM {$this->table} e
                JOIN contrat c      ON c.id_contrat = e.id_contrat
                JOIN utilisateur u  ON u.id_user = c.id_user
                LEFT JOIN categorie cat ON cat.id_categorie = c.id_categorie";
    }

    private function fetchAll(string $where = '', array $params = []): array {
        $sql = $this->baseSelect() . ($where ? " WHERE $where" : '') . " ORDER BY e.date DESC, e.id_examen DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /* ---------- UC12 : consultation selon le rôle ---------- */

    public function getAll(): array {
        return $this->fetchAll();
    }

    /** Examens d'un candidat (tous ses contrats) */
    public function getByUser(int $id_user): array {
        return $this->fetchAll('c.id_user = :u', [':u' => $id_user]);
    }

    /** Examens des candidats qui ont suivi au moins une séance avec ce moniteur */
    public function getByMoniteur(int $id_moniteur): array {
        return $this->fetchAll(
            "e.id_contrat IN (SELECT p.id_contrat FROM participation p
                              JOIN seance s ON s.id_seance = p.id_seance
                              WHERE s.id_moniteur = :m)",
            [':m' => $id_moniteur]
        );
    }

    public function getById(int $id): ?array {
        $rows = $this->fetchAll('e.id_examen = :id', [':id' => $id]);
        return $rows[0] ?? null;
    }

    /* ---------- UC11 : programmation ---------- */

    /** Contrats "En cours" avec candidat et catégorie (liste de choix du formulaire) */
    public function getContratsEnCours(): array {
        $sql = "SELECT c.id_contrat, c.num_enregistrement, c.prix_final, u.nom, u.prenom, cat.code AS categorie,
                       COALESCE((SELECT SUM(p.montant) FROM paiement p WHERE p.id_contrat = c.id_contrat), 0) AS total_paye
                FROM contrat c
                JOIN utilisateur u ON u.id_user = c.id_user
                LEFT JOIN categorie cat ON cat.id_categorie = c.id_categorie
                WHERE c.statut = 'En cours'
                ORDER BY u.nom, u.prenom";
        return $this->conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Situation d'un contrat pour un type d'examen :
     * nb d'examens déjà programmés/passés, réussi ?, examen en attente (date) ?
     */
    public function situation(int $id_contrat, string $type, ?int $excludeId = null): array {
        $sql = "SELECT id_examen, date, resultat FROM {$this->table}
                WHERE id_contrat = :c AND type = :t";
        $params = [':c' => $id_contrat, ':t' => $type];
        if ($excludeId) { $sql .= " AND id_examen <> :x"; $params[':x'] = $excludeId; }
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return self::resume($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /** Situation de tous les contrats d'un coup : [id_contrat => ['Code' => [...], 'Conduite' => [...]]] */
    public function situations(): array {
        $rows = $this->conn->query("SELECT id_contrat, type, date, resultat FROM {$this->table}")->fetchAll(PDO::FETCH_ASSOC);
        $by = [];
        foreach ($rows as $r) { $by[$r['id_contrat']][$r['type']][] = $r; }
        $out = [];
        foreach ($by as $idc => $types) {
            foreach (['Code', 'Conduite'] as $t) { $out[$idc][$t] = self::resume($types[$t] ?? []); }
        }
        return $out;
    }

    public static function resume(array $rows): array {
        $reussi = false; $pending = null;
        foreach ($rows as $r) {
            if ($r['resultat'] === 'Réussi') $reussi = true;
            if ($r['resultat'] === null || $r['resultat'] === '') $pending = $r['date'];
        }
        return ['nb' => count($rows), 'reussi' => $reussi, 'pending' => $pending];
    }

    public function create(array $d) {
        $sql = "INSERT INTO {$this->table} (type, date, resultat, numero_tentative, id_contrat)
                VALUES (:type, :date, NULL, :n, :c)";
        $stmt = $this->conn->prepare($sql);
        $ok = $stmt->execute([':type' => $d['type'], ':date' => $d['date'], ':n' => $d['numero_tentative'], ':c' => $d['id_contrat']]);
        return $ok ? (int)$this->conn->lastInsertId() : false;
    }

    /** Reprogrammation : uniquement tant qu'aucun résultat n'est saisi */
    public function updateDate(int $id, string $date): bool {
        $stmt = $this->conn->prepare("UPDATE {$this->table} SET date = :d WHERE id_examen = :id AND resultat IS NULL");
        $stmt->execute([':d' => $date, ':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    public function delete(int $id): bool {
        $stmt = $this->conn->prepare("DELETE FROM {$this->table} WHERE id_examen = :id AND resultat IS NULL");
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    /** Reste à payer d'un contrat (0 si soldé) */
    public function resteAPayer(int $id_contrat): float {
        $stmt = $this->conn->prepare(
            "SELECT c.prix_final - COALESCE((SELECT SUM(p.montant) FROM paiement p WHERE p.id_contrat = c.id_contrat), 0)
             FROM contrat c WHERE c.id_contrat = :c");
        $stmt->execute([':c' => $id_contrat]);
        return max(0.0, round((float)$stmt->fetchColumn(), 2));
    }

    /**
     * Saisie / correction du résultat + mise à jour automatique du contrat :
     *  - Code ET Conduite réussis  -> contrat "Terminé"
     *  - sinon (après une correction) -> contrat "En cours" s'il était "Terminé"
     * Retourne le nouveau statut du contrat s'il a changé, sinon null. Lève une exception en cas d'erreur.
     */
    public function setResultat(int $id, string $resultat, int $id_contrat): ?string {
        $this->conn->beginTransaction();
        try {
            $stmt = $this->conn->prepare("UPDATE {$this->table} SET resultat = :r WHERE id_examen = :id");
            $stmt->execute([':r' => $resultat, ':id' => $id]);

            $stmt = $this->conn->prepare("SELECT COUNT(DISTINCT type) FROM {$this->table}
                                          WHERE id_contrat = :c AND resultat = 'Réussi'");
            $stmt->execute([':c' => $id_contrat]);
            $tousReussis = ((int)$stmt->fetchColumn() === 2);

            $stmt = $this->conn->prepare("SELECT statut FROM contrat WHERE id_contrat = :c");
            $stmt->execute([':c' => $id_contrat]);
            $statut = $stmt->fetchColumn();

            $change = null;
            if ($tousReussis && $statut === 'En cours')        $change = 'Terminé';
            elseif (!$tousReussis && $statut === 'Terminé')    $change = 'En cours';
            if ($change) {
                $stmt = $this->conn->prepare("UPDATE contrat SET statut = :s WHERE id_contrat = :c");
                $stmt->execute([':s' => $change, ':c' => $id_contrat]);
            }
            $this->conn->commit();
            return $change;
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) $this->conn->rollBack();
            throw $e;
        }
    }
}