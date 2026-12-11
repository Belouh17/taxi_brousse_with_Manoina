<?php
$title = 'Supprimer un passager';
require __DIR__ . '/../_header.php';
?>
<main>
	<h1>Supprimer ce passager ?</h1>
	<p>Confirmez-vous la suppression de <strong><?= $e($passager['nom']) ?></strong> (<?= $e($passager['telephone']) ?>) ?</p>
	<p>La suppression est logique : les réservations déjà enregistrées sont conservées.</p>
	<form method="post" action="/passagers/<?= $e($passager['passager_id']) ?>/delete">
		<input type="hidden" name="_csrf" value="<?= $e($csrfToken) ?>">
		<div class="actions"><button type="submit">Confirmer la suppression</button><a href="/passagers/<?= $e($passager['passager_id']) ?>">Annuler</a></div>
	</form>
</main>
<?php require __DIR__ . '/../_footer.php'; ?>
