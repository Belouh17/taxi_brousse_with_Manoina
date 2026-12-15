<?php

namespace app\models;

use flight\database\PdoWrapper;
use flight\util\Collection;

class ReservationModel
{
	private PdoWrapper $db;
	private StatusHistoryModel $history;

	public function __construct(PdoWrapper $db)
	{
		$this->db = $db;
		$this->history = new StatusHistoryModel($db);
	}

	public function valider(array $input, ?array $current = null): array
	{
		$data = [
			'passager_id' => '',
			'statut' => 'en_attente',
			'submission_key' => '',
			'depart_id' => '',
			'numero_place' => '',
			'poids_bagage_kg' => '0',
		];
		foreach ($data as $field => $default) {
			if (isset($input[$field]) && is_scalar($input[$field])) {
				$data[$field] = trim((string) $input[$field]);
			}
		}

		$errors = [];
		$passagerId = filter_var($data['passager_id'], FILTER_VALIDATE_INT);
		if ($passagerId === false || $passagerId < 1 || !$this->passagerExists($passagerId)) {
			$errors['passager_id'] = 'Veuillez choisir un passager existant.';
		} else {
			$data['passager_id'] = $passagerId;
		}

		if (!in_array($data['statut'], ['en_attente', 'payee', 'annulee'], true)) {
			$errors['statut'] = 'Veuillez choisir un statut valide.';
		}
		if ($current !== null && $data['statut'] !== (string) $current['status']) {
			if (!$this->history->allowedTransition((string) $current['status'], (string) $data['statut'])) {
				$errors['statut'] = 'Cette transition de statut n’est pas autorisée.';
			}
		}

		$departureIds = [];
		$seatNumbers = [];
		$baggageWeights = [];
		if (array_key_exists('lines', $input)) {
			if (!is_array($input['lines'])) {
				$errors['lines'] = 'Ajoutez au moins une ligne à la réservation.';
			} else {
				foreach ($input['lines'] as $line) {
					if (!is_array($line)) {
						$errors['lines'] = 'Le format des lignes est invalide.';
						continue;
					}
					$departureIds[] = $line['depart_id'] ?? null;
					$seatNumbers[] = $line['numero_place'] ?? null;
					$baggageWeights[] = $line['poids_bagage_kg'] ?? '0';
				}
			}
		} else {
			$departureIds = isset($input['depart_id']) && is_array($input['depart_id'])
				? $input['depart_id']
				: [];
			$seatNumbers = isset($input['numero_place']) && is_array($input['numero_place'])
				? $input['numero_place']
				: [];
			$baggageWeights = isset($input['poids_bagage_kg']) && is_array($input['poids_bagage_kg'])
				? $input['poids_bagage_kg']
				: [];
			if ($departureIds === [] && isset($input['depart_id'])) {
				$departureIds = [$input['depart_id']];
				$seatNumbers = [$input['numero_place'] ?? ''];
				$baggageWeights = [$input['poids_bagage_kg'] ?? '0'];
			}
		}

		$lines = [];
		$selectedSeats = [];
		foreach ($departureIds as $index => $departureValue) {
			$lineErrors = [];
			$departureId = filter_var($departureValue, FILTER_VALIDATE_INT);
			$departure = $departureId !== false && $departureId > 0
				? $this->departInfo($departureId)
				: null;
			if ($departure === null || ($departure['statut'] !== 'planifie' && $current === null)) {
				$lineErrors['depart_id'] = 'Veuillez choisir un départ planifié existant.';
			}

			$seat = filter_var($seatNumbers[$index] ?? null, FILTER_VALIDATE_INT);
			if ($seat === false || $seat < 1 || ($departure !== null && $seat > (int) $departure['nb_places'])) {
				$lineErrors['numero_place'] = 'Le numéro de place dépasse la capacité du véhicule.';
			}
			$baggage = filter_var($baggageWeights[$index] ?? 0, FILTER_VALIDATE_INT);
			if ($baggage === false || $baggage < 0) {
				$lineErrors['poids_bagage_kg'] = 'Le poids du bagage doit être un entier positif ou nul.';
			}

			if ($lineErrors !== []) {
				foreach ($lineErrors as $field => $message) {
					$errors[$field] = $message;
				}
				continue;
			}

			$seatKey = $departureId . ':' . $seat;
			if (isset($selectedSeats[$seatKey])) {
				$errors['numero_place'] = 'Une place ne peut apparaître qu’une fois dans la réservation.';
				continue;
			}
			$selectedSeats[$seatKey] = true;

			$existingPlaceId = null;
			foreach ($current['lines'] ?? [] as $currentLine) {
				if ((int) $currentLine['depart_id'] === $departureId && (int) $currentLine['numero_place'] === $seat) {
					$existingPlaceId = (int) $currentLine['reservation_place_id'];
					break;
				}
			}
			if ($data['statut'] !== 'annulee'
				&& !$this->seatIsAvailable($departureId, $seat, $existingPlaceId)) {
				$errors['numero_place'] = 'Cette place est déjà réservée pour ce départ.';
				continue;
			}

			$lines[] = [
				'depart_id' => $departureId,
				'numero_place' => $seat,
				'poids_bagage_kg' => $baggage,
			];
		}
		if ($lines === []) {
			$errors['lines'] = 'Ajoutez au moins une ligne à la réservation.';
		}
		$data['lines'] = $lines;
		$data['depart_id'] = $lines[0]['depart_id'] ?? '';
		$data['numero_place'] = $lines[0]['numero_place'] ?? '';
		$data['poids_bagage_kg'] = $lines[0]['poids_bagage_kg'] ?? '0';

		return [$data, $errors];
	}

