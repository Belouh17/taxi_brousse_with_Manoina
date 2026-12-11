<?php
$title = 'Liste des passagers';
require __DIR__ . '/../_header.php';
?>
<main>
	<h1>Passagers</h1>
	<p><a href="/passagers/create">Ajouter un passager</a></p>
	<?php if ($message !== null) { ?><p class="notice"><?= $e($message) ?></p><?php } ?>
	<?php if ($passagers === []) { ?>
		<p class="empty-state" role="status">Aucun passager actif n’est enregistré pour le moment.</p>
	<?php } else { ?>
		<table>
			<thead><tr><th>Nom</th><th>Téléphone</th><th>CIN</th><th>Actions</th></tr></thead>
			<tbody>
				<?php foreach ($passagers as $passager) { ?>
					<tr>
						<td><?= $e($passager['nom']) ?></td>
						<td><?= $e($passager['telephone']) ?></td>
						<td><?= $e($passager['cin'] ?? '') ?></td>
						<td class="actions">
							<a href="/passagers/<?= $e($passager['passager_id']) ?>">Détail</a>
							<a href="/passagers/<?= $e($passager['passager_id']) ?>/edit">Modifier</a>
							<a href="/passagers/<?= $e($passager['passager_id']) ?>/delete">Supprimer</a>
						</td>
					</tr>
				<?php } ?>
			</tbody>
		</table>
		<nav aria-label="Pagination">
			<?php if ($page > 1) { ?><a href="/passagers?page=<?= $e($page - 1) ?>">Précédent</a><?php } ?>
			<span>Page <?= $e($page) ?> sur <?= $e($pageCount) ?></span>
			<?php if ($page < $pageCount) { ?><a href="/passagers?page=<?= $e($page + 1) ?>">Suivant</a><?php } ?>
		</nav>
	<?php } ?>
</main>
<?php require __DIR__ . '/../_footer.php'; ?>
