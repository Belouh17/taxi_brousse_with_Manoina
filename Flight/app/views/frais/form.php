<?php
$title = $mode === 'create' ? 'Ajouter des frais' : 'Modifier des frais';
require __DIR__ . '/../_header.php';
?>
<main>
	<h1><?= $e($title) ?></h1>
	<?php if ($errors !== []) { ?><ul class="errors"><?php foreach ($errors as $error) { ?><li><?= $e($error) ?></li><?php } ?></ul><?php } ?>
	<?php if ($reservations === [] || $types === []) { ?>
		<p class="errors">Il faut au moins une réservation et un type de frais avant de pouvoir enregistrer des frais.</p>
	<?php } ?>
	<form method="post" action="<?= $e($action) ?>">
		<input type="hidden" name="_csrf" value="<?= $e($csrfToken) ?>">
		<label>Réservation
			<select name="reservation_id" required>
				<option value="">Choisir une réservation</option>
				<?php foreach ($reservations as $reservation) { ?>
					<option value="<?= $e($reservation['reservation_id']) ?>" <?= (string) ($frais['reservation_id'] ?? '') === (string) $reservation['reservation_id'] ? 'selected' : '' ?>>
						<?= $e('#' . $reservation['reservation_id'] . ' — ' . $reservation['passager_name'] . ' — ' . ($reservation['date_depart'] ?? '')) ?>
					</option>
				<?php } ?>
			</select>
			<?php $field = 'reservation_id'; require __DIR__ . '/../_field_error.php'; ?>
		</label>
		<label>Type de frais
			<select name="type_frais_id" required>
				<option value="">Choisir un type</option>
				<?php foreach ($types as $type) { ?>
					<option value="<?= $e($type['id']) ?>" <?= (string) ($frais['type_frais_id'] ?? '') === (string) $type['id'] ? 'selected' : '' ?>><?= $e($type['libelle']) ?></option>
				<?php } ?>
			</select>
			<?php $field = 'type_frais_id'; require __DIR__ . '/../_field_error.php'; ?>
		</label>
		<label>Montant (Ariary, nombre entier) <input type="number" name="montant" min="0" step="1" required aria-invalid="<?= isset($errors['montant']) ? 'true' : 'false' ?>" value="<?= $e($frais['montant']) ?>">
			<?php $field = 'montant'; require __DIR__ . '/../_field_error.php'; ?>
		</label>
		<label>Date des frais <input type="date" name="date_frais" required aria-invalid="<?= isset($errors['date_frais']) ? 'true' : 'false' ?>" value="<?= $e($frais['date_frais']) ?>">
			<?php $field = 'date_frais'; require __DIR__ . '/../_field_error.php'; ?>
		</label>
		<div class="actions"><button type="submit"><?= $mode === 'create' ? 'Ajouter' : 'Enregistrer' ?></button><a href="/frais">Annuler</a></div>
	</form>
</main>
<?php require __DIR__ . '/../_footer.php'; ?>
