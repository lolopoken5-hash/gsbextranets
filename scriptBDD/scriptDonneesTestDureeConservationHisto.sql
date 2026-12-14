-- Jeu d'essai isolé : ne modifie pas la table réelle historiqueconnexion.
-- La date de référence simule un contrôle au 2025-08-27.
DROP TEMPORARY TABLE IF EXISTS historiqueconnexion_test;

CREATE TEMPORARY TABLE historiqueconnexion_test (
  idMedecin INT NOT NULL,
  dateDebutLog DATETIME NOT NULL,
  dateFinLog DATETIME NULL
);

INSERT INTO historiqueconnexion_test (idMedecin, dateDebutLog, dateFinLog) VALUES
(1, '2018-08-03 00:00:00', '2018-08-04 00:00:00'),
(1, '2022-08-26 04:00:00', '2022-08-26 09:00:00'),
(7, '2022-08-26 17:05:39', '2022-08-26 17:05:39');

SELECT idMedecin, MAX(dateDebutLog) AS derniereConnexion
FROM historiqueconnexion_test
GROUP BY idMedecin
HAVING MAX(dateDebutLog) < '2025-08-27 00:00:00'
ORDER BY idMedecin;

-- Résultat attendu : les médecins 1 et 7.
