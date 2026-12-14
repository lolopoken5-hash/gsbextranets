<?php
session_start();

if (isset($_GET['uc']) && is_string($_GET['uc']) && $_GET['uc'] === 'deconnexion') {
    if (isset($_SESSION['id'], $_SESSION['dateDebutLog'])) {
        try {
            require_once("include/class.pdogsb.inc.php");
            PdoGsb::getPdoGsb()->fermerHistoriqueConnexion(
                (int) $_SESSION['id'],
                $_SESSION['dateDebutLog']
            );
        } catch (Exception $exception) {
            error_log('Erreur d’historique à la déconnexion : ' . $exception->getMessage());
            $historiqueDeconnexionErreur = true;
        }
    }

    $_SESSION = array();
    if (ini_get('session.use_cookies')) {
        $parametresCookie = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $parametresCookie['path'],
            $parametresCookie['domain'],
            $parametresCookie['secure'],
            $parametresCookie['httponly']
        );
    }
    session_destroy();
    header(
        'Location: index.php?uc=connexion'
        . (isset($historiqueDeconnexionErreur) ? '&historique=erreur' : '')
    );
    exit;
}

require_once("include/fct.inc.php");
require_once ("include/class.pdogsb.inc.php");

date_default_timezone_set('Europe/Paris');

$pdo = PdoGsb::getPdoGsb();
$estConnecte = estConnecte();
$uc = isset($_GET['uc']) && is_string($_GET['uc']) ? $_GET['uc'] : 'connexion';

if ($pdo->estModeMaintenanceActif()
    && (!isset($_SESSION['role']) || $_SESSION['role'] !== 'administrateur')
    && $uc !== 'connexion') {
    http_response_code(503);
    include("vues/v_maintenance.php");
    include("v_footer.php");
    exit;
}

switch($uc){
    case 'connexion':{
        include("controleurs/c_connexion.php");break;
    }
    case 'creation':{
        include("controleurs/c_creation.php");break;
    }
    case 'sommaire': {
        include("vues/v_sommaire.php");
        break;
    }
    case 'produit': {
        include("controleurs/c_produit.php");
        break;
    }
    // <-- AJOUTE CE BLOC ICI POUR LA PORTABILITÉ :
    case 'portabilite': {
        include("controleurs/c_portabilite.php");
        break;
    }
    case 'statistiques': {
        include("controleurs/c_statistiques.php");
        break;
    }
    case 'administration': {
        include("controleurs/c_administration.php");
        break;
    }
}
    
// Appel de la vue du pied de page
include("v_footer.php"); 
?>