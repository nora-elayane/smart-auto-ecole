ALTER TABLE `contrat` 
ADD COLUMN `num_enregistrement` VARCHAR(100) NULL AFTER `id_categorie`;

ALTER TABLE `contrat` 
DROP FOREIGN KEY `fk_contrat_utilisateur`;

ALTER TABLE `contrat` 
ADD CONSTRAINT `fk_contrat_utilisateur` 
FOREIGN KEY (`id_user`) REFERENCES `utilisateur` (`id_user`) 
ON DELETE CASCADE;


-- UC10 : statut + remarque du moniteur sur une séance
ALTER TABLE seance
  ADD COLUMN statut ENUM('Planifiée', 'Réalisée') NOT NULL DEFAULT 'Planifiée',
  ADD COLUMN remarque_moniteur TEXT NULL;

-- (optionnel) empêcher qu'un candidat soit inscrit deux fois à la même séance
ALTER TABLE participation
  ADD UNIQUE KEY uq_participation (id_seance, id_contrat);


  -- ============================================================
-- Correctifs base de données — module Planning
-- ============================================================
 
-- 1) participation.presence est un TINYINT(1) dans ta base, alors que le code
--    enregistre 'En attente' / 'Présent' / 'Absent'  =>  l'insertion échoue.
--    On convertit en 3 étapes pour conserver les anciennes valeurs (0 / 1).
ALTER TABLE participation MODIFY presence VARCHAR(20) NOT NULL DEFAULT 'En attente';
UPDATE participation SET presence = 'En attente' WHERE presence = '0';
UPDATE participation SET presence = 'Présent'    WHERE presence = '1';
ALTER TABLE participation
  MODIFY presence ENUM('En attente', 'Présent', 'Absent') NOT NULL DEFAULT 'En attente';
 
-- 2) UC10 (si ce n'est pas déjà fait) : statut + remarque du moniteur
--    (déjà dans ton alters.sql ; à exécuter une seule fois)
-- ALTER TABLE seance
--   ADD COLUMN statut ENUM('Planifiée', 'Réalisée') NOT NULL DEFAULT 'Planifiée',
--   ADD COLUMN remarque_moniteur TEXT NULL;
 
-- 3) Inutile : participation a déjà la clé unique uk_contrat_seance (id_contrat, id_seance).
--    N'exécute PAS le "ADD UNIQUE KEY uq_participation" de alters.sql (doublon).
--    Si tu l'as déjà exécuté :  ALTER TABLE participation DROP INDEX uq_participation;
 


 -- =========================================================
-- Smart Auto-École — Module Paiements & Finances
-- Nouvelle table : depense  (à exécuter une seule fois)
-- La table `paiement` existante n'est PAS modifiée.
-- =========================================================
CREATE TABLE IF NOT EXISTS `depense` (
  `id_depense`     INT NOT NULL AUTO_INCREMENT,
  `type`           ENUM('Carburant',
                        'Entretien véhicule',
                        'Assurance',
                        'Salaires',
                        'Loyer',
                        'Électricité / Eau',
                        'Internet / Téléphone',
                        'Fournitures',
                        'Frais d''examen',
                        'Impôts et taxes',
                        'Marketing',
                        'Autre') NOT NULL DEFAULT 'Autre',
  `description`    VARCHAR(255) NULL DEFAULT NULL,
  `montant`        DECIMAL(10,2) NOT NULL,
  `date_depense`   DATE NOT NULL,
  `mode_paiement`  ENUM('Espèces', 'Carte bancaire', 'Virement', 'Chèque') NOT NULL DEFAULT 'Espèces',
  `reference`      VARCHAR(100) NULL DEFAULT NULL,
  `id_user`        INT NULL DEFAULT NULL,                     -- qui a saisi la dépense
  `created_at`     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_depense`),
  INDEX `idx_depense_date` (`date_depense`),
  INDEX `fk_depense_utilisateur` (`id_user`),
  CONSTRAINT `fk_depense_utilisateur`
    FOREIGN KEY (`id_user`) REFERENCES `utilisateur` (`id_user`)
    ON DELETE SET NULL
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;

-- Pour ajouter un type plus tard :
-- ALTER TABLE depense MODIFY `type` ENUM('Carburant', ..., 'Autre', 'NouveauType') NOT NULL DEFAULT 'Autre';
-- (et ajouter le même libellé dans Finance::TYPES_DEPENSE du modèle)