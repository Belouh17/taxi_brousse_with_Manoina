<?php
$title = $mode === 'create' ? 'Ajouter une catégorie' : 'Modifier une catégorie';
require __DIR__ . '/../_header.php';
?>
<main>
	<h1><?= $e($title) ?></h1>
	<form method="post" action="<?= $e($action) ?>">
		<input type="hidden" name="_csrf" value="<?= $e($csrfToken) ?>">
		<label>Nom
			<input type="text" name="nom" minlength="2" maxlength="100" required value="<?= $e($type['nom'] ?? '') ?>" aria-invalid="<?= isset($errors['nom']) ? 'true' : 'false' ?>">
			<?php $field = 'nom'; require __DIR__ . '/../_field_error.php'; ?>
		</label>
		<div class="actions"><button type="submit">Enregistrer</button><a href="/types-vehicules">Annuler</a></div>
	</form>
</main>
<?php require __DIR__ . '/../_footer.php'; ?>
