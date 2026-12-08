<?php
$title = 'Détail de la réservation';
require __DIR__ . '/../_header.php';
?>
<main>
	<h1>Réservation #<?= $e($reservation['reservation_id']) ?></h1>
	<dl>
		<dt>Passager</dt><dd><?= $e($reservation['passager_name']) ?> (<?= $e($reservation['passager_telephone']) ?>)</dd>
		<dt>Départ</dt><dd><?= $e($reservation['ville_depart'] . ' → ' . $reservation['ville_arrivee']) ?></dd>
		<dt>Date du départ</dt><dd><?= $e($reservation['date_depart'] ?? '') ?></dd>
		<dt>Véhicule</dt><dd><?= $e($reservation['immatriculation'] ?? '') ?></dd>
		<dt>Place</dt><dd><?= $e($reservation['numero_place'] ?? '') ?></dd>
		<dt>Prix figé (Ariary)</dt><dd><?= $e($reservation['prix_place'] ?? '') ?></dd>
		<dt>Poids des bagages (kg)</dt><dd><?= $e($reservation['poids_bagage_kg'] ?? 0) ?></dd>
		<dt>Statut</dt><dd><?= $e($reservation['status']) ?></dd>
		<dt>Réservée le</dt><dd><?= $e($reservation['date_reservation']) ?></dd>
	</dl>
	<p class="actions">
		<?php if (in_array($user['role'], ['gestionnaire', 'administrateur'], true)) { ?>
			<a href="/reservations/<?= $e($reservation['reservation_id']) ?>/edit">Modifier</a>
		<?php } ?>
		<?php if ($reservation['status'] !== 'annulee') { ?>
			<a href="/reservations/<?= $e($reservation['reservation_id']) ?>/delete">Annuler la réservation</a>
		<?php } ?>
		<a href="/reservations">Retour à la liste</a>
	</p>
</main>
<?php require __DIR__ . '/../_footer.php'; ?>
