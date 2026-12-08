<?php
$title = $mode === 'create' ? 'Ajouter des frais' : 'Modifier des frais';
require __DIR__ . '/../_header.php';
?>
<main>
	<h1><?= $e($title) ?></h1>
	<?php if ($errors !== []) { ?><ul class="errors"><?php foreach ($errors as $error) { ?><li><?= $e($error) ?></li><?php } ?></ul><?php } ?>
	<form method="post" action="<?= $e($action) ?>">
		<?php if ($mode === 'create') { ?>
			<label>Identifiant <input type="number" name="frais_id" min="1" required value="<?= $e($frais['frais_id']) ?>"></label>
		<?php } else { ?>
			<p>Identifiant : <?= $e($frais['frais_id']) ?></p>
		<?php } ?>
		<label>Réservation
			<select name="reservation_id">
				<option value="">Non affectée</option>
				<?php foreach ($reservations as $reservation) { ?>
					<option value="<?= $e($reservation['reservation_id']) ?>" <?= (string) ($frais['reservation_id'] ?? '') === (string) $reservation['reservation_id'] ? 'selected' : '' ?>>#<?= $e($reservation['reservation_id']) ?> — <?= $e($reservation['reservation_date']) ?> (place <?= $e($reservation['numero_place']) ?>)</option>
				<?php } ?>
			</select>
		</label>
		<label>Montant <input type="number" name="montant" min="0" max="99999999.99" step="0.01" required value="<?= $e($frais['montant']) ?>"></label>
		<label>Date des frais <input type="date" name="date_frais" required value="<?= $e($frais['date_frais']) ?>"></label>
		<div class="actions"><button type="submit"><?= $mode === 'create' ? 'Ajouter' : 'Enregistrer' ?></button><a href="/frais">Annuler</a></div>
	</form>
</main>
<?php require __DIR__ . '/../_footer.php'; ?>
