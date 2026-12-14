# TP — Durée limitée de conservation

## 2. Moment et fréquence de suppression

La purge est exécutée une fois par jour à 02:00, heure du serveur MariaDB. Une tâche nocturne évite de lancer le traitement pendant l’utilisation habituelle du site. L’événement vérifie la dernière date de connexion et supprime les dossiers dont la dernière connexion remonte à plus de trois ans.

## 3. Mémorisation des connexions

Après une authentification réussie, l’application insère dans `historiqueconnexion` l’identifiant du médecin et `dateDebutLog`; `dateFinLog` reste `NULL` tant que la session est ouverte. Lors d’une déconnexion explicite, l’application renseigne `dateFinLog` pour la ligne de cette session.

Si l’utilisateur ferme simplement son navigateur, l’application ne reçoit pas de demande de déconnexion et ne peut pas connaître l’heure exacte de fermeture. La date de connexion reste toutefois utilisable pour calculer l’inactivité.

## 4. Gestion de la durée limite

Un événement MariaDB planifié est utilisé, car un trigger s’exécute uniquement lorsqu’une insertion, modification ou suppression touche une table. Il ne planifie pas à lui seul un traitement quotidien.

Le calcul utilise la dernière valeur de `dateDebutLog` pour chaque médecin. Pour un compte sans historique, `dateCreation` est utilisée; si les deux dates sont absentes, aucune suppression automatique n’est faite faute de pouvoir établir la durée d’inactivité. La purge supprime les lignes dépendantes avant le compte : consentements, inscriptions aux visioconférences, consultations de produits, journal des opérations et historique de connexion. Toutes les opérations du passage sont exécutées dans une transaction.

## 5. Jeu d’essai

Le fichier `scriptBDD/scriptDonneesTestDureeConservationHisto.sql` reproduit le tableau fourni dans le sujet dans une table temporaire; il ne modifie pas les tables réelles. Au 27 août 2025, la requête de test retourne les médecins **1 et 7**, car leur dernière connexion est antérieure au 27 août 2022.

## 6. Requête pour tester l’inactivité

Avec la date simulée du jeu d’essai :

```sql
SELECT idMedecin, MAX(dateDebutLog) AS derniereConnexion
FROM historiqueconnexion_test
GROUP BY idMedecin
HAVING MAX(dateDebutLog) < DATE_SUB('2025-08-27 00:00:00', INTERVAL 3 YEAR)
ORDER BY idMedecin;
```

La requête de sélection utilisée en production tient aussi compte des comptes sans historique :

```sql
SELECT m.id,
       COALESCE(MAX(h.dateDebutLog), m.dateCreation) AS derniereConnexion
FROM medecin AS m
LEFT JOIN historiqueconnexion AS h ON h.idMedecin = m.id
GROUP BY m.id, m.dateCreation
HAVING COALESCE(MAX(h.dateDebutLog), m.dateCreation) IS NOT NULL
   AND COALESCE(MAX(h.dateDebutLog), m.dateCreation)
       < DATE_SUB(NOW(), INTERVAL 3 YEAR);
```

Le script `scriptBDD/migrationDureeConservation.sql` contient la procédure de purge et crée l’événement quotidien. Il faut l’importer après les migrations Statistiques et Administration, après avoir sauvegardé la base. Vérifier ensuite `SELECT @@event_scheduler;` : le résultat doit être `ON`. Si le nuage pédagogique refuse l’activation ou la création d’événements, demander à son administrateur d’activer le planificateur et les droits nécessaires.

## 7. Création et vérification de l’événement

Dans phpMyAdmin, sélectionner la base, ouvrir **Événements**, puis vérifier la présence de `evt_purge_medecins_inactifs`. Il est planifié toutes les 24 heures à partir de 02:00 le lendemain de l’import. La définition complète est dans `scriptBDD/migrationDureeConservation.sql`.

Le traitement s’applique à tous les comptes médecins, quel que soit leur rôle; un compte administrateur inactif depuis trois ans est donc également supprimé. Il faut conserver au moins un compte administrateur utilisé récemment. La purge ne déconnecte pas les utilisateurs le soir : elle supprime uniquement les données des comptes dont la conservation est échue.

## Tests

- Jeu d’essai SQL : `scriptBDD/scriptDonneesTestDureeConservationHisto.sql` (résultat attendu : IDs 1 et 7).
- Historique créé par l’application : `php tests/testHistoriqueConnexion.php`.
- Les tests SQL et PHP nécessitent un serveur MariaDB/MySQL et n’ont pas pu être exécutés ici, car l’environnement local ne dispose pas de PDO MySQL ni d’un accès au nuage pédagogique.
