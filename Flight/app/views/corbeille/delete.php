<?php
$title = 'Suppression définitive';
require __DIR__ . '/../_header.php';
?>
<main>
	<h1>Supprimer définitivement ce passager ?</h1>
	<p>Cette action est irréversible pour <strong><?= $e($passager['nom']) ?></strong> (<?= $e($passager['telephone']) ?>).</p>
	<?php if ($blocked) { ?>
		<p class="errors" role="alert">Ce passager est lié à des réservations. Son historique interdit la suppression définitive.</p>
		<p><a href="/corbeille">Retour à la corbeille</a></p>
	<?php } else { ?>
		<form method="post" action="/corbeille/<?= $e($passager['passager_id']) ?>/supprimer-definitivement">
			<input type="hidden" name="_csrf" value="<?= $e($csrfToken) ?>">
			<div class="actions">
				<button type="submit">Confirmer la suppression définitive</button>
				<a href="/corbeille">Annuler</a>
			</div>
		</form>
	<?php } ?>
</main>
<?php require __DIR__ . '/../_footer.php'; ?>
