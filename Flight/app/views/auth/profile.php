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
		<label>Nom <input type="text" name="nom" minlength="2" maxlength="100" required value="<?= $e($data['nom'] ?? '') ?>"></label>
		<label>Prénom <input type="text" name="prenom" minlength="2" maxlength="100" required value="<?= $e($data['prenom'] ?? '') ?>"></label>
		<label>Adresse e-mail <input type="email" name="email" maxlength="254" required value="<?= $e($data['email'] ?? '') ?>"></label>
		<h2>Changer le mot de passe (facultatif)</h2>
		<label>Mot de passe actuel <input type="password" name="current_password" autocomplete="current-password"></label>
		<label>Nouveau mot de passe <input type="password" name="new_password" minlength="8" maxlength="255" autocomplete="new-password"></label>
		<label>Confirmer le nouveau mot de passe <input type="password" name="password_confirmation" minlength="8" maxlength="255" autocomplete="new-password"></label>
		<div class="actions"><button type="submit">Enregistrer</button><a href="/accueil">Retour à l’accueil</a></div>
	</form>
</main>
<?php require __DIR__ . '/../_footer.php'; ?>
