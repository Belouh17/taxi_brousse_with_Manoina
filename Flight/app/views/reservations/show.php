<?php
$title = 'Détail de la réservation';
require __DIR__ . '/../_header.php';
?>
<main>
	<h1>Réservation #<?= $e($reservation['reservation_id']) ?></h1>
	<dl>
		<dt>Date</dt><dd><?= $e($reservation['reservation_date']) ?></dd>
		<dt>Numéro de place</dt><dd><?= $e($reservation['numero_place']) ?></dd>
		<dt>Chauffeur</dt><dd><?= $e($reservation['chauffeur_name'] ?? 'Non affecté') ?></dd>
		<dt>Voiture</dt><dd><?= $e(trim(($reservation['voiture_make'] ?? '') . ' ' . ($reservation['voiture_model'] ?? '')) ?: 'Non affectée') ?></dd>
	</dl>
	<p class="actions"><a href="/reservations/<?= $e($reservation['reservation_id']) ?>/edit">Modifier</a><a href="/reservations/<?= $e($reservation['reservation_id']) ?>/delete">Supprimer</a><a href="/reservations">Retour à la liste</a></p>
</main>
<?php require __DIR__ . '/../_footer.php'; ?>
