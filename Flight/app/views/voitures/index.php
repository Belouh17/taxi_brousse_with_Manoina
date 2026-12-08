<?php
$title = 'Liste des voitures';
require __DIR__ . '/../_header.php';
?>
<main>
	<h1>Voitures</h1>
	<p><a href="/voitures/create">Ajouter une voiture</a></p>
	<?php if ($message !== null) { ?><p class="notice"><?= $e($message) ?></p><?php } ?>
	<?php if ($voitures === []) { ?>
		<p>Aucune voiture n’est enregistrée pour le moment.</p>
	<?php } else { ?>
		<table>
			<thead><tr><th>Marque</th><th>Modèle</th><th>Année</th><th>Plaque</th><th>Chauffeur</th><th>Statut</th><th>Actions</th></tr></thead>
			<tbody>
				<?php foreach ($voitures as $voiture) { ?>
					<tr>
						<td><?= $e($voiture['make']) ?></td>
						<td><?= $e($voiture['model']) ?></td>
						<td><?= $e($voiture['year']) ?></td>
						<td><?= $e($voiture['license_plate']) ?></td>
						<td><?= $e($voiture['chauffeur_name'] ?? 'Non affecté') ?></td>
						<td><?= $e($voiture['status']) ?></td>
						<td class="actions">
							<a href="/voitures/<?= $e($voiture['voiture_id']) ?>">Détail</a>
							<a href="/voitures/<?= $e($voiture['voiture_id']) ?>/edit">Modifier</a>
							<a href="/voitures/<?= $e($voiture['voiture_id']) ?>/delete">Supprimer</a>
						</td>
					</tr>
				<?php } ?>
			</tbody>
		</table>
	<?php } ?>
</main>
<?php require __DIR__ . '/../_footer.php'; ?>