	public function all(
		?int $ownerId = null,
		array $filters = [],
		string $sort = 'date_reservation',
		string $direction = 'desc',
		?int $limit = null,
		int $offset = 0
	): array
	{
		[$where, $params] = $this->filterSql($ownerId, $filters);
		$orderBy = [
			'date_reservation' => 'r.date_reservation',
			'date_depart' => 'd.date_depart',
			'passager' => 'p.nom',
			'statut' => 'r.statut',
			'prix' => 'rp.prix_place',
		][$sort] ?? 'r.date_reservation';
		$direction = strtolower($direction) === 'asc' ? 'ASC' : 'DESC';
		$sql = $this->selectSql() . $where . ' ORDER BY ' . $orderBy . ' ' . $direction . ', r.id DESC';
		if ($limit !== null) {
			$sql .= ' LIMIT ? OFFSET ?';
			$params[] = max(1, min(100, $limit));
			$params[] = max(0, $offset);
		}
		$rows = $this->db->fetchAll($sql, $params);

		return array_map([$this, 'rowToArray'], $rows);
	}

	public function countFiltered(?int $ownerId = null, array $filters = []): int
	{
		[$where, $params] = $this->filterSql($ownerId, $filters);
		return (int) $this->db->fetchField(
			'SELECT COUNT(DISTINCT r.id) ' . $this->fromSql() . $where,
			$params
		);
	}

	public function find(int $id, ?int $ownerId = null): ?array
	{
		$sql = $this->selectSql() . ' WHERE r.id = ?';
		$params = [$id];
		if ($ownerId !== null) {
			$sql .= ' AND r.utilisateur_id = ?';
			$params[] = $ownerId;
		}
		$row = $this->db->fetchRow(
			$sql,
			$params
		);
		$data = $this->rowToArray($row);
		if ($data === []) {
			return null;
		}
		$lineRows = $this->db->fetchAll(
			'SELECT rp.id AS reservation_place_id, rp.depart_id, rp.numero_place,
				rp.prix_place, rp.poids_bagage_kg, rp.statut AS place_status,
				d.date_depart, l.ville_depart, l.ville_arrivee, v.immatriculation
			FROM reservation_place rp
			JOIN depart d ON d.id = rp.depart_id
			JOIN ligne l ON l.id = d.ligne_id
			JOIN vehicule v ON v.id = d.vehicule_id
			WHERE rp.reservation_id = ?
			ORDER BY rp.id',
			[$id]
		);
		$data['lines'] = array_map([$this, 'rowToArray'], $lineRows);
		$data['status_history'] = $this->history->forReservation($id);

		return $data;
	}

	public function idExists(int $id): bool
	{
		return $this->rowToArray($this->db->fetchRow(
			'SELECT id FROM reservation WHERE id = ?',
			[$id]
		)) !== [];
	}

	public function hasPayments(int $id): bool
	{
		return $this->rowToArray($this->db->fetchRow(
			'SELECT id FROM paiement WHERE reservation_id = ? LIMIT 1',
			[$id]
		)) !== [];
	}

	public function passagers(): array
	{
		$rows = $this->db->fetchAll(
			'SELECT id, nom, telephone FROM passager
			WHERE date_suppression IS NULL ORDER BY nom, id'
		);

		return array_map([$this, 'rowToArray'], $rows);
	}

