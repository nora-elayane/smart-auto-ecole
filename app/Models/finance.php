<?php
/**
 * Modèle Finance — paiements des candidats (table `paiement`) et dépenses (table `depense`)
 */
class Finance {
    private $conn;

    /** Doit rester identique à l'ENUM `depense.type` (finance.sql) */
    const TYPES_DEPENSE = [
        'Carburant'            => '⛽',
        'Entretien véhicule'   => '🔧',
        'Assurance'            => '🛡️',
        'Salaires'             => '👥',
        'Loyer'                => '🏢',
        'Électricité / Eau'    => '💡',
        'Internet / Téléphone' => '📶',
        'Fournitures'          => '📎',
        "Frais d'examen"       => '📝',
        'Impôts et taxes'      => '🏛️',
        'Marketing'            => '📣',
        'Autre'                => '•',
    ];
    const MODES = ['Espèces', 'Carte bancaire', 'Virement', 'Chèque'];

    public function __construct($db) {
        $this->conn = $db;
    }

    /** Ajoute "col >= :from AND col <= :to" quand les bornes existent */
    private function between(string $col, ?string $from, ?string $to, array &$params): string {
        $w = [];
        if ($from) { $w[] = "$col >= :from"; $params[':from'] = $from; }
        if ($to)   { $w[] = "$col <= :to";   $params[':to']   = $to; }
        return $w ? implode(' AND ', $w) : '1=1';
    }

