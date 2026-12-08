<?php
$title = 'Supprimer une voiture';
require __DIR__ . '/../_header.php';
?>
<main>
	<h1>Supprimer cette voiture ?</h1>
	<p>Confirmez-vous la suppression du véhicule <strong><?= $e($voiture['license_plate']) ?></strong> ?</p>
	<?php if ($blocked) { ?>
		<p class="errors">Ce véhicule est associé à un ou plusieurs départs et ne peut pas être supprimé.</p>
	<?php } else { ?>
		<form method="post" action="/voitures/<?= $e($voiture['voiture_id']) ?>/delete">
			<input type="hidden" name="_csrf" value="<?= $e($csrfToken) ?>">
			<div class="actions"><button type="submit">Confirmer la suppression</button><a href="/voitures/<?= $e($voiture['voiture_id']) ?>">Annuler</a></div>
		</form>
	<?php } ?>
</main>
<?php require __DIR__ . '/../_footer.php'; ?>
