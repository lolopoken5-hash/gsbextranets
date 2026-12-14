<?php

/** 
 * Classe d'accès aux données. 
 * Utilise les services de la classe PDO
 * pour l'application GSB
 * Les attributs sont tous statiques,
 * les 4 premiers pour la connexion
 * $monPdo de type PDO 
 * $monPdoGsb qui contiendra l'unique instance de la classe
 *
 * @package default
 * @author Cheri Bibi
 * @version    1.0
 * @link       http://www.php.net/manual/fr/book.pdo.php
 */

class PdoGsb{           
    
    private static $serveur='mysql:host=127.0.0.1;port=3306';
    private static $bdd='dbname=gsbextranet';           
    private static $user='gsbextranetAdmin';    
    private static $mdp='123';   
    private static $monPdo;
    private static $monPdoGsb=null;
        
/**
 * Constructeur privé, crée l'instance de PDO qui sera sollicitée
 * pour toutes les méthodes de la classe
 */            
    private function __construct(){
        PdoGsb::$monPdo = new PDO(PdoGsb::$serveur.';'.PdoGsb::$bdd, PdoGsb::$user, PdoGsb::$mdp); 
        PdoGsb::$monPdo->query("SET CHARACTER SET utf8");
    }

    public function __destruct(){
        PdoGsb::$monPdo = null;
    }

/**
 * Fonction statique qui crée l'unique instance de la classe
 * Appel : $instancePdoGsb = PdoGsb::getPdoGsb();
 * @return l'unique objet de la classe PdoGsb
 */
    public static function getPdoGsb(): PdoGsb {
        if(PdoGsb::$monPdoGsb==null){
            PdoGsb::$monPdoGsb= new PdoGsb();
        }
        return PdoGsb::$monPdoGsb;  
    }

/**
 * vérifie si le login et le mot de passe sont corrects
 * renvoie true si les 2 sont corrects
 * @param string $login
 * @param string $pwd
 * @return bool
 * @throws Exception
 */
    public function checkUser($login,$pwd):bool {
        return $this->authentifierMedecin($login, $pwd) !== null;
    }

    public function authentifierMedecin($login, $pwd) {
        if (!is_string($login) || !is_string($pwd) || $login === '' || $pwd === '') {
            return null;
        }

        $pdo = PdoGsb::$monPdo;
        $statement = $pdo->prepare(
            "SELECT id, nom, prenom, mail, motDePasse, role
             FROM medecin
             WHERE mail = :login AND token IS NULL
             ORDER BY id"
        );
        if ($statement === false) {
            throw new Exception("Impossible de vérifier les identifiants.");
        }
        $statement->bindValue(':login', $login, PDO::PARAM_STR);
        if (!$statement->execute()) {
            throw new Exception("Impossible de vérifier les identifiants.");
        }

        $utilisateurs = $statement->fetchAll(PDO::FETCH_ASSOC);
        foreach ($utilisateurs as $utilisateur) {
            if (!isset($utilisateur['motDePasse']) || !is_string($utilisateur['motDePasse'])) {
                continue;
            }

            if (password_verify($pwd, $utilisateur['motDePasse'])) {
                unset($utilisateur['motDePasse']);
                return $utilisateur;
            }

            if (hash_equals($utilisateur['motDePasse'], $pwd)) {
                $motDePasseHache = password_hash($pwd, PASSWORD_DEFAULT);
                $miseAJour = $pdo->prepare(
                    "UPDATE medecin SET motDePasse = :motDePasse WHERE id = :id"
                );
                $miseAJour->bindValue(':motDePasse', $motDePasseHache, PDO::PARAM_STR);
                $miseAJour->bindValue(':id', $utilisateur['id'], PDO::PARAM_INT);
                if (!$miseAJour->execute()) {
                    throw new Exception("Impossible de sécuriser le mot de passe existant.");
                }
                unset($utilisateur['motDePasse']);
                return $utilisateur;
            }
        }

        return null;
    }

