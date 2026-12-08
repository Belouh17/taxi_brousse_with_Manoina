<?php
$title = 'Liste des réservations';
require __DIR__ . '/../_header.php';
?>
<main>
	<h1>Réservations</h1>
	<p><a href="/reservations/create">Ajouter une réservation</a></p>
	<?php if ($message !== null) { ?><p class="notice"><?= $e($message) ?></p><?php } ?>
	<?php if ($reservations === []) { ?>
		<p class="empty-state" role="status">Aucune réservation n’est enregistrée pour le moment.</p>
	<?php } else { ?>
		<table>
			<thead><tr><th>Passager</th><th>Départ</th><th>Place</th><th>Prix (Ar)</th><th>Statut</th><th>Actions</th></tr></thead>
			<tbody>
				<?php foreach ($reservations as $reservation) { ?>
					<tr>
						<td><?= $e($reservation['passager_name']) ?></td>
						<td><?= $e($reservation['ville_depart'] . ' → ' . $reservation['ville_arrivee'] . ' (' . $reservation['date_depart'] . ')') ?></td>
						<td><?= $reservation['numero_place'] === null ? '—' : $e($reservation['numero_place']) ?></td>
						<td><?= $reservation['prix_place'] === null ? '—' : $e($reservation['prix_place']) ?></td>
						<td><?= $e(['en_attente' => 'En attente', 'payee' => 'Payée', 'annulee' => 'Annulée'][$reservation['status']] ?? $reservation['status']) ?></td>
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
