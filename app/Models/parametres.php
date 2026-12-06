<?php
/**
 * Modèle Parametres — informations de l'auto-école (table `school_info`, une seule ligne id = 1)
 * et catégories de permis (table `categorie`).
 */
class Parametres {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    private function rows(string $sql, array $p = []): array {
        $s = $this->conn->prepare($sql);
        $s->execute($p);
        return $s->fetchAll(PDO::FETCH_ASSOC);
    }

    /* ---------------- Auto-école ---------------- */

    public function getSchool(): array {
        $r = $this->rows("SELECT * FROM school_info WHERE id = 1");
        return $r[0] ?? [];
    }

    /** Crée la ligne id = 1 si elle n'existe pas encore, sinon la met à jour */
    public function saveSchool(array $d): void {
        $cols = ['nom_ecole', 'num_autorisation', 'num_registre_national', 'num_patente', 'num_rc',
                 'adresse', 'ville', 'telephone', 'fax', 'email', 'representant_legal', 'logo'];
        $params = [];
        foreach ($cols as $c) { $params[':' . $c] = ($d[$c] ?? '') !== '' ? $d[$c] : null; }

        if ($this->getSchool()) {
            $set = implode(', ', array_map(fn($c) => "$c = :$c", $cols));
            $this->conn->prepare("UPDATE school_info SET $set WHERE id = 1")->execute($params);
        } else {
            $list = implode(', ', $cols);
            $vals = implode(', ', array_map(fn($c) => ":$c", $cols));
            $this->conn->prepare("INSERT INTO school_info (id, $list) VALUES (1, $vals)")->execute($params);
        }
    }

    /* ---------------- Catégories de permis ---------------- */

    /** Catégories + nombre de contrats qui les utilisent */
    public function getCategories(): array {
        return $this->rows("SELECT c.id_categorie, c.code, c.prix_base, c.description,
                                   (SELECT COUNT(*) FROM contrat k WHERE k.id_categorie = c.id_categorie) AS nb_contrats
                            FROM categorie c ORDER BY c.code");
    }

    public function getCategorie(int $id): ?array {
        $r = $this->rows("SELECT c.*, (SELECT COUNT(*) FROM contrat k WHERE k.id_categorie = c.id_categorie) AS nb_contrats
                          FROM categorie c WHERE c.id_categorie = :id", [':id' => $id]);
        return $r[0] ?? null;
    }

    public function codeExists(string $code, int $excludeId = 0): bool {
        return (bool)$this->rows("SELECT 1 FROM categorie WHERE code = :c AND id_categorie <> :id", [':c' => $code, ':id' => $excludeId]);
    }

    public function createCategorie(string $code, float $prix, ?string $desc): int {
        $this->conn->prepare("INSERT INTO categorie (code, prix_base, description) VALUES (:c, :p, :d)")
             ->execute([':c' => $code, ':p' => $prix, ':d' => $desc]);
        return (int)$this->conn->lastInsertId();
    }

    public function updateCategorie(int $id, string $code, float $prix, ?string $desc): void {
        $this->conn->prepare("UPDATE categorie SET code = :c, prix_base = :p, description = :d WHERE id_categorie = :id")
             ->execute([':c' => $code, ':p' => $prix, ':d' => $desc, ':id' => $id]);
    }

    public function deleteCategorie(int $id): bool {
        $s = $this->conn->prepare("DELETE FROM categorie WHERE id_categorie = :id");
        $s->execute([':id' => $id]);
        return $s->rowCount() > 0;
    }
}