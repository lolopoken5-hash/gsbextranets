<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Portabilité des données - GSB</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/styles.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-default">
    <div class="container-fluid">
        <div class="navbar-header">
            <a class="navbar-brand" href="index.php?uc=sommaire">Galaxy Swiss Bourdin</a>
        </div>
        <ul class="nav navbar-nav">
            <li><a href="index.php?uc=sommaire">Accueil</a></li>
            <li><a href="index.php?uc=produit">Gestion des produits</a></li>
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'chef_produit'): ?>
                <li><a href="index.php?uc=statistiques">Statistiques</a></li>
            <?php endif; ?>
            <li class="active"><a href="index.php?uc=portabilite&amp;action=demande">Portabilité des données</a></li>
        </ul>
        <ul class="nav navbar-nav navbar-right">
            <li><a><?php echo htmlspecialchars($_SESSION['prenom'], ENT_QUOTES, 'UTF-8'); ?>
                <?php echo htmlspecialchars($_SESSION['nom'], ENT_QUOTES, 'UTF-8'); ?></a></li>
        </ul>
    </div>
</nav>
<main class="container mt-4">
    <h2>Droit à la portabilité des données (Article 20 RGPD)</h2>

    <?php if (isset($erreur)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <?php if (!isset($succes)): ?>
        <div class="card p-3 my-3">
            <p><strong>Souhaitez-vous récupérer vos données de profil sous format JSON ?</strong></p>
            <form action="index.php?uc=portabilite&action=generer" method="POST">
                <button type="submit" name="confirmation" value="oui" class="btn btn-success">Oui, générer mon fichier JSON</button>
                <a href="index.php?uc=sommaire" class="btn btn-secondary">Non, annuler</a>
            </form>
        </div>
    <?php else: ?>
        <div class="alert alert-success">
            <p>Votre fichier JSON est prêt à être téléchargé.</p>
            <a href="index.php?uc=portabilite&action=telecharger" class="btn btn-primary">
                Télécharger <?= htmlspecialchars($resultatExport['nom_fichier'], ENT_QUOTES, 'UTF-8') ?>
            </a>
        </div>

        <div class="card p-3 bg-light">
            <h4>Empreinte pour la vérification de l'intégrité</h4>
            <p>Algorithme utilisé : <strong><?= htmlspecialchars($resultatExport['algorithme'], ENT_QUOTES, 'UTF-8') ?></strong></p>
            <p>Empreinte SHA-256 :</p>
            <input type="text" class="form-control" value="<?= htmlspecialchars($resultatExport['empreinte'], ENT_QUOTES, 'UTF-8') ?>" readonly>
            <br>
            <p class="mb-0">Pour vérifier l'intégrité, comparez cette empreinte avec celle calculée à partir du fichier téléchargé.</p>
        </div>
    <?php endif; ?>
</main>
</body>
</html>