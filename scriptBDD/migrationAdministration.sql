-- À appliquer après migrationStatistiques.sql sur la base existante.
-- Une seule ligne de configuration pilote le mode maintenance.
CREATE TABLE IF NOT EXISTS `parametresite` (
  `id` TINYINT UNSIGNED NOT NULL,
  `modeMaintenance` TINYINT(1) NOT NULL DEFAULT 0,
  `dateModification` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `parametresite` (`id`, `modeMaintenance`)
VALUES (1, 0);

-- Les valeurs du compte et du produit sont conservées dans le journal
-- même si le compte ou le produit est ensuite supprimé.
CREATE TABLE IF NOT EXISTS `journaloperation` (
  `idJournal` INT(11) NOT NULL AUTO_INCREMENT,
  `idMedecin` INT(11) NOT NULL,
  `compte` VARCHAR(100) NOT NULL,
  `action` ENUM('ajout', 'modification', 'suppression') NOT NULL,
  `idProduit` INT(11) DEFAULT NULL,
  `nomProduit` VARCHAR(60) NOT NULL,
  `dateHeure` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `adresseIP` VARCHAR(45) NOT NULL,
  PRIMARY KEY (`idJournal`),
  KEY `idx_journaloperation_compte_date` (`compte`, `dateHeure`),
  KEY `idx_journaloperation_action_date` (`action`, `dateHeure`),
  KEY `idx_journaloperation_date` (`dateHeure`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
