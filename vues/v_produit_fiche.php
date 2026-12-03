<?php
$echapper = function ($valeur) {
    return htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
};
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Fiche produit - GSB</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/styles.css" rel="stylesheet">
    <link href="css/produit.css" rel="stylesheet">
</head>
<body>
<main class="container produit-page">
    <section class="produit-panel">
        <p>
            <a class="btn btn-default" href="index.php?uc=produit">Retour au catalogue</a>
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'administrateur'): ?>
                <a class="btn btn-default" href="index.php?uc=administration">Administration</a>
            <?php endif; ?>
            <a class="btn btn-danger" href="index.php?uc=deconnexion">Déconnexion</a>
        </p>

        <?php if (!empty($erreur)): ?>
            <div class="alert alert-danger"><?php echo $echapper($erreur); ?></div>
        <?php elseif (isset($produitConsulte)): ?>
            <h1><?php echo $echapper($produitConsulte['nom']); ?></h1>
            <?php
            $imageProduit = isset($produitConsulte['image'])
                && preg_match('#^images/produits/[a-f0-9]{32}\.(jpg|png)$#', $produitConsulte['image'])
                ? $produitConsulte['image']
                : '';
            ?>
            <?php if ($imageProduit !== ''): ?>
                <p>
                    <img class="product-thumbnail"
                         src="<?php echo $echapper($imageProduit); ?>"
                         alt="<?php echo $echapper($produitConsulte['nom']); ?>">
                </p>
            <?php endif; ?>
            <h2>Objectif</h2>
            <p><?php echo nl2br($echapper($produitConsulte['objectif'])); ?></p>
            <h2>Informations</h2>
            <p><?php echo nl2br($echapper($produitConsulte['information'])); ?></p>
            <h2>Effets indésirables</h2>
            <p><?php echo nl2br($echapper($produitConsulte['effetIndesirable'])); ?></p>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
