<?php
$title = 'Détail du chauffeur';
require __DIR__ . '/_header.php';
?>
<main>
	<h1><?= $e($chauffeur['name']) ?></h1>
	<dl>
		<dt>Numéro de permis</dt>
		<dd><?= $e($chauffeur['license_number']) ?></dd>
		<dt>Téléphone</dt>
		<dd><?= $e($chauffeur['phone_number'] ?? '') ?></dd>
		<dt>E-mail</dt>
		<dd><?= $e($chauffeur['email'] ?? '') ?></dd>
		<dt>Date d’embauche</dt>
		<dd><?= $e($chauffeur['hire_date']) ?></dd>
		<dt>Statut</dt>
		<dd><?= $e(['actif' => 'Actif', 'en_conge' => 'En congé', 'suspendu' => 'Suspendu', 'parti' => 'Parti'][$chauffeur['status']] ?? $chauffeur['status']) ?></dd>
	</dl>
	<p class="actions">
		<a href="/chauffeurs/<?= $e($chauffeur['chauffeur_id']) ?>/edit">Modifier</a>
		<?php if ($user['role'] === 'administrateur') { ?>
			<a href="/chauffeurs/<?= $e($chauffeur['chauffeur_id']) ?>/delete">Supprimer</a>
		<?php } ?>
		<a href="/chauffeurs">Retour à la liste</a>
	</p>
</main>
<?php require __DIR__ . '/_footer.php'; ?>
