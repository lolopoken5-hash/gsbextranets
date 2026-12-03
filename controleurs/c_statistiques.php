<?php
$vue = 'vues/v_statistiques.php';
$statistiquesProduits = array();
$evolutionConsultations = array();
$erreur = null;
$autorise = false;
$dateDebut = date('Y-m-01');
$dateFin = date('Y-m-d');

if (empty($_SESSION['id'])) {
    header('Location: index.php?uc=connexion');
    exit;
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'chef_produit') {
    http_response_code(403);
    $erreur = 'Cette page est réservée aux chefs de produits.';
    include $vue;
    return;
}
$autorise = true;

function dateEstValideStatistiques($date)
{
    if (!is_string($date) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
        return false;
    }

    $dateObjet = DateTime::createFromFormat('!Y-m-d', $date);
    return $dateObjet !== false && $dateObjet->format('Y-m-d') === $date;
}

$dateDebutSaisi = isset($_GET['dateDebut']) ? $_GET['dateDebut'] : $dateDebut;
$dateFinSaisi = isset($_GET['dateFin']) ? $_GET['dateFin'] : $dateFin;

if (!dateEstValideStatistiques($dateDebutSaisi)
    || !dateEstValideStatistiques($dateFinSaisi)) {
    $erreur = 'Saisissez des dates valides au format année-mois-jour.';
} elseif ($dateDebutSaisi > $dateFinSaisi) {
    $erreur = 'La date de début doit être antérieure ou égale à la date de fin.';
} else {
    $dateDebut = $dateDebutSaisi;
    $dateFin = $dateFinSaisi;

    try {
        $pdo = PdoGsb::getPdoGsb();
        $statistiquesProduits = $pdo->donneStatistiquesProduits($dateDebut, $dateFin);
        $evolutionConsultations = $pdo->donneEvolutionConsultations($dateDebut, $dateFin);
    } catch (Exception $exception) {
        error_log('Erreur des statistiques produits : ' . $exception->getMessage());
        $erreur = 'Les statistiques ne peuvent pas être chargées pour le moment.';
    }
}

include $vue;
