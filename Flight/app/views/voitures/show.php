<?php
$title = 'Détail de la voiture';
require __DIR__ . '/../_header.php';
?>
<main>
	<h1><?= $e($voiture['make']) ?> <?= $e($voiture['model']) ?></h1>
	<dl>
		<dt>Identifiant</dt><dd><?= $e($voiture['voiture_id']) ?></dd>
		<dt>Année</dt><dd><?= $e($voiture['year']) ?></dd>
		<dt>Plaque d’immatriculation</dt><dd><?= $e($voiture['license_plate']) ?></dd>
		<dt>Chauffeur</dt><dd><?= $e($voiture['chauffeur_name'] ?? 'Non affecté') ?></dd>
		<dt>Statut</dt><dd><?= $e($voiture['status']) ?></dd>
	</dl>
	<p class="actions"><a href="/voitures/<?= $e($voiture['voiture_id']) ?>/edit">Modifier</a><a href="/voitures/<?= $e($voiture['voiture_id']) ?>/delete">Supprimer</a><a href="/voitures">Retour à la liste</a></p>
</main>
<?php require __DIR__ . '/../_footer.php'; ?>
