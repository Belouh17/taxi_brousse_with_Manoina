<?php
$title = 'Détail des frais';
require __DIR__ . '/../_header.php';
?>
<main>
	<h1>Frais #<?= $e($frais['frais_id']) ?></h1>
	<dl>
		<dt>Réservation</dt><dd>#<?= $e($frais['reservation_id']) ?> — <?= $e($frais['passager_name']) ?></dd>
		<dt>Type</dt><dd><?= $e($frais['type_frais']) ?></dd>
		<dt>Montant (Ariary)</dt><dd><?= $e($frais['montant']) ?></dd>
		<dt>Date</dt><dd><?= $e($frais['date_frais']) ?></dd>
	</dl>
	<p class="actions"><a href="/frais/<?= $e($frais['frais_id']) ?>/edit">Modifier</a><?php if ($user['role'] === 'administrateur') { ?><a href="/frais/<?= $e($frais['frais_id']) ?>/delete">Supprimer définitivement</a><?php } ?><a href="/frais">Retour à la liste</a></p>
</main>
<?php require __DIR__ . '/../_footer.php'; ?>
