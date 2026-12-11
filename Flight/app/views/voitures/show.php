<?php
$title = 'Détail de la voiture';
require __DIR__ . '/../_header.php';
?>
<main>
	<h1><?= $e($voiture['make']) ?> <?= $e($voiture['model']) ?></h1>
	<dl>
		<dt>Identifiant</dt><dd><?= $e($voiture['voiture_id']) ?></dd>
		<dt>Type</dt><dd><?= $e($voiture['type_vehicule_name']) ?></dd>
		<dt>Année</dt><dd><?= $e($voiture['year']) ?></dd>
		<dt>Plaque d’immatriculation</dt><dd><?= $e($voiture['license_plate']) ?></dd>
		<dt>Nombre de places</dt><dd><?= $e($voiture['nb_places']) ?></dd>
		<dt>Statut</dt><dd><?= $e(['disponible' => 'Disponible', 'en_service' => 'En service', 'en_panne' => 'En panne', 'retire' => 'Retiré'][$voiture['status']] ?? $voiture['status']) ?></dd>
	</dl>
	<p class="actions"><a href="/voitures/<?= $e($voiture['voiture_id']) ?>/edit">Modifier</a><?php if ($user['role'] === 'administrateur') { ?><a href="/voitures/<?= $e($voiture['voiture_id']) ?>/delete">Supprimer définitivement</a><?php } ?><a href="/voitures">Retour à la liste</a></p>
</main>
<?php require __DIR__ . '/../_footer.php'; ?>
