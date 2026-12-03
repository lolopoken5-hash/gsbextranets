-- À appliquer une seule fois sur la base existante du nuage pédagogique.
-- Les comptes existants reçoivent le rôle visiteur par défaut.
ALTER TABLE `medecin`
  ADD COLUMN `role` ENUM('visiteur', 'chef_produit', 'administrateur')
  NOT NULL DEFAULT 'visiteur';

-- Un identifiant dédié permet de compter deux consultations distinctes
-- du même produit par le même médecin pendant la même seconde.
ALTER TABLE `medecinproduit`
  DROP PRIMARY KEY,
  ADD COLUMN `idConsultation` INT(11) NOT NULL AUTO_INCREMENT FIRST,
  ADD PRIMARY KEY (`idConsultation`),
  ADD KEY `idMedecin` (`idMedecin`),
  ADD KEY `idx_medecinproduit_produit_date` (`idProduit`, `Date`),
  ADD KEY `idx_medecinproduit_date` (`Date`);
