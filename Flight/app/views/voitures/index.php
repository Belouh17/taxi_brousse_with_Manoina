<?php
$title = 'Liste des voitures';
require __DIR__ . '/../_header.php';
?>
<main>
	<h1>Voitures</h1>
	<p><a href="/voitures/create">Ajouter une voiture</a></p>
	<?php if ($message !== null) { ?><p class="notice"><?= $e($message) ?></p><?php } ?>
	<?php if ($voitures === []) { ?>
		<p class="empty-state" role="status">Aucune voiture n’est enregistrée pour le moment.</p>
	<?php } else { ?>
		<table>
			<thead><tr><th>Immatriculation</th><th>Type</th><th>Véhicule</th><th>Année</th><th>Places</th><th>Statut</th><th>Actions</th></tr></thead>
			<tbody>
				<?php foreach ($voitures as $voiture) { ?>
					<tr>
						<td><?= $e($voiture['license_plate']) ?></td>
						<td><?= $e($voiture['type_vehicule_name']) ?></td>
						<td><?= $e($voiture['make'] . ' ' . $voiture['model']) ?></td>
						<td><?= $e($voiture['year']) ?></td>
						<td><?= $e($voiture['nb_places']) ?></td>
						<td><?= $e(['disponible' => 'Disponible', 'en_service' => 'En service', 'en_panne' => 'En panne', 'retire' => 'Retiré'][$voiture['status']] ?? $voiture['status']) ?></td>
						<td class="actions">
							<a href="/voitures/<?= $e($voiture['voiture_id']) ?>">Détail</a>
							<a href="/voitures/<?= $e($voiture['voiture_id']) ?>/edit">Modifier</a>
							<?php if ($user['role'] === 'administrateur') { ?>
								<a href="/voitures/<?= $e($voiture['voiture_id']) ?>/delete">Supprimer</a>
							<?php } ?>
						</td>
					</tr>
				<?php } ?>
			</tbody>
		</table>
	<?php } ?>
</main>
<?php require __DIR__ . '/../_footer.php'; ?>
