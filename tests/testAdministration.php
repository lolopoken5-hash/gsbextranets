<?php
require_once __DIR__ . '/../include/class.pdogsb.inc.php';

$pdo = PdoGsb::getPdoGsb();
$reflection = new ReflectionClass('PdoGsb');
$proprietePdo = $reflection->getProperty('monPdo');
$proprietePdo->setAccessible(true);
$connexion = $proprietePdo->getValue();
$connexion->beginTransaction();

try {
    $courrielTest = 'test-admin-' . bin2hex(random_bytes(6)) . '@example.test';
    $requete = $connexion->prepare(
        "INSERT INTO medecin (mail, motDePasse, role)
         VALUES (:mail, :motDePasse, 'chef_produit')"
    );
    $requete->execute(array(
        ':mail' => $courrielTest,
        ':motDePasse' => password_hash(bin2hex(random_bytes(12)), PASSWORD_DEFAULT)
    ));
    $idMedecin = (int) $connexion->lastInsertId();

    $nomProduit = 'Produit test administration ' . bin2hex(random_bytes(4));
    $idProduit = $pdo->ajouterProduitAvecJournal(
        $nomProduit,
        'Objectif de test',
        'Information de test',
        'Aucun',
        null,
        $idMedecin,
        $courrielTest,
        '127.0.0.1'
    );
    $dateDuJour = $connexion->query('SELECT CURDATE()')->fetchColumn();
    $ajouts = $pdo->donneJournalOperations(array(
        'compte' => $courrielTest,
        'action' => 'ajout',
        'dateDebut' => $dateDuJour,
        'dateFin' => $dateDuJour
    ));
    if (count($ajouts) !== 1 || (int) $ajouts[0]['idProduit'] !== $idProduit) {
        throw new RuntimeException("L'ajout du produit n'a pas été inscrit dans le journal.");
    }

    $pdo->modifierProduitAvecJournal(
        $idProduit,
        $nomProduit . ' modifié',
        'Objectif modifié',
        'Information modifiée',
        'Aucun',
        null,
        $idMedecin,
        $courrielTest,
        '127.0.0.1'
    );
    $produitSupprime = $pdo->supprimerProduitAvecJournal(
        $idProduit,
        $idMedecin,
        $courrielTest,
        '127.0.0.1'
    );

    if ($produitSupprime['nom'] !== $nomProduit . ' modifié') {
        throw new RuntimeException('La suppression ne renvoie pas le produit conservé dans le journal.');
    }

    $operations = $pdo->donneJournalOperations(array(
        'compte' => $courrielTest,
        'action' => '',
        'dateDebut' => '2000-01-01',
        'dateFin' => '2099-12-31'
    ));
    if (count($operations) !== 3) {
        throw new RuntimeException('Les trois opérations CRUD ne figurent pas dans le journal.');
    }

    $modeMaintenanceInitial = $pdo->estModeMaintenanceActif();
    $pdo->definirModeMaintenance(!$modeMaintenanceInitial);
    if ($pdo->estModeMaintenanceActif() === $modeMaintenanceInitial) {
        throw new RuntimeException('Le mode maintenance ne change pas d’état.');
    }

    echo "Tests du journal CRUD et du mode maintenance réussis.\n";
} finally {
    if ($connexion->inTransaction()) {
        $connexion->rollBack();
    }
}
