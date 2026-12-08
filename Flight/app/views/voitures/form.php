<?php
$title = $mode === 'create' ? 'Ajouter une voiture' : 'Modifier une voiture';
require __DIR__ . '/../_header.php';
?>
<main>
	<h1><?= $e($title) ?></h1>
	<?php if ($errors !== []) { ?><ul class="errors"><?php foreach ($errors as $error) { ?><li><?= $e($error) ?></li><?php } ?></ul><?php } ?>
	<?php if ($types === []) { ?><p class="errors">Aucun type de véhicule n’est défini dans la table type_vehicule.</p><?php } ?>
	<form method="post" action="<?= $e($action) ?>">
		<input type="hidden" name="_csrf" value="<?= $e($csrfToken) ?>">
		<?php if ($mode !== 'create') { ?>
			<p>Identifiant : <?= $e($voiture['voiture_id']) ?></p>
		<?php } ?>
		<label>Type de véhicule
			<select name="type_vehicule_id" required>
				<option value="">Choisir un type</option>
				<?php foreach ($types as $type) { ?>
					<option value="<?= $e($type['id']) ?>" <?= (string) ($voiture['type_vehicule_id'] ?? '') === (string) $type['id'] ? 'selected' : '' ?>><?= $e($type['nom']) ?></option>
				<?php } ?>
			</select>
		</label>
		<label>Marque <input type="text" name="make" maxlength="50" required value="<?= $e($voiture['make']) ?>"></label>
		<label>Modèle <input type="text" name="model" maxlength="50" required value="<?= $e($voiture['model']) ?>"></label>
		<label>Année <input type="number" name="year" min="1980" max="2100" required value="<?= $e($voiture['year']) ?>"></label>
		<label>Nombre de places <input type="number" name="nb_places" min="1" max="60" required value="<?= $e($voiture['nb_places']) ?>"></label>
		<label>Immatriculation <input type="text" name="license_plate" required value="<?= $e($voiture['license_plate']) ?>"></label>
		<label>Statut
			<select name="status" required>
				<?php foreach (['disponible' => 'Disponible', 'en_service' => 'En service', 'en_panne' => 'En panne', 'retire' => 'Retiré'] as $value => $label) { ?>
					<option value="<?= $e($value) ?>" <?= ($voiture['status'] ?? 'disponible') === $value ? 'selected' : '' ?>><?= $e($label) ?></option>
				<?php } ?>
			</select>
		</label>
		<div class="actions"><button type="submit"><?= $mode === 'create' ? 'Ajouter' : 'Enregistrer' ?></button><a href="/voitures">Annuler</a></div>
	</form>
</main>
<?php require __DIR__ . '/../_footer.php'; ?>
