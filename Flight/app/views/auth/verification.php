<?php
$title = 'Vérification de l’adresse e-mail';
require __DIR__ . '/../_header.php';
?>
<main>
	<h1><?= $success ? 'Adresse vérifiée' : 'Vérification impossible' ?></h1>
	<p class="<?= $success ? 'notice' : 'errors' ?>"><?= $e($message) ?></p>
	<p><a href="/connexion">Continuer vers la connexion</a></p>
</main>
<?php require __DIR__ . '/../_footer.php'; ?>
