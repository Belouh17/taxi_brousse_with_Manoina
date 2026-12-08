<?php
$title = 'Supprimer une voiture';
require __DIR__ . '/../_header.php';
?>
<main>
	<h1>Supprimer cette voiture ?</h1>
	<p>Confirmez-vous la suppression de <strong><?= $e($voiture['make']) ?> <?= $e($voiture['model']) ?></strong> (<?= $e($voiture['license_plate']) ?>) ?</p>
	<?php if ($blocked) { ?>
		<p class="errors">Cette voiture est liée à une ou plusieurs réservations. Supprimez ou modifiez ces réservations avant de continuer.</p>
	<?php } else { ?>
		<form method="post" action="/voitures/<?= $e($voiture['voiture_id']) ?>/delete">
			<div class="actions"><button type="submit">Confirmer la suppression</button><a href="/voitures/<?= $e($voiture['voiture_id']) ?>">Annuler</a></div>
		</form>
	<?php } ?>
</main>
<?php require __DIR__ . '/../_footer.php'; ?>
