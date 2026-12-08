<?php
$title = 'Supprimer une réservation';
require __DIR__ . '/../_header.php';
?>
<main>
	<h1>Supprimer cette réservation ?</h1>
	<p>Confirmez-vous la suppression de la réservation #<?= $e($reservation['reservation_id']) ?> du <?= $e($reservation['reservation_date']) ?> ?</p>
	<?php if ($blocked) { ?>
		<p class="errors">Cette réservation est liée à des frais de placement. Supprimez ou modifiez ces frais avant de continuer.</p>
	<?php } else { ?>
		<form method="post" action="/reservations/<?= $e($reservation['reservation_id']) ?>/delete">
			<div class="actions"><button type="submit">Confirmer la suppression</button><a href="/reservations/<?= $e($reservation['reservation_id']) ?>">Annuler</a></div>
		</form>
	<?php } ?>
</main>
<?php require __DIR__ . '/../_footer.php'; ?>
