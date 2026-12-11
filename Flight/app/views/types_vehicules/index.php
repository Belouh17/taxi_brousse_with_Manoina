<?php
$title = 'Catégories de véhicules';
require __DIR__ . '/../_header.php';
?>
<main>
	<h1>Catégories de véhicules</h1>
	<p><a class="button-link" href="/types-vehicules/create">Ajouter une catégorie</a></p>
	<?php if ($message !== null) { ?><p class="notice"><?= $e($message) ?></p><?php } ?>
	<?php if ($types === []) { ?>
		<p class="empty-state">Aucune catégorie n’est enregistrée.</p>
	<?php } else { ?>
		<table>
			<thead><tr><th>Nom</th><th>Véhicules liés</th><th>Actions</th></tr></thead>
			<tbody>
			<?php foreach ($types as $type) { ?>
				<tr>
					<td><?= $e($type['nom']) ?></td>
					<td><?= $e($type['nombre_vehicules']) ?></td>
					<td class="actions">
						<a href="/types-vehicules/<?= $e($type['id']) ?>/edit">Modifier</a>
						<?php if ($user['role'] === 'administrateur') { ?>
							<a href="/types-vehicules/<?= $e($type['id']) ?>/delete">Supprimer</a>
						<?php } ?>
					</td>
				</tr>
			<?php } ?>
			</tbody>
		</table>
	<?php } ?>
</main>
<?php require __DIR__ . '/../_footer.php'; ?>
