<?php
$title = 'Détail de la réservation';
require __DIR__ . '/../_header.php';
?>
<main>
	<h1>Réservation #<?= $e($reservation['reservation_id']) ?></h1>
	<dl>
		<dt>Passager</dt><dd><?= $e($reservation['passager_name']) ?> (<?= $e($reservation['passager_telephone']) ?>)</dd>
		<dt>Statut</dt><dd><?= $e($reservation['status']) ?></dd>
		<dt>Réservée le</dt><dd><?= $e($reservation['date_reservation']) ?></dd>
	</dl>
	<h2>Places réservées</h2>
	<table>
		<thead><tr><th>Départ</th><th>Date</th><th>Véhicule</th><th>Place</th><th>Prix figé (Ar)</th><th>Bagages (kg)</th></tr></thead>
		<tbody>
		<?php foreach ($reservation['lines'] ?? [] as $line) { ?>
			<tr>
				<td><?= $e($line['ville_depart'] . ' → ' . $line['ville_arrivee']) ?></td>
				<td><?= $e($line['date_depart']) ?></td>
				<td><?= $e($line['immatriculation']) ?></td>
				<td><?= $e($line['numero_place']) ?></td>
				<td><?= $e($line['prix_place']) ?></td>
				<td><?= $e($line['poids_bagage_kg']) ?></td>
			</tr>
		<?php } ?>
		</tbody>
	</table>
	<h2>Historique des changements de statut</h2>
	<?php if (($reservation['status_history'] ?? []) === []) { ?>
		<p>Aucun changement de statut enregistré.</p>
	<?php } else { ?>
		<table>
			<thead><tr><th>Date</th><th>Ancien statut</th><th>Nouveau statut</th><th>Utilisateur</th></tr></thead>
			<tbody>
			<?php foreach ($reservation['status_history'] as $change) { ?>
				<tr>
					<td><?= $e($change['date_changement']) ?></td>
					<td><?= $e($change['ancien_statut']) ?></td>
					<td><?= $e($change['nouveau_statut']) ?></td>
					<td><?= $e(trim(($change['prenom'] ?? '') . ' ' . ($change['nom'] ?? ''))) ?></td>
				</tr>
			<?php } ?>
			</tbody>
		</table>
	<?php } ?>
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
