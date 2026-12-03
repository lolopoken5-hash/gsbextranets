<?php
$echapper = function ($valeur) {
    return htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
};
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Accès refusé - GSB</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/styles.css" rel="stylesheet">
</head>
<body background="assets/img/laboratoire.jpg">
<main class="container page-content">
    <div class="alert alert-danger">
        <?php echo $echapper(isset($erreur) ? $erreur : 'Vous ne disposez pas des droits nécessaires.'); ?>
    </div>
    <a class="btn btn-default" href="index.php?uc=sommaire">Retour à l’accueil</a>
</main>
</body>
</html>
