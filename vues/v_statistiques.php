<?php
$echapper = function ($valeur) {
    return htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
};
$totalConsultations = 0;
foreach ($statistiquesProduits as $statistique) {
    $totalConsultations += (int) $statistique['consultations'];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Statistiques des produits - GSB</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/styles.css" rel="stylesheet">
</head>
<body>
<main class="container">
    <h1>Statistiques des consultations de produits</h1>
    <p>
        <a class="btn btn-default" href="index.php?uc=produit">Retour aux produits</a>
        <a class="btn btn-danger" href="index.php?uc=deconnexion">Déconnexion</a>
    </p>

    <?php if (!empty($erreur)): ?>
        <div class="alert alert-danger"><?php echo $echapper($erreur); ?></div>
    <?php endif; ?>

    <?php if (!empty($autorise)): ?>
        <form class="form-inline" method="get" action="index.php">
            <input type="hidden" name="uc" value="statistiques">
            <div class="form-group">
                <label for="dateDebut">Du</label>
                <input class="form-control" id="dateDebut" name="dateDebut"
                       type="date" value="<?php echo $echapper($dateDebut); ?>" required>
            </div>
            <div class="form-group">
                <label for="dateFin">Au</label>
                <input class="form-control" id="dateFin" name="dateFin"
                       type="date" value="<?php echo $echapper($dateFin); ?>" required>
            </div>
            <button class="btn btn-primary" type="submit">Filtrer</button>
        </form>

        <?php if (empty($erreur)): ?>
        <h2>Consultations par produit</h2>
        <p>Total des consultations sur la période : <strong><?php echo $totalConsultations; ?></strong></p>
        <?php if (count($statistiquesProduits) > 0): ?>
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>Produit</th>
                            <th>Nombre de consultations</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($statistiquesProduits as $statistique): ?>
                            <tr>
                                <td><?php echo $echapper($statistique['nom']); ?></td>
                                <td><?php echo (int) $statistique['consultations']; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p>Aucun produit trouvé.</p>
        <?php endif; ?>

        <h2>Évolution par jour</h2>
        <?php if (count($evolutionConsultations) > 0): ?>
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>Jour</th>
                            <th>Nombre de consultations</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($evolutionConsultations as $jour): ?>
                            <tr>
                                <td><?php echo $echapper($jour['jour']); ?></td>
                                <td><?php echo (int) $jour['consultations']; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p>Aucune consultation sur cette période.</p>
        <?php endif; ?>
        <?php endif; ?>
    <?php endif; ?>
</main>
</body>
</html>
