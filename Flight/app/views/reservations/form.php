<?php
$title = $mode === 'create' ? 'Ajouter une réservation' : 'Modifier une réservation';
require __DIR__ . '/../_header.php';
?>
<main>
	<h1><?= $e($title) ?></h1>
	<?php if ($errors !== []) { ?><ul class="errors"><?php foreach ($errors as $error) { ?><li><?= $e($error) ?></li><?php } ?></ul><?php } ?>
	<form method="post" action="<?= $e($action) ?>">
		<?php if ($mode === 'create') { ?>
			<label>Identifiant <input type="number" name="reservation_id" min="1" required value="<?= $e($reservation['reservation_id']) ?>"></label>
		<?php } else { ?>
			<p>Identifiant : <?= $e($reservation['reservation_id']) ?></p>
		<?php } ?>
		<label>Chauffeur
			<select name="chauffeur_id">
				<option value="">Non affecté</option>
				<?php foreach ($chauffeurs as $chauffeur) { ?>
					<option value="<?= $e($chauffeur['chauffeur_id']) ?>" <?= (string) ($reservation['chauffeur_id'] ?? '') === (string) $chauffeur['chauffeur_id'] ? 'selected' : '' ?>><?= $e($chauffeur['name']) ?></option>
				<?php } ?>
			</select>
		</label>
		<label>Voiture
			<select name="voiture_id">
				<option value="">Non affectée</option>
				<?php foreach ($voitures as $voiture) { ?>
					<option value="<?= $e($voiture['voiture_id']) ?>" <?= (string) ($reservation['voiture_id'] ?? '') === (string) $voiture['voiture_id'] ? 'selected' : '' ?>><?= $e($voiture['make'] . ' ' . $voiture['model'] . ' - ' . $voiture['license_plate']) ?></option>
				<?php } ?>
			</select>
		</label>
		<label>Date de réservation <input type="date" name="reservation_date" required value="<?= $e($reservation['reservation_date']) ?>"></label>
		<label>Numéro de place <input type="number" name="numero_place" min="1" required value="<?= $e($reservation['numero_place']) ?>"></label>
		<div class="actions"><button type="submit"><?= $mode === 'create' ? 'Ajouter' : 'Enregistrer' ?></button><a href="/reservations">Annuler</a></div>
	</form>
</main>
<?php require __DIR__ . '/../_footer.php'; ?>