    public function donneLeMedecinByMail($login) {
        $pdo = PdoGsb::$monPdo;
        $monObjPdoStatement=$pdo->prepare("SELECT id, nom, prenom, mail FROM medecin WHERE mail= :login");
        $bvc1=$monObjPdoStatement->bindValue(':login',$login,PDO::PARAM_STR);
        if ($monObjPdoStatement->execute()) {
            $unUser=$monObjPdoStatement->fetch();
        }
        else {
            throw new Exception("erreur dans la requête");
        }
        return $unUser;   
    }

    public function tailleChampsMail() {
        $pdoStatement = PdoGsb::$monPdo->prepare(
            "SELECT CHARACTER_MAXIMUM_LENGTH
            FROM INFORMATION_SCHEMA.COLUMNS
            WHERE table_name='medecin'
            AND COLUMN_NAME='mail'"
        );
        $pdoStatement->execute();
        $leResultat = $pdoStatement->fetch();
        return $leResultat[0];
    }

    public function ajouterConsentement($idMedecin, $idVersion = 1) {
        $pdoStatement = PdoGsb::$monPdo->prepare(
            "INSERT INTO Consentement
            (id_Medecin, DateConsentement, id_version)
            VALUES (:idMedecin, NOW(), :idVersion)"
        );
        $pdoStatement->bindValue(':idMedecin', $idMedecin, PDO::PARAM_INT);
        $pdoStatement->bindValue(':idVersion', $idVersion, PDO::PARAM_INT);
        return $pdoStatement->execute();
    }

    public function creeMedecin($email, $mdp) {
        $pdoStatement = PdoGsb::$monPdo->prepare(
            "INSERT INTO medecin
            (id, mail, motDePasse, dateCreation, dateConsentement)
            VALUES
            (NULL, :leMail, :leMdp, NOW(), NOW())"
        );
        $pdoStatement->bindValue(':leMail', $email);

        $mdpHache = password_hash($mdp, PASSWORD_DEFAULT);
        $pdoStatement->bindValue(':leMdp', $mdpHache);
        $execution = $pdoStatement->execute();
        if ($execution) {
            $idMedecin = PdoGsb::$monPdo->lastInsertId();
            $this->ajouterConsentement($idMedecin, 1);
        }
        return $execution;
    }

    public function connexionInitiale($mail) {
        $pdo = PdoGsb::$monPdo;
        $medecin= $this->donneLeMedecinByMail($mail);
        $id = $medecin['id'];
        return $this->ajouteConnexionInitiale($id);
    }

    public function ajouteConnexionInitiale($id) {
        $pdoStatement = PdoGsb::$monPdo->prepare(
            "INSERT INTO historiqueconnexion (idMedecin, dateDebutLog, dateFinLog)
             VALUES (:leMedecin, NOW(), NULL)"
        );
        $bv1 = $pdoStatement->bindValue(':leMedecin', $id);
        $execution = $pdoStatement->execute();
        return $execution;
    }

    public function ouvrirHistoriqueConnexion($idMedecin) {
        $pdo = PdoGsb::$monPdo;
        $dateDebutLog = $pdo->query("SELECT NOW()")->fetchColumn();
        if ($dateDebutLog === false) {
            throw new Exception("Impossible d'obtenir l'heure de connexion.");
        }

        $pdoStatement = $pdo->prepare(
            "INSERT INTO historiqueconnexion (idMedecin, dateDebutLog, dateFinLog)
             VALUES (:idMedecin, :dateDebutLog, NULL)"
        );
        if ($pdoStatement === false) {
            throw new Exception("Impossible de préparer l'historique de connexion.");
        }
        $pdoStatement->bindValue(':idMedecin', $idMedecin, PDO::PARAM_INT);
        $pdoStatement->bindValue(':dateDebutLog', $dateDebutLog, PDO::PARAM_STR);
        if (!$pdoStatement->execute()) {
            throw new Exception("Impossible d'enregistrer la connexion.");
        }
        return $dateDebutLog;
    }

