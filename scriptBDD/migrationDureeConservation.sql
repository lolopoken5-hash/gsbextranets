-- À appliquer une seule fois après les migrations Statistiques et Administration.
-- L'événement purge chaque jour à 02:00 les médecins sans connexion depuis 3 ans.
-- Le premier passage est programmé à 02:00 le lendemain de l'import.

DROP EVENT IF EXISTS `evt_purge_medecins_inactifs`;
DROP PROCEDURE IF EXISTS `purgerMedecinsInactifsGSB`;

DELIMITER $$

CREATE PROCEDURE `purgerMedecinsInactifsGSB`()
BEGIN
  DECLARE v_termine TINYINT DEFAULT 0;
  DECLARE v_idMedecin INT;
  DECLARE c_medecinsInactifs CURSOR FOR
    SELECT m.id
    FROM medecin AS m
    LEFT JOIN historiqueconnexion AS h ON h.idMedecin = m.id
    GROUP BY m.id, m.dateCreation
    HAVING COALESCE(MAX(h.dateDebutLog), m.dateCreation) IS NOT NULL
       AND COALESCE(MAX(h.dateDebutLog), m.dateCreation)
           < DATE_SUB(NOW(), INTERVAL 3 YEAR);
  DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_termine = 1;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  START TRANSACTION;
  OPEN c_medecinsInactifs;

  boucle_purge: LOOP
    FETCH c_medecinsInactifs INTO v_idMedecin;
    IF v_termine = 1 THEN
      LEAVE boucle_purge;
    END IF;

    DELETE FROM `Consentement` WHERE id_Medecin = v_idMedecin;
    DELETE FROM medecinvisio WHERE idMedecin = v_idMedecin;
    DELETE FROM medecinproduit WHERE idMedecin = v_idMedecin;
    DELETE FROM journaloperation WHERE idMedecin = v_idMedecin;
    DELETE FROM historiqueconnexion WHERE idMedecin = v_idMedecin;
    DELETE FROM medecin WHERE id = v_idMedecin;
  END LOOP;

  CLOSE c_medecinsInactifs;
  COMMIT;
END$$

CREATE EVENT `evt_purge_medecins_inactifs`
  ON SCHEDULE EVERY 1 DAY
  STARTS CURRENT_DATE + INTERVAL 1 DAY + INTERVAL 2 HOUR
  ON COMPLETION PRESERVE
  ENABLE
  DO CALL `purgerMedecinsInactifsGSB`()$$

DELIMITER ;
