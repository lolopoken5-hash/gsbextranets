<div class="container mt-4">
    <h2>Droit à la portabilité des données (Article 20 RGPD)[cite: 2]</h2>

    <?php if (isset($erreur)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <?php if (!isset($succes)): ?>
        <!-- Message de demande à l'utilisateur avec validation Oui[cite: 2] -->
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
</div>