<?php
$vue = 'vues/v_administration.php';
$erreur = null;
$message = null;
$operations = array();
$modeMaintenance = false;

if (empty($_SESSION['id'])) {
    header('Location: index.php?uc=connexion');
    exit;
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'administrateur') {
    http_response_code(403);
    $erreur = 'Cette page est réservée aux administrateurs.';
    include 'vues/v_acces_refuse.php';
    return;
}

if (!isset($_SESSION['jetonCsrfAdministration'])) {
    $_SESSION['jetonCsrfAdministration'] = bin2hex(random_bytes(32));
}

function dateEstValideAdministration($date)
{
    if (!is_string($date) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
        return false;
    }

    $dateObjet = DateTime::createFromFormat('!Y-m-d', $date);
    return $dateObjet !== false && $dateObjet->format('Y-m-d') === $date;
}

$filtres = array(
    'compte' => isset($_GET['compte']) && is_string($_GET['compte'])
        ? trim($_GET['compte'])
        : '',
    'action' => isset($_GET['action']) && is_string($_GET['action'])
        ? $_GET['action']
        : '',
    'dateDebut' => isset($_GET['dateDebut']) && is_string($_GET['dateDebut'])
        ? $_GET['dateDebut']
        : '',
    'dateFin' => isset($_GET['dateFin']) && is_string($_GET['dateFin'])
        ? $_GET['dateFin']
        : ''
);

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $jetonRecu = isset($_POST['jetonCsrf']) && is_string($_POST['jetonCsrf'])
            ? $_POST['jetonCsrf']
            : '';
        $modeRecu = isset($_POST['modeMaintenance']) && is_string($_POST['modeMaintenance'])
            ? $_POST['modeMaintenance']
            : '';

        if (!hash_equals($_SESSION['jetonCsrfAdministration'], $jetonRecu)) {
            http_response_code(400);
            $erreur = 'La demande a expiré. Rechargez la page et réessayez.';
        } elseif ($modeRecu !== '0' && $modeRecu !== '1') {
            http_response_code(400);
            $erreur = 'Le réglage du mode maintenance est invalide.';
        } else {
            $pdo = PdoGsb::getPdoGsb();
            $pdo->definirModeMaintenance($modeRecu === '1');
            $message = $modeRecu === '1'
                ? 'Le mode maintenance est activé.'
                : 'Le mode maintenance est désactivé.';
        }
    }

    $dateDebutInvalide = $filtres['dateDebut'] !== ''
        && !dateEstValideAdministration($filtres['dateDebut']);
    $dateFinInvalide = $filtres['dateFin'] !== ''
        && !dateEstValideAdministration($filtres['dateFin']);

    if (strlen($filtres['compte']) > 100) {
        $erreur = 'Le filtre compte ne doit pas dépasser 100 caractères.';
    } elseif ($filtres['action'] !== ''
        && !in_array($filtres['action'], array('ajout', 'modification', 'suppression'), true)) {
        $erreur = 'Le filtre action est invalide.';
    } elseif ($dateDebutInvalide || $dateFinInvalide) {
        $erreur = 'Saisissez des dates valides au format année-mois-jour.';
    } elseif ($filtres['dateDebut'] !== '' && $filtres['dateFin'] !== ''
        && $filtres['dateDebut'] > $filtres['dateFin']) {
        $erreur = 'La date de début doit être antérieure ou égale à la date de fin.';
    }

    $pdo = PdoGsb::getPdoGsb();
    $modeMaintenance = $pdo->estModeMaintenanceActif();
    if ($erreur === null) {
        $operations = $pdo->donneJournalOperations($filtres);
    }
} catch (Exception $exception) {
    error_log('Erreur de l’administration GSB : ' . $exception->getMessage());
    $erreur = 'La page d’administration ne peut pas être chargée pour le moment.';
}

include $vue;
?>
