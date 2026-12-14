<?php

/** @var PdoGsb $pdo */
$pdo = PdoGsb::getPdoGsb();

if(!isset($_GET['action'])){
	$_GET['action'] = 'demandeConnexion';
}
$action = $_GET['action'];
switch($action){
	
	case 'demandeConnexion':{
		if (isset($_GET['historique']) && $_GET['historique'] === 'erreur') {
			ajouterErreur("La session a été fermée, mais sa déconnexion n'a pas pu être inscrite dans l'historique.");
			include("vues/v_erreurs.php");
		}
		include("vues/v_connexion.php");
		break;
	}
	case 'valideConnexion':{
		$login = isset($_POST['login']) && is_string($_POST['login']) ? trim($_POST['login']) : '';
		$mdp = isset($_POST['mdp']) && is_string($_POST['mdp']) ? $_POST['mdp'] : '';
		$infosMedecin = $pdo->authentifierMedecin($login, $mdp);
		if($infosMedecin === null){
			ajouterErreur("Login ou mot de passe incorrect");
			include("vues/v_erreurs.php");
			include("vues/v_connexion.php");
		}
		else { 
			$id = $infosMedecin['id'];
			$nom =  $infosMedecin['nom'];
			$prenom = $infosMedecin['prenom'];
			$role = $infosMedecin['role'];
			try {
				$dateDebutLog = $pdo->ouvrirHistoriqueConnexion((int) $id);
			} catch (Exception $exception) {
				error_log('Erreur d’historique à la connexion : ' . $exception->getMessage());
				ajouterErreur("Impossible d'enregistrer votre connexion. Réessayez plus tard.");
				include("vues/v_erreurs.php");
				include("vues/v_connexion.php");
				break;
			}

			connecter($id, $nom, $prenom, $role, $infosMedecin['mail'], $dateDebutLog);
			if ($pdo->estModeMaintenanceActif() && $role !== 'administrateur') {
				http_response_code(503);
				include("vues/v_maintenance.php");
			} else {
				include("vues/v_sommaire.php");
			}
			}

			break;	
	}
       
        
	default :{
		include("vues/v_connexion.php");
		break;
	}
}
?>