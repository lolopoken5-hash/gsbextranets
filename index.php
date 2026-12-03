<?php
session_start();

if (isset($_GET['uc']) && is_string($_GET['uc']) && $_GET['uc'] === 'deconnexion') {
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
    header('Location: index.php?uc=connexion');
    exit;
}

require_once("include/fct.inc.php");
require_once ("include/class.pdogsb.inc.php");

date_default_timezone_set('Europe/Paris');

$pdo = PdoGsb::getPdoGsb();
$estConnecte = estConnecte();
if(!isset($_GET['uc'])){
     $_GET['uc'] = 'connexion';
}
else {
    if($_GET['uc']=="connexion" && !estConnecte()){
        $_GET['uc'] = 'connexion';
    }
        
}

$uc = $_GET['uc'];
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
}
    
// Appel de la vue du pied de page
include("v_footer.php"); 
?>