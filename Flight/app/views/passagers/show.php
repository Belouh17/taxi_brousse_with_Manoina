<?php
$title = 'Détail du passager';
require __DIR__ . '/../_header.php';
?>
<main>
	<h1><?= $e($passager['nom']) ?></h1>
	<dl>
		<dt>Identifiant</dt><dd><?= $e($passager['passager_id']) ?></dd>
		<dt>Téléphone</dt><dd><?= $e($passager['telephone']) ?></dd>
		<dt>CIN</dt><dd><?= $e($passager['cin'] ?? '') ?></dd>
		<dt>Créé le</dt><dd><?= $e($passager['date_creation']) ?></dd>
	</dl>
	<p class="actions">
		<a href="/passagers/<?= $e($passager['passager_id']) ?>/edit">Modifier</a>
		<a href="/passagers/<?= $e($passager['passager_id']) ?>/delete">Supprimer</a>
		<a href="/passagers">Retour à la liste</a>
	</p>
</main>
<?php require __DIR__ . '/../_footer.php'; ?>
