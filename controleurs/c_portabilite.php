<?php
require_once __DIR__ . '/../portabilité/bd.portabilite.inc.php';

$idMedecinConnecte = isset($_SESSION['id']) ? (int) $_SESSION['id'] : 0;
$action = isset($_GET['action']) && is_string($_GET['action'])
    ? $_GET['action']
    : 'demande';
$vue = 'vues/v_portabilite.php';
$erreur = null;

if ($idMedecinConnecte < 1) {
    header('Location: index.php?uc=connexion');
    exit;
}

try {
    switch ($action) {
        case 'demande':
            break;

        case 'generer':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST'
                || !isset($_POST['confirmation'])
                || $_POST['confirmation'] !== 'oui') {
                $erreur = 'Confirmez la demande pour générer le fichier.';
                break;
            }

            $resultatExport = preparerExportJsonPortabilite($pdo, $idMedecinConnecte);
            $_SESSION['contenuExportJson'] = $resultatExport['contenu_json'];
            unset($resultatExport['contenu_json']);
            $succes = true;
            break;

        case 'telecharger':
            if (!isset($_SESSION['contenuExportJson'])
                || !is_string($_SESSION['contenuExportJson'])) {
                $erreur = "Le fichier n'est plus disponible. Générez-le à nouveau.";
                break;
            }

            $contenuJson = $_SESSION['contenuExportJson'];
            unset($_SESSION['contenuExportJson']);
            header('Content-Type: application/json; charset=utf-8');
            header('Content-Disposition: attachment; filename="donnees-medecin.json"');
            header('Content-Length: ' . strlen($contenuJson));
            echo $contenuJson;
            exit;

        default:
            $erreur = 'Action de portabilité inconnue.';
            break;
    }
} catch (Exception $e) {
    $erreur = $e->getMessage();
}

include $vue;
?>