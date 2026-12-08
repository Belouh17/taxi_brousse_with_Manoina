<?php
$title = 'Liste des réservations';
require __DIR__ . '/../_header.php';
?>
<main>
	<h1>Réservations de places</h1>
	<p><a href="/reservations/create">Ajouter une réservation</a></p>
	<?php if ($message !== null) { ?><p class="notice"><?= $e($message) ?></p><?php } ?>
	<?php if ($reservations === []) { ?>
		<p>Aucune réservation n’est enregistrée pour le moment.</p>
	<?php } else { ?>
		<table>
			<thead><tr><th>Date</th><th>Place</th><th>Chauffeur</th><th>Voiture</th><th>Actions</th></tr></thead>
			<tbody>
				<?php foreach ($reservations as $reservation) { ?>
					<tr>
						<td><?= $e($reservation['reservation_date']) ?></td>
						<td><?= $e($reservation['numero_place']) ?></td>
						<td><?= $e($reservation['chauffeur_name'] ?? 'Non affecté') ?></td>
						<td><?= $e(trim(($reservation['voiture_make'] ?? '') . ' ' . ($reservation['voiture_model'] ?? '')) ?: 'Non affectée') ?></td>
						<td class="actions">
							<a href="/reservations/<?= $e($reservation['reservation_id']) ?>">Détail</a>
							<a href="/reservations/<?= $e($reservation['reservation_id']) ?>/edit">Modifier</a>
							<a href="/reservations/<?= $e($reservation['reservation_id']) ?>/delete">Supprimer</a>
						</td>
					</tr>
				<?php } ?>
			</tbody>
		</table>
	<?php } ?>
</main>
<?php require __DIR__ . '/../_footer.php'; ?>
