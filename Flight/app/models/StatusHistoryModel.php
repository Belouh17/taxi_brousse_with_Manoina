<?php

namespace app\models;

use flight\database\PdoWrapper;
use flight\util\Collection;

class StatusHistoryModel
{
	private PdoWrapper $db;

	public function __construct(PdoWrapper $db)
	{
		$this->db = $db;
	}

	public function allowedTransition(string $from, string $to): bool
	{
		$allowed = [
			'en_attente' => ['payee', 'annulee'],
			'payee' => ['annulee'],
			'annulee' => [],
		];
		return isset($allowed[$from]) && in_array($to, $allowed[$from], true);
	}

	public function record(int $reservationId, string $from, string $to, ?int $userId): void
	{
		if ($from === $to) {
			return;
		}
		$this->db->runQuery(
			'INSERT INTO historique_statut_reservation
				(reservation_id, ancien_statut, nouveau_statut, utilisateur_id)
			VALUES (?, ?, ?, ?)',
			[$reservationId, $from, $to, $userId]
		);
	}

	public function forReservation(int $reservationId): array
	{
		$rows = $this->db->fetchAll(
			'SELECT h.*, u.nom, u.prenom
			FROM historique_statut_reservation h
			LEFT JOIN utilisateur u ON u.id = h.utilisateur_id
			WHERE h.reservation_id = ?
			ORDER BY h.date_changement ASC, h.id ASC',
			[$reservationId]
		);
		return array_map([$this, 'rowToArray'], $rows);
	}

	private function rowToArray($row): array
	{
		if ($row instanceof Collection) {
			return $row->getData();
		}
		return is_array($row) ? $row : [];
	}
}
