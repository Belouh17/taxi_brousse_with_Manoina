<?php
$title = 'Inscription';
require __DIR__ . '/../_header.php';
?>
<main>
	<h1>Créer un compte</h1>
	<p>Votre compte sera créé avec le rôle utilisateur.</p>
	<?php if ($errors !== []) { ?><ul class="errors"><?php foreach ($errors as $error) { ?><li><?= $e($error) ?></li><?php } ?></ul><?php } ?>
	<form method="post" action="/inscription">
		<input type="hidden" name="_csrf" value="<?= $e($csrfToken) ?>">
		<label>Nom <input type="text" name="nom" minlength="2" maxlength="100" required aria-invalid="<?= isset($errors['nom']) ? 'true' : 'false' ?>" value="<?= $e($data['nom'] ?? '') ?>">
			<?php $field = 'nom'; require __DIR__ . '/../_field_error.php'; ?>
		</label>
		<label>Prénom <input type="text" name="prenom" minlength="2" maxlength="100" required aria-invalid="<?= isset($errors['prenom']) ? 'true' : 'false' ?>" value="<?= $e($data['prenom'] ?? '') ?>">
			<?php $field = 'prenom'; require __DIR__ . '/../_field_error.php'; ?>
		</label>
		<label>Adresse e-mail <input type="email" name="email" maxlength="254" required aria-invalid="<?= isset($errors['email']) ? 'true' : 'false' ?>" value="<?= $e($data['email'] ?? '') ?>">
			<?php $field = 'email'; require __DIR__ . '/../_field_error.php'; ?>
		</label>
		<label>Mot de passe <input type="password" name="password" minlength="8" maxlength="255" autocomplete="new-password" required aria-invalid="<?= isset($errors['password']) ? 'true' : 'false' ?>">
			<?php $field = 'password'; require __DIR__ . '/../_field_error.php'; ?>
		</label>
		<label>Confirmer le mot de passe <input type="password" name="password_confirmation" minlength="8" maxlength="255" autocomplete="new-password" required aria-invalid="<?= isset($errors['password_confirmation']) ? 'true' : 'false' ?>">
			<?php $field = 'password_confirmation'; require __DIR__ . '/../_field_error.php'; ?>
		</label>
		<div class="actions"><button type="submit">Créer mon compte</button><a href="/connexion">J’ai déjà un compte</a></div>
	</form>
</main>
<?php require __DIR__ . '/../_footer.php'; ?>
