<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Portabilité des données - GSB</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/styles.css" rel="stylesheet">
</head>
<body background="assets/img/laboratoire.jpg">
<nav class="navbar navbar-default">
    <div class="container-fluid">
        <div class="navbar-header">
            <button type="button" class="navbar-toggle collapsed" data-toggle="collapse"
                    data-target="#navigation-portabilite" aria-expanded="false">
                <span class="sr-only">Navigation</span>
                <span class="icon-bar"></span>
                <span class="icon-bar"></span>
                <span class="icon-bar"></span>
            </button>
            <a class="navbar-brand" href="index.php?uc=sommaire">Galaxy Swiss Bourdin</a>
        </div>
        <div class="collapse navbar-collapse" id="navigation-portabilite">
            <ul class="nav navbar-nav">
                <li><a href="index.php?uc=sommaire">Accueil</a></li>
                <li><a href="index.php?uc=etatFrais&amp;action=selectionnerMois">M'inscrire à une visio</a></li>
                <li><a href="index.php?uc=produit">Gestion des produits</a></li>
                <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'chef_produit'): ?>
                    <li><a href="index.php?uc=statistiques">Statistiques des produits</a></li>
                <?php endif; ?>
                <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'administrateur'): ?>
                    <li><a href="index.php?uc=administration">Administration</a></li>
                <?php endif; ?>
                <li class="active"><a href="index.php?uc=portabilite&amp;action=demande">Droit à la portabilité (RGPD)</a></li>
            </ul>
            <ul class="nav navbar-nav navbar-right">
                <li><a><?php echo htmlspecialchars((string) $_SESSION['prenom'], ENT_QUOTES, 'UTF-8'); ?>
                    <?php echo htmlspecialchars((string) $_SESSION['nom'], ENT_QUOTES, 'UTF-8'); ?></a></li>
                <li><a>Médecin</a></li>
                <li><a href="index.php?uc=deconnexion">Déconnexion</a></li>
            </ul>
        </div>
    </div>
</nav>
<main class="container page-content">
    <div class="row">
        <div class="col-md-8 col-md-offset-2">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h1 class="panel-title">Droit à la portabilité des données (Article 20 RGPD)</h1>
                </div>
                <div class="panel-body">

                    <?php if (isset($erreur)): ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></div>
                    <?php endif; ?>

                    <?php if (!isset($succes)): ?>
                        <p><strong>Souhaitez-vous récupérer vos données de profil sous format JSON ?</strong></p>
                        <form action="index.php?uc=portabilite&amp;action=generer" method="post">
                            <button type="submit" name="confirmation" value="oui" class="btn btn-success">
                                Oui, générer mon fichier JSON
                            </button>
                            <a href="index.php?uc=sommaire" class="btn btn-default">Non, annuler</a>
                        </form>
                    <?php else: ?>
                        <div class="alert alert-success">
                            <p>Votre fichier JSON est prêt à être téléchargé.</p>
                            <a href="index.php?uc=portabilite&amp;action=telecharger" class="btn btn-primary">
                                Télécharger <?= htmlspecialchars($resultatExport['nom_fichier'], ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        </div>

                        <div class="well">
                            <h2>Vérification de l'intégrité</h2>
                            <p>Algorithme utilisé :
                                <strong><?= htmlspecialchars($resultatExport['algorithme'], ENT_QUOTES, 'UTF-8') ?></strong>
                            </p>
                            <label for="empreinte">Empreinte SHA-256</label>
                            <input id="empreinte" type="text" class="form-control"
                                   value="<?= htmlspecialchars($resultatExport['empreinte'], ENT_QUOTES, 'UTF-8') ?>"
                                   readonly>
                            <p class="help-block">
                                Comparez cette empreinte à celle calculée à partir du fichier téléchargé.
                            </p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</main>
<script src="https://code.jquery.com/jquery.js"></script>
<script src="bootstrap/js/bootstrap.min.js"></script>
<script src="js/custom.js"></script>
</body>
</html>