    private function rows(string $sql, array $params = []): array {
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /* ---------------- Paiements ---------------- */

    private function paiementSelect(): string {
        return "SELECT p.id_paiement, p.montant, p.date_paiement, p.mode_paiement, p.reference, p.id_contrat,
                       c.prix_final, c.num_enregistrement, c.id_user,
                       u.nom, u.prenom, cat.code AS categorie
                FROM paiement p
                JOIN contrat c     ON c.id_contrat = p.id_contrat
                JOIN utilisateur u ON u.id_user = c.id_user
                LEFT JOIN categorie cat ON cat.id_categorie = c.id_categorie";
    }

    public function getPaiements(?string $from, ?string $to): array {
        $p = [];
        $w = $this->between('p.date_paiement', $from, $to, $p);
        return $this->rows($this->paiementSelect() . " WHERE $w ORDER BY p.date_paiement DESC, p.id_paiement DESC", $p);
    }

    public function getPaiementsByUser(int $id_user): array {
        return $this->rows($this->paiementSelect() . " WHERE c.id_user = :u ORDER BY p.date_paiement DESC, p.id_paiement DESC", [':u' => $id_user]);
    }

    public function getPaiement(int $id): ?array {
        $r = $this->rows($this->paiementSelect() . " WHERE p.id_paiement = :id", [':id' => $id]);
        return $r[0] ?? null;
    }

    /** Total payé jusqu'à ce paiement inclus (pour le reçu) */
    public function cumulJusqua(int $id_contrat, int $id_paiement): float {
        $r = $this->rows("SELECT COALESCE(SUM(montant), 0) AS t FROM paiement WHERE id_contrat = :c AND id_paiement <= :p",
                         [':c' => $id_contrat, ':p' => $id_paiement]);
        return (float)$r[0]['t'];
    }

    public function sumPaiements(?string $from, ?string $to): float {
        $p = [];
        $w = $this->between('date_paiement', $from, $to, $p);
        return (float)$this->rows("SELECT COALESCE(SUM(montant), 0) AS t FROM paiement WHERE $w", $p)[0]['t'];
    }

    public function referenceExists(string $ref): bool {
        return (bool)$this->rows("SELECT 1 FROM paiement WHERE reference = :r", [':r' => $ref]);
    }

    /** Contrat + total payé (pour valider un encaissement) */
    public function contratSolde(int $id_contrat): ?array {
        $r = $this->rows("SELECT c.id_contrat, c.prix_final, c.statut,
                                 COALESCE((SELECT SUM(p.montant) FROM paiement p WHERE p.id_contrat = c.id_contrat), 0) AS paye
                          FROM contrat c WHERE c.id_contrat = :c", [':c' => $id_contrat]);
        return $r[0] ?? null;
    }

    public function createPaiement(array $d): int {
        $stmt = $this->conn->prepare("INSERT INTO paiement (montant, date_paiement, mode_paiement, reference, id_contrat)
                                      VALUES (:m, :d, :mode, :ref, :c)");
        $stmt->execute([':m' => $d['montant'], ':d' => $d['date'], ':mode' => $d['mode'],
                        ':ref' => $d['reference'] !== '' ? $d['reference'] : null, ':c' => $d['id_contrat']]);
        return (int)$this->conn->lastInsertId();
    }

    public function deletePaiement(int $id): bool {
        $stmt = $this->conn->prepare("DELETE FROM paiement WHERE id_paiement = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    /* ---------------- Contrats : impayés / candidat ---------------- */

    /** Contrats (non annulés) avec leur total payé. $soloImpayes : seulement ceux qui ont un reste. */
    public function getContratsSoldes(bool $soloImpayes = true, ?int $id_user = null): array {
        $sql = "SELECT c.id_contrat, c.prix_final, c.statut, c.num_enregistrement, c.date_contrat,
                       u.nom, u.prenom, cat.code AS categorie,
                       COALESCE(SUM(p.montant), 0) AS paye
                FROM contrat c
                JOIN utilisateur u ON u.id_user = c.id_user
                LEFT JOIN categorie cat ON cat.id_categorie = c.id_categorie
                LEFT JOIN paiement p ON p.id_contrat = c.id_contrat
                WHERE c.statut <> 'Annulé'" . ($id_user ? " AND c.id_user = :u" : '') . "
                GROUP BY c.id_contrat, c.prix_final, c.statut, c.num_enregistrement, c.date_contrat, u.nom, u.prenom, cat.code"
                . ($soloImpayes ? " HAVING c.prix_final - COALESCE(SUM(p.montant), 0) > 0" : '')
                . " ORDER BY (c.prix_final - COALESCE(SUM(p.montant), 0)) DESC, u.nom";
        return $this->rows($sql, $id_user ? [':u' => $id_user] : []);
    }

    /* ---------------- Dépenses ---------------- */

    public function getDepenses(?string $from, ?string $to): array {
        $p = [];
        $w = $this->between('d.date_depense', $from, $to, $p);
        return $this->rows("SELECT d.*, u.nom AS saisi_nom, u.prenom AS saisi_prenom
                            FROM depense d LEFT JOIN utilisateur u ON u.id_user = d.id_user
                            WHERE $w ORDER BY d.date_depense DESC, d.id_depense DESC", $p);
    }

    public function getDepense(int $id): ?array {
        $r = $this->rows("SELECT * FROM depense WHERE id_depense = :id", [':id' => $id]);
        return $r[0] ?? null;
    }

    public function sumDepenses(?string $from, ?string $to): float {
        $p = [];
        $w = $this->between('date_depense', $from, $to, $p);
        return (float)$this->rows("SELECT COALESCE(SUM(montant), 0) AS t FROM depense WHERE $w", $p)[0]['t'];
    }

    public function depensesParType(?string $from, ?string $to): array {
        $p = [];
        $w = $this->between('date_depense', $from, $to, $p);
        return $this->rows("SELECT type, SUM(montant) AS total, COUNT(*) AS nb FROM depense WHERE $w
                            GROUP BY type ORDER BY total DESC", $p);
    }

    private function depenseParams(array $d): array {
        return [':type' => $d['type'], ':desc' => $d['description'] !== '' ? $d['description'] : null,
                ':m' => $d['montant'], ':d' => $d['date'], ':mode' => $d['mode'],
                ':ref' => $d['reference'] !== '' ? $d['reference'] : null];
    }

    public function createDepense(array $d, ?int $id_user): int {
        $stmt = $this->conn->prepare("INSERT INTO depense (type, description, montant, date_depense, mode_paiement, reference, id_user)
                                      VALUES (:type, :desc, :m, :d, :mode, :ref, :u)");
        $stmt->execute($this->depenseParams($d) + [':u' => $id_user ?: null]);
        return (int)$this->conn->lastInsertId();
    }

    public function updateDepense(int $id, array $d): bool {
        $stmt = $this->conn->prepare("UPDATE depense SET type = :type, description = :desc, montant = :m, date_depense = :d,
                                      mode_paiement = :mode, reference = :ref WHERE id_depense = :id");
        return $stmt->execute($this->depenseParams($d) + [':id' => $id]);
    }

    public function deleteDepense(int $id): bool {
        $stmt = $this->conn->prepare("DELETE FROM depense WHERE id_depense = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    /* ---------------- Série mensuelle (graphique) ---------------- */

    /** [['key'=>'2026-12','paiements'=>x,'depenses'=>y], …] sur les $n derniers mois (le plus ancien d'abord) */
    public function serieMensuelle(int $n = 6): array {
        $debut = date('Y-m-01', strtotime('first day of -' . ($n - 1) . ' months'));
        $out = [];
        for ($i = $n - 1; $i >= 0; $i--) {
            $k = date('Y-m', strtotime('first day of -' . $i . ' months'));
            $out[$k] = ['key' => $k, 'paiements' => 0.0, 'depenses' => 0.0];
        }
        foreach ($this->rows("SELECT date_paiement AS d, montant FROM paiement WHERE date_paiement >= :f", [':f' => $debut]) as $r) {
            $k = substr($r['d'], 0, 7); if (isset($out[$k])) $out[$k]['paiements'] += (float)$r['montant'];
        }
        foreach ($this->rows("SELECT date_depense AS d, montant FROM depense WHERE date_depense >= :f", [':f' => $debut]) as $r) {
            $k = substr($r['d'], 0, 7); if (isset($out[$k])) $out[$k]['depenses'] += (float)$r['montant'];
        }
        return array_values($out);
    }
}