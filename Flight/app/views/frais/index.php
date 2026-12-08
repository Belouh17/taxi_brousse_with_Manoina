<?php
$title = 'Liste des frais de placement';
require __DIR__ . '/../_header.php';
?>
<main>
	<h1>Frais de placement</h1>
	<p><a href="/frais/create">Ajouter des frais</a></p>
	<?php if ($message !== null) { ?><p class="notice"><?= $e($message) ?></p><?php } ?>
	<?php if ($frais === []) { ?>
		<p>Aucun frais n’est enregistré pour le moment.</p>
	<?php } else { ?>
		<table>
			<thead><tr><th>Date</th><th>Montant</th><th>Réservation</th><th>Place</th><th>Actions</th></tr></thead>
			<tbody>
				<?php foreach ($frais as $item) { ?>
					<tr>
						<td><?= $e($item['date_frais']) ?></td>
						<td><?= $e($item['montant']) ?></td>
						<td><?= $item['reservation_id'] === null ? 'Non affectée' : $e($item['reservation_id']) ?></td>
						<td><?= $e($item['numero_place'] ?? '') ?></td>
						<td class="actions">
							<a href="/frais/<?= $e($item['frais_id']) ?>">Détail</a>
							<a href="/frais/<?= $e($item['frais_id']) ?>/edit">Modifier</a>
							<a href="/frais/<?= $e($item['frais_id']) ?>/delete">Supprimer</a>
						</td>
					</tr>
				<?php } ?>
			</tbody>
		</table>
	<?php } ?>
</main>
<?php require __DIR__ . '/../_footer.php'; ?>