    public function fermerHistoriqueConnexion($idMedecin, $dateDebutLog) {
        $pdoStatement = PdoGsb::$monPdo->prepare(
            "UPDATE historiqueconnexion
             SET dateFinLog = NOW()
             WHERE idMedecin = :idMedecin
               AND dateDebutLog = :dateDebutLog
               AND dateFinLog IS NULL"
        );
        if ($pdoStatement === false) {
            throw new Exception("Impossible de préparer la fermeture de l'historique de connexion.");
        }
        $pdoStatement->bindValue(':idMedecin', $idMedecin, PDO::PARAM_INT);
        $pdoStatement->bindValue(':dateDebutLog', $dateDebutLog, PDO::PARAM_STR);
        if (!$pdoStatement->execute()) {
            throw new Exception("Impossible d'enregistrer la déconnexion.");
        }
        if ($pdoStatement->rowCount() !== 1) {
            throw new Exception("La connexion active est introuvable dans l'historique.");
        }
        return true;
    }

    public function donneinfosmedecin($id) {
        $pdo = PdoGsb::$monPdo;
        $monObjPdoStatement=$pdo->prepare("SELECT id,nom,prenom FROM medecin WHERE id= :lId");
        $bvc1=$monObjPdoStatement->bindValue(':lId',$id,PDO::PARAM_INT);
        if ($monObjPdoStatement->execute()) {
            $unUser=$monObjPdoStatement->fetch();
            return $unUser;
        }
        else {
            throw new Exception("erreur");
        }
    }

    public function donneDonneesPortabilite($idMedecin) {
        $requete = PdoGsb::$monPdo->prepare(
            "SELECT nom, prenom, telephone, mail, dateNaissance, dateCreation,
                    rpps, dateDiplome, sport, dateConsentement
             FROM medecin
             WHERE id = :id"
        );
        $requete->bindValue(':id', $idMedecin, PDO::PARAM_INT);
        $requete->execute();

        $medecin = $requete->fetch(PDO::FETCH_ASSOC);
        return $medecin ? $medecin : null;
    }


