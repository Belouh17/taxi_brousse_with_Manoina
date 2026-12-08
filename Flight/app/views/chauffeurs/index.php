<?php
$title = 'Liste des chauffeurs';
require __DIR__ . '/_header.php';
?>
<main>
	<h1>Chauffeurs</h1>
	<p><a href="/chauffeurs/create">Ajouter un chauffeur</a></p>
	<?php if ($message !== null) { ?>
		<p class="notice"><?= $e($message) ?></p>
	<?php } ?>

	<?php if ($chauffeurs === []) { ?>
		<p class="empty-state" role="status">Aucun chauffeur n’est enregistré pour le moment.</p>
	<?php } else { ?>
		<table>
			<thead>
				<tr>
					<th>Nom</th>
					<th>Permis</th>
					<th>Téléphone</th>
					<th>Date d’embauche</th>
					<th>Statut</th>
					<th>Actions</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($chauffeurs as $chauffeur) { ?>
					<tr>
						<td><?= $e($chauffeur['name']) ?></td>
						<td><?= $e($chauffeur['license_number']) ?></td>
						<td><?= $e($chauffeur['phone_number'] ?? '') ?></td>
						<td><?= $e($chauffeur['hire_date']) ?></td>
						<td><?= $e(['actif' => 'Actif', 'en_conge' => 'En congé', 'suspendu' => 'Suspendu', 'parti' => 'Parti'][$chauffeur['status']] ?? $chauffeur['status']) ?></td>
						<td class="actions">
							<a href="/chauffeurs/<?= $e($chauffeur['chauffeur_id']) ?>">Détail</a>
							<a href="/chauffeurs/<?= $e($chauffeur['chauffeur_id']) ?>/edit">Modifier</a>
							<?php if ($user['role'] === 'administrateur') { ?>
								<a href="/chauffeurs/<?= $e($chauffeur['chauffeur_id']) ?>/delete">Supprimer</a>
							<?php } ?>
						</td>
					</tr>
				<?php } ?>
			</tbody>
		</table>
	<?php } ?>
</main>
<?php require __DIR__ . '/_footer.php'; ?>
