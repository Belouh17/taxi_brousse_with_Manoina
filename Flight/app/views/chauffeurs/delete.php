<?php
$title = 'Confirmer la suppression';
require __DIR__ . '/_header.php';
?>
<main>
	<h1>Supprimer ce chauffeur ?</h1>
	<p>Confirmez-vous la suppression de <strong><?= $e($chauffeur['name']) ?></strong> (permis <?= $e($chauffeur['license_number']) ?>) ?</p>
	<?php if ($blocked) { ?>
		<p class="errors">Ce chauffeur est lié à une voiture ou une réservation. Modifiez ou supprimez ces éléments avant de continuer.</p>
	<?php } else { ?>
		<form method="post" action="/chauffeurs/<?= $e($chauffeur['chauffeur_id']) ?>/delete">
			<div class="actions">
				<button type="submit">Confirmer la suppression</button>
				<a href="/chauffeurs/<?= $e($chauffeur['chauffeur_id']) ?>">Annuler</a>
			</div>
		</form>
	<?php } ?>
</main>
<?php require __DIR__ . '/_footer.php'; ?>
