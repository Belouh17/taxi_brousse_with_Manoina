<?php
$title = 'Liste des frais';
require __DIR__ . '/../_header.php';
?>
<main>
	<h1>Frais de réservation</h1>
	<p><a href="/frais/create">Ajouter des frais</a></p>
	<?php if ($message !== null) { ?><p class="notice"><?= $e($message) ?></p><?php } ?>
	<?php if ($frais === []) { ?>
		<p class="empty-state" role="status">Aucun frais n’est enregistré pour le moment.</p>
	<?php } else { ?>
		<table>
			<thead><tr><th>Date</th><th>Passager</th><th>Type</th><th>Montant (Ar)</th><th>Actions</th></tr></thead>
			<tbody>
				<?php foreach ($frais as $item) { ?>
					<tr>
						<td><?= $e($item['date_frais']) ?></td>
						<td><?= $e($item['passager_name']) ?></td>
						<td><?= $e($item['type_frais']) ?></td>
						<td><?= $e($item['montant']) ?></td>
						<td class="actions">
							<a href="/frais/<?= $e($item['frais_id']) ?>">Détail</a>
							<a href="/frais/<?= $e($item['frais_id']) ?>/edit">Modifier</a>
							<?php if ($user['role'] === 'administrateur') { ?>
								<a href="/frais/<?= $e($item['frais_id']) ?>/delete">Supprimer</a>
							<?php } ?>
						</td>
					</tr>
				<?php } ?>
			</tbody>
		</table>
	<?php } ?>
</main>
<?php require __DIR__ . '/../_footer.php'; ?>
