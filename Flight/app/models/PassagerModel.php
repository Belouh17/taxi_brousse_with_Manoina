<?php

namespace app\models;

use flight\database\PdoWrapper;
use flight\util\Collection;

class PassagerModel
{
	private PdoWrapper $db;

	public function __construct(PdoWrapper $db)
	{
		$this->db = $db;
	}

	public function all(int $limit, int $offset): array
	{
		$rows = $this->db->fetchAll(
			'SELECT id AS passager_id, nom, telephone, cin, date_creation
			FROM passager
			WHERE date_suppression IS NULL
			ORDER BY nom, id
			LIMIT ? OFFSET ?',
			[$limit, $offset]
		);

		return array_map([$this, 'rowToArray'], $rows);
	}

	public function count(): int
	{
		return (int) $this->db->fetchField(
			'SELECT COUNT(*) FROM passager WHERE date_suppression IS NULL'
		);
	}

	public function deleted(): array
	{
		$rows = $this->db->fetchAll(
			'SELECT id AS passager_id, nom, telephone, cin, date_creation, date_suppression
			FROM passager
			WHERE date_suppression IS NOT NULL
			ORDER BY date_suppression DESC, id DESC
			LIMIT 100'
		);

		return array_map([$this, 'rowToArray'], $rows);
	}

	public function findDeleted(int $id): ?array
	{
		$row = $this->db->fetchRow(
			'SELECT id AS passager_id, nom, telephone, cin, date_creation, date_suppression
			FROM passager
			WHERE id = ? AND date_suppression IS NOT NULL',
			[$id]
		);
		$data = $this->rowToArray($row);

		return $data === [] ? null : $data;
	}

	public function find(int $id): ?array
	{
		$row = $this->db->fetchRow(
			'SELECT id AS passager_id, nom, telephone, cin, date_creation
			FROM passager
			WHERE id = ? AND date_suppression IS NULL',
			[$id]
		);
		$data = $this->rowToArray($row);

		return $data === [] ? null : $data;
	}

	public function restore(int $id): bool
	{
		$statement = $this->db->runQuery(
			'UPDATE passager SET date_suppression = NULL
			WHERE id = ? AND date_suppression IS NOT NULL',
			[$id]
		);

		return $statement->rowCount() > 0;
	}

	public function canPermanentlyDelete(int $id): bool
	{
		return (int) $this->db->fetchField(
			'SELECT COUNT(*) FROM reservation WHERE passager_id = ?',
			[$id]
		) === 0;
	}

	public function permanentlyDelete(int $id): bool
	{
		$statement = $this->db->runQuery(
			'DELETE FROM passager
			WHERE id = ? AND date_suppression IS NOT NULL
				AND NOT EXISTS (SELECT 1 FROM reservation WHERE passager_id = ?)',
			[$id, $id]
		);

		return $statement->rowCount() > 0;
	}

	public function phoneExists(string $phone, ?int $exceptId = null): bool
	{
		$sql = 'SELECT id FROM passager WHERE telephone = ?';
		$params = [$phone];
		if ($exceptId !== null) {
			$sql .= ' AND id <> ?';
			$params[] = $exceptId;
		}

		return $this->rowToArray($this->db->fetchRow($sql, $params)) !== [];
	}

	public function create(array $data): int
	{
		$this->db->runQuery(
			'INSERT INTO passager (nom, telephone, cin) VALUES (?, ?, ?)',
			[$data['nom'], $data['telephone'], $data['cin']]
		);

		return (int) $this->db->lastInsertId();
	}

	public function update(int $id, array $data): void
	{
		$this->db->runQuery(
			'UPDATE passager SET nom = ?, telephone = ?, cin = ?
			WHERE id = ? AND date_suppression IS NULL',
			[$data['nom'], $data['telephone'], $data['cin'], $id]
		);
	}

	public function delete(int $id): bool
	{
		$statement = $this->db->runQuery(
			'UPDATE passager SET date_suppression = datetime(\'now\')
			WHERE id = ? AND date_suppression IS NULL',
			[$id]
		);

		return $statement->rowCount() > 0;
	}

	private function rowToArray($row): array
	{
		if ($row instanceof Collection) {
			return $row->getData();
		}

		return is_array($row) ? $row : [];
	}
}
