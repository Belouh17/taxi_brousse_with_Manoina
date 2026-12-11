<?php
$title = 'Annuler une réservation';
require __DIR__ . '/../_header.php';
?>
<main>
	<h1>Annuler cette réservation ?</h1>
	<p>Confirmez-vous l’annulation de la réservation #<?= $e($reservation['reservation_id']) ?> pour <?= $e($reservation['passager_name']) ?> ? Son historique sera conservé.</p>
	<?php if ($blocked) { ?>
		<p class="errors">Un paiement est associé à cette réservation. Elle ne peut pas être supprimée.</p>
	<?php } else { ?>
		<form method="post" action="/reservations/<?= $e($reservation['reservation_id']) ?>/delete">
			<input type="hidden" name="_csrf" value="<?= $e($csrfToken) ?>">
			<div class="actions"><button type="submit">Confirmer l’annulation</button><a href="/reservations/<?= $e($reservation['reservation_id']) ?>">Retour</a></div>
		</form>
	<?php } ?>
</main>
<?php require __DIR__ . '/../_footer.php'; ?>