	public function passagerExists(int $id): bool
	{
		return $this->rowToArray($this->db->fetchRow(
			'SELECT id FROM passager WHERE id = ? AND date_suppression IS NULL',
			[$id]
		)) !== [];
	}

	public function utilisateurs(): array
	{
		$rows = $this->db->fetchAll(
			'SELECT id, nom, prenom FROM utilisateur
			WHERE actif = 1 ORDER BY nom, prenom, id'
		);

		return array_map([$this, 'rowToArray'], $rows);
	}

	public function utilisateurExists(int $id): bool
	{
		return $this->rowToArray($this->db->fetchRow(
			'SELECT id FROM utilisateur WHERE id = ? AND actif = 1',
			[$id]
		)) !== [];
	}

	public function departs(?int $selectedId = null): array
	{
		$sql = 'SELECT d.id, d.date_depart, d.prix_place, l.ville_depart, l.ville_arrivee,
				v.immatriculation, v.nb_places,
				(SELECT COUNT(*) FROM reservation_place rp
					WHERE rp.depart_id = d.id AND rp.statut = \'reservee\') AS places_reservees
			FROM depart d
			JOIN ligne l ON l.id = d.ligne_id
			JOIN vehicule v ON v.id = d.vehicule_id
			WHERE d.statut = \'planifie\'';
		$params = [];
		if ($selectedId !== null) {
			$sql .= ' OR d.id = ?';
			$params[] = $selectedId;
		}
		$sql .= ' ORDER BY d.date_depart, d.id';

		$rows = $this->db->fetchAll($sql, $params);
		return array_map([$this, 'rowToArray'], $rows);
	}

	public function departInfo(int $id): ?array
	{
		$row = $this->db->fetchRow(
			'SELECT d.id, d.date_depart, d.prix_place, d.statut, v.nb_places,
				l.ville_depart, l.ville_arrivee
			FROM depart d
			JOIN ligne l ON l.id = d.ligne_id
			JOIN vehicule v ON v.id = d.vehicule_id
			WHERE d.id = ?',
			[$id]
		);
		$data = $this->rowToArray($row);

		return $data === [] ? null : $data;
	}

	public function seatIsAvailable(int $departureId, int $seatNumber, ?int $exceptPlaceId = null): bool
	{
		$sql = 'SELECT id FROM reservation_place
			WHERE depart_id = ? AND numero_place = ? AND statut = \'reservee\'';
		$params = [$departureId, $seatNumber];
		if ($exceptPlaceId !== null) {
			$sql .= ' AND id <> ?';
			$params[] = $exceptPlaceId;
		}

		return $this->rowToArray($this->db->fetchRow($sql, $params)) === [];
	}

	public function create(array $data): int
	{
		$this->db->beginTransaction();
		try {
			$statement = $this->db->runQuery(
				'INSERT INTO reservation (passager_id, utilisateur_id, statut, submission_key)
				VALUES (?, ?, ?, ?)
				ON CONFLICT(submission_key) DO NOTHING',
				[$data['passager_id'], $data['utilisateur_id'], $data['statut'], $data['submission_key']]
			);
			if ($statement->rowCount() === 0) {
				$reservationId = (int) $this->db->fetchField(
					'SELECT id FROM reservation WHERE submission_key = ?',
					[$data['submission_key']]
				);
				if ($reservationId < 1) {
					throw new \RuntimeException('The submitted reservation could not be resolved.');
				}
				$this->db->commit();
				return $reservationId;
			}
			$reservationId = (int) $this->db->lastInsertId();
			foreach ($data['lines'] as $line) {
				$departure = $this->departInfo($line['depart_id']);
				$this->db->runQuery(
					'INSERT INTO reservation_place
						(reservation_id, depart_id, numero_place, prix_place, poids_bagage_kg, statut)
					VALUES (?, ?, ?, ?, ?, ?)',
					[
						$reservationId,
						$line['depart_id'],
						$line['numero_place'],
						$departure['prix_place'],
						$line['poids_bagage_kg'],
						$data['statut'] === 'annulee' ? 'annulee' : 'reservee',
					]
				);
			}
			$this->db->commit();
		} finally {
			if ($this->db->inTransaction()) {
				$this->db->rollBack();
			}
		}

		return $reservationId;
	}

	public function update(int $id, array $data, ?int $userId = null): void
	{
		$current = $this->find($id);
		$this->db->beginTransaction();
		try {
			$this->db->runQuery(
				'UPDATE reservation SET passager_id = ?, statut = ?
				WHERE id = ?',
				[$data['passager_id'], $data['statut'], $id]
			);
			$this->db->runQuery('DELETE FROM reservation_place WHERE reservation_id = ?', [$id]);
			foreach ($data['lines'] as $line) {
				$departure = $this->departInfo($line['depart_id']);
				$this->db->runQuery(
					'INSERT INTO reservation_place
						(reservation_id, depart_id, numero_place, prix_place, poids_bagage_kg, statut)
					VALUES (?, ?, ?, ?, ?, ?)',
					[
						$id,
						$line['depart_id'],
						$line['numero_place'],
						$departure['prix_place'],
						$line['poids_bagage_kg'],
						$data['statut'] === 'annulee' ? 'annulee' : 'reservee',
					]
				);
			}
			if ($current !== null) {
				$this->history->record($id, (string) $current['status'], (string) $data['statut'], $userId);
			}
			$this->db->commit();
		} finally {
			if ($this->db->inTransaction()) {
				$this->db->rollBack();
			}
		}
	}

	public function cancel(int $id, ?int $userId = null): bool
	{
		$this->db->beginTransaction();
		try {
			$current = $this->find($id);
			$statement = $this->db->runQuery(
				'UPDATE reservation SET statut = \'annulee\'
				WHERE id = ? AND statut <> \'annulee\'',
				[$id]
			);
			if ($statement->rowCount() === 0) {
				$this->db->rollBack();
				return false;
			}
			$this->db->runQuery(
				'UPDATE reservation_place SET statut = \'annulee\'
				WHERE reservation_id = ? AND statut = \'reservee\'',
				[$id]
			);
			if ($current !== null) {
				$this->history->record($id, (string) $current['status'], 'annulee', $userId);
			}
			$this->db->commit();
			return true;
		} finally {
			if ($this->db->inTransaction()) {
				$this->db->rollBack();
			}
		}
	}

	private function selectSql(): string
	{
		return 'SELECT r.id AS reservation_id, r.passager_id, r.utilisateur_id,
				r.statut AS status, r.date_reservation,
				p.nom AS passager_name, p.telephone AS passager_telephone,
				u.nom || \' \' || u.prenom AS utilisateur_name,
				rp.id AS reservation_place_id, rp.depart_id, rp.numero_place,
				rp.prix_place, rp.poids_bagage_kg, rp.statut AS place_status,
				d.date_depart, l.ville_depart, l.ville_arrivee,
				v.immatriculation
			' . $this->fromSql();
	}

	private function fromSql(): string
	{
		return 'FROM reservation r
			JOIN passager p ON p.id = r.passager_id
			JOIN utilisateur u ON u.id = r.utilisateur_id
			LEFT JOIN reservation_place rp ON rp.id = (
				SELECT MIN(rp2.id) FROM reservation_place rp2
				WHERE rp2.reservation_id = r.id
			)
			LEFT JOIN depart d ON d.id = rp.depart_id
			LEFT JOIN ligne l ON l.id = d.ligne_id
			LEFT JOIN vehicule v ON v.id = d.vehicule_id';
	}

	private function filterSql(?int $ownerId, array $filters): array
	{
		$conditions = [];
		$params = [];
		if ($ownerId !== null) {
			$conditions[] = 'r.utilisateur_id = ?';
			$params[] = $ownerId;
		}
		if (isset($filters['q']) && $filters['q'] !== '') {
			$conditions[] = '(lower(p.nom) LIKE lower(?) OR p.telephone LIKE ?
				OR lower(l.ville_depart) LIKE lower(?) OR lower(l.ville_arrivee) LIKE lower(?))';
			$search = '%' . $filters['q'] . '%';
			array_push($params, $search, $search, $search, $search);
		}
		if (isset($filters['statut']) && $filters['statut'] !== '') {
			$conditions[] = 'r.statut = ?';
			$params[] = $filters['statut'];
		}
		if (isset($filters['date_debut']) && $filters['date_debut'] !== '') {
			$conditions[] = 'date(d.date_depart) >= ?';
			$params[] = $filters['date_debut'];
		}
		if (isset($filters['date_fin']) && $filters['date_fin'] !== '') {
			$conditions[] = 'date(d.date_depart) <= ?';
			$params[] = $filters['date_fin'];
		}
		if (($filters['retard'] ?? '') === '1') {
			$conditions[] = 'r.statut = \'en_attente\' AND datetime(r.date_reservation) <= datetime(\'now\', \'-24 hours\')';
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
