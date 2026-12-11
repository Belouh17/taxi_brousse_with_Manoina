<?php
$title = 'Journal des actions sensibles';
require __DIR__ . '/../_header.php';
$pageUrl = static function (int $page) use ($filters): string {
	$params = array_filter($filters);
	$params['page'] = $page;
	return '/admin/journal?' . http_build_query($params);
};
?>
<main>
	<h1>Journal des actions sensibles</h1>
	<form method="get" action="/admin/journal" class="filter-form">
		<label>Action <input type="text" name="action" value="<?= $e($filters['action']) ?>" maxlength="100"></label>
		<label>Utilisateur <input type="text" name="utilisateur" value="<?= $e($filters['utilisateur']) ?>" maxlength="100"></label>
		<label>Date <input type="date" name="date" value="<?= $e($filters['date']) ?>"></label>
		<button type="submit">Filtrer</button>
		<a href="/admin/journal">Effacer</a>
	</form>
	<p><?= $e($total) ?> action<?= $total === 1 ? '' : 's' ?> enregistrée<?= $total === 1 ? '' : 's' ?>.</p>
	<?php if ($entries === []) { ?>
		<p class="empty-state">Aucune action ne correspond aux filtres.</p>
	<?php } else { ?>
		<table>
			<thead><tr><th>Date</th><th>Utilisateur</th><th>Action</th><th>Entité</th><th>Détails</th><th>Adresse IP</th></tr></thead>
			<tbody>
			<?php foreach ($entries as $entry) { ?>
				<tr>
					<td><?= $e($entry['date_action']) ?></td>
					<td><?= $e(($entry['email'] ?? '') !== '' ? $entry['email'] : 'Compte inconnu') ?></td>
					<td><?= $e($entry['action']) ?></td>
					<td><?= $e(($entry['entite'] ?? '') . (($entry['entite_id'] !== null) ? ' #' . $entry['entite_id'] : '')) ?></td>
					<td><?= $e($entry['details'] ?? '') ?></td>
					<td><?= $e($entry['adresse_ip'] ?? '') ?></td>
				</tr>
			<?php } ?>
			</tbody>
		</table>
		<nav class="pagination">
			<?php if ($page > 1) { ?><a href="<?= $e($pageUrl($page - 1)) ?>">Précédent</a><?php } ?>
			<span>Page <?= $e($page) ?> sur <?= $e($pageCount) ?></span>
			<?php if ($page < $pageCount) { ?><a href="<?= $e($pageUrl($page + 1)) ?>">Suivant</a><?php } ?>
		</nav>
	<?php } ?>
</main>
<?php require __DIR__ . '/../_footer.php'; ?>
