<?php

namespace app\controllers;

use app\models\CalendrierModel;
use app\models\PassagerModel;
use app\models\ReservationModel;
use app\utils\AuthSession;
use flight\Engine;

class HomeController
{
	private Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	public function index(): void
	{
		$user = AuthSession::user();
		if ($user === null) {
			$this->app->render('accueil/index', ['user' => null, 'dashboard' => false]);
			return;
		}

		$now = new \DateTimeImmutable();
		$upcomingTrips = (new CalendrierModel($this->app->db()))->upcomingBetween(
			$now->format('Y-m-d H:i:s'),
			$now->modify('+30 days')->format('Y-m-d H:i:s')
		);
		foreach ($upcomingTrips as &$trip) {
			$trip['display_date'] = (new \DateTimeImmutable($trip['date_depart']))->format('d/m/Y H:i');
		}
		unset($trip);

		$ownerId = $user['role'] === 'utilisateur' ? (int) $user['id'] : null;
		$reservations = (new ReservationModel($this->app->db()))->all($ownerId);
		$availableSeats = array_sum(array_map(static function (array $trip): int {
			return (int) $trip['places_libres'];
		}, $upcomingTrips));

		$this->app->render('accueil/index', [
			'user' => $user,
			'dashboard' => true,
			'roleLabel' => [
				'utilisateur' => 'Utilisateur',
				'gestionnaire' => 'Gestionnaire',
				'administrateur' => 'Administrateur',
			][$user['role']] ?? 'Utilisateur',
			'todayLabel' => $now->format('d/m/Y'),
			'stats' => [
				'upcoming_trips' => count($upcomingTrips),
				'available_seats' => $availableSeats,
				'reservations' => count($reservations),
				'passagers' => (new PassagerModel($this->app->db()))->count(),
			],
			'upcomingTrips' => array_slice($upcomingTrips, 0, 5),
		]);
	}
}
