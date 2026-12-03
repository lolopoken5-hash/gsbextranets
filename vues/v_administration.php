<?php
$echapper = function ($valeur) {
    return htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
};
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Administration - GSB</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/styles.css" rel="stylesheet">
</head>
<body background="assets/img/laboratoire.jpg">
<nav class="navbar navbar-default">
    <div class="container-fluid">
        <div class="navbar-header">
            <a class="navbar-brand" href="index.php?uc=sommaire">Galaxy Swiss Bourdin</a>
        </div>
        <ul class="nav navbar-nav">
            <li><a href="index.php?uc=sommaire">Accueil</a></li>
            <li><a href="index.php?uc=produit">Produits</a></li>
            <li class="active"><a href="index.php?uc=administration">Administration</a></li>
        </ul>
        <ul class="nav navbar-nav navbar-right">
            <li><a><?php echo $echapper($_SESSION['prenom'] . ' ' . $_SESSION['nom']); ?></a></li>
            <li><a href="index.php?uc=deconnexion">Déconnexion</a></li>
        </ul>
    </div>
</nav>
<main class="container page-content">
    <h1>Administration</h1>

    <?php if ($erreur !== null): ?>
        <div class="alert alert-danger"><?php echo $echapper($erreur); ?></div>
    <?php endif; ?>
    <?php if ($message !== null): ?>
        <div class="alert alert-success"><?php echo $echapper($message); ?></div>
    <?php endif; ?>

    <section class="panel panel-default">
        <div class="panel-heading"><h2 class="panel-title">Mode maintenance</h2></div>
        <div class="panel-body">
            <p>
                État actuel :
                <strong><?php echo $modeMaintenance ? 'Activé' : 'Désactivé'; ?></strong>
            </p>
            <form method="post" action="index.php?uc=administration">
                <input type="hidden" name="jetonCsrf"
                       value="<?php echo $echapper($_SESSION['jetonCsrfAdministration']); ?>">
                <button class="btn <?php echo $modeMaintenance ? 'btn-success' : 'btn-warning'; ?>"
                        type="submit" name="modeMaintenance"
                        value="<?php echo $modeMaintenance ? '0' : '1'; ?>">
                    <?php echo $modeMaintenance ? 'Désactiver la maintenance' : 'Activer la maintenance'; ?>
                </button>
            </form>
            <p class="help-block">
                En maintenance, seuls les administrateurs connectés peuvent accéder à l’application.
            </p>
        </div>
    </section>

    <section class="panel panel-default">
        <div class="panel-heading"><h2 class="panel-title">Journal des opérations produits</h2></div>
        <div class="panel-body">
            <form class="form-inline" method="get" action="index.php">
                <input type="hidden" name="uc" value="administration">
                <div class="form-group">
                    <label for="filtre-compte">Compte</label>
                    <input class="form-control" id="filtre-compte" name="compte"
                           maxlength="100" value="<?php echo $echapper($filtres['compte']); ?>">
                </div>
                <div class="form-group">
                    <label for="filtre-action">Action</label>
                    <select class="form-control" id="filtre-action" name="action">
                        <option value="">Toutes</option>
                        <?php foreach (array('ajout' => 'Ajout', 'modification' => 'Modification', 'suppression' => 'Suppression') as $valeur => $libelle): ?>
                            <option value="<?php echo $echapper($valeur); ?>"
                                <?php echo $filtres['action'] === $valeur ? 'selected' : ''; ?>>
                                <?php echo $echapper($libelle); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="date-debut">Du</label>
                    <input class="form-control" id="date-debut" type="date" name="dateDebut"
                           value="<?php echo $echapper($filtres['dateDebut']); ?>">
                </div>
                <div class="form-group">
                    <label for="date-fin">Au</label>
                    <input class="form-control" id="date-fin" type="date" name="dateFin"
                           value="<?php echo $echapper($filtres['dateFin']); ?>">
                </div>
                <button class="btn btn-primary" type="submit">Filtrer</button>
                <a class="btn btn-default" href="index.php?uc=administration">Effacer les filtres</a>
            </form>

            <p class="help-block">Les 200 opérations les plus récentes au maximum sont affichées. Le journal est en lecture seule.</p>
            <?php if (count($operations) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>Date et heure</th>
                                <th>Compte</th>
                                <th>Action</th>
                                <th>Produit</th>
                                <th>Adresse IP</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($operations as $operation): ?>
                                <tr>
                                    <td><?php echo $echapper($operation['dateHeure']); ?></td>
                                    <td><?php echo $echapper($operation['compte']); ?> (ID <?php echo $echapper($operation['idMedecin']); ?>)</td>
                                    <td><?php echo $echapper(ucfirst($operation['action'])); ?></td>
                                    <td><?php echo $echapper($operation['nomProduit']); ?> (ID <?php echo $echapper($operation['idProduit']); ?>)</td>
                                    <td><?php echo $echapper($operation['adresseIP']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="alert alert-info">Aucune opération ne correspond aux filtres.</p>
            <?php endif; ?>
        </div>
    </section>
</main>
<script src="https://code.jquery.com/jquery.js"></script>
<script src="bootstrap/js/bootstrap.min.js"></script>
</body>
</html>
