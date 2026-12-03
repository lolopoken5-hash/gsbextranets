<?php
require_once __DIR__ . '/../include/class.pdogsb.inc.php';

$pdo = PdoGsb::getPdoGsb();
$reflection = new ReflectionClass('PdoGsb');
$proprietePdo = $reflection->getProperty('monPdo');
$proprietePdo->setAccessible(true);
$connexion = $proprietePdo->getValue();

$connexion->beginTransaction();

try {
    $requete = $connexion->prepare(
        "INSERT INTO produit (nom, objectif, information, effetIndesirable)
         VALUES (:nom, :objectif, :information, :effetIndesirable)"
    );
    $requete->execute(array(
        ':nom' => 'Produit test statistiques ' . bin2hex(random_bytes(4)),
        ':objectif' => 'Objectif de test',
        ':information' => 'Information de test',
        ':effetIndesirable' => 'Aucun'
    ));
    $idProduit = (int) $connexion->lastInsertId();

    $motDePasse = bin2hex(random_bytes(12));
    $courrielTest = 'test-' . bin2hex(random_bytes(6)) . '@example.test';
    $requete = $connexion->prepare(
        "INSERT INTO medecin (mail, motDePasse, role)
         VALUES (:mail, :motDePasse, 'chef_produit')"
    );
    $requete->execute(array(
        ':mail' => $courrielTest,
        ':motDePasse' => password_hash($motDePasse, PASSWORD_DEFAULT)
    ));
    $idMedecin = (int) $connexion->lastInsertId();

    $pdo->enregistrerConsultationProduit($idMedecin, $idProduit);
    $pdo->enregistrerConsultationProduit($idMedecin, $idProduit);

    if ((int) $pdo->nbrConsultationProduit($idProduit) !== 2) {
        throw new RuntimeException('Les deux consultations du produit ne sont pas comptées.');
    }

    $statistiques = $pdo->donneStatistiquesProduits('2000-01-01', '2099-12-31');
    $produitTrouve = false;
    foreach ($statistiques as $statistique) {
        if ((int) $statistique['id'] === $idProduit
            && (int) $statistique['consultations'] === 2) {
            $produitTrouve = true;
            break;
        }
    }
    if (!$produitTrouve) {
        throw new RuntimeException('Le classement ne contient pas le nombre attendu.');
    }

    $dateDuJour = $connexion->query('SELECT CURDATE()')->fetchColumn();
    $evolution = $pdo->donneEvolutionConsultations('2000-01-01', '2099-12-31');
    $jourTrouve = false;
    foreach ($evolution as $jour) {
        if ($jour['jour'] === $dateDuJour && (int) $jour['consultations'] >= 2) {
            $jourTrouve = true;
            break;
        }
    }
    if (!$jourTrouve) {
        throw new RuntimeException("L'évolution journalière n'inclut pas les consultations.");
    }

    $medecin = $pdo->authentifierMedecin($courrielTest, $motDePasse);
    if ($medecin === null || $medecin['role'] !== 'chef_produit'
        || isset($medecin['motDePasse'])) {
        throw new RuntimeException("Le rôle du compte connecté n'a pas été correctement récupéré.");
    }

    echo "Tests des consultations et statistiques réussis.\n";
} finally {
    if ($connexion->inTransaction()) {
        $connexion->rollBack();
    }
}
