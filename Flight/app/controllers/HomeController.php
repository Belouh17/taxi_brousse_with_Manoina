<?php

namespace app\controllers;

use app\models\CalendrierModel;
use app\models\DashboardModel;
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
		$defaultStart = $now->modify('-29 days')->setTime(0, 0);
		$defaultEnd = $now->setTime(0, 0);
		$start = $defaultStart;
		$end = $defaultEnd;
		$error = null;
		$query = $this->app->request()->query->getData();
		if (array_key_exists('debut', $query) || array_key_exists('fin', $query)) {
			$startInput = $query['debut'] ?? null;
			$endInput = $query['fin'] ?? null;
			$start = $this->parseDate($startInput);
			$end = $this->parseDate($endInput);
			if ($start === null || $end === null || $start > $end || $start->diff($end)->days > 365) {
				$error = 'Choisissez une période valide, de 1 à 366 jours.';
				$start = $defaultStart;
				$end = $defaultEnd;
				$this->app->response()->status(400);
			}
		}

		$rangeStart = $start->setTime(0, 0);
		$rangeEnd = $end->modify('+1 day')->setTime(0, 0);
		$ownerId = $user['role'] === 'utilisateur' ? (int) $user['id'] : null;
		$dashboard = new DashboardModel($this->app->db());
		$summary = $dashboard->summary(
			$rangeStart->format('Y-m-d H:i:s'),
			$rangeEnd->format('Y-m-d H:i:s'),
			$ownerId
		);
		$revenueByDay = $dashboard->revenueByDay(
			$rangeStart->format('Y-m-d H:i:s'),
			$rangeEnd->format('Y-m-d H:i:s'),
			$ownerId
		);
		$chart = [];
		$revenueValues = array_values($revenueByDay);
		$maxRevenue = (int) max(array_merge([1], $revenueValues));
		for ($day = $rangeStart; $day < $rangeEnd; $day = $day->modify('+1 day')) {
			$date = $day->format('Y-m-d');
			$amount = $revenueByDay[$date] ?? 0;
			$chart[] = [
				'date' => $date,
				'label' => $day->format('d/m'),
				'revenue' => $amount,
				'height' => $amount === 0 ? 0 : max(4, (int) round($amount / $maxRevenue * 100)),
			];
		}

		$upcomingTrips = (new CalendrierModel($this->app->db()))->upcomingBetween(
			$now->format('Y-m-d H:i:s'),
			$now->modify('+30 days')->format('Y-m-d H:i:s')
		);
		$roleLabels = $user['language'] === 'en'
			? ['utilisateur' => 'User', 'gestionnaire' => 'Manager', 'administrateur' => 'Administrator']
			: ['utilisateur' => 'Utilisateur', 'gestionnaire' => 'Gestionnaire', 'administrateur' => 'Administrateur'];
		$alerts = $dashboard->alerts(
			$now->format('Y-m-d H:i:s'),
			$now->modify('+30 days')->format('Y-m-d H:i:s'),
			$now->modify('-24 hours')->format('Y-m-d H:i:s'),
			$ownerId
		);
		foreach ($upcomingTrips as &$trip) {
			$trip['display_date'] = (new \DateTimeImmutable($trip['date_depart']))->format('d/m/Y H:i');
		}
		unset($trip);

		$this->app->render('accueil/index', [
			'user' => $user,
			'dashboard' => true,
			'roleLabel' => $roleLabels[$user['role']] ?? ($user['language'] === 'en' ? 'User' : 'Utilisateur'),
			'todayLabel' => $user['language'] === 'en' ? $now->format('M d, Y') : $now->format('d/m/Y'),
			'stats' => [
				'departures' => $summary['departures'],
				'revenue' => $summary['revenue'],
				'pending_reservations' => $summary['pending_reservations'],
				'reservations' => $summary['reservations'],
			],
			'upcomingTrips' => array_slice($upcomingTrips, 0, 5),
			'alerts' => $alerts,
			'period' => [
				'start' => $rangeStart->format('Y-m-d'),
				'end' => $end->format('Y-m-d'),
			],
			'chart' => $chart,
			'error' => $error,
		]);
	}

	private function parseDate($value): ?\DateTimeImmutable
	{
		if (!is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
			return null;
		}
		$date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
		$errors = \DateTimeImmutable::getLastErrors();
		if (
			$date === false
			|| ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
			|| $date->format('Y-m-d') !== $value
		) {
			return null;
		}

		return $date;
	}
}
