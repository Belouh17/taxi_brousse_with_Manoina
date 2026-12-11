<?php
$title = 'Mon profil';
require __DIR__ . '/../_header.php';
?>
<main>
	<h1>Mon profil</h1>
	<?php if ($message !== null) { ?><p class="notice"><?= $e($message) ?></p><?php } ?>
	<?php if ($errors !== []) { ?><ul class="errors"><?php foreach ($errors as $error) { ?><li><?= $e($error) ?></li><?php } ?></ul><?php } ?>
	<form method="post" action="/profil">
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
		<h2>Préférences</h2>
		<label>Langue
			<select name="language" required aria-invalid="<?= isset($errors['language']) ? 'true' : 'false' ?>">
				<option value="fr" <?= ($data['language'] ?? 'fr') === 'fr' ? 'selected' : '' ?>>Français</option>
				<option value="en" <?= ($data['language'] ?? 'fr') === 'en' ? 'selected' : '' ?>>English</option>
			</select>
			<?php $field = 'language'; require __DIR__ . '/../_field_error.php'; ?>
		</label>
		<input type="hidden" name="notifications_enabled" value="0">
		<label><input type="checkbox" name="notifications_enabled" value="1" <?= !empty($data['notifications_enabled']) ? 'checked' : '' ?>>
			Afficher les alertes du tableau de bord
		</label>
		<?php $field = 'notifications_enabled'; require __DIR__ . '/../_field_error.php'; ?>
		<?php if (!empty($data['email_pending'])) { ?>
			<p class="notice">Nouvelle adresse en attente de vérification : <?= $e($data['email_pending']) ?>. L’adresse actuelle reste active jusqu’à confirmation.</p>
		<?php } elseif (empty($data['email_verified_at'])) { ?>
			<p class="errors">Votre adresse e-mail n’est pas encore vérifiée.</p>
		<?php } else { ?>
			<p class="notice">Adresse e-mail vérifiée.</p>
		<?php } ?>
		<h2>Changer le mot de passe (facultatif)</h2>
		<label>Mot de passe actuel <input type="password" name="current_password" autocomplete="current-password" aria-invalid="<?= isset($errors['current_password']) ? 'true' : 'false' ?>">
			<?php $field = 'current_password'; require __DIR__ . '/../_field_error.php'; ?>
		</label>
		<label>Nouveau mot de passe <input type="password" name="new_password" minlength="8" maxlength="255" autocomplete="new-password" aria-invalid="<?= isset($errors['new_password']) ? 'true' : 'false' ?>">
			<?php $field = 'new_password'; require __DIR__ . '/../_field_error.php'; ?>
		</label>
		<label>Confirmer le nouveau mot de passe <input type="password" name="password_confirmation" minlength="8" maxlength="255" autocomplete="new-password" aria-invalid="<?= isset($errors['password_confirmation']) ? 'true' : 'false' ?>">
			<?php $field = 'password_confirmation'; require __DIR__ . '/../_field_error.php'; ?>
		</label>
		<div class="actions"><button type="submit">Enregistrer</button><a href="/accueil">Retour à l’accueil</a></div>
	</form>
	<?php if (empty($data['email_verified_at']) || !empty($data['email_pending'])) { ?>
		<form method="post" action="/profil/renvoyer-verification">
			<input type="hidden" name="_csrf" value="<?= $e($csrfToken) ?>">
			<button type="submit">Renvoyer le lien de vérification</button>
		</form>
	<?php } ?>
</main>
<?php require __DIR__ . '/../_footer.php'; ?>
