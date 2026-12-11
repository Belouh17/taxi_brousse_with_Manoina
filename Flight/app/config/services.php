<?php

use flight\Engine;
use flight\database\PdoWrapper;
use flight\debug\database\PdoQueryCapture;
use flight\debug\tracy\TracyExtensionLoader;
use Tracy\Debugger;

/*********************************************
 *         FlightPHP Service Setup           *
 *********************************************
 * This file registers services and integrations
 * for your FlightPHP application. Edit as needed.
 *
 * @var array  $config  From config.php
 * @var Engine $app     FlightPHP app instance
 **********************************************/



/*********************************************
 *           Session Service Setup           *
 *********************************************
 * To enable sessions in FlightPHP, register the session service.
 * Docs: https://docs.flightphp.com/awesome-plugins/session
 *
 * Example:
 *   $app->register('session', \flight\Session::class, [
 *       [
 *           'prefix' 		=> 'flight_session_', 	  // Prefix for the session cookie
 *           'save_path'    => 'path/to/my/sessions', // Path to save session files
 *           // ...other options...
 *       ]
 *   ]);
 *
 * For advanced options, see the plugin documentation above.
 **********************************************/

/*********************************************
 *           Tracy Debugger Setup            *
 *********************************************
 * Tracy is a powerful error handler and debugger for PHP.
 * Docs: https://tracy.nette.org/
 *
 * Key Tracy configuration options:
 *   - Debugger::enable([mode], [ip]);
 *       - mode: Debugger::Development or Debugger::Production
 *       - ip: restrict debug bar to specific IP(s)
 *   - Debugger::$logDirectory: where error logs are stored
 *   - Debugger::$strictMode: show all errors (true/E_ALL), or filter out deprecated notices
 *   - Debugger::$showBar: show/hide debug bar (auto-detected, can be forced)
 *   - Debugger::$maxLen: max length of dumped variables
 *   - Debugger::$maxDepth: max depth of dumped structures
 *   - Debugger::$editor: configure clickable file links (see docs)
 *   - Debugger::$email: send error notifications to email
 *
 * Example Tracy setups:
 *   Debugger::enable(); // Auto-detects environment
 *   Debugger::enable(Debugger::Development); // Explicitly set environment
 *   Debugger::enable('23.75.345.200'); // Restrict debug bar to specific IPs
 *
 * For more options, see https://tracy.nette.org/en/configuration
 **********************************************/
Debugger::enable(); // Auto-detects environment
// Debugger::enable(Debugger::Development); // Explicitly set environment
// Debugger::enable('23.75.345.200'); // Restrict debug bar to specific IPs
Debugger::$logDirectory = __DIR__ . $ds . '..' . $ds . 'log'; // Log directory
Debugger::$strictMode = true; // Show all errors (set to E_ALL & ~E_DEPRECATED for less noise)
// Debugger::$maxLen = 1000; // Max length of dumped variables (default: 150)
// Debugger::$maxDepth = 5; // Max depth of dumped structures (default: 3)
// Debugger::$editor = 'vscode'; // Enable clickable file links in debug bar
// Debugger::$email = 'your@email.com'; // Send error notifications
if (Debugger::$showBar === true && php_sapi_name() !== 'cli') {
	(new TracyExtensionLoader($app)); // Load FlightPHP Tracy extensions
}

/**********************************************
 *           Database Service Setup           *
 **********************************************/
$database = $config['database'] ?? [];
$initializeSqliteSchema = false;
if (!empty($database['host']) && !empty($database['dbname'])) {
	$dsn = 'mysql:host=' . $database['host'] . ';dbname=' . $database['dbname'] . ';charset=utf8mb4';
} else {
	$filePath = $database['file_path'] ?? (__DIR__ . $ds . '..' . $ds . 'database.sqlite');
	$dsn = 'sqlite:' . $filePath;
	$initializeSqliteSchema = !is_file($filePath);
}

$pdoClass = Debugger::$showBar === true ? PdoQueryCapture::class : PdoWrapper::class;
$app->register('db', $pdoClass, [
	$dsn,
	$database['user'] ?? null,
	$database['password'] ?? null,
]);
if (strpos($dsn, 'sqlite:') === 0) {
	$app->db()->exec('PRAGMA foreign_keys = ON');
	if ($initializeSqliteSchema) {
		$schemaPath = __DIR__ . $ds . '..' . $ds . '..' . $ds . 'schema.sql';
		$schema = file_get_contents($schemaPath);
		if ($schema === false) {
			throw new RuntimeException('Unable to read the SQLite schema at ' . $schemaPath);
		}
		$app->db()->exec($schema);
	}
	$app->db()->exec(
		'CREATE TABLE IF NOT EXISTS user_preference (
			utilisateur_id INTEGER PRIMARY KEY,
			language TEXT NOT NULL DEFAULT \'fr\' CHECK (language IN (\'fr\', \'en\')),
			notifications_enabled INTEGER NOT NULL DEFAULT 1 CHECK (notifications_enabled IN (0, 1)),
			FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE CASCADE
		)'
	);
	$hasSubmissionKey = (int) $app->db()->fetchField(
		'SELECT COUNT(*) FROM pragma_table_info(\'reservation\') WHERE name = ?',
		['submission_key']
	) > 0;
	if (!$hasSubmissionKey) {
		$app->db()->exec('ALTER TABLE reservation ADD COLUMN submission_key TEXT');
	}
	$app->db()->exec(
		'CREATE UNIQUE INDEX IF NOT EXISTS ux_reservation_submission_key
		ON reservation (submission_key)'
	);
}

/**********************************************
 *         Third-Party Integrations           *
 **********************************************/
// Google OAuth Example:
// $app->register('google_oauth', Google_Client::class, [ $config['google_oauth'] ]);

// Redis Example:
// $app->register('redis', Redis::class, [ $config['redis']['host'], $config['redis']['port'] ]);

// Add more service registrations below as needed
