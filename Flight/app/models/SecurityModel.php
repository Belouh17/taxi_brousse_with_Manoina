<?php

namespace app\models;

use flight\database\PdoWrapper;
use flight\util\Collection;

class SecurityModel
{
	private PdoWrapper $db;

	public function __construct(PdoWrapper $db)
	{
		$this->db = $db;
	}

	public function audit(?int $userId, string $action, ?string $entity = null, ?int $entityId = null, ?string $details = null): void
	{
		$this->db->runQuery(
			'INSERT INTO audit_log (utilisateur_id, action, entite, entite_id, details, adresse_ip)
			VALUES (?, ?, ?, ?, ?, ?)',
			[
				$userId,
				$action,
				$entity,
				$entityId,
				$details,
				isset($_SERVER['REMOTE_ADDR']) ? substr((string) $_SERVER['REMOTE_ADDR'], 0, 45) : null,
			]
		);
	}

	public function countFiltered(array $filters): int
	{
		[$where, $params] = $this->filterSql($filters);
		return (int) $this->db->fetchField(
			'SELECT COUNT(*) FROM audit_log a LEFT JOIN utilisateur u ON u.id = a.utilisateur_id' . $where,
			$params
		);
	}

	public function all(array $filters = [], int $limit = 25, int $offset = 0): array
	{
		[$where, $params] = $this->filterSql($filters);
		$params[] = $limit;
		$params[] = $offset;
		$rows = $this->db->fetchAll(
			'SELECT a.*, u.nom, u.prenom, u.email
			FROM audit_log a
			LEFT JOIN utilisateur u ON u.id = a.utilisateur_id' . $where
			. ' ORDER BY a.date_action DESC, a.id DESC LIMIT ? OFFSET ?',
			$params
		);
		return array_map([$this, 'rowToArray'], $rows);
	}

	private function filterSql(array $filters): array
	{
		$conditions = [];
		$params = [];
		if (($filters['action'] ?? '') !== '') {
			$conditions[] = 'a.action LIKE ?';
			$params[] = '%' . $filters['action'] . '%';
		}
		if (($filters['utilisateur'] ?? '') !== '') {
			$conditions[] = '(lower(u.email) LIKE lower(?) OR lower(u.nom) LIKE lower(?)
				OR lower(u.prenom) LIKE lower(?))';
			$search = '%' . $filters['utilisateur'] . '%';
			array_push($params, $search, $search, $search);
		}
		if (($filters['date'] ?? '') !== '') {
			$conditions[] = 'date(a.date_action) = ?';
			$params[] = $filters['date'];
		}
		return [$conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions), $params];
	}

	private function rowToArray($row): array
	{
		if ($row instanceof Collection) {
			return $row->getData();
		}
		return is_array($row) ? $row : [];
	}
}
