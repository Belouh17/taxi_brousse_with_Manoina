<?php
$title = 'Liste des réservations';
$sortUrl = static function (string $column) use ($queryParams, $sort, $direction): string {
	$params = $queryParams;
	$params['tri'] = $column;
	$params['sens'] = $sort === $column && $direction === 'asc' ? 'desc' : 'asc';
	unset($params['page']);
	return '/reservations?' . http_build_query($params);
};
$pageUrl = static function (int $targetPage) use ($queryParams): string {
	$params = $queryParams;
	$params['page'] = $targetPage;
	return '/reservations?' . http_build_query($params);
};
require __DIR__ . '/../_header.php';
?>
<main>
	<h1>Réservations</h1>
	<p><a class="button-link" href="/reservations/create">Ajouter une réservation</a></p>
	<?php if ($message !== null) { ?><p class="notice"><?= $e($message) ?></p><?php } ?>
	<?php if ($errors !== []) { ?><ul class="errors" role="alert"><?php foreach ($errors as $error) { ?><li><?= $e($error) ?></li><?php } ?></ul><?php } ?>
	<form class="filter-form" method="get" action="/reservations" data-debounce-search>
		<label>Recherche
			<input type="search" name="q" maxlength="100" placeholder="Passager, téléphone ou ville" value="<?= $e($filters['q']) ?>">
		</label>
		<label>Statut
			<select name="statut">
				<option value="">Tous les statuts</option>
				<?php foreach (['en_attente' => 'En attente', 'payee' => 'Payée', 'annulee' => 'Annulée'] as $value => $label) { ?>
					<option value="<?= $e($value) ?>" <?= $filters['statut'] === $value ? 'selected' : '' ?>><?= $e($label) ?></option>
				<?php } ?>
			</select>
		</label>
		<label>Départ à partir du <input type="date" name="date_debut" value="<?= $e($filters['date_debut']) ?>"></label>
		<label>Jusqu’au <input type="date" name="date_fin" value="<?= $e($filters['date_fin']) ?>"></label>
		<label><input type="checkbox" name="retard" value="1" <?= $filters['retard'] === '1' ? 'checked' : '' ?>> En attente depuis plus de 24 h</label>
		<input type="hidden" name="tri" value="<?= $e($sort) ?>">
		<input type="hidden" name="sens" value="<?= $e($direction) ?>">
		<button type="submit">Filtrer</button>
		<a href="/reservations">Effacer les filtres</a>
	</form>
	<p class="result-count"><?= $e($total) ?> réservation<?= $total === 1 ? '' : 's' ?> trouvée<?= $total === 1 ? '' : 's' ?>.</p>
	<?php if ($reservations === []) { ?>
		<p class="empty-state" role="status"><?= $total === 0 && ($filters['q'] !== '' || $filters['statut'] !== '' || $filters['date_debut'] !== '' || $filters['date_fin'] !== '' || $filters['retard'] !== '') ? 'Aucune réservation ne correspond à ces filtres. Modifiez la recherche ou effacez les filtres.' : 'Aucune réservation n’est enregistrée pour le moment.' ?></p>
	<?php } else { ?>
		<table>
			<thead><tr>
				<th><a href="<?= $e($sortUrl('passager')) ?>">Passager<?= $sort === 'passager' ? ($direction === 'asc' ? ' ↑' : ' ↓') : '' ?></a></th>
				<th><a href="<?= $e($sortUrl('date_depart')) ?>">Départ<?= $sort === 'date_depart' ? ($direction === 'asc' ? ' ↑' : ' ↓') : '' ?></a></th>
				<th>Place</th>
				<th><a href="<?= $e($sortUrl('prix')) ?>">Prix (Ar)<?= $sort === 'prix' ? ($direction === 'asc' ? ' ↑' : ' ↓') : '' ?></a></th>
				<th><a href="<?= $e($sortUrl('statut')) ?>">Statut<?= $sort === 'statut' ? ($direction === 'asc' ? ' ↑' : ' ↓') : '' ?></a></th>
				<th>Actions</th>
			</tr></thead>
			<tbody>
				<?php foreach ($reservations as $reservation) { ?>
					<tr>
						<td><?= $e($reservation['passager_name']) ?></td>
						<td><?= $e($reservation['ville_depart'] . ' → ' . $reservation['ville_arrivee'] . ' (' . $reservation['date_depart'] . ')') ?></td>
						<td><?= $reservation['numero_place'] === null ? '—' : $e($reservation['numero_place']) ?></td>
						<td><?= $reservation['prix_place'] === null ? '—' : $e($reservation['prix_place']) ?></td>
						<td><?= $e(['en_attente' => 'En attente', 'payee' => 'Payée', 'annulee' => 'Annulée'][$reservation['status']] ?? $reservation['status']) ?></td>
						<td class="actions">
							<a href="/reservations/<?= $e($reservation['reservation_id']) ?>">Détail</a>
							<?php if (in_array($user['role'], ['gestionnaire', 'administrateur'], true)) { ?>
								<a href="/reservations/<?= $e($reservation['reservation_id']) ?>/edit">Modifier</a>
							<?php } ?>
							<?php if ($reservation['status'] !== 'annulee') { ?>
								<a href="/reservations/<?= $e($reservation['reservation_id']) ?>/delete">Annuler</a>
							<?php } ?>
						</td>
					</tr>
				<?php } ?>
			</tbody>
		</table>
		<?php if ($pageCount > 1) { ?>
			<nav class="pagination" aria-label="Pagination">
				<?php if ($page > 1) { ?><a href="<?= $e($pageUrl($page - 1)) ?>">← Précédent</a><?php } ?>
				<span>Page <?= $e($page) ?> sur <?= $e($pageCount) ?></span>
				<?php if ($page < $pageCount) { ?><a href="<?= $e($pageUrl($page + 1)) ?>">Suivant →</a><?php } ?>
			</nav>
		<?php } ?>
	<?php } ?>
</main>
<?php require __DIR__ . '/../_footer.php'; ?>
