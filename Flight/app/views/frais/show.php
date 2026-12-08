<?php
$title = 'Détail des frais';
require __DIR__ . '/../_header.php';
?>
<main>
	<h1>Frais #<?= $e($frais['frais_id']) ?></h1>
	<dl>
		<dt>Montant</dt><dd><?= $e($frais['montant']) ?></dd>
		<dt>Date</dt><dd><?= $e($frais['date_frais']) ?></dd>
		<dt>Réservation</dt><dd><?= $frais['reservation_id'] === null ? 'Non affectée' : '#' . $e($frais['reservation_id']) ?></dd>
		<dt>Place réservée</dt><dd><?= $e($frais['numero_place'] ?? '') ?></dd>
	</dl>
	<p class="actions"><a href="/frais/<?= $e($frais['frais_id']) ?>/edit">Modifier</a><a href="/frais/<?= $e($frais['frais_id']) ?>/delete">Supprimer</a><a href="/frais">Retour à la liste</a></p>
</main>
<?php require __DIR__ . '/../_footer.php'; ?>
