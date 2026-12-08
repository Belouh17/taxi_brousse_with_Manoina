<?php
$title = $mode === 'create' ? 'Ajouter une voiture' : 'Modifier une voiture';
require __DIR__ . '/../_header.php';
?>
<main>
	<h1><?= $e($title) ?></h1>
	<?php if ($errors !== []) { ?><ul class="errors"><?php foreach ($errors as $error) { ?><li><?= $e($error) ?></li><?php } ?></ul><?php } ?>
	<form method="post" action="<?= $e($action) ?>">
		<?php if ($mode === 'create') { ?>
			<label>Identifiant <input type="number" name="voiture_id" min="1" required value="<?= $e($voiture['voiture_id']) ?>"></label>
		<?php } else { ?>
			<p>Identifiant : <?= $e($voiture['voiture_id']) ?></p>
		<?php } ?>
		<label>Chauffeur
			<select name="chauffeur_id">
				<option value="">Non affecté</option>
				<?php foreach ($chauffeurs as $chauffeur) { ?>
					<option value="<?= $e($chauffeur['chauffeur_id']) ?>" <?= (string) ($voiture['chauffeur_id'] ?? '') === (string) $chauffeur['chauffeur_id'] ? 'selected' : '' ?>><?= $e($chauffeur['name']) ?></option>
				<?php } ?>
			</select>
		</label>
		<label>Marque <input type="text" name="make" maxlength="50" required value="<?= $e($voiture['make']) ?>"></label>
		<label>Modèle <input type="text" name="model" maxlength="50" required value="<?= $e($voiture['model']) ?>"></label>
		<label>Année <input type="number" name="year" min="1" required value="<?= $e($voiture['year']) ?>"></label>
		<label>Plaque d’immatriculation <input type="text" name="license_plate" maxlength="20" required value="<?= $e($voiture['license_plate']) ?>"></label>
		<label>Statut <input type="text" name="status" maxlength="20" required value="<?= $e($voiture['status']) ?>"></label>
		<div class="actions"><button type="submit"><?= $mode === 'create' ? 'Ajouter' : 'Enregistrer' ?></button><a href="/voitures">Annuler</a></div>
	</form>
</main>
<?php require __DIR__ . '/../_footer.php'; ?>
