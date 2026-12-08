<?php
$title = $mode === 'create' ? 'Ajouter un chauffeur' : 'Modifier un chauffeur';
require __DIR__ . '/_header.php';
?>
<main>
	<h1><?= $e($title) ?></h1>
	<?php if ($errors !== []) { ?>
		<ul class="errors">
			<?php foreach ($errors as $error) { ?>
				<li><?= $e($error) ?></li>
			<?php } ?>
		</ul>
	<?php } ?>

	<form method="post" action="<?= $e($action) ?>">
		<label>
			Nom complet
			<input type="text" name="name" maxlength="100" required value="<?= $e($chauffeur['name'] ?? '') ?>">
		</label>
		<label>
			Numéro de permis
			<input type="text" name="license_number" maxlength="50" required value="<?= $e($chauffeur['license_number'] ?? '') ?>">
		</label>
		<label>
			Téléphone
			<input type="tel" name="phone_number" maxlength="15" value="<?= $e($chauffeur['phone_number'] ?? '') ?>">
		</label>
		<label>
			E-mail
			<input type="email" name="email" maxlength="100" value="<?= $e($chauffeur['email'] ?? '') ?>">
		</label>
		<label>
			Date d’embauche
			<input type="date" name="hire_date" required value="<?= $e($chauffeur['hire_date'] ?? '') ?>">
		</label>
		<label>
			Statut
			<select name="status" required>
				<option value="active" <?= ($chauffeur['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Actif</option>
				<option value="inactive" <?= ($chauffeur['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactif</option>
			</select>
		</label>
		<div class="actions">
			<button type="submit"><?= $mode === 'create' ? 'Ajouter' : 'Enregistrer les modifications' ?></button>
			<a href="/chauffeurs">Annuler</a>
		</div>
	</form>
</main>
<?php require __DIR__ . '/_footer.php'; ?>
