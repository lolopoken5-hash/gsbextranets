<?php

function getDonneesMedecin(PdoGsb $pdo, $idMedecin)
{
    return $pdo->donneDonneesPortabilite($idMedecin);
}

function preparerExportJsonPortabilite(PdoGsb $pdo, $idMedecin)
{
    $donnees = getDonneesMedecin($pdo, $idMedecin);
    if ($donnees === null) {
        throw new Exception('Médecin introuvable.');
    }

    $json = json_encode($donnees, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if ($json === false) {
        throw new Exception('Impossible de convertir les données en JSON.');
    }

    return array(
        'nom_fichier' => 'donnees-medecin.json',
        'contenu_json' => $json,
        'empreinte' => hash('sha256', $json),
        'algorithme' => 'SHA-256'
    );
}
