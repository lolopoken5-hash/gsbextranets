# Guide d’administration — GSBExtranet

## Préparer la base

La migration Sprint 3 est `scriptBDD/migrationAdministration.sql`. Elle crée le réglage de maintenance et le journal des opérations; elle ne supprime aucune table ni donnée.

Elle nécessite les changements de Sprint 2 sur les rôles. Dans phpMyAdmin, vérifiez d’abord que `medecin.role` et `medecinproduit.idConsultation` existent. Si les deux existent, ne réimportez pas `migrationStatistiques.sql`. Si aucun n’existe, importez cette migration une fois, puis importez `migrationAdministration.sql`. Si un seul des deux existe, ne relancez pas la migration Sprint 2 complète : une de ses instructions pourrait échouer; faites vérifier l’état avant de poursuivre.

Avant toute migration, exportez une sauvegarde de la base. Après import, affectez les rôles aux comptes concernés, par exemple :

```sql
UPDATE medecin SET role = 'administrateur' WHERE mail = 'adresse-du-compte';
UPDATE medecin SET role = 'chef_produit' WHERE mail = 'adresse-du-compte';
```

Remplacez l’adresse d’exemple par celle du compte correspondant. Un compte ne peut avoir qu’un rôle à la fois. Déconnectez-vous puis reconnectez-vous pour charger le nouveau rôle en session.

## Fonctions disponibles

- **Visiteur** : consulte le catalogue et les fiches produits.
- **Chef de produit** : gère le catalogue et consulte les statistiques. Chaque ajout, modification ou suppression réussie écrit une entrée de journal dans la même transaction que l’opération.
- **Administrateur** : ouvre **Administration**, active ou désactive le mode maintenance et consulte le journal.
- En mode maintenance, les visiteurs et chefs voient une page d’information. Un administrateur peut toujours se connecter et désactiver la maintenance.
- Le journal est consultable en lecture seule dans l’application; il conserve une copie du compte et du nom du produit afin de garder les traces même après suppression. La page affiche au plus 200 opérations et filtre par compte, action et période.

## Vérifications à effectuer sur le nuage pédagogique

Les tests ci-dessous doivent être exécutés après import de la migration, sur le nuage. Ne pas utiliser de données réelles pour les tests CRUD.

1. Se connecter comme visiteur : la liste et les fiches sont accessibles; les URL d’ajout, modification et suppression renvoient un refus d’accès.
2. Se connecter comme chef : créer, modifier puis supprimer un produit de test; vérifier une ligne correspondante pour chaque action dans le journal.
3. En tant que chef, essayer d’ouvrir `index.php?uc=administration` : l’accès doit être refusé.
4. Se connecter comme administrateur : activer la maintenance, vérifier la page informative avec un compte non administrateur, puis se reconnecter comme administrateur et la désactiver.
5. Filtrer le journal par compte, action et dates; vérifier que seules les lignes correspondantes s’affichent et qu’aucune commande de modification/suppression du journal n’est proposée.
6. Exécuter `php tests/testAdministration.php` depuis un environnement ayant PDO MySQL et les deux migrations appliquées.

Les tests du nuage ne sont pas déclarés réussis tant qu’ils n’ont pas été exécutés et consignés. L’environnement de développement ne dispose pas ici de l’accès au nuage pédagogique.

## Durée de conservation des données

La migration du TP est `scriptBDD/migrationDureeConservation.sql`. Elle enregistre une connexion à l’authentification réussie, complète `dateFinLog` lors de la déconnexion explicite, puis crée un événement MariaDB quotidien à 02:00. Cet événement supprime les comptes dont la dernière connexion remonte à plus de trois ans, ainsi que leurs consentements, historiques de connexion, produits/visios consultés et entrées de journal. Pour un compte sans historique, la date de création sert de repère; si cette date est inconnue, le compte n’est pas purgé automatiquement.

Après sauvegarde, importer les migrations dans cet ordre : `migrationStatistiques.sql` si ses changements ne sont pas encore présents, puis `migrationAdministration.sql`, puis `migrationDureeConservation.sql`. Ne réimportez pas une migration déjà appliquée sans vérifier le schéma.

L’événement planifié est le bon mécanisme pour l’exécution nocturne; un trigger SQL ne se déclenche qu’en réponse à une opération sur une table et ne peut pas planifier une exécution quotidienne. Le serveur doit avoir `event_scheduler` activé. Vérifier avec `SELECT @@event_scheduler;`. Si la valeur est `OFF`, l’hébergeur doit l’activer (la permission globale peut ne pas être accordée sur le nuage pédagogique).

Le script `scriptBDD/scriptDonneesTestDureeConservationHisto.sql` crée une table temporaire isolée et simule le seuil au 27 août 2025 : la requête doit retourner les médecins 1 et 7. La table temporaire disparaît à la fermeture de la connexion phpMyAdmin. Le test d’intégration de l’application est `php tests/testHistoriqueConnexion.php`; il exige PDO MySQL et la base migrée.

Ce traitement supprime également les journaux liés au compte inactif, car ils contiennent son identifiant et son adresse de compte. Il ne déconnecte pas les médecins connectés le soir : il supprime uniquement, une fois par jour, les données dont la durée de conservation est échue. La purge inclut tous les rôles; il faut donc conserver au moins un compte administrateur utilisé récemment.