    public function donneLesProduits() {
      $pdoStatement = PdoGsb::$monPdo->query(
          "SELECT id, nom, objectif, information, effetIndesirable, image
           FROM produit
           ORDER BY nom"
      );
      if ($pdoStatement === false) {
          throw new Exception("Impossible de récupérer les produits.");
      }
      return $pdoStatement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function donneProduitById($id) {
      $pdoStatement = PdoGsb::$monPdo->prepare(
          "SELECT id, nom, objectif, information, effetIndesirable, image
           FROM produit
           WHERE id = :id"
      );
      $pdoStatement->bindValue(':id', $id, PDO::PARAM_INT);
      if (!$pdoStatement->execute()) {
          throw new Exception("Impossible de récupérer le produit.");
      }
      $produit = $pdoStatement->fetch(PDO::FETCH_ASSOC);
      return $produit ? $produit : null;
    }

    public function insérerProduit($nom, $objectif, $information, $effetIndesirable, $image) {
      $pdoStatement = PdoGsb::$monPdo->prepare(
          "INSERT INTO produit (nom, objectif, information, effetIndesirable, image)
           VALUES (:nom, :objectif, :information, :effetIndesirable, :image)"
      );
      $pdoStatement->bindValue(':nom', $nom, PDO::PARAM_STR);
      $pdoStatement->bindValue(':objectif', $objectif, PDO::PARAM_STR);
      $pdoStatement->bindValue(':information', $information, PDO::PARAM_STR);
      $pdoStatement->bindValue(':effetIndesirable', $effetIndesirable, PDO::PARAM_STR);
      $pdoStatement->bindValue(':image', $image, PDO::PARAM_STR);
      return $pdoStatement->execute();
    }

    public function supprimerProduit($id) {
      $pdoStatement = PdoGsb::$monPdo->prepare(
          "DELETE FROM produit WHERE id = :id"
      );
      $pdoStatement->bindValue(':id', $id, PDO::PARAM_INT);
      return $pdoStatement->execute();
    }

    private function executerAvecTransaction(callable $operation) {
      $pdo = PdoGsb::$monPdo;
      $transactionDejaOuverte = $pdo->inTransaction();
      if (!$transactionDejaOuverte && !$pdo->beginTransaction()) {
          throw new Exception("Impossible de démarrer la transaction.");
      }

      try {
          $resultat = $operation();
          if (!$transactionDejaOuverte && !$pdo->commit()) {
              throw new Exception("Impossible de valider la transaction.");
          }
          return $resultat;
      } catch (Throwable $erreur) {
          if (!$transactionDejaOuverte && $pdo->inTransaction()) {
              $pdo->rollBack();
          }
          throw $erreur;
      }
    }

    private function enregistrerOperationProduit($idMedecin, $compte, $action, $idProduit, $nomProduit, $adresseIP) {
      $actionsAutorisees = array('ajout', 'modification', 'suppression');
      if (!in_array($action, $actionsAutorisees, true)) {
          throw new Exception("Le type d'opération est invalide.");
      }

      $pdoStatement = PdoGsb::$monPdo->prepare(
          "INSERT INTO journaloperation
           (idMedecin, compte, action, idProduit, nomProduit, dateHeure, adresseIP)
           VALUES (:idMedecin, :compte, :action, :idProduit, :nomProduit, NOW(), :adresseIP)"
      );
      if ($pdoStatement === false) {
          throw new Exception("Impossible de préparer l'enregistrement du journal.");
      }
      $pdoStatement->bindValue(':idMedecin', $idMedecin, PDO::PARAM_INT);
      $pdoStatement->bindValue(':compte', $compte, PDO::PARAM_STR);
      $pdoStatement->bindValue(':action', $action, PDO::PARAM_STR);
      $pdoStatement->bindValue(
          ':idProduit',
          $idProduit,
          $idProduit === null ? PDO::PARAM_NULL : PDO::PARAM_INT
      );
      $pdoStatement->bindValue(':nomProduit', $nomProduit, PDO::PARAM_STR);
      $pdoStatement->bindValue(':adresseIP', $adresseIP, PDO::PARAM_STR);
      if (!$pdoStatement->execute()) {
          throw new Exception("Impossible d'enregistrer l'opération dans le journal.");
      }
      return true;
    }

    public function ajouterProduitAvecJournal($nom, $objectif, $information, $effetIndesirable, $image, $idMedecin, $compte, $adresseIP) {
      return $this->executerAvecTransaction(function () use (
          $nom,
          $objectif,
          $information,
          $effetIndesirable,
          $image,
          $idMedecin,
          $compte,
          $adresseIP
      ) {
          if (!$this->insérerProduit($nom, $objectif, $information, $effetIndesirable, $image)) {
              throw new Exception("Le produit n'a pas pu être ajouté.");
          }
          $idProduit = (int) PdoGsb::$monPdo->lastInsertId();
          if ($idProduit < 1) {
              throw new Exception("Impossible de récupérer l'identifiant du produit ajouté.");
          }
          $this->enregistrerOperationProduit(
              $idMedecin,
              $compte,
              'ajout',
              $idProduit,
              $nom,
              $adresseIP
          );
          return $idProduit;
      });
    }

    public function modifierProduitAvecJournal($id, $nom, $objectif, $information, $effetIndesirable, $image, $idMedecin, $compte, $adresseIP) {
      return $this->executerAvecTransaction(function () use (
          $id,
          $nom,
          $objectif,
          $information,
          $effetIndesirable,
          $image,
          $idMedecin,
          $compte,
          $adresseIP
      ) {
          if ($this->donneProduitById($id) === null) {
              throw new Exception('Le produit demandé est introuvable.');
          }
          if (!$this->modifierProduit($id, $nom, $objectif, $information, $effetIndesirable, $image)) {
              throw new Exception('Le produit n’a pas pu être modifié.');
          }
          $this->enregistrerOperationProduit(
              $idMedecin,
              $compte,
              'modification',
              $id,
              $nom,
              $adresseIP
          );
          return true;
      });
    }

    public function supprimerProduitAvecJournal($id, $idMedecin, $compte, $adresseIP) {
      return $this->executerAvecTransaction(function () use ($id, $idMedecin, $compte, $adresseIP) {
          $produit = $this->donneProduitById($id);
          if ($produit === null) {
              throw new Exception('Le produit demandé est introuvable.');
          }
          if (!$this->supprimerProduit($id)) {
              throw new Exception('Le produit n’a pas pu être supprimé.');
          }
          $this->enregistrerOperationProduit(
              $idMedecin,
              $compte,
              'suppression',
              $id,
              $produit['nom'],
              $adresseIP
          );
          return $produit;
      });
    }

    public function estModeMaintenanceActif() {
      $pdoStatement = PdoGsb::$monPdo->query(
          "SELECT modeMaintenance FROM parametresite WHERE id = 1"
      );
      if ($pdoStatement === false) {
          throw new Exception('Impossible de lire le mode maintenance.');
      }
      $modeMaintenance = $pdoStatement->fetchColumn();
      if ($modeMaintenance === false) {
          throw new Exception('Le réglage du mode maintenance est absent.');
      }
      return (int) $modeMaintenance === 1;
    }

    public function definirModeMaintenance($actif) {
      $pdoStatement = PdoGsb::$monPdo->prepare(
          "UPDATE parametresite SET modeMaintenance = :actif WHERE id = 1"
      );
      if ($pdoStatement === false) {
          throw new Exception('Impossible de préparer le changement du mode maintenance.');
      }
      $pdoStatement->bindValue(':actif', $actif ? 1 : 0, PDO::PARAM_INT);
      if (!$pdoStatement->execute()) {
          throw new Exception('Impossible de modifier le mode maintenance.');
      }
      if ($pdoStatement->rowCount() === 0) {
          $modeActuel = $this->estModeMaintenanceActif();
          if ($modeActuel !== (bool) $actif) {
              throw new Exception('Le réglage du mode maintenance n’a pas été modifié.');
          }
      }
      return true;
    }

    public function donneJournalOperations($filtres) {
      $requete = "SELECT idJournal, idMedecin, compte, action, idProduit, nomProduit,
                         dateHeure, adresseIP
                  FROM journaloperation
                  WHERE 1 = 1";
      $parametres = array();

      if (!empty($filtres['compte'])) {
          $requete .= " AND compte LIKE :compte";
          $parametres[':compte'] = '%' . $filtres['compte'] . '%';
      }
      if (!empty($filtres['action'])) {
          $requete .= " AND action = :action";
          $parametres[':action'] = $filtres['action'];
      }
      if (!empty($filtres['dateDebut'])) {
          $requete .= " AND dateHeure >= :dateDebut";
          $parametres[':dateDebut'] = $filtres['dateDebut'] . ' 00:00:00';
      }
      if (!empty($filtres['dateFin'])) {
          $requete .= " AND dateHeure <= :dateFin";
          $parametres[':dateFin'] = $filtres['dateFin'] . ' 23:59:59';
      }
      $requete .= " ORDER BY dateHeure DESC, idJournal DESC LIMIT 200";

      $pdoStatement = PdoGsb::$monPdo->prepare($requete);
      if ($pdoStatement === false || !$pdoStatement->execute($parametres)) {
          throw new Exception('Impossible de charger le journal des opérations.');
      }
      return $pdoStatement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function regarderProduit($id) {
      $pdoStatement = PdoGsb::$monPdo->prepare(
          "SELECT id, nom, objectif, information, effetIndesirable, image
           FROM produit
           WHERE id = :id"
      );
      $pdoStatement->bindValue(':id', $id, PDO::PARAM_INT);
      if (!$pdoStatement->execute()) {
          throw new Exception("Impossible de récupérer le produit.");
      }
      $produit = $pdoStatement->fetch(PDO::FETCH_ASSOC);
      return $produit ? $produit : null;
    }

    public function enregistrerConsultationProduit($idMedecin, $idProduit) {
      $pdoStatement = PdoGsb::$monPdo->prepare(
          "INSERT INTO medecinproduit (idMedecin, idProduit, `Date`, `Heure`)
           VALUES (:idMedecin, :idProduit, CURDATE(), CURTIME())"
      );
      if ($pdoStatement === false) {
          throw new Exception("Impossible de préparer l'enregistrement de la consultation.");
      }
      $pdoStatement->bindValue(':idMedecin', $idMedecin, PDO::PARAM_INT);
      $pdoStatement->bindValue(':idProduit', $idProduit, PDO::PARAM_INT);
      if (!$pdoStatement->execute()) {
          throw new Exception("Impossible d'enregistrer la consultation du produit.");
      }
      return true;
    }

    public function donneStatistiquesProduits($dateDebut, $dateFin) {
      $pdoStatement = PdoGsb::$monPdo->prepare(
          "SELECT p.id, p.nom, COUNT(mp.idConsultation) AS consultations
           FROM produit p
           LEFT JOIN medecinproduit mp
             ON mp.idProduit = p.id
             AND mp.`Date` BETWEEN :dateDebut AND :dateFin
           GROUP BY p.id, p.nom
           ORDER BY consultations DESC, p.nom"
      );
      if ($pdoStatement === false) {
          throw new Exception('Impossible de préparer les statistiques par produit.');
      }
      $pdoStatement->bindValue(':dateDebut', $dateDebut, PDO::PARAM_STR);
      $pdoStatement->bindValue(':dateFin', $dateFin, PDO::PARAM_STR);
      if (!$pdoStatement->execute()) {
          throw new Exception('Impossible de charger les statistiques par produit.');
      }
      return $pdoStatement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function donneEvolutionConsultations($dateDebut, $dateFin) {
      $pdoStatement = PdoGsb::$monPdo->prepare(
          "SELECT `Date` AS jour, COUNT(*) AS consultations
           FROM medecinproduit
           WHERE `Date` BETWEEN :dateDebut AND :dateFin
           GROUP BY `Date`
           ORDER BY `Date`"
      );
      if ($pdoStatement === false) {
          throw new Exception("Impossible de préparer l'évolution des consultations.");
      }
      $pdoStatement->bindValue(':dateDebut', $dateDebut, PDO::PARAM_STR);
      $pdoStatement->bindValue(':dateFin', $dateFin, PDO::PARAM_STR);
      if (!$pdoStatement->execute()) {
          throw new Exception("Impossible de charger l'évolution des consultations.");
      }
      return $pdoStatement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function modifierProduit($id, $nom, $objectif, $information, $effetIndesirable, $image) {
      $pdoStatement = PdoGsb::$monPdo->prepare(
          "UPDATE produit
           SET nom = :nom, objectif = :objectif, information = :information,
               effetIndesirable = :effetIndesirable,
               image = COALESCE(:image, image)
           WHERE id = :id"
      );
      $pdoStatement->bindValue(':id', $id, PDO::PARAM_INT);
      $pdoStatement->bindValue(':nom', $nom, PDO::PARAM_STR);
      $pdoStatement->bindValue(':objectif', $objectif, PDO::PARAM_STR);
      $pdoStatement->bindValue(':information', $information, PDO::PARAM_STR);
      $pdoStatement->bindValue(':effetIndesirable', $effetIndesirable, PDO::PARAM_STR);
      $pdoStatement->bindValue(
          ':image',
          $image,
          $image === null ? PDO::PARAM_NULL : PDO::PARAM_STR
      );
      return $pdoStatement->execute();
    }

    public function nbrConsultationProduit($idProduit) {
      $pdoStatement = PdoGsb::$monPdo->prepare(
          "SELECT COUNT(*) AS nbrConsultations
           FROM medecinproduit
           WHERE idProduit = :idProduit"
      );
      $pdoStatement->bindValue(':idProduit', $idProduit, PDO::PARAM_INT);
      if ($pdoStatement->execute()) {
          $resultat = $pdoStatement->fetch();
          return $resultat['nbrConsultations'];
      } else {
          throw new Exception("Erreur dans la requête");
      }
    }

    public function RéinitialiserMotDePasse($email, $nouveauMotDePasse) {
        $pdoStatement = PdoGsb::$monPdo->prepare(
            "UPDATE medecin SET motDePasse = :nouveauMotDePasse WHERE mail = :email"
        );
        $mdpHache = password_hash($nouveauMotDePasse, PASSWORD_DEFAULT);
        $pdoStatement->bindValue(':nouveauMotDePasse', $mdpHache);
        $pdoStatement->bindValue(':email', $email);
        return $pdoStatement->execute();
    }

}
?>