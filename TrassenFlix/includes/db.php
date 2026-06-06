<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/webhook.php';

ini_set('display_errors', DEBUG_MODE ? 1 : 0);
error_reporting(DEBUG_MODE ? E_ALL : 0);

$dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (\PDOException $e) {
    if (DEBUG_MODE) {
        die('Datenbank-Verbindungsfehler: ' . $e->getMessage());
    } else {
        die('Datenbankverbindung fehlgeschlagen. Bitte Administrator kontaktieren.');
    }
}

function getSettings(PDO $pdo): array {
    static $cache = null;
    if ($cache !== null) return $cache;
    try {
        $cache = $pdo->query("SELECT setting_key, setting_value FROM settings")->fetchAll(PDO::FETCH_KEY_PAIR);
    } catch (\Exception $e) {
        $cache = [];
    }
    return $cache;
}

/**
 * Returns true when the Railsky integration is active (admin token configured).
 * When active, master data (companies, routes, locations) must not be edited
 * manually — Railsky is the leading source and pushes via the admin API.
 */
function isRailskyActive(PDO $pdo): bool {
    $settings = getSettings($pdo);
    return !empty($settings['railsky_admin_token']);
}

/**
 * Returns the allowed options for a select/radio/combobox field for the given user.
 * Resolution order: user-specific → company-wide → null (= no filter, all options shown).
 *
 * @return string[]|null  Array of allowed option strings, or null if no filter is configured.
 */
function getFieldOptionFilter(PDO $pdo, int $fieldId, int $userId, int $companyId): ?array
{
    if ($userId) {
        $stmt = $pdo->prepare(
            "SELECT allowed_options FROM field_option_filters WHERE form_field_id = ? AND user_id = ? LIMIT 1"
        );
        $stmt->execute([$fieldId, $userId]);
        $raw = $stmt->fetchColumn();
        if ($raw !== false) {
            $opts = json_decode($raw, true);
            return is_array($opts) ? $opts : null;
        }
    }
    if ($companyId) {
        $stmt = $pdo->prepare(
            "SELECT allowed_options FROM field_option_filters WHERE form_field_id = ? AND company_id = ? AND user_id IS NULL LIMIT 1"
        );
        $stmt->execute([$fieldId, $companyId]);
        $raw = $stmt->fetchColumn();
        if ($raw !== false) {
            $opts = json_decode($raw, true);
            return is_array($opts) ? $opts : null;
        }
    }
    return null;
}

/**
 * Applies a field option filter to a list of options.
 * Returns the original array if no filter is configured.
 *
 * @param string[]      $allOptions   All options defined on the form field.
 * @param string[]|null $filter       Result of getFieldOptionFilter(); null = no filter.
 * @return string[]
 */
function applyFieldOptionFilter(array $allOptions, ?array $filter): array
{
    if ($filter === null) return $allOptions;
    return array_values(array_filter($allOptions, fn($o) => in_array($o, $filter, true)));
}

/**
 * Renders an info banner shown when Railsky integration locks master data editing.
 */
function railskyLockedBanner(): string {
    return '<div class="alert alert-info d-flex align-items-center gap-2 mb-4" role="alert">
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" class="bi bi-lock-fill flex-shrink-0" viewBox="0 0 16 16">
            <path d="M8 1a2 2 0 0 1 2 2v4H6V3a2 2 0 0 1 2-2m3 6V3a3 3 0 0 0-6 0v4a2 2 0 0 0-2 2v5a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2"/>
        </svg>
        <div>
            <strong>Railsky-Integration aktiv</strong> &mdash;
            Stammdaten werden von Railsky verwaltet und können hier nicht bearbeitet werden.
            Änderungen nehmen Sie in Railsky vor; diese werden automatisch synchronisiert.
        </div>
    </div>';
}
