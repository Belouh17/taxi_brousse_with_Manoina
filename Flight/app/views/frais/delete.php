<?php
$title = 'Supprimer des frais';
require __DIR__ . '/../_header.php';
?>
<main>
	<h1>Supprimer ces frais ?</h1>
	<p>Confirmez-vous la suppression de <?= $e($frais['montant']) ?> Ariary pour <?= $e($frais['passager_name']) ?> ?</p>
	<form method="post" action="/frais/<?= $e($frais['frais_id']) ?>/delete">
		<input type="hidden" name="_csrf" value="<?= $e($csrfToken) ?>">
		<div class="actions"><button type="submit">Confirmer la suppression</button><a href="/frais/<?= $e($frais['frais_id']) ?>">Annuler</a></div>
	</form>
</main>
<?php require __DIR__ . '/../_footer.php'; ?>
