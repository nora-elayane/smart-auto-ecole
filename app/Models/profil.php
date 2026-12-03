<?php
/**
 * Modèle Profil — gestion du compte de l'utilisateur connecté (table `utilisateur`)
 * Indépendant de ton modèle User : rien à modifier chez toi.
 */
class Profil {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function getById(int $id): ?array {
        $stmt = $this->conn->prepare("SELECT id_user, nom, prenom, email, cin, telephone, adresse, date_naissance, photo, etat, id_role
                                      FROM utilisateur WHERE id_user = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function emailExists(string $email, int $excludeId): bool {
        $stmt = $this->conn->prepare("SELECT COUNT(*) FROM utilisateur WHERE email = :e AND id_user <> :id");
        $stmt->execute([':e' => $email, ':id' => $excludeId]);
        return (int)$stmt->fetchColumn() > 0;
    }

    public function update(int $id, array $d): bool {
        $sql = "UPDATE utilisateur
                SET nom = :nom, prenom = :prenom, email = :email, telephone = :tel,
                    adresse = :adresse, date_naissance = :naiss, photo = :photo
                WHERE id_user = :id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':nom' => $d['nom'], ':prenom' => $d['prenom'], ':email' => $d['email'], ':tel' => $d['telephone'],
            ':adresse' => $d['adresse'] !== '' ? $d['adresse'] : null,
            ':naiss' => $d['date_naissance'], ':photo' => $d['photo'], ':id' => $id,
        ]);
    }

    public function getPasswordHash(int $id): ?string {
        $stmt = $this->conn->prepare("SELECT mot_de_passe FROM utilisateur WHERE id_user = :id");
        $stmt->execute([':id' => $id]);
        $v = $stmt->fetchColumn();
        return $v === false ? null : (string)$v;
    }

    public function updatePassword(int $id, string $hash): bool {
        $stmt = $this->conn->prepare("UPDATE utilisateur SET mot_de_passe = :h WHERE id_user = :id");
        return $stmt->execute([':h' => $hash, ':id' => $id]);
    }

    /** Petits chiffres affichés sur le profil, selon le rôle : [libellé => valeur] */
    public function activite(int $id, int $role): array {
        $today = date('Y-m-d');
        $one = function (string $sql, array $p) {
            $s = $this->conn->prepare($sql); $s->execute($p); return (int)$s->fetchColumn();
        };
        if ($role === 3) { // Moniteur
            return [
                'Séances réalisées' => $one("SELECT COUNT(*) FROM seance WHERE id_moniteur = :u AND statut = 'Réalisée'", [':u' => $id]),
                'Séances à venir'   => $one("SELECT COUNT(*) FROM seance WHERE id_moniteur = :u AND statut <> 'Réalisée' AND date >= :d", [':u' => $id, ':d' => $today]),
            ];
        }
        if ($role === 4) { // Candidat
            return [
                'Contrats'          => $one("SELECT COUNT(*) FROM contrat WHERE id_user = :u", [':u' => $id]),
                'Séances réalisées' => $one("SELECT COUNT(*) FROM participation p JOIN contrat c ON c.id_contrat = p.id_contrat
                                             JOIN seance s ON s.id_seance = p.id_seance
                                             WHERE c.id_user = :u AND s.statut = 'Réalisée' AND p.presence = 'Présent'", [':u' => $id]),
                'Examens réussis'   => $one("SELECT COUNT(*) FROM examen e JOIN contrat c ON c.id_contrat = e.id_contrat
                                             WHERE c.id_user = :u AND e.resultat = 'Réussi'", [':u' => $id]),
            ];
        }
        return []; // Directeur / Secrétaire
    }
}