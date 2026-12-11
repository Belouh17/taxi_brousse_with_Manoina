<?php

namespace app\models;

use flight\database\PdoWrapper;

class UserPreferenceModel
{
	private PdoWrapper $db;

	public function __construct(PdoWrapper $db)
	{
		$this->db = $db;
	}

	public function save(int $userId, string $language, int $notificationsEnabled): void
	{
		$this->db->runQuery(
			'INSERT INTO user_preference (utilisateur_id, language, notifications_enabled)
			VALUES (?, ?, ?)
			ON CONFLICT(utilisateur_id) DO UPDATE SET
				language = excluded.language,
				notifications_enabled = excluded.notifications_enabled',
			[$userId, $language, $notificationsEnabled]
		);
	}
}
