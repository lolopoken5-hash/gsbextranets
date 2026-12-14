<?php
require_once __DIR__ . '/../include/class.pdogsb.inc.php';

$pdo = PdoGsb::getPdoGsb();
$reflection = new ReflectionClass('PdoGsb');
$proprietePdo = $reflection->getProperty('monPdo');
$proprietePdo->setAccessible(true);
$connexion = $proprietePdo->getValue();
$connexion->beginTransaction();

try {
    $courrielTest = 'test-historique-' . bin2hex(random_bytes(6)) . '@example.test';
    $requete = $connexion->prepare(
        "INSERT INTO medecin (mail, motDePasse, dateCreation)
         VALUES (:mail, :motDePasse, NOW())"
    );
    $requete->execute(array(
        ':mail' => $courrielTest,
        ':motDePasse' => password_hash(bin2hex(random_bytes(12)), PASSWORD_DEFAULT)
    ));
    $idMedecin = (int) $connexion->lastInsertId();

    $dateDebutLog = $pdo->ouvrirHistoriqueConnexion($idMedecin);
    $pdo->fermerHistoriqueConnexion($idMedecin, $dateDebutLog);

    $requete = $connexion->prepare(
        "SELECT dateDebutLog, dateFinLog
         FROM historiqueconnexion
         WHERE idMedecin = :idMedecin AND dateDebutLog = :dateDebutLog"
    );
    $requete->execute(array(
        ':idMedecin' => $idMedecin,
        ':dateDebutLog' => $dateDebutLog
    ));
    $historique = $requete->fetch(PDO::FETCH_ASSOC);

    if (!$historique || $historique['dateFinLog'] === null) {
        throw new RuntimeException("L'entrée de connexion et déconnexion n'est pas complète.");
    }

    echo "Test de l'historique de connexion réussi.\n";
} finally {
    if ($connexion->inTransaction()) {
        $connexion->rollBack();
    }
}
