<?php
$title = $mode === 'create' ? 'Ajouter une réservation' : 'Modifier une réservation';
require __DIR__ . '/../_header.php';
?>
<main>
	<h1><?= $e($title) ?></h1>
	<?php if ($errors !== []) { ?><ul class="errors"><?php foreach ($errors as $error) { ?><li><?= $e($error) ?></li><?php } ?></ul><?php } ?>
	<?php if ($passagers === [] || $departs === []) { ?>
		<p class="errors">Pour enregistrer une réservation, il faut au moins un passager et un départ planifié avec un véhicule.</p>
	<?php } ?>
	<form method="post" action="<?= $e($action) ?>">
		<input type="hidden" name="_csrf" value="<?= $e($csrfToken) ?>">
		<label>Passager
			<select name="passager_id" required aria-invalid="<?= isset($errors['passager_id']) ? 'true' : 'false' ?>">
				<option value="">Choisir un passager</option>
				<?php foreach ($passagers as $passager) { ?>
					<option value="<?= $e($passager['id']) ?>" <?= (string) ($reservation['passager_id'] ?? '') === (string) $passager['id'] ? 'selected' : '' ?>><?= $e($passager['nom'] . ' — ' . $passager['telephone']) ?></option>
				<?php } ?>
			</select>
			<?php $field = 'passager_id'; require __DIR__ . '/../_field_error.php'; ?>
		</label>
		<label>Départ
			<select name="depart_id" required aria-invalid="<?= isset($errors['depart_id']) ? 'true' : 'false' ?>">
				<option value="">Choisir un départ</option>
				<?php foreach ($departs as $depart) { ?>
					<option value="<?= $e($depart['id']) ?>" <?= (string) ($reservation['depart_id'] ?? '') === (string) $depart['id'] ? 'selected' : '' ?>>
						<?= $e($depart['ville_depart'] . ' → ' . $depart['ville_arrivee'] . ' — ' . $depart['date_depart'] . ' — ' . $depart['immatriculation'] . ' — ' . $depart['prix_place'] . ' Ar') ?>
					</option>
				<?php } ?>
			</select>
			<?php $field = 'depart_id'; require __DIR__ . '/../_field_error.php'; ?>
		</label>
		<label>Numéro de place <input type="number" name="numero_place" min="1" required aria-invalid="<?= isset($errors['numero_place']) ? 'true' : 'false' ?>" value="<?= $e($reservation['numero_place'] ?? '') ?>">
			<?php $field = 'numero_place'; require __DIR__ . '/../_field_error.php'; ?>
		</label>
		<label>Poids des bagages (kg) <input type="number" name="poids_bagage_kg" min="0" required aria-invalid="<?= isset($errors['poids_bagage_kg']) ? 'true' : 'false' ?>" value="<?= $e($reservation['poids_bagage_kg'] ?? 0) ?>">
			<?php $field = 'poids_bagage_kg'; require __DIR__ . '/../_field_error.php'; ?>
		</label>
		<label>Statut
			<select name="statut" required aria-invalid="<?= isset($errors['statut']) ? 'true' : 'false' ?>">
				<?php foreach (['en_attente' => 'En attente', 'payee' => 'Payée', 'annulee' => 'Annulée'] as $value => $label) { ?>
					<option value="<?= $e($value) ?>" <?= ($reservation['status'] ?? $reservation['statut'] ?? 'en_attente') === $value ? 'selected' : '' ?>><?= $e($label) ?></option>
				<?php } ?>
			</select>
			<?php $field = 'statut'; require __DIR__ . '/../_field_error.php'; ?>
		</label>
		<div class="actions"><button type="submit"><?= $mode === 'create' ? 'Ajouter' : 'Enregistrer' ?></button><a href="/reservations">Annuler</a></div>
	</form>
</main>
<?php require __DIR__ . '/../_footer.php'; ?>
