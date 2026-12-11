<?php
$title = 'Corbeille des passagers';
require __DIR__ . '/../_header.php';
?>
<main>
	<h1>Corbeille des passagers</h1>
	<p>Les passagers supprimés sont conservés ici jusqu’à leur restauration ou leur suppression définitive.</p>
	<?php if ($message !== null) { ?><p class="notice" role="status"><?= $e($message) ?></p><?php } ?>
	<?php if ($passagers === []) { ?>
		<p class="empty-state" role="status">La corbeille est vide.</p>
	<?php } else { ?>
		<table>
			<thead><tr><th>Nom</th><th>Téléphone</th><th>Date de suppression</th><th>Actions</th></tr></thead>
			<tbody>
				<?php foreach ($passagers as $passager) { ?>
					<tr>
						<td><?= $e($passager['nom']) ?></td>
						<td><?= $e($passager['telephone']) ?></td>
						<td><?= $e($passager['date_suppression']) ?></td>
						<td class="actions">
							<form method="post" action="/corbeille/<?= $e($passager['passager_id']) ?>/restaurer">
								<input type="hidden" name="_csrf" value="<?= $e($csrfToken) ?>">
								<button type="submit">Restaurer</button>
							</form>
							<?php if ($user['role'] === 'administrateur') { ?>
								<a href="/corbeille/<?= $e($passager['passager_id']) ?>/supprimer-definitivement">Supprimer définitivement</a>
							<?php } ?>
						</td>
					</tr>
				<?php } ?>
			</tbody>
		</table>
		<?php if (count($passagers) === 100) { ?>
			<p>Seuls les 100 éléments supprimés les plus récents sont affichés.</p>
		<?php } ?>
	<?php } ?>
</main>
<?php require __DIR__ . '/../_footer.php'; ?>
