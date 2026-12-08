<?php
$title = 'Supprimer une réservation';
require __DIR__ . '/../_header.php';
?>
<main>
	<h1>Supprimer cette réservation ?</h1>
	<p>Confirmez-vous la suppression de la réservation #<?= $e($reservation['reservation_id']) ?> pour <?= $e($reservation['passager_name']) ?> ?</p>
	<?php if ($blocked) { ?>
		<p class="errors">Un paiement est associé à cette réservation. Elle ne peut pas être supprimée.</p>
	<?php } else { ?>
		<form method="post" action="/reservations/<?= $e($reservation['reservation_id']) ?>/delete">
			<input type="hidden" name="_csrf" value="<?= $e($csrfToken) ?>">
			<div class="actions"><button type="submit">Confirmer la suppression</button><a href="/reservations/<?= $e($reservation['reservation_id']) ?>">Annuler</a></div>
		</form>
	<?php } ?>
</main>
<?php require __DIR__ . '/../_footer.php'; ?>
