<?php
$echapper = function ($valeur) {
    return htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
};
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Catalogue des produits - GSB</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/styles.css" rel="stylesheet">
    <link href="css/produit.css" rel="stylesheet">
</head>
<body background="assets/img/laboratoire.jpg">
<nav class="navbar navbar-default">
    <div class="container-fluid">
        <div class="navbar-header">
            <a class="navbar-brand" href="index.php?uc=sommaire">Galaxy Swiss Bourdin</a>
        </div>
        <ul class="nav navbar-nav">
            <li><a href="index.php?uc=sommaire">Accueil</a></li>
            <li class="active"><a href="index.php?uc=produit">Produits</a></li>
            <li><a href="index.php?uc=portabilite&amp;action=demande">Droit à la portabilité (RGPD)</a></li>
        </ul>
        <ul class="nav navbar-nav navbar-right">
            <li><a><?php echo $echapper($_SESSION['prenom'] . ' ' . $_SESSION['nom']); ?></a></li>
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'administrateur'): ?>
                <li><a href="index.php?uc=administration">Administration</a></li>
            <?php endif; ?>
            <li><a href="index.php?uc=deconnexion">Déconnexion</a></li>
        </ul>
    </div>
</nav>
<main class="container produit-page">
    <section class="produit-panel">
        <h1>Catalogue des produits</h1>
        <p class="text-muted">La modification du catalogue est réservée aux chefs de produits.</p>
        <?php if (!empty($erreur)): ?>
            <div class="alert alert-danger"><?php echo $echapper($erreur); ?></div>
        <?php endif; ?>
        <?php if (count($lesProduits) > 0): ?>
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr><th>Image</th><th>Nom</th><th>Objectif</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lesProduits as $produit): ?>
                            <?php
                            $imageProduit = isset($produit['image'])
                                && preg_match('#^images/produits/[a-f0-9]{32}\.(jpg|png)$#', $produit['image'])
                                ? $produit['image']
                                : '';
                            ?>
                            <tr>
                                <td>
                                    <?php if ($imageProduit !== ''): ?>
                                        <img class="product-thumbnail"
                                             src="<?php echo $echapper($imageProduit); ?>"
                                             alt="<?php echo $echapper($produit['nom']); ?>">
                                    <?php else: ?>
                                        —
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $echapper($produit['nom']); ?></td>
                                <td><?php echo $echapper($produit['objectif']); ?></td>
                                <td>
                                    <a class="btn btn-info btn-xs"
                                       href="index.php?uc=produit&amp;action=consulter&amp;id=<?php echo rawurlencode($produit['id']); ?>">
                                        Consulter
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="alert alert-info">Aucun produit à afficher pour le moment.</p>
        <?php endif; ?>
    </section>
</main>
<script src="https://code.jquery.com/jquery.js"></script>
<script src="bootstrap/js/bootstrap.min.js"></script>
</body>
</html>
