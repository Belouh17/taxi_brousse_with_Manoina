<?php
$title = 'Utilisateurs et rôles';
require __DIR__ . '/../_header.php';
?>
<main>
	<h1>Utilisateurs et rôles</h1>
	<?php if ($message !== null) { ?><p class="notice"><?= $e($message) ?></p><?php } ?>
	<table>
		<thead><tr><th>Utilisateur</th><th>E-mail</th><th>Vérifié</th><th>Rôle</th><th>Action</th></tr></thead>
		<tbody>
		<?php foreach ($users as $account) { ?>
			<tr>
				<td><?= $e($account['prenom'] . ' ' . $account['nom']) ?></td>
				<td><?= $e($account['email']) ?></td>
				<td><?= empty($account['email_verified_at']) ? 'Non' : 'Oui' ?></td>
				<td>
					<form method="post" action="/admin/utilisateurs/<?= $e($account['id']) ?>/role">
						<input type="hidden" name="_csrf" value="<?= $e($csrfToken) ?>">
						<select name="role">
							<?php foreach (['utilisateur', 'gestionnaire', 'administrateur'] as $role) { ?>
								<option value="<?= $e($role) ?>" <?= $account['role'] === $role ? 'selected' : '' ?>><?= $e($role) ?></option>
							<?php } ?>
						</select>
						<button type="submit">Modifier</button>
					</form>
				</td>
				<td>Actif : <?= (int) $account['actif'] === 1 ? 'Oui' : 'Non' ?></td>
			</tr>
		<?php } ?>
		</tbody>
	</table>
</main>
<?php require __DIR__ . '/../_footer.php'; ?>
