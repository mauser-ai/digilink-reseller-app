<?php

require_once __DIR__ . '/classi_Teamleader.php';

if (!class_exists('app_ResellerLogic')) {
class app_ResellerLogic
{
    private $mydb;

    public function __construct($mydb)
    {
        $this->mydb = $mydb;
        $this->ensureSchema();
    }

    private function ensureSchema()
    {
        $this->ensureTable('reseller_invoice_batches', "CREATE TABLE reseller_invoice_batches (
            id INT(11) NOT NULL AUTO_INCREMENT,
            reseller_id INT(11) NOT NULL,
            month_key VARCHAR(7) NOT NULL,
            invoice_number VARCHAR(100) NULL DEFAULT NULL,
            total_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            total_lines INT(11) NOT NULL DEFAULT 0,
            status VARCHAR(30) NOT NULL DEFAULT 'draft',
            notes TEXT NULL,
            created_by INT(11) NULL DEFAULT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->ensureTable('reseller_invoice_batch_lines', "CREATE TABLE reseller_invoice_batch_lines (
            id INT(11) NOT NULL AUTO_INCREMENT,
            batch_id INT(11) NOT NULL,
            source_type VARCHAR(30) NOT NULL,
            source_id INT(11) NOT NULL,
            ddt_code VARCHAR(100) NULL DEFAULT NULL,
            description TEXT NULL,
            amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->ensureColumn('gestione_cards', '_rivenditore', "ALTER TABLE gestione_cards ADD COLUMN _rivenditore INT(11) NULL DEFAULT NULL");
        $this->ensureColumn('gestione_cards', 'unlock_code', "ALTER TABLE gestione_cards ADD COLUMN unlock_code VARCHAR(20) NULL DEFAULT NULL");
        $this->ensureColumn('gestione_cards', 'reseller_unlock_pending', "ALTER TABLE gestione_cards ADD COLUMN reseller_unlock_pending TINYINT(1) NOT NULL DEFAULT 0");
        $this->ensureColumn('gestione_cards', 'reseller_supply_reference', "ALTER TABLE gestione_cards ADD COLUMN reseller_supply_reference VARCHAR(100) NULL DEFAULT NULL");
        $this->ensureColumn('gestione_cards', 'reseller_supply_ddt_code', "ALTER TABLE gestione_cards ADD COLUMN reseller_supply_ddt_code VARCHAR(100) NULL DEFAULT NULL");
        $this->ensureColumn('gestione_cards', 'reseller_supply_delivery_type', "ALTER TABLE gestione_cards ADD COLUMN reseller_supply_delivery_type VARCHAR(20) NULL DEFAULT NULL");
        $this->ensureColumn('gestione_cards', 'reseller_assigned_at', "ALTER TABLE gestione_cards ADD COLUMN reseller_assigned_at DATETIME NULL DEFAULT NULL");
        $this->ensureColumn('reseller_order_groups', 'unlock_code', "ALTER TABLE reseller_order_groups ADD COLUMN unlock_code VARCHAR(20) NULL DEFAULT NULL");
        $this->ensureColumn('reseller_order_groups', 'invoice_batch_id', "ALTER TABLE reseller_order_groups ADD COLUMN invoice_batch_id INT(11) NULL DEFAULT NULL");
        $this->ensureColumn('reseller_order_groups', 'legacy_order_id', "ALTER TABLE reseller_order_groups ADD COLUMN legacy_order_id INT(11) NULL DEFAULT NULL");
        $this->ensureColumn('reseller_order_groups', 'teamleader_invoice_month_id', "ALTER TABLE reseller_order_groups ADD COLUMN teamleader_invoice_month_id INT(11) NULL DEFAULT NULL");
        $this->ensureColumn('reseller_order_groups', 'teamleader_sync_status', "ALTER TABLE reseller_order_groups ADD COLUMN teamleader_sync_status VARCHAR(20) NULL DEFAULT NULL");
        $this->ensureColumn('reseller_order_groups', 'teamleader_sync_error', "ALTER TABLE reseller_order_groups ADD COLUMN teamleader_sync_error TEXT NULL");
        $this->ensureColumn('reseller_order_groups', 'teamleader_sync_at', "ALTER TABLE reseller_order_groups ADD COLUMN teamleader_sync_at DATETIME NULL DEFAULT NULL");
        $this->ensureColumn('reseller_neutral_stock_movements', 'ddt_code', "ALTER TABLE reseller_neutral_stock_movements ADD COLUMN ddt_code VARCHAR(100) NULL DEFAULT NULL");
        $this->ensureColumn('reseller_neutral_stock_movements', 'delivery_type', "ALTER TABLE reseller_neutral_stock_movements ADD COLUMN delivery_type VARCHAR(20) NOT NULL DEFAULT 'shipment'");
        $this->ensureColumn('reseller_neutral_stock_movements', 'invoice_batch_id', "ALTER TABLE reseller_neutral_stock_movements ADD COLUMN invoice_batch_id INT(11) NULL DEFAULT NULL");
        $this->ensureColumn('ordini', '_ordine_reseller_group', "ALTER TABLE ordini ADD COLUMN _ordine_reseller_group INT(11) NULL DEFAULT NULL");
        $this->ensureTable('reseller_teamleader_invoices', "CREATE TABLE reseller_teamleader_invoices (
            id INT(11) NOT NULL AUTO_INCREMENT,
            reseller_id INT(11) NOT NULL,
            month_key VARCHAR(7) NOT NULL,
            teamleader_invoice_id VARCHAR(100) NULL DEFAULT NULL,
            teamleader_company_id VARCHAR(100) NULL DEFAULT NULL,
            status VARCHAR(30) NOT NULL DEFAULT 'draft',
            invoice_date DATE NULL DEFAULT NULL,
            due_date DATE NULL DEFAULT NULL,
            last_error TEXT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY reseller_month (reseller_id, month_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->ensureTable('teamleader_tokens', "CREATE TABLE teamleader_tokens (
            id INT(11) NOT NULL AUTO_INCREMENT,
            access_token TEXT NULL,
            refresh_token TEXT NULL,
            token_type VARCHAR(50) NULL DEFAULT NULL,
            expires_at DATETIME NULL DEFAULT NULL,
            scope TEXT NULL,
            last_error TEXT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    private function monthKey($date = null)
    {
        return $date ? date('Y-m', strtotime($date)) : date('Y-m');
    }

    private function esc($value)
    {
        return $this->mydb->escape((string) $value);
    }

    private function normalizeCardIdentifier($value)
    {
        $raw = trim((string) $value);
        if ($raw === '') {
            return '';
        }

        if (filter_var($raw, FILTER_VALIDATE_URL)) {
            $path = trim((string) parse_url($raw, PHP_URL_PATH), '/');
            if ($path !== '') {
                $segments = explode('/', $path);
                $candidate = trim((string) end($segments));
                if ($candidate !== '') {
                    return $candidate;
                }
            }
        }

        $raw = preg_replace('/\?.*$/', '', $raw);
        $raw = preg_replace('/#.*$/', '', $raw);
        $raw = trim((string) $raw, '/');
        if (strpos($raw, '/') !== false) {
            $segments = explode('/', $raw);
            $raw = trim((string) end($segments));
        }

        return $raw;
    }

    private function hasColumn($table, $column)
    {
        $table = preg_replace('/[^a-zA-Z0-9_]+/', '', (string) $table);
        $column = preg_replace('/[^a-zA-Z0-9_]+/', '', (string) $column);
        if ($table === '' || $column === '') {
            return false;
        }

        return $this->mydb->num_rows("SHOW COLUMNS FROM {$table} LIKE '{$column}'") > 0;
    }

    private function hasTable($table)
    {
        $table = preg_replace('/[^a-zA-Z0-9_]+/', '', (string) $table);
        if ($table === '') {
            return false;
        }

        return $this->mydb->num_rows("SHOW TABLES LIKE '{$table}'") > 0;
    }

    private function ensureColumn($table, $column, $sql)
    {
        if (!$this->hasTable($table) || $this->hasColumn($table, $column)) {
            return;
        }

        $this->mydb->query($sql);
    }

    private function ensureTable($table, $sql)
    {
        if ($this->hasTable($table)) {
            return;
        }

        $this->mydb->query($sql);
    }

    private function getLowStockThreshold()
    {
        return 10;
    }

    private function getAdminNotificationEmail()
    {
        return 'info@digilink.cards';
    }

    private function validCardTypes()
    {
        return array('neutral', 'logo', 'custom');
    }

    private function generateRequestCode()
    {
        return 'RQR' . date('YmdHis') . strtoupper(substr(md5(uniqid((string) rand(), true)), 0, 4));
    }

    private function normalizePublicSlug($value)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }

        if (function_exists('iconv')) {
            $normalized = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
            if ($normalized !== false) {
                $value = $normalized;
            }
        }

        $value = strtolower($value);
        $value = preg_replace('/[^a-z0-9]+/', '-', $value);
        $value = trim((string) $value, '-');
        $value = preg_replace('/-+/', '-', $value);

        return substr((string) $value, 0, 150);
    }

    private function getNeutralResellerColumn()
    {
        return $this->hasColumn('gestione_cards', '_rivenditore') ? '_rivenditore' : '_utente';
    }

    private function getNeutralAssignedCondition($resellerId)
    {
        $resellerId = (int) $resellerId;
        $conditions = array();
        if ($this->hasColumn('gestione_cards', '_rivenditore')) {
            $conditions[] = "_rivenditore = '$resellerId'";
        }
        $conditions[] = "_utente = '$resellerId'";
        return '(' . implode(' OR ', $conditions) . ')';
    }

    private function getNeutralUnassignedCondition()
    {
        $conditions = array();
        if ($this->hasColumn('gestione_cards', '_rivenditore')) {
            $conditions[] = "(_rivenditore IS NULL OR _rivenditore = '' OR _rivenditore = '0')";
        }
        $conditions[] = "(_utente IS NULL OR _utente = '' OR _utente = '0' OR _utente = '538')";
        return '(' . implode(' AND ', $conditions) . ')';
    }

    private function getNeutralAssignmentUpdateSql($resellerId)
    {
        $resellerId = (int) $resellerId;
        $parts = array();
        if ($this->hasColumn('gestione_cards', '_rivenditore')) {
            $parts[] = "_rivenditore = '$resellerId'";
        }
        if ($this->hasColumn('gestione_cards', '_utente')) {
            $parts[] = "_utente = '$resellerId'";
        }
        return implode(', ', $parts);
    }

    private function getNeutralResellerAvailableCondition($resellerId)
    {
        $assignedCondition = $this->getNeutralAssignedCondition($resellerId);
        return "$assignedCondition
              AND _card = 1
              AND firstTap_Gweb = '0'
              AND (_utente_associato IS NULL OR _utente_associato = '0')";
    }

    private function getResellerInfo($resellerId)
    {
        $resellerId = (int) $resellerId;
        $rows = $this->mydb->get_results("SELECT * FROM utenti WHERE id = '$resellerId' LIMIT 1");
        if (count($rows) === 0) {
            return array();
        }
        return $rows[0];
    }

    private function hasPhysicalFulfillment($logoQty, $customQty)
    {
        return ((int) $logoQty + (int) $customQty) > 0;
    }

    private function normalizeShippingAddress($shipping)
    {
        if (!is_array($shipping)) {
            return array();
        }

        return array(
            'name' => trim((string) ($shipping['name'] ?? '')),
            'surname' => trim((string) ($shipping['surname'] ?? '')),
            'phone' => trim((string) ($shipping['phone'] ?? '')),
            'address' => trim((string) ($shipping['address'] ?? '')),
            'city' => trim((string) ($shipping['city'] ?? '')),
            'province' => trim((string) ($shipping['province'] ?? '')),
            'zip' => trim((string) ($shipping['zip'] ?? '')),
            'country' => trim((string) ($shipping['country'] ?? 'Italia')),
            'carrier_id' => trim((string) ($shipping['carrier_id'] ?? '')),
            'carrier_name' => trim((string) ($shipping['carrier_name'] ?? '')),
            'carrier_logo' => trim((string) ($shipping['carrier_logo'] ?? '')),
            'carrier_service' => trim((string) ($shipping['carrier_service'] ?? '')),
            'carrier_eta' => trim((string) ($shipping['carrier_eta'] ?? '')),
            'carrier_price' => (float) ($shipping['carrier_price'] ?? 0)
        );
    }

    private function isShippingAddressComplete($shipping)
    {
        foreach (array('name', 'surname', 'address', 'city', 'province', 'zip', 'country') as $field) {
            if (empty($shipping[$field])) {
                return false;
            }
        }
        return true;
    }

    private function getShippingPriceFromAddress($shipping)
    {
        return max(0.0, (float) ($shipping['carrier_price'] ?? 0));
    }

    private function getCarrierIdFromAddress($shipping)
    {
        return (string) ($shipping['carrier_id'] ?? '');
    }

    private function getTeamleaderClient()
    {
        return new app_Teamleader($this->getTeamleaderAccessToken(), TEAMLEADER_API_URL);
    }

    private function getTeamleaderAccessToken()
    {
        $bridgeToken = $this->getBridgeTeamleaderAccessToken();
        if ($bridgeToken !== '') {
            return $bridgeToken;
        }

        $tokenRow = $this->getTeamleaderTokenRow();
        if (!empty($tokenRow['refresh_token'])) {
            $expiresAt = trim((string) ($tokenRow['expires_at'] ?? ''));
            $shouldRefresh = true;
            if ($expiresAt !== '') {
                $expiresTs = strtotime($expiresAt);
                if ($expiresTs !== false && $expiresTs > (time() + 300)) {
                    $shouldRefresh = false;
                }
            }

            if ($shouldRefresh) {
                $refresh = $this->refreshTeamleaderAccessToken((string) $tokenRow['refresh_token']);
                if (!empty($refresh['success'])) {
                    $tokenRow = $this->getTeamleaderTokenRow();
                }
            }
        }

        $dbToken = trim((string) ($tokenRow['access_token'] ?? ''));
        if ($dbToken !== '') {
            return $dbToken;
        }
        return (string) TEAMLEADER_API_TOKEN;
    }

    private function getBridgeTeamleaderAccessToken()
    {
        if (!defined('TEAMLEADER_BRIDGE_DB_HOST') || !defined('TEAMLEADER_BRIDGE_DB_NAME') || !defined('TEAMLEADER_BRIDGE_DB_USER') || !defined('TEAMLEADER_BRIDGE_DB_PASS')) {
            return '';
        }

        try {
            mysqli_report(MYSQLI_REPORT_OFF);
            $mysqli = new mysqli(
                (string) TEAMLEADER_BRIDGE_DB_HOST,
                (string) TEAMLEADER_BRIDGE_DB_USER,
                (string) TEAMLEADER_BRIDGE_DB_PASS,
                (string) TEAMLEADER_BRIDGE_DB_NAME
            );
        } catch (Throwable $e) {
            $this->logTeamleader('bridge_db_connect_failed', array(
                'error' => $e->getMessage()
            ));
            mysqli_report(MYSQLI_REPORT_STRICT);
            return '';
        }
        mysqli_report(MYSQLI_REPORT_STRICT);

        if ($mysqli->connect_errno) {
            $this->logTeamleader('bridge_db_connect_failed', array(
                'error' => $mysqli->connect_error
            ));
            return '';
        }

        $mysqli->set_charset('utf8');
        $result = $mysqli->query("SELECT access_token FROM teamleader_tokens WHERE id = 1 LIMIT 1");
        if (!$result) {
            $this->logTeamleader('bridge_db_query_failed', array(
                'error' => $mysqli->error
            ));
            $mysqli->close();
            return '';
        }

        $row = $result->fetch_assoc();
        $result->free();
        $mysqli->close();

        return trim((string) ($row['access_token'] ?? ''));
    }

    private function getTeamleaderTokenRow()
    {
        if (!$this->hasTable('teamleader_tokens')) {
            return array();
        }

        $rows = $this->mydb->get_results("SELECT *
            FROM teamleader_tokens
            WHERE id = '1'
            LIMIT 1");

        return count($rows) > 0 ? $rows[0] : array();
    }

    private function saveTeamleaderTokenRow($payload, $lastError = '')
    {
        if (!$this->hasTable('teamleader_tokens')) {
            return;
        }

        $current = $this->getTeamleaderTokenRow();
        $accessToken = $this->esc((string) ($payload['access_token'] ?? ($current['access_token'] ?? '')));
        $refreshToken = $this->esc((string) ($payload['refresh_token'] ?? ($current['refresh_token'] ?? '')));
        $tokenType = $this->esc((string) ($payload['token_type'] ?? ($current['token_type'] ?? 'Bearer')));
        $scope = $this->esc((string) ($payload['scope'] ?? ($current['scope'] ?? '')));
        $errorEsc = $this->esc((string) $lastError);

        $expiresAt = '';
        if (!empty($payload['expires_in'])) {
            $expiresAt = date('Y-m-d H:i:s', time() + max(0, (int) $payload['expires_in']));
        } elseif (!empty($current['expires_at'])) {
            $expiresAt = (string) $current['expires_at'];
        }
        $expiresAtEsc = $this->esc($expiresAt);

        if (!empty($current['id'])) {
            $rowId = (int) $current['id'];
            $this->mydb->query("UPDATE teamleader_tokens
                SET access_token = " . ($accessToken !== '' ? "'$accessToken'" : "NULL") . ",
                    refresh_token = " . ($refreshToken !== '' ? "'$refreshToken'" : "NULL") . ",
                    token_type = " . ($tokenType !== '' ? "'$tokenType'" : "NULL") . ",
                    expires_at = " . ($expiresAtEsc !== '' ? "'$expiresAtEsc'" : "NULL") . ",
                    scope = " . ($scope !== '' ? "'$scope'" : "NULL") . ",
                    last_error = " . ($errorEsc !== '' ? "'$errorEsc'" : "NULL") . "
                WHERE id = '$rowId'
                LIMIT 1");
            return;
        }

        $this->mydb->query("INSERT INTO teamleader_tokens
            (id, access_token, refresh_token, token_type, expires_at, scope, last_error)
            VALUES (
                '1',
                " . ($accessToken !== '' ? "'$accessToken'" : "NULL") . ",
                " . ($refreshToken !== '' ? "'$refreshToken'" : "NULL") . ",
                " . ($tokenType !== '' ? "'$tokenType'" : "NULL") . ",
                " . ($expiresAtEsc !== '' ? "'$expiresAtEsc'" : "NULL") . ",
                " . ($scope !== '' ? "'$scope'" : "NULL") . ",
                " . ($errorEsc !== '' ? "'$errorEsc'" : "NULL") . "
            )");
    }

    private function refreshTeamleaderAccessToken($refreshToken)
    {
        $refreshToken = trim((string) $refreshToken);
        if ($refreshToken === '') {
            return array('success' => false, 'error' => 'Refresh token Teamleader mancante.');
        }

        $client = new app_Teamleader('', TEAMLEADER_API_URL);
        $response = $client->refreshAccessToken(TL_CLIENT_ID, TL_CLIENT_SECRET, $refreshToken);
        if (empty($response['success'])) {
            $error = (string) ($response['error'] ?? 'Refresh token Teamleader fallito.');
            $this->saveTeamleaderTokenRow(array('refresh_token' => $refreshToken), $error);
            $this->logTeamleader('refresh_failed', array('error' => $error));
            return array('success' => false, 'error' => $error);
        }

        $this->saveTeamleaderTokenRow((array) ($response['data'] ?? array()), '');
        return array('success' => true);
    }

    public function getTeamleaderRedirectUri()
    {
        return APP_URL . '/app/reseller_admin/teamleader_callback.php';
    }

    public function getTeamleaderAuthorizationUrl()
    {
        $state = bin2hex(random_bytes(16));
        $_SESSION['teamleader_oauth_state'] = $state;
        $client = new app_Teamleader('', TEAMLEADER_API_URL);
        return $client->getAuthorizationUrl(TL_CLIENT_ID, $this->getTeamleaderRedirectUri(), $state);
    }

    public function handleTeamleaderAuthorizationCode($code, $state)
    {
        $code = trim((string) $code);
        $state = trim((string) $state);
        $expectedState = trim((string) ($_SESSION['teamleader_oauth_state'] ?? ''));

        if ($code === '') {
            return array('success' => false, 'error' => 'Authorization code Teamleader mancante.');
        }
        if ($expectedState === '' || !hash_equals($expectedState, $state)) {
            return array('success' => false, 'error' => 'State OAuth Teamleader non valido.');
        }

        unset($_SESSION['teamleader_oauth_state']);

        $client = new app_Teamleader('', TEAMLEADER_API_URL);
        $response = $client->exchangeAuthorizationCode(TL_CLIENT_ID, TL_CLIENT_SECRET, $code, $this->getTeamleaderRedirectUri());
        if (empty($response['success'])) {
            $error = (string) ($response['error'] ?? 'Scambio authorization code Teamleader fallito.');
            $this->saveTeamleaderTokenRow(array(), $error);
            return array('success' => false, 'error' => $error);
        }

        $this->saveTeamleaderTokenRow((array) ($response['data'] ?? array()), '');
        return array('success' => true);
    }

    public function getTeamleaderConnectionStatus()
    {
        $row = $this->getTeamleaderTokenRow();
        return array(
            'has_token' => !empty($row['access_token']) || !empty(TEAMLEADER_API_TOKEN),
            'has_refresh_token' => !empty($row['refresh_token']),
            'expires_at' => (string) ($row['expires_at'] ?? ''),
            'last_error' => (string) ($row['last_error'] ?? '')
        );
    }

    private function logTeamleader($message, $context = array())
    {
        $payload = '[reseller-teamleader] ' . trim((string) $message);
        if (!empty($context)) {
            $payload .= ' ' . json_encode($context);
        }
        error_log($payload);
    }

    private function getUserBillingAddressRow($userId)
    {
        $userId = (int) $userId;
        if ($userId <= 0 || !$this->hasTable('indirizzi')) {
            return array();
        }

        $rows = $this->mydb->get_results("SELECT *
            FROM indirizzi
            WHERE _utente = '$userId'
              AND tipo = 'Fatturazione'
            ORDER BY data_inserimento DESC
            LIMIT 1");
        if (count($rows) > 0) {
            return $rows[0];
        }

        $rows = $this->mydb->get_results("SELECT *
            FROM indirizzi
            WHERE _utente = '$userId'
              AND tipo = 'Spedizione'
            ORDER BY data_inserimento DESC
            LIMIT 1");
        return count($rows) > 0 ? $rows[0] : array();
    }

    private function getTeamleaderInvoiceMonthRow($resellerId, $monthKey)
    {
        $resellerId = (int) $resellerId;
        $monthKey = $this->esc($monthKey);
        if (!$this->hasTable('reseller_teamleader_invoices')) {
            return array();
        }

        $rows = $this->mydb->get_results("SELECT *
            FROM reseller_teamleader_invoices
            WHERE reseller_id = '$resellerId'
              AND month_key = '$monthKey'
            LIMIT 1");

        return count($rows) > 0 ? $rows[0] : array();
    }

    private function getMonthBoundaryDates($monthKey = null)
    {
        $monthKey = trim((string) ($monthKey ?: $this->monthKey()));
        $start = date('Y-m-01', strtotime($monthKey . '-01'));
        $end = date('Y-m-t', strtotime($start));
        return array(
            'start' => $start,
            'end' => $end
        );
    }

    private function getLastFridayOfMonth($monthKey = null)
    {
        $monthKey = trim((string) ($monthKey ?: $this->monthKey()));
        $lastDay = date('Y-m-t', strtotime($monthKey . '-01'));
        return date('Y-m-d', strtotime('last friday of ' . $lastDay));
    }

    private function setTeamleaderInvoiceMonthRow($resellerId, $monthKey, $values = array())
    {
        $resellerId = (int) $resellerId;
        $monthKey = $this->esc($monthKey);
        if (!$this->hasTable('reseller_teamleader_invoices')) {
            return 0;
        }

        $current = $this->getTeamleaderInvoiceMonthRow($resellerId, $monthKey);
        $invoiceId = $this->esc((string) ($values['teamleader_invoice_id'] ?? ($current['teamleader_invoice_id'] ?? '')));
        $companyId = $this->esc((string) ($values['teamleader_company_id'] ?? ($current['teamleader_company_id'] ?? '')));
        $status = $this->esc((string) ($values['status'] ?? ($current['status'] ?? 'draft')));
        $invoiceDate = $this->esc((string) ($values['invoice_date'] ?? ($current['invoice_date'] ?? date('Y-m-d'))));
        $dueDate = $this->esc((string) ($values['due_date'] ?? ($current['due_date'] ?? $this->getMonthBoundaryDates($monthKey)['end'])));
        $lastError = $this->esc((string) ($values['last_error'] ?? ($current['last_error'] ?? '')));

        if (!empty($current['id'])) {
            $rowId = (int) $current['id'];
            $this->mydb->query("UPDATE reseller_teamleader_invoices
                SET teamleader_invoice_id = '$invoiceId',
                    teamleader_company_id = '$companyId',
                    status = '$status',
                    invoice_date = " . ($invoiceDate !== '' ? "'$invoiceDate'" : "NULL") . ",
                    due_date = " . ($dueDate !== '' ? "'$dueDate'" : "NULL") . ",
                    last_error = " . ($lastError !== '' ? "'$lastError'" : "NULL") . "
                WHERE id = '$rowId'
                LIMIT 1");
            return $rowId;
        }

        $this->mydb->query("INSERT INTO reseller_teamleader_invoices
            (reseller_id, month_key, teamleader_invoice_id, teamleader_company_id, status, invoice_date, due_date, last_error)
            VALUES ('$resellerId', '$monthKey', " . ($invoiceId !== '' ? "'$invoiceId'" : "NULL") . ", " . ($companyId !== '' ? "'$companyId'" : "NULL") . ", '$status', " . ($invoiceDate !== '' ? "'$invoiceDate'" : "NULL") . ", " . ($dueDate !== '' ? "'$dueDate'" : "NULL") . ", " . ($lastError !== '' ? "'$lastError'" : "NULL") . ")");
        return (int) $this->mydb->lastid();
    }

    private function extractTeamleaderPrimaryId($payload)
    {
        if (!is_array($payload)) {
            return '';
        }

        $candidates = array(
            $payload['data']['id'] ?? '',
            $payload['id'] ?? '',
            $payload['data']['invoice']['id'] ?? '',
            $payload['invoice']['id'] ?? '',
            $payload['data']['company']['id'] ?? '',
            $payload['company']['id'] ?? ''
        );

        foreach ($candidates as $candidate) {
            $candidate = trim((string) $candidate);
            if ($candidate !== '') {
                return $candidate;
            }
        }

        return '';
    }

    private function normalizeVat($value)
    {
        return preg_replace('/[^A-Z0-9]+/', '', strtoupper(trim((string) $value)));
    }

    private function normalizeCountryCode($value)
    {
        $value = strtoupper(trim((string) $value));
        if ($value === '' || $value === 'ITALIA') {
            return 'IT';
        }
        return substr($value, 0, 2);
    }

    private function resolveCityLabel($value)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }
        if (!ctype_digit($value) || !$this->hasTable('comuni')) {
            return $value;
        }
        $rows = $this->mydb->get_results("SELECT nome FROM comuni WHERE id = '" . (int) $value . "' LIMIT 1");
        return count($rows) > 0 ? trim((string) ($rows[0]['nome'] ?? $value)) : $value;
    }

    private function resolveProvinceLabel($value)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }
        if (!ctype_digit($value) || !$this->hasTable('province')) {
            return $value;
        }
        $rows = $this->mydb->get_results("SELECT nome FROM province WHERE id = '" . (int) $value . "' LIMIT 1");
        return count($rows) > 0 ? trim((string) ($rows[0]['nome'] ?? $value)) : $value;
    }

    private function searchTeamleaderCompany($resellerId)
    {
        $reseller = $this->getResellerInfo($resellerId);
        $vat = $this->normalizeVat($reseller['partita_iva'] ?? '');
        $name = trim((string) ($reseller['ragione_sociale'] ?? ''));
        $client = $this->getTeamleaderClient();
        $pageNumber = 1;
        $pageSize = 100;

        while (true) {
            $response = $client->post('companies.list', array(
                'page' => array(
                    'size' => $pageSize,
                    'number' => $pageNumber
                )
            ));

            if (empty($response['success'])) {
                return array('success' => false, 'error' => (string) ($response['error'] ?? 'companies.list fallita.'));
            }

            $items = $response['data']['data'] ?? $response['data'] ?? array();
            if (!is_array($items)) {
                $items = array();
            }

            foreach ($items as $item) {
                if (!is_array($item)) {
                    continue;
                }

                $itemVat = $this->normalizeVat($item['vat_number'] ?? ($item['enterprise_number'] ?? ''));
                $itemName = trim((string) ($item['name'] ?? ''));
                if ($vat !== '' && $itemVat !== '' && $vat === $itemVat) {
                    return array('success' => true, 'company_id' => (string) ($item['id'] ?? ''));
                }
                if ($name !== '' && $itemName !== '' && strtolower($name) === strtolower($itemName)) {
                    return array('success' => true, 'company_id' => (string) ($item['id'] ?? ''));
                }
            }

            if (count($items) < $pageSize) {
                break;
            }

            $pageNumber++;
            if ($pageNumber > 20) {
                break;
            }
        }

        return array('success' => true, 'company_id' => '');
    }

    private function createTeamleaderCompany($resellerId)
    {
        $reseller = $this->getResellerInfo($resellerId);
        $billing = $this->getUserBillingAddressRow($resellerId);
        $client = $this->getTeamleaderClient();

        $payload = array(
            'name' => trim((string) (($reseller['ragione_sociale'] ?? '') ?: (($reseller['nome'] ?? '') . ' ' . ($reseller['cognome'] ?? '')))),
            'vat_number' => trim((string) ($reseller['partita_iva'] ?? '')),
            'emails' => !empty($reseller['email']) ? array(
                array(
                    'type' => 'primary',
                    'email' => trim((string) $reseller['email'])
                )
            ) : array(),
            'telephones' => !empty($reseller['telefono']) ? array(
                array(
                    'type' => 'phone',
                    'number' => trim((string) (($reseller['prefisso_telefono'] ?? '') . ' ' . ($reseller['telefono'] ?? '')))
                )
            ) : array(),
            'addresses' => !empty($billing) ? array(
                array(
                    'type' => 'invoicing',
                    'address' => array(
                        'line_1' => trim((string) ($billing['via'] ?? '')),
                        'postal_code' => trim((string) ($billing['cap'] ?? '')),
                        'city' => $this->resolveCityLabel($billing['citta'] ?? ''),
                        'country' => $this->normalizeCountryCode($billing['stato'] ?? 'IT')
                    )
                )
            ) : array()
        );

        $response = $client->post('companies.add', $payload);
        if (empty($response['success'])) {
            return array('success' => false, 'error' => (string) ($response['error'] ?? 'companies.add fallita.'));
        }

        return array(
            'success' => true,
            'company_id' => $this->extractTeamleaderPrimaryId($response['data'] ?? array())
        );
    }

    private function ensureTeamleaderCompanyId($resellerId, $monthRow = array())
    {
        $companyId = trim((string) ($monthRow['teamleader_company_id'] ?? ''));
        if ($companyId !== '') {
            return array('success' => true, 'company_id' => $companyId);
        }

        $search = $this->searchTeamleaderCompany($resellerId);
        if (!empty($search['success']) && !empty($search['company_id'])) {
            return array('success' => true, 'company_id' => (string) $search['company_id']);
        }
        if (empty($search['success'])) {
            return $search;
        }

        return $this->createTeamleaderCompany($resellerId);
    }

    private function getTeamleaderInvoiceLineEntries($resellerId, $monthKey)
    {
        $rows = $this->listOrders($resellerId, $monthKey);
        $entries = array();

        foreach ($rows as $row) {
            $entries = array_merge($entries, $this->buildTeamleaderEntriesForOrderRow($resellerId, $row));
        }

        return $entries;
    }

    private function buildTeamleaderEntriesForOrderRow($resellerId, $row)
    {
        $entries = array();
        $resellerId = (int) $resellerId;
        $groupId = (int) ($row['id'] ?? 0);
        $orderCode = trim((string) ($row['order_code'] ?? ''));
        $legacyOrderId = (int) ($row['legacy_order_id'] ?? 0);

        $neutralQty = max(0, (int) ($row['neutral_qty'] ?? 0));
        $logoQty = max(0, (int) ($row['logo_qty'] ?? 0));
        $customQty = max(0, (int) ($row['custom_qty'] ?? 0));
        $shippingAmount = round((float) ($row['shipping_amount'] ?? 0), 2);
        $grossTotal = round((float) ($row['gross_total'] ?? 0), 2);
        $discountAmount = round((float) ($row['discount_amount'] ?? 0), 2);
        $neutralGross = round($neutralQty * (float) ($row['neutral_unit_price'] ?? 0), 2);
        $logoCustomGross = round(($logoQty * (float) ($row['logo_unit_price'] ?? 0)) + ($customQty * (float) ($row['custom_unit_price'] ?? 0)), 2);

        $neutralDiscount = 0.0;
        if ($grossTotal > 0 && $neutralGross > 0) {
            $neutralDiscount = round($discountAmount * ($neutralGross / $grossTotal), 2);
        }
        $logoCustomDiscount = round($discountAmount - $neutralDiscount, 2);
        $neutralNetTotal = round(max(0, $neutralGross - $neutralDiscount), 2);
        $logoCustomNetTotal = round(max(0, $logoCustomGross - $logoCustomDiscount) + $shippingAmount, 2);

        if ($neutralQty > 0) {
            $neutralGroups = $this->mydb->get_results("SELECT
                    COALESCE(NULLIF(reseller_supply_ddt_code, ''), '') AS ddt_code,
                    COALESCE(NULLIF(reseller_supply_delivery_type, ''), 'shipment') AS delivery_type,
                    COALESCE(NULLIF(reseller_supply_reference, ''), '') AS supply_reference,
                    COUNT(id) AS qty
                FROM gestione_cards
                WHERE _card = 1
                  AND " . $this->getNeutralAssignedCondition($resellerId) . "
                  AND _ordine = '" . $this->esc((string) $legacyOrderId) . "'
                GROUP BY reseller_supply_ddt_code, reseller_supply_delivery_type, reseller_supply_reference
                ORDER BY qty DESC");

            if (count($neutralGroups) === 0) {
                $neutralGroups = array(array(
                    'ddt_code' => '',
                    'delivery_type' => 'shipment',
                    'supply_reference' => '',
                    'qty' => $neutralQty
                ));
            }

            $remainingAmount = $neutralNetTotal;
            $remainingQty = $neutralQty;
            foreach ($neutralGroups as $index => $group) {
                $qty = max(1, (int) ($group['qty'] ?? 0));
                if ($index === count($neutralGroups) - 1 || $remainingQty <= $qty) {
                    $amount = round($remainingAmount, 2);
                } else {
                    $amount = round(($neutralNetTotal / max(1, $neutralQty)) * $qty, 2);
                }
                $remainingAmount = round($remainingAmount - $amount, 2);
                $remainingQty -= $qty;
                $ddtCode = trim((string) ($group['ddt_code'] ?? ''));
                $deliveryType = trim((string) ($group['delivery_type'] ?? 'shipment'));
                $supplyReference = strtolower(trim((string) ($group['supply_reference'] ?? '')));
                if ($supplyReference === '') {
                    $supplyReference = 'order-' . (string) $groupId . '-neutral-' . (string) $index;
                }

                $description = 'Ordine #' . $orderCode . ' - Card neutra x' . $qty;
                if ($ddtCode !== '') {
                    $description .= ' - DDT ' . $ddtCode;
                } else if ($deliveryType === 'manual') {
                    $description .= ' - DDT manuale da inserire';
                } else {
                    $description .= ' - DDT da associare';
                }

                $entries[] = array(
                    'source_key' => 'order:' . $groupId . ':neutral:' . $index,
                    'section_title' => $this->buildTeamleaderSectionTitle($orderCode, $ddtCode, $deliveryType === 'manual'),
                    'section_group_key' => ($ddtCode !== ''
                        ? 'neutral:ddt:' . strtolower($ddtCode)
                        : ('neutral:stock:' . $supplyReference)),
                    'description' => $description,
                    'amount' => max(0, $amount),
                    'ddt_code' => $ddtCode,
                    'ddt_pending' => ($ddtCode === ''),
                    'order_group_id' => $groupId
                );
            }
        }

        if (($logoQty + $customQty) > 0) {
            $legacyOrder = array();
            $packlinkRefSelect = $this->hasColumn('ordini', 'packlink_ref') ? 'packlink_ref' : "'' AS packlink_ref";
            $trackingSelect = $this->hasColumn('ordini', 'tracking') ? 'tracking' : "'' AS tracking";
            if ($legacyOrderId > 0) {
                $rows = $this->mydb->get_results("SELECT $packlinkRefSelect, $trackingSelect
                    FROM ordini
                    WHERE id = '$legacyOrderId'
                    LIMIT 1");
                $legacyOrder = count($rows) > 0 ? $rows[0] : array();
            }
            if (count($legacyOrder) === 0 && $orderCode !== '') {
                $orderCodeEsc = $this->esc($orderCode);
                $rows = $this->mydb->get_results("SELECT id, $packlinkRefSelect, $trackingSelect
                    FROM ordini
                    WHERE numero_ordine = '$orderCodeEsc'
                    ORDER BY id DESC
                    LIMIT 1");
                if (count($rows) > 0) {
                    $legacyOrder = $rows[0];
                    $legacyOrderId = (int) ($rows[0]['id'] ?? 0);
                    if ($legacyOrderId > 0 && $this->hasColumn('reseller_order_groups', 'legacy_order_id') && $groupId > 0) {
                        $this->mydb->query("UPDATE reseller_order_groups
                            SET legacy_order_id = '$legacyOrderId'
                            WHERE id = '$groupId'
                            LIMIT 1");
                    }
                }
            }

            $ddtCode = trim((string) (($legacyOrder['packlink_ref'] ?? '') ?: ($legacyOrder['tracking'] ?? '')));
            $parts = array();
            if ($logoQty > 0) {
                $parts[] = 'logo x' . $logoQty;
            }
            if ($customQty > 0) {
                $parts[] = 'personalizzata x' . $customQty;
            }

            $description = 'Ordine #' . $orderCode . ' - ' . implode(', ', $parts);
            $description .= $shippingAmount > 0 ? ' + spedizione' : '';
            $description .= $ddtCode !== '' ? ' - DDT ' . $ddtCode : ' - DDT da associare';

            $entries[] = array(
                'source_key' => 'order:' . $groupId . ':logo-custom',
                'section_title' => $this->buildTeamleaderSectionTitle($orderCode, $ddtCode, false),
                'section_group_key' => 'logo-custom:order:' . (string) max(0, $groupId),
                'description' => $description,
                'amount' => max(0, $logoCustomNetTotal),
                'ddt_code' => $ddtCode,
                'ddt_pending' => ($ddtCode === ''),
                'order_group_id' => $groupId
            );
        }

        return $entries;
    }

    private function buildTeamleaderSectionTitle($orderCode, $ddtCode = '', $manualPending = false)
    {
        $ddtCode = trim((string) $ddtCode);

        if ($ddtCode !== '') {
            return 'DDT ' . $ddtCode;
        }

        if ($manualPending) {
            return 'DDT manuale da inserire';
        }

        return 'DDT da associare';
    }

    private function getTeamleaderTaxRateId()
    {
        return 'f43e942c-1a73-031a-8240-5b0a48e9c382';
    }

    private function convertGrossToTaxExcluded($amount)
    {
        $amount = max(0, (float) $amount);
        return round($amount / 1.22, 2);
    }

    private function buildTeamleaderDraftPayload($resellerId, $monthKey, $companyId, $invoiceId = '')
    {
        $reseller = $this->getResellerInfo($resellerId);
        $monthDates = $this->getMonthBoundaryDates($monthKey);
        $entries = $this->getTeamleaderInvoiceLineEntries($resellerId, $monthKey);
        $groupedLinesMap = array();
        $groupedLineKeys = array();

        foreach ($entries as $entry) {
            $sectionTitle = trim((string) ($entry['section_title'] ?? 'Vendita reseller'));
            if ($sectionTitle === '') {
                $sectionTitle = 'Vendita reseller';
            }
            $sectionGroupKey = trim((string) ($entry['section_group_key'] ?? ''));
            if ($sectionGroupKey === '') {
                $sectionGroupKey = $sectionTitle;
            }

            if (!isset($groupedLinesMap[$sectionGroupKey])) {
                $groupedLinesMap[$sectionGroupKey] = array(
                    'section' => array(
                        'title' => $sectionTitle
                    ),
                    'line_items' => array()
                );
                $groupedLineKeys[] = $sectionGroupKey;
            }

            $groupedLinesMap[$sectionGroupKey]['line_items'][] = array(
                'quantity' => 1,
                'description' => (string) ($entry['description'] ?? ''),
                'unit_price' => array(
                    'amount' => $this->convertGrossToTaxExcluded((float) ($entry['amount'] ?? 0)),
                    'tax' => 'excluding'
                ),
                'tax_rate_id' => $this->getTeamleaderTaxRateId()
            );
        }

        $groupedLines = array();
        foreach ($groupedLineKeys as $key) {
            if (!empty($groupedLinesMap[$key]['line_items'])) {
                $groupedLines[] = $groupedLinesMap[$key];
            }
        }

        $payload = array(
            'invoicee' => array(
                'customer' => array(
                    'type' => 'company',
                    'id' => $companyId
                )
            ),
            'payment_term' => array(
                'type' => 'cash',
                'days' => 0
            ),
            'currency' => array(
                'code' => 'EUR',
                'exchange_rate' => 1
            ),
            'invoice_date' => $this->getLastFridayOfMonth($monthKey),
            'due_date' => $monthDates['end'],
            'reference' => 'DigiLink reseller ' . $monthKey . ' - ' . trim((string) (($reseller['ragione_sociale'] ?? '') ?: ('Rivenditore #' . $resellerId))),
            'grouped_lines' => $groupedLines
        );

        if ($invoiceId !== '') {
            $payload['id'] = $invoiceId;
        }

        return $payload;
    }

    private function syncTeamleaderMonthlyInvoice($resellerId, $monthKey)
    {
        $client = $this->getTeamleaderClient();
        $resellerId = (int) $resellerId;
        $monthKey = trim((string) $monthKey);

        if (!$client->isConfigured()) {
            return array('success' => false, 'error' => 'Token Teamleader non configurato.');
        }

        $entries = $this->getTeamleaderInvoiceLineEntries($resellerId, $monthKey);
        if (count($entries) === 0) {
            return array('success' => true, 'skipped' => true, 'message' => 'Nessuna voce fattura da sincronizzare.');
        }

        $monthRow = $this->getTeamleaderInvoiceMonthRow($resellerId, $monthKey);
        $company = $this->ensureTeamleaderCompanyId($resellerId, $monthRow);
        if (empty($company['success']) || empty($company['company_id'])) {
            return array('success' => false, 'error' => (string) ($company['error'] ?? 'Impossibile risolvere il cliente Teamleader.'));
        }

        $invoiceId = trim((string) ($monthRow['teamleader_invoice_id'] ?? ''));
        $payload = $this->buildTeamleaderDraftPayload($resellerId, $monthKey, (string) $company['company_id'], $invoiceId);
        $response = $invoiceId !== ''
            ? $client->post('invoices.update', $payload)
            : $client->post('invoices.draft', $payload);

        $missingInvoice = false;
        if (
            $invoiceId !== ''
            && empty($response['success'])
            && stripos((string) ($response['error'] ?? ''), 'No Invoice found for id') !== false
        ) {
            $missingInvoice = true;
        }

        if (empty($response['success']) && (int) ($response['status'] ?? 0) === 401) {
            $tokenRow = $this->getTeamleaderTokenRow();
            if (!empty($tokenRow['refresh_token'])) {
                $refresh = $this->refreshTeamleaderAccessToken((string) $tokenRow['refresh_token']);
                if (!empty($refresh['success'])) {
                    $client = $this->getTeamleaderClient();
                    $response = $invoiceId !== ''
                        ? $client->post('invoices.update', $payload)
                        : $client->post('invoices.draft', $payload);
                }
            }
        }

        if ($missingInvoice) {
            $this->logTeamleader('draft_missing_remote_recreate', array(
                'reseller_id' => $resellerId,
                'month_key' => $monthKey,
                'invoice_id' => $invoiceId
            ));

            $this->setTeamleaderInvoiceMonthRow($resellerId, $monthKey, array(
                'teamleader_invoice_id' => '',
                'teamleader_company_id' => (string) $company['company_id'],
                'status' => 'draft',
                'invoice_date' => $this->getLastFridayOfMonth($monthKey),
                'due_date' => $this->getMonthBoundaryDates($monthKey)['end'],
                'last_error' => ''
            ));

            $invoiceId = '';
            $payload = $this->buildTeamleaderDraftPayload($resellerId, $monthKey, (string) $company['company_id'], '');
            $response = $client->post('invoices.draft', $payload);
        }

        if (empty($response['success'])) {
            $this->logTeamleader('draft_sync_failed', array(
                'reseller_id' => $resellerId,
                'month_key' => $monthKey,
                'invoice_id' => $invoiceId,
                'company_id' => (string) $company['company_id'],
                'payload' => $payload,
                'response' => $response['data'] ?? array(),
                'error' => (string) ($response['error'] ?? 'Sincronizzazione fattura Teamleader non riuscita.')
            ));
            return array(
                'success' => false,
                'error' => (string) ($response['error'] ?? 'Sincronizzazione fattura Teamleader non riuscita.')
            );
        }

        $newInvoiceId = $this->extractTeamleaderPrimaryId($response['data'] ?? array());
        $rowId = $this->setTeamleaderInvoiceMonthRow($resellerId, $monthKey, array(
            'teamleader_invoice_id' => $newInvoiceId !== '' ? $newInvoiceId : $invoiceId,
            'teamleader_company_id' => (string) $company['company_id'],
            'status' => 'draft',
            'invoice_date' => $this->getLastFridayOfMonth($monthKey),
            'due_date' => $this->getMonthBoundaryDates($monthKey)['end'],
            'last_error' => ''
        ));

        if ($this->hasColumn('reseller_order_groups', 'teamleader_invoice_month_id')) {
            $invoiceMonthId = (int) $rowId;
            $this->mydb->query("UPDATE reseller_order_groups
                SET teamleader_invoice_month_id = '$invoiceMonthId',
                    teamleader_sync_status = 'synced',
                    teamleader_sync_error = NULL,
                    teamleader_sync_at = NOW()
                WHERE reseller_id = '$resellerId'
                  AND month_key = '" . $this->esc($monthKey) . "'");
        }

        return array(
            'success' => true,
            'invoice_id' => $newInvoiceId !== '' ? $newInvoiceId : $invoiceId,
            'invoice_month_id' => (int) $rowId
        );
    }

    private function markOrderGroupTeamleaderSync($orderGroupId, $status, $error = '', $invoiceMonthId = 0)
    {
        $orderGroupId = (int) $orderGroupId;
        if ($orderGroupId <= 0 || !$this->hasTable('reseller_order_groups')) {
            return;
        }

        $statusEsc = $this->esc((string) $status);
        $errorEsc = $this->esc((string) $error);
        $extra = '';
        if ($invoiceMonthId > 0 && $this->hasColumn('reseller_order_groups', 'teamleader_invoice_month_id')) {
            $extra .= ", teamleader_invoice_month_id = '" . (int) $invoiceMonthId . "'";
        }
        $this->mydb->query("UPDATE reseller_order_groups
            SET teamleader_sync_status = '$statusEsc',
                teamleader_sync_error = " . ($errorEsc !== '' ? "'$errorEsc'" : "NULL") . ",
                teamleader_sync_at = NOW()
                $extra
            WHERE id = '$orderGroupId'
            LIMIT 1");
    }

    private function syncOrderGroupToTeamleader($resellerId, $orderGroupId)
    {
        $orderGroupId = (int) $orderGroupId;
        if ($orderGroupId <= 0) {
            return array('success' => false, 'error' => 'Order group reseller non valido.');
        }

        $rows = $this->mydb->get_results("SELECT month_key
            FROM reseller_order_groups
            WHERE id = '$orderGroupId'
            LIMIT 1");
        if (count($rows) === 0) {
            return array('success' => false, 'error' => 'Order group reseller non trovato.');
        }

        $monthKey = trim((string) ($rows[0]['month_key'] ?? $this->monthKey()));
        $sync = $this->syncTeamleaderMonthlyInvoice($resellerId, $monthKey);
        if (!empty($sync['success'])) {
            $this->markOrderGroupTeamleaderSync($orderGroupId, 'synced', '', (int) ($sync['invoice_month_id'] ?? 0));
            return array(
                'success' => true,
                'invoice_month_id' => (int) ($sync['invoice_month_id'] ?? 0),
                'invoice_id' => (string) ($sync['invoice_id'] ?? '')
            );
        }

        $error = trim((string) ($sync['error'] ?? 'Errore Teamleader.'));
        $this->markOrderGroupTeamleaderSync($orderGroupId, 'failed', $error);
        $this->setTeamleaderInvoiceMonthRow($resellerId, $monthKey, array(
            'status' => 'error',
            'last_error' => $error
        ));
        $this->logTeamleader('sync_failed', array(
            'reseller_id' => $resellerId,
            'order_group_id' => $orderGroupId,
            'month_key' => $monthKey,
            'error' => $error
        ));
        return array(
            'success' => false,
            'error' => $error
        );
    }

    public function syncOrderToTeamleaderByOrderNumber($orderCode)
    {
        $orderCode = trim((string) $orderCode);
        if (strpos($orderCode, '#') === 0) {
            $orderCode = ltrim($orderCode, '#');
        }
        $orderCodeEsc = $this->esc($orderCode);
        if ($orderCodeEsc === '' || !$this->hasTable('reseller_order_groups')) {
            return;
        }

        $rows = $this->mydb->get_results("SELECT id, reseller_id
            FROM reseller_order_groups
            WHERE order_code = '$orderCodeEsc'
            LIMIT 1");
        if (count($rows) === 0) {
            return;
        }

        $row = $rows[0];
        $this->syncOrderGroupToTeamleader((int) $row['reseller_id'], (int) $row['id']);
    }

    public function syncOrderToTeamleaderByLegacyOrderId($legacyOrderId)
    {
        $legacyOrderId = (int) $legacyOrderId;
        if ($legacyOrderId <= 0 || !$this->hasTable('reseller_order_groups') || !$this->hasColumn('reseller_order_groups', 'legacy_order_id')) {
            return;
        }

        $rows = $this->mydb->get_results("SELECT id, reseller_id
            FROM reseller_order_groups
            WHERE legacy_order_id = '$legacyOrderId'
            ORDER BY id DESC
            LIMIT 1");
        if (count($rows) === 0) {
            return;
        }

        $row = $rows[0];
        $this->syncOrderGroupToTeamleader((int) $row['reseller_id'], (int) $row['id']);
    }

    public function syncResellerMonthlyInvoice($resellerId, $monthKey = null)
    {
        $resellerId = (int) $resellerId;
        if ($resellerId <= 0) {
            return array('success' => false, 'error' => 'Rivenditore non valido.');
        }

        $monthKey = $this->normalizeMonthKey($monthKey);
        return $this->syncTeamleaderMonthlyInvoice($resellerId, $monthKey);
    }

    public function getShippingOptions($zip, $country = 'IT')
    {
        $zip = trim((string) $zip);
        if ($zip === '') {
            return array('success' => false, 'error' => 'CAP non valido.');
        }

        include_once __DIR__ . '/classi_Packlink.php';

        try {
            $packlink = new AppPacklink();
            $packlink->addPackage(array(
                'weight' => 0.5,
                'height' => 1,
                'length' => 25,
                'width' => 17
            ));

            $fromCountry = 'IT';
            $fromZip = '21044';
            $toCountry = strtoupper(trim((string) $country));
            if ($toCountry === '' || $toCountry === 'ITALIA') {
                $toCountry = 'IT';
            }

            $standardRaw = $packlink->getCarrierPrices($fromCountry, $fromZip, $toCountry, $zip);
            $expressRaw = $packlink->getCarrierExpress($fromCountry, $fromZip, $toCountry, $zip);

            $standard = $this->normalizeCarrierOption(json_decode((string) $standardRaw, true), 'standard');
            $express = $this->normalizeCarrierOption(json_decode((string) $expressRaw, true), 'express');

            $options = array();
            if (!empty($standard)) {
                $options[] = $standard;
            }
            if (!empty($express)) {
                $options[] = $express;
            }

            if (count($options) === 0) {
                return array('success' => false, 'error' => 'Nessun corriere disponibile per questo CAP.');
            }

            return array('success' => true, 'options' => $options);
        } catch (Exception $e) {
            return array('success' => false, 'error' => 'Impossibile recuperare i costi di spedizione.');
        }
    }

    private function normalizeCarrierOption($carrier, $service)
    {
        if (!is_array($carrier) || empty($carrier['id'])) {
            return array();
        }

        $etaDays = 0;
        if (!empty($carrier['transit_hours'])) {
            $etaDays = max(1, (int) ceil(((int) $carrier['transit_hours']) / 24));
        }

        return array(
            'id' => (string) ($carrier['id'] ?? ''),
            'name' => (string) ($carrier['carrier_name'] ?? ''),
            'logo' => (string) ($carrier['logo'] ?? ''),
            'service' => (string) $service,
            'label' => $service === 'express' ? 'Express' : 'Standard',
            'price' => round((float) ($carrier['base_price'] ?? 0), 2),
            'eta' => (string) ($carrier['first_estimated_delivery_date'] ?? ''),
            'eta_days' => $etaDays
        );
    }

    private function normalizeMonthKey($monthKey = null)
    {
        $monthKey = trim((string) ($monthKey ?: $this->monthKey()));
        if (!preg_match('/^\d{4}\-\d{2}$/', $monthKey)) {
            return $this->monthKey();
        }
        return $monthKey;
    }

    private function getMonthDateRange($monthKey = null)
    {
        $monthKey = $this->normalizeMonthKey($monthKey);
        return array(
            'month_key' => $monthKey,
            'start' => $monthKey . '-01 00:00:00',
            'end' => date('Y-m-t 23:59:59', strtotime($monthKey . '-01'))
        );
    }

    private function buildBillingSnapshot($resellerId)
    {
        $info = $this->getResellerInfo($resellerId);
        if (empty($info)) {
            return '';
        }

        $parts = array();
        if (!empty($info['ragione_sociale'])) {
            $parts[] = $info['ragione_sociale'];
        }
        if (!empty($info['partita_iva'])) {
            $parts[] = 'P.IVA ' . $info['partita_iva'];
        }
        if (!empty($info['email'])) {
            $parts[] = 'Email ' . $info['email'];
        }

        return implode(' | ', $parts);
    }

    public function getPublicRequestLink($resellerId)
    {
        if (!$this->resellerHasBillingRequirements((int) $resellerId)) {
            return '';
        }

        $slug = $this->getOrCreatePublicRequestSlug($resellerId);
        if ($slug !== '') {
            return 'https://digilink.cards/' . rawurlencode($slug);
        }
        return '';
    }

    public function getResellerPublicLabel($resellerId)
    {
        $info = $this->getResellerInfo($resellerId);
        if (!empty($info['ragione_sociale'])) {
            return $info['ragione_sociale'];
        }
        return 'Rivenditore DigiLink';
    }

    public function getResellerBillingRequirementStatus($resellerId)
    {
        $info = $this->getResellerInfo((int) $resellerId);
        $missing = array();

        if (trim((string) ($info['ragione_sociale'] ?? '')) === '') {
            $missing[] = 'Ragione sociale';
        }
        if (trim((string) ($info['partita_iva'] ?? '')) === '') {
            $missing[] = 'Partita IVA';
        }
        if (trim((string) ($info['sdi'] ?? '')) === '' && trim((string) ($info['pec'] ?? '')) === '') {
            $missing[] = 'Codice SDI o PEC';
        }

        return array(
            'complete' => count($missing) === 0,
            'missing' => $missing,
            'message' => count($missing) === 0
                ? ''
                : 'Completa i dati fiscali richiesti: ' . implode(', ', $missing) . '.'
        );
    }

    public function resellerHasBillingRequirements($resellerId)
    {
        $status = $this->getResellerBillingRequirementStatus($resellerId);
        return !empty($status['complete']);
    }

    public function getPublicRequestSlug($resellerId)
    {
        $resellerId = (int) $resellerId;
        if (!$this->hasTable('reseller_public_slugs')) {
            return '';
        }
        $rows = $this->mydb->get_results("SELECT slug
            FROM reseller_public_slugs
            WHERE reseller_id = '$resellerId'
            LIMIT 1");

        if (count($rows) === 0) {
            return '';
        }

        return trim((string) ($rows[0]['slug'] ?? ''));
    }

    private function slugExists($slug, $excludeResellerId = 0)
    {
        if (!$this->hasTable('reseller_public_slugs')) {
            return false;
        }
        $slugEsc = $this->esc($slug);
        $excludeResellerId = (int) $excludeResellerId;
        $excludeSql = $excludeResellerId > 0 ? " AND reseller_id <> '$excludeResellerId'" : '';

        return $this->mydb->num_rows("SELECT id
            FROM reseller_public_slugs
            WHERE slug = '$slugEsc' $excludeSql
            LIMIT 1") > 0;
    }

    private function buildUniquePublicRequestSlug($resellerId)
    {
        $resellerId = (int) $resellerId;
        $resellerInfo = $this->getResellerInfo($resellerId);
        $base = '';

        if (!empty($resellerInfo['ragione_sociale'])) {
            $base = $this->normalizePublicSlug($resellerInfo['ragione_sociale']);
        }
        if ($base === '' && !empty($resellerInfo['nome'])) {
            $base = $this->normalizePublicSlug(trim((string) $resellerInfo['nome'] . ' ' . ($resellerInfo['cognome'] ?? '')));
        }
        if ($base === '') {
            $base = 'rivenditore-digilink';
        }

        $candidate = $base;
        $suffix = 2;
        while ($this->slugExists($candidate, $resellerId)) {
            $candidate = $base . '-' . $suffix;
            $suffix++;
        }

        return $candidate;
    }

    public function getOrCreatePublicRequestSlug($resellerId)
    {
        $resellerId = (int) $resellerId;
        if ($resellerId <= 0 || !$this->isValidPublicReseller($resellerId) || !$this->resellerHasBillingRequirements($resellerId)) {
            return '';
        }

        $current = $this->getPublicRequestSlug($resellerId);

        if ($current !== '') {
            $resellerInfo = $this->getResellerInfo($resellerId);
            if (!empty($resellerInfo['ragione_sociale'])) {
                $expectedBase = $this->normalizePublicSlug($resellerInfo['ragione_sociale']);
                if ($expectedBase !== '' && strpos($current, $expectedBase) !== 0) {
                    if ($this->hasTable('reseller_public_slugs')) {
                        $this->mydb->query("DELETE FROM reseller_public_slugs WHERE reseller_id = '$resellerId'");
                    }
                    $current = '';
                }
            }
        }

        if ($current !== '') {
            return $current;
        }

        $slug = $this->buildUniquePublicRequestSlug($resellerId);
        $slugEsc = $this->esc($slug);
        if ($this->hasTable('reseller_public_slugs')) {
            $this->mydb->query("INSERT INTO reseller_public_slugs (reseller_id, slug)
                VALUES ('$resellerId', '$slugEsc')
                ON DUPLICATE KEY UPDATE slug = VALUES(slug)");
        }

        return $slug;
    }

    public function resolveResellerIdByPublicSlug($slug)
    {
        $slug = $this->normalizePublicSlug($slug);
        if ($slug === '') {
            return 0;
        }

        $rows = array();
        if ($this->hasTable('reseller_public_slugs')) {
            $slugEsc = $this->esc($slug);
            $rows = $this->mydb->get_results("SELECT reseller_id
                FROM reseller_public_slugs
                WHERE slug = '$slugEsc'
                LIMIT 1");
        }

        if (count($rows) === 0) {
            $resellers = $this->mydb->get_results("SELECT id, ragione_sociale, nome, cognome
                FROM utenti
                WHERE _tipologia_utente = '2'");

            foreach ($resellers as $reseller) {
                $resellerId = (int) ($reseller['id'] ?? 0);
                if ($resellerId <= 0) {
                    continue;
                }

                $candidate = '';
                if (!empty($reseller['ragione_sociale'])) {
                    $candidate = $this->normalizePublicSlug((string) $reseller['ragione_sociale']);
                }
                if ($candidate === '' && !empty($reseller['nome'])) {
                    $candidate = $this->normalizePublicSlug(trim((string) $reseller['nome'] . ' ' . ($reseller['cognome'] ?? '')));
                }

                if ($candidate !== '' && $candidate === $slug) {
                    $this->getOrCreatePublicRequestSlug($resellerId);
                    return $resellerId;
                }
            }

            return 0;
        }

        $resellerId = (int) ($rows[0]['reseller_id'] ?? 0);
        return $this->isValidPublicReseller($resellerId) ? $resellerId : 0;
    }

    public function isValidPublicReseller($resellerId)
    {
        $resellerId = (int) $resellerId;
        if ($resellerId <= 0) {
            return false;
        }

        return $this->mydb->num_rows("SELECT id
            FROM utenti
            WHERE id = '$resellerId' AND _tipologia_utente = '2'
            LIMIT 1") === 1;
    }

    private function generateTemporaryPassword($length = 10)
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
        $maxIndex = strlen($alphabet) - 1;
        $password = '';

        for ($i = 0; $i < $length; $i++) {
            $password .= $alphabet[random_int(0, $maxIndex)];
        }

        return $password;
    }

    private function getCustomerByEmail($email)
    {
        $emailEsc = $this->esc($email);
        $existing = $this->mydb->get_results("SELECT * FROM utenti WHERE email = '$emailEsc' LIMIT 1");

        if (count($existing) === 1) {
            return $existing[0];
        }

        return null;
    }

    public function getCustomerProfileByEmail($email)
    {
        $email = trim((string) $email);
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return array('exists' => false);
        }

        $existing = $this->getCustomerByEmail($email);
        if (!$existing) {
            return array('exists' => false);
        }

        $userId = (int) ($existing['id'] ?? 0);
        $shipping = array();
        if ($userId > 0) {
            $rows = $this->mydb->get_results("SELECT *
                FROM indirizzi
                WHERE _utente = '$userId' AND tipo = 'Spedizione'
                ORDER BY data_inserimento DESC
                LIMIT 1");
            if (count($rows) > 0) {
                $shipping = $rows[0];
            }
        }

        return array(
            'exists' => true,
            'user_id' => $userId,
            'name' => (string) ($existing['nome'] ?? ''),
            'surname' => (string) ($existing['cognome'] ?? ''),
            'phone' => (string) ($existing['telefono'] ?? ''),
            'shipping' => array(
                'address' => (string) ($shipping['via'] ?? ''),
                'city' => (string) ($shipping['citta'] ?? ''),
                'zip' => (string) ($shipping['cap'] ?? ''),
                'province' => (string) ($shipping['provincia'] ?? ''),
                'country' => (string) ($shipping['stato'] ?? ''),
                'notes' => (string) ($shipping['info'] ?? '')
            )
        );
    }

    private function hasDeliveryAddress($userId)
    {
        $userId = (int) $userId;
        if ($userId <= 0) {
            return false;
        }

        return $this->mydb->num_rows("SELECT id FROM indirizzi WHERE _utente = '$userId' AND tipo = 'Spedizione' LIMIT 1") > 0;
    }

    private function saveCustomerShippingAddress($userId, $shippingAddressData)
    {
        $userId = (int) $userId;
        if ($userId <= 0 || !$this->isShippingAddressComplete($shippingAddressData)) {
            return;
        }

        $infoParts = array();
        if (!empty($shippingAddressData['name']) || !empty($shippingAddressData['surname'])) {
            $infoParts[] = trim((string) ($shippingAddressData['name'] ?? '') . ' ' . ($shippingAddressData['surname'] ?? ''));
        }
        if (!empty($shippingAddressData['phone'])) {
            $infoParts[] = 'Tel: ' . (string) $shippingAddressData['phone'];
        }

        $user = new app_User($this->mydb);
        $user->addAddress(
            $userId,
            'Spedizione',
            (string) ($shippingAddressData['city'] ?? ''),
            (string) ($shippingAddressData['zip'] ?? ''),
            (string) ($shippingAddressData['address'] ?? ''),
            (string) ($shippingAddressData['country'] ?? ''),
            (string) ($shippingAddressData['province'] ?? ''),
            implode(' | ', $infoParts)
        );
    }

    private function getOrCreateCustomerForRequest($email)
    {
        $existing = $this->getCustomerByEmail($email);
        if ($existing) {
            return array(
                'user_id' => (int) $existing['id'],
                'is_new' => false,
                'plain_password' => '',
                'has_password' => !empty($existing['password']),
                'profile' => $this->getCustomerProfileByEmail($email)
            );
        }

        $plainPassword = $this->generateTemporaryPassword();
        $passwordHashEsc = $this->esc(md5(GWEB_TOKEN . $plainPassword));
        $emailEsc = $this->esc($email);

        $this->mydb->query("INSERT INTO utenti (email, password, attivo, trattamento_dati) VALUES ('$emailEsc', '$passwordHashEsc', '1', '1')");

        return array(
            'user_id' => (int) $this->mydb->lastid(),
            'is_new' => true,
            'plain_password' => $plainPassword,
            'has_password' => true,
            'profile' => array('exists' => false)
        );
    }

    private function assignReservedNeutralCardsToCustomer($resellerId, $orderReference, $customerUserId)
    {
        return;
    }

    private function mapRequestToSalePayload($request)
    {
        $quantities = $this->extractRequestQuantities($request);
        $shipping = array();
        if (!empty($request['shipping_address'])) {
            $decoded = json_decode((string) $request['shipping_address'], true);
            if (is_array($decoded)) {
                $shipping = $decoded;
            }
        }

        return array(
            'neutral_qty' => $quantities['neutral'],
            'logo_qty' => $quantities['logo'],
            'custom_qty' => $quantities['custom'],
            'shipping_amount' => $this->getShippingPriceFromAddress($shipping),
            'customer_email' => (string) ($request['customer_email'] ?? ''),
            'shipping_address' => $shipping,
            'notes' => trim("Origine richiesta QR: " . ($request['request_code'] ?? ''))
        );
    }

    private function extractRequestQuantities($payload)
    {
        $neutralQty = max(0, (int) ($payload['neutral_qty'] ?? 0));
        $logoQty = max(0, (int) ($payload['logo_qty'] ?? 0));
        $customQty = max(0, (int) ($payload['custom_qty'] ?? 0));

        if (($neutralQty + $logoQty + $customQty) <= 0) {
            $quantity = max(1, (int) ($payload['quantity'] ?? 1));
            $cardType = strtolower(trim((string) ($payload['card_type'] ?? 'neutral')));
            if ($cardType === 'logo') {
                $logoQty = $quantity;
            } elseif ($cardType === 'custom') {
                $customQty = $quantity;
            } else {
                $neutralQty = $quantity;
            }
        }

        return array(
            'neutral' => $neutralQty,
            'logo' => $logoQty,
            'custom' => $customQty
        );
    }

    private function getRequestCardTypeKeyByQuantities($neutralQty, $logoQty, $customQty)
    {
        $types = 0;
        if ($neutralQty > 0) {
            $types++;
        }
        if ($logoQty > 0) {
            $types++;
        }
        if ($customQty > 0) {
            $types++;
        }

        if ($types > 1) {
            return 'mixed';
        }
        if ($logoQty > 0) {
            return 'logo';
        }
        if ($customQty > 0) {
            return 'custom';
        }
        return 'neutral';
    }

    public function getPurchaseRequestTypeLabel($request)
    {
        $quantities = $this->extractRequestQuantities($request);
        $labels = array();

        if ($quantities['neutral'] > 0) {
            $labels[] = 'Neutra x' . $quantities['neutral'];
        }
        if ($quantities['logo'] > 0) {
            $labels[] = 'Logo x' . $quantities['logo'];
        }
        if ($quantities['custom'] > 0) {
            $labels[] = 'Personalizzata x' . $quantities['custom'];
        }

        if (count($labels) === 0) {
            return ucfirst((string) ($request['card_type'] ?? 'Neutra'));
        }

        return implode(' • ', $labels);
    }

    public function createPurchaseRequest($resellerId, $payload)
    {
        $resellerId = (int) $resellerId;
        $billingStatus = $this->getResellerBillingRequirementStatus($resellerId);
        if (empty($billingStatus['complete'])) {
            return array(
                'success' => false,
                'error' => 'Il rivenditore deve completare i dati fiscali prima di ricevere richieste.'
            );
        }

        $quantities = $this->extractRequestQuantities($payload);
        $neutralQty = $quantities['neutral'];
        $logoQty = $quantities['logo'];
        $customQty = $quantities['custom'];
        $quantity = $neutralQty + $logoQty + $customQty;
        $cardType = $this->getRequestCardTypeKeyByQuantities($neutralQty, $logoQty, $customQty);
        $customerEmail = trim((string) ($payload['customer_email'] ?? ''));
        $shippingAddress = $this->normalizeShippingAddress($payload['shipping_address'] ?? array());
        $notes = trim((string) ($payload['notes'] ?? ''));

        if ($quantity <= 0) {
            return array('success' => false, 'error' => 'Seleziona almeno una card.');
        }
        if (!filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) {
            return array('success' => false, 'error' => 'Inserisci una email valida.');
        }
        if (($logoQty + $customQty) > 0 && !$this->isShippingAddressComplete($shippingAddress)) {
            return array('success' => false, 'error' => 'Completa l\'indirizzo di spedizione.');
        }
        if (($logoQty + $customQty) > 0 && $this->getShippingPriceFromAddress($shippingAddress) <= 0) {
            return array('success' => false, 'error' => 'Seleziona un corriere per la spedizione.');
        }
        if (($logoQty + $customQty) === 0) {
            $available = $this->getNeutralStockAvailable($resellerId);
            if ($neutralQty > $available) {
                return array('success' => false, 'error' => 'Stock neutro insufficiente in negozio.');
            }
            $shippingAddress = array();
        } else {
            $available = $this->getNeutralStockAvailable($resellerId);
            if ($neutralQty > $available) {
                return array('success' => false, 'error' => 'Stock neutro insufficiente in negozio.');
            }
        }

        $requestCode = $this->generateRequestCode();
        $customerEmailEsc = $this->esc($customerEmail);
        $shippingEsc = !empty($shippingAddress) ? $this->esc(json_encode($shippingAddress)) : '';
        $notesEsc = $this->esc($notes);

        $requestColumns = array(
            'reseller_id', 'request_code', 'card_type', 'quantity', 'customer_email', 'customer_password_hash'
        );
        $requestValues = array(
            "'$resellerId'", "'$requestCode'", "'$cardType'", "'$quantity'", "'$customerEmailEsc'", "''"
        );
        if ($this->hasColumn('reseller_purchase_requests', 'neutral_qty')) {
            $requestColumns[] = 'neutral_qty';
            $requestValues[] = "'$neutralQty'";
        }
        if ($this->hasColumn('reseller_purchase_requests', 'logo_qty')) {
            $requestColumns[] = 'logo_qty';
            $requestValues[] = "'$logoQty'";
        }
        if ($this->hasColumn('reseller_purchase_requests', 'custom_qty')) {
            $requestColumns[] = 'custom_qty';
            $requestValues[] = "'$customQty'";
        }
        $requestColumns = array_merge($requestColumns, array('shipping_address', 'notes', 'source', 'status'));
        $requestValues = array_merge($requestValues, array("'$shippingEsc'", "'$notesEsc'", "'qr'", "'new'"));

        $this->mydb->query("INSERT INTO reseller_purchase_requests (" . implode(', ', $requestColumns) . ")
            VALUES (" . implode(', ', $requestValues) . ")");

        return array(
            'success' => true,
            'request_code' => $requestCode
        );
    }

    public function listPurchaseRequests($resellerId, $status = null)
    {
        $resellerId = (int) $resellerId;
        if (!$this->hasTable('reseller_purchase_requests')) {
            return array();
        }
        $whereStatus = '';
        if (!empty($status) && $status !== 'all') {
            $statusEsc = $this->esc($status);
            $whereStatus = " AND status = '$statusEsc' ";
        }

        return $this->mydb->get_results("SELECT *
            FROM reseller_purchase_requests
            WHERE reseller_id = '$resellerId' $whereStatus
            ORDER BY created_at DESC");
    }

    public function countPurchaseRequestsByStatus($resellerId, $status = 'new')
    {
        $resellerId = (int) $resellerId;
        if (!$this->hasTable('reseller_purchase_requests')) {
            return 0;
        }
        $statusEsc = $this->esc($status);
        $row = $this->mydb->get_results("SELECT COUNT(id) AS total
            FROM reseller_purchase_requests
            WHERE reseller_id = '$resellerId'
              AND status = '$statusEsc'
            LIMIT 1");

        if (count($row) === 0) {
            return 0;
        }
        return (int) ($row[0]['total'] ?? 0);
    }

    public function getPurchaseRequestByCode($resellerId, $requestCode)
    {
        $resellerId = (int) $resellerId;
        if (!$this->hasTable('reseller_purchase_requests')) {
            return null;
        }
        $requestCodeEsc = $this->esc($requestCode);
        $rows = $this->mydb->get_results("SELECT *
            FROM reseller_purchase_requests
            WHERE reseller_id = '$resellerId' AND request_code = '$requestCodeEsc'
            LIMIT 1");

        if (count($rows) === 0) {
            return null;
        }
        return $rows[0];
    }

    public function markPurchaseRequestStatus($resellerId, $requestCode, $status)
    {
        $resellerId = (int) $resellerId;
        if (!$this->hasTable('reseller_purchase_requests')) {
            return null;
        }
        $requestCodeEsc = $this->esc($requestCode);
        $statusEsc = $this->esc($status);
        $this->mydb->query("UPDATE reseller_purchase_requests
            SET status = '$statusEsc'
            WHERE reseller_id = '$resellerId' AND request_code = '$requestCodeEsc'");

        return $this->getPurchaseRequestByCode($resellerId, $requestCode);
    }

    public function confirmPurchaseRequest($resellerId, $requestCode, $paymentMethodId = 0, $neutralIdentifiers = array())
    {
        $request = $this->getPurchaseRequestByCode($resellerId, $requestCode);
        if (!$request) {
            return array('success' => false, 'error' => 'Richiesta non trovata.');
        }
        if (in_array((string) $request['status'], array('confirmed', 'cancelled'), true)) {
            return array('success' => false, 'error' => 'Richiesta gia processata.');
        }

        $customerAccount = $this->getOrCreateCustomerForRequest((string) $request['customer_email']);
        $customerUserId = (int) $customerAccount['user_id'];
        $salePayload = $this->mapRequestToSalePayload($request);
        $salePayload['customer_user_id'] = $customerUserId;
        $salePayload['payment_method_id'] = (int) $paymentMethodId;
        $salePayload['neutral_identifiers'] = is_array($neutralIdentifiers) ? $neutralIdentifiers : array();
        $salePayload['require_neutral_identifiers'] = 0;

        $sale = $this->createSale((int) $resellerId, $salePayload);
        if (empty($sale['success'])) {
            return $sale;
        }

        $neutralOrderReference = !empty($sale['legacy_order_id']) ? (string) $sale['legacy_order_id'] : (string) $sale['order_code'];
        if ((string) $request['card_type'] === 'neutral') {
            $this->assignReservedNeutralCardsToCustomer((int) $resellerId, $neutralOrderReference, $customerUserId);
        } elseif ((int) ($request['neutral_qty'] ?? 0) > 0) {
            $this->assignReservedNeutralCardsToCustomer((int) $resellerId, $neutralOrderReference, $customerUserId);
        }

        $requestCodeEsc = $this->esc($requestCode);
        $orderCodeEsc = $this->esc((string) $sale['order_code']);
        $this->mydb->query("UPDATE reseller_purchase_requests
            SET status = 'confirmed',
                converted_order_code = '$orderCodeEsc',
                confirmed_at = NOW()
            WHERE reseller_id = '" . (int) $resellerId . "'
              AND request_code = '$requestCodeEsc'");

        $confirmedRequest = $this->getPurchaseRequestByCode($resellerId, $requestCode);
        $notificationStatus = $this->safeSendPurchaseRequestConfirmationEmails((int) $resellerId, $confirmedRequest, $sale, $customerAccount);

        return array(
            'success' => true,
            'order_code' => $sale['order_code'],
            'request' => $confirmedRequest,
            'sale' => $sale,
            'notification_status' => $notificationStatus
        );
    }

    private function buildPurchaseRequestShippingText($request)
    {
        if (empty($request['shipping_address'])) {
            return 'Non richiesta';
        }

        $decoded = json_decode((string) $request['shipping_address'], true);
        if (!is_array($decoded)) {
            return 'Non richiesta';
        }

        $parts = array_filter(array(
            $decoded['name'] ?? '',
            $decoded['surname'] ?? '',
            $decoded['address'] ?? '',
            $decoded['city'] ?? '',
            $decoded['zip'] ?? '',
            $decoded['province'] ?? '',
            $decoded['country'] ?? ''
        ));

        return count($parts) > 0 ? implode(', ', $parts) : 'Non richiesta';
    }

    private function buildPurchaseRequestCarrierText($request)
    {
        if (empty($request['shipping_address'])) {
            return 'Non richiesto';
        }

        $decoded = json_decode((string) $request['shipping_address'], true);
        if (!is_array($decoded)) {
            return 'Non richiesto';
        }

        $parts = array_filter(array(
            !empty($decoded['carrier_service']) ? ucfirst((string) $decoded['carrier_service']) : '',
            (string) ($decoded['carrier_name'] ?? ''),
            !empty($decoded['carrier_price']) ? number_format((float) $decoded['carrier_price'], 2, ',', '.') . ' €' : '',
            (string) ($decoded['carrier_eta'] ?? '')
        ));

        return count($parts) > 0 ? implode(' | ', $parts) : 'Non richiesto';
    }

    private function buildPurchaseRequestMailerData($resellerId, $request, $sale, $customerAccount)
    {
        $reseller = $this->getResellerInfo($resellerId);
        $stats = $this->getDashboardStats($resellerId);
        $products = array();
        $shippingDecoded = array();
        if (!empty($request['shipping_address'])) {
            $shippingDecoded = json_decode((string) $request['shipping_address'], true);
            if (!is_array($shippingDecoded)) {
                $shippingDecoded = array();
            }
        }

        if ((int) ($request['neutral_qty'] ?? 0) > 0) {
            $products[] = array(
                'reference' => (string) ($sale['order_code'] ?? ''),
                'name' => 'Card DigiLink',
                'unit_price' => (float) ($sale['neutral_unit_price'] ?? 0),
                'quantity' => (int) $request['neutral_qty'],
                'total' => (int) $request['neutral_qty'] * (float) ($sale['neutral_unit_price'] ?? 0)
            );
        }
        if ((int) ($request['logo_qty'] ?? 0) > 0) {
            $products[] = array(
                'reference' => (string) ($sale['order_code'] ?? ''),
                'name' => 'Card Logo Personalizzato',
                'unit_price' => (float) ($sale['logo_unit_price'] ?? 0),
                'quantity' => (int) $request['logo_qty'],
                'total' => (int) $request['logo_qty'] * (float) ($sale['logo_unit_price'] ?? 0)
            );
        }
        if ((int) ($request['custom_qty'] ?? 0) > 0) {
            $products[] = array(
                'reference' => (string) ($sale['order_code'] ?? ''),
                'name' => 'Card Grafica Personalizzata',
                'unit_price' => (float) ($sale['custom_unit_price'] ?? 0),
                'quantity' => (int) $request['custom_qty'],
                'total' => (int) $request['custom_qty'] * (float) ($sale['custom_unit_price'] ?? 0)
            );
        }

        if (count($products) === 0) {
            $prices = $this->getPriceList();
            if ((int) ($request['neutral_qty'] ?? 0) > 0) {
                $products[] = array('reference' => (string) ($sale['order_code'] ?? ''), 'name' => 'Card DigiLink', 'unit_price' => (float) $prices[1], 'quantity' => (int) $request['neutral_qty'], 'total' => (int) $request['neutral_qty'] * (float) $prices[1]);
            }
            if ((int) ($request['logo_qty'] ?? 0) > 0) {
                $products[] = array('reference' => (string) ($sale['order_code'] ?? ''), 'name' => 'Card Logo Personalizzato', 'unit_price' => (float) $prices[2], 'quantity' => (int) $request['logo_qty'], 'total' => (int) $request['logo_qty'] * (float) $prices[2]);
            }
            if ((int) ($request['custom_qty'] ?? 0) > 0) {
                $products[] = array('reference' => (string) ($sale['order_code'] ?? ''), 'name' => 'Card Grafica Personalizzata', 'unit_price' => (float) $prices[3], 'quantity' => (int) $request['custom_qty'], 'total' => (int) $request['custom_qty'] * (float) $prices[3]);
            }
        }

        $customerName = trim((string) (($shippingDecoded['name'] ?? '') . ' ' . ($shippingDecoded['surname'] ?? '')));
        if ($customerName === '') {
            $customerName = trim((string) ($request['customer_email'] ?? ''));
        }

        return array(
            'order_code' => (string) ($sale['order_code'] ?? ''),
            'legacy_order_id' => (int) ($sale['legacy_order_id'] ?? 0),
            'customer' => array(
                'email' => (string) ($request['customer_email'] ?? ''),
                'name' => (string) ($shippingDecoded['name'] ?? ''),
                'surname' => (string) ($shippingDecoded['surname'] ?? ''),
                'display_name' => $customerName
            ),
            'shipping' => array(
                'formatted' => $this->buildPurchaseRequestShippingText($request),
                'carrier' => $this->buildPurchaseRequestCarrierText($request)
            ),
            'reseller' => array(
                'name' => trim((string) ($reseller['ragione_sociale'] ?? 'Rivenditore DigiLink')),
                'email' => trim((string) ($reseller['email'] ?? ''))
            ),
            'products' => $products,
            'totals' => array(
                'products_total' => (float) ($sale['gross_total'] ?? 0),
                'shipping_total' => (float) ($sale['shipping_amount'] ?? 0),
                'grand_total' => (float) (($sale['gross_total'] ?? 0) + ($sale['shipping_amount'] ?? 0))
            ),
            'unlock' => array(
                'code' => (string) ($sale['neutral_unlock_code'] ?? ''),
                'neutral_qty' => (int) ($request['neutral_qty'] ?? 0)
            ),
            'month_summary' => $stats,
            'new_account_password' => !empty($customerAccount['is_new']) ? (string) ($customerAccount['plain_password'] ?? '') : ''
        );
    }

    private function buildDirectSaleMailRequest($payload)
    {
        $shippingAddress = $this->normalizeShippingAddress($payload['shipping_address'] ?? array());

        return array(
            'request_code' => '',
            'customer_email' => (string) ($payload['customer_email'] ?? ''),
            'neutral_qty' => (int) ($payload['neutral_qty'] ?? 0),
            'logo_qty' => (int) ($payload['logo_qty'] ?? 0),
            'custom_qty' => (int) ($payload['custom_qty'] ?? 0),
            'shipping_address' => !empty($shippingAddress) ? json_encode($shippingAddress) : '',
            'notes' => (string) ($payload['notes'] ?? ''),
            'card_type' => $this->getRequestCardTypeKeyByQuantities(
                (int) ($payload['neutral_qty'] ?? 0),
                (int) ($payload['logo_qty'] ?? 0),
                (int) ($payload['custom_qty'] ?? 0)
            ),
            'quantity' => (int) (($payload['neutral_qty'] ?? 0) + ($payload['logo_qty'] ?? 0) + ($payload['custom_qty'] ?? 0))
        );
    }

    private function buildPurchaseRequestEmailBody($title, $intro, $resellerName, $request, $sale, $customerAccount, $includePassword = false)
    {
        $shippingText = $this->buildPurchaseRequestShippingText($request);
        $legacyOrderId = (int) ($sale['legacy_order_id'] ?? 0);
        $productRows = array();

        if ((int) ($request['neutral_qty'] ?? 0) > 0) {
            $productRows[] = '<tr><td>Card DigiLink</td><td>' . (int) $request['neutral_qty'] . '</td></tr>';
        }
        if ((int) ($request['logo_qty'] ?? 0) > 0) {
            $productRows[] = '<tr><td>Card Logo Personalizzato</td><td>' . (int) $request['logo_qty'] . '</td></tr>';
        }
        if ((int) ($request['custom_qty'] ?? 0) > 0) {
            $productRows[] = '<tr><td>Card Grafica Personalizzata</td><td>' . (int) $request['custom_qty'] . '</td></tr>';
        }

        $lines = array(
            '<h2 style="margin:0 0 16px 0;">' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</h2>',
            '<p>' . $intro . '</p>',
            '<p><b>Ordine reseller:</b> #' . htmlspecialchars((string) ($sale['order_code'] ?? ''), ENT_QUOTES, 'UTF-8') . '<br>'
            . ($legacyOrderId > 0 ? '<b>Ordine piattaforma:</b> #' . $legacyOrderId . '<br>' : ''),
            '<b>Richiesta:</b> #' . htmlspecialchars((string) ($request['request_code'] ?? ''), ENT_QUOTES, 'UTF-8') . '<br>',
            '<b>Rivenditore:</b> ' . htmlspecialchars($resellerName, ENT_QUOTES, 'UTF-8') . '</p>',
            '<h3>Riepilogo Prodotti</h3>',
            '<table style="width:100%;border-collapse:collapse;"><tr><th align="left">Prodotto</th><th align="left">Quantita</th></tr>' . implode('', $productRows) . '</table>',
            '<h3>Riepilogo Totale</h3>',
            '<table style="width:100%;border-collapse:collapse;"><tr><td>Prodotti</td><td>' . number_format((float) ($sale['gross_total'] ?? 0), 2, ',', '.') . ' €</td></tr>'
            . '<tr><td>Spedizione</td><td>' . number_format((float) ($sale['shipping_amount'] ?? 0), 2, ',', '.') . ' €</td></tr>'
            . '<tr><td><strong>Totale ordine</strong></td><td><strong>' . number_format((float) (($sale['gross_total'] ?? 0) + ($sale['shipping_amount'] ?? 0)), 2, ',', '.') . ' €</strong></td></tr></table>',
            '<p><b>Email cliente:</b> ' . htmlspecialchars((string) ($request['customer_email'] ?? ''), ENT_QUOTES, 'UTF-8') . '<br>',
            '<b>Spedizione:</b> ' . htmlspecialchars($shippingText, ENT_QUOTES, 'UTF-8') . '</p>'
        );

        if (!empty($request['notes'])) {
            $lines[] = '<p><b>Note:</b> ' . nl2br(htmlspecialchars((string) $request['notes'], ENT_QUOTES, 'UTF-8')) . '</p>';
        }

        if ($includePassword && !empty($customerAccount['is_new']) && !empty($customerAccount['plain_password'])) {
            $lines[] = '<p><b>Credenziali di accesso</b><br>Email: '
                . htmlspecialchars((string) ($request['customer_email'] ?? ''), ENT_QUOTES, 'UTF-8')
                . '<br>Password provvisoria: '
                . htmlspecialchars((string) $customerAccount['plain_password'], ENT_QUOTES, 'UTF-8')
                . '</p>';
        }

        return implode('', $lines);
    }

    private function sendPurchaseRequestConfirmationEmails($resellerId, $request, $sale, $customerAccount)
    {
        if (!$request || !$sale) {
            return;
        }

        $mailData = $this->buildPurchaseRequestMailerData($resellerId, $request, $sale, $customerAccount);
        $reseller = $this->getResellerInfo($resellerId);
        $resellerName = trim((string) ($reseller['ragione_sociale'] ?? 'Rivenditore DigiLink'));
        $adminEmail = $this->getAdminNotificationEmail();
        $resellerEmail = trim((string) ($reseller['email'] ?? ''));
        $customerEmail = trim((string) ($request['customer_email'] ?? ''));

        if (isset($GLOBALS['sendMail']) && is_object($GLOBALS['sendMail'])) {
            $mailer = $GLOBALS['sendMail'];
            $sentWithCustomMailer = false;
            try {
                if (method_exists($mailer, 'confermaOrdine_rivenditore_reseller') && $resellerEmail !== '') {
                    $mailer->confermaOrdine_rivenditore_reseller($mailData);
                    $sentWithCustomMailer = true;
                }
                if (method_exists($mailer, 'riepilogoOrdine_digilink_reseller')) {
                    $mailer->riepilogoOrdine_digilink_reseller($mailData);
                    $sentWithCustomMailer = true;
                }
                if (method_exists($mailer, 'riepilogoOrdine_utente_reseller') && $customerEmail !== '') {
                    $mailer->riepilogoOrdine_utente_reseller($mailData);
                    $sentWithCustomMailer = true;
                }
            } catch (\Throwable $e) {
                error_log('Reseller custom mail send failed: ' . $e->getMessage());
            }
            if ($sentWithCustomMailer) {
                return;
            }
        }

        if ($resellerEmail !== '') {
            $this->sendEmailMessage(
                $resellerEmail,
                'DigiLink • Conferma ordine reseller #' . (string) ($sale['order_code'] ?? ''),
                $this->buildPurchaseRequestEmailBody(
                    'Conferma ordine reseller',
                    'Hai confermato una richiesta cliente dal modulo pubblico reseller.',
                    $resellerName,
                    $request,
                    $sale,
                    $customerAccount,
                    false
                ),
                __DIR__ . '/phpmailer/template_reseller.php'
            );
        }

        $this->sendEmailMessage(
            $adminEmail,
            'DigiLink • Nuovo ordine reseller #' . (string) ($sale['order_code'] ?? ''),
            $this->buildPurchaseRequestEmailBody(
                'Nuovo ordine reseller confermato',
                'Una richiesta cliente e stata confermata da un rivenditore.',
                $resellerName,
                $request,
                $sale,
                $customerAccount,
                false
            ),
            __DIR__ . '/phpmailer/template_reseller.php'
        );

        if ($customerEmail !== '') {
            $intro = !empty($customerAccount['is_new'])
                ? 'La tua richiesta e stata confermata. Abbiamo creato il tuo account DigiLink e qui sotto trovi anche le credenziali provvisorie.'
                : 'La tua richiesta e stata confermata. Qui sotto trovi il riepilogo del tuo ordine.';

            $this->sendEmailMessage(
                $customerEmail,
                'DigiLink • Riepilogo ordine #' . (string) ($sale['order_code'] ?? ''),
                $this->buildPurchaseRequestEmailBody(
                    'Riepilogo ordine DigiLink',
                    $intro,
                    $resellerName,
                    $request,
                    $sale,
                    $customerAccount,
                    true
                )
            );
        }
    }

    private function sendDirectSaleConfirmationEmails($resellerId, $payload, $sale, $customerAccount)
    {
        $request = $this->buildDirectSaleMailRequest($payload);
        return $this->safeSendPurchaseRequestConfirmationEmails($resellerId, $request, $sale, $customerAccount);
    }

    private function safeSendPurchaseRequestConfirmationEmails($resellerId, $request, $sale, $customerAccount)
    {
        try {
            $this->sendPurchaseRequestConfirmationEmails($resellerId, $request, $sale, $customerAccount);
            return array('success' => true);
        } catch (\Throwable $e) {
            error_log('Reseller confirmation mail failed: ' . $e->getMessage());
            return array(
                'success' => false,
                'error' => 'Notifiche email non inviate: ' . $e->getMessage()
            );
        }
    }

    private function sendEmailMessage($recipient, $subject, $bodyHtml, $templatePath = '')
    {
        $recipient = trim((string) $recipient);
        if ($recipient === '') {
            return false;
        }

        if (isset($GLOBALS['sendMail']) && is_object($GLOBALS['sendMail'])) {
            $mailer = $GLOBALS['sendMail'];
            if (method_exists($mailer, 'setFrom') && method_exists($mailer, 'addRecipients') && method_exists($mailer, 'send')) {
                try {
                    if (method_exists($mailer, 'clearAllRecipients')) {
                        $mailer->clearAllRecipients();
                    }
                    $mailer->setFrom('info@digilink.cards', 'DigiLink');
                    $mailer->addRecipients(array(
                        array(
                            'email' => $recipient,
                            'name' => ''
                        )
                    ));
                    if ($templatePath !== '' && method_exists($mailer, 'sendWithTemplate')) {
                        $mailer->sendWithTemplate($subject, $bodyHtml, $templatePath);
                    } else {
                        $mailer->send($subject, $bodyHtml);
                    }
                    return true;
                } catch (\Throwable $e) {
                    error_log('Reseller mail send failed: ' . $e->getMessage());
                }
            }
        }

        if (defined('SMTP_HOST') && SMTP_HOST !== '' && defined('SMTP_PASS') && SMTP_PASS !== '') {
            try {
                require_once __DIR__ . '/smtp_mailer.php';
                $mailer = new SimpleSmtpMailer(
                    SMTP_HOST, SMTP_PORT, SMTP_USER, SMTP_PASS,
                    SMTP_FROM, SMTP_NAME, SMTP_SSL
                );
                return $mailer->send($recipient, $subject, $bodyHtml);
            } catch (\Throwable $e) {
                error_log('DigiLink SMTP failed: ' . $e->getMessage());
            }
        }

        $headers  = "MIME-Version: 1.0\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8\r\n";
        $headers .= "From: DigiLink <info@digilink.cards>\r\n";

        return @mail($recipient, $subject, $bodyHtml, $headers);
    }

    private function maybeSendLowStockAlert($resellerId, $referenceCode)
    {
        $available = $this->getNeutralStockAvailable($resellerId);
        $threshold = $this->getLowStockThreshold();
        if ($available > $threshold) {
            return;
        }

        $resellerId = (int) $resellerId;
        $latest = $this->mydb->get_results("SELECT *
            FROM reseller_stock_alerts
            WHERE reseller_id = '$resellerId'
            ORDER BY id DESC
            LIMIT 1");

        if (count($latest) === 1) {
            $last = $latest[0];
            if ((int) $last['available_qty'] === $available && date('Y-m-d', strtotime($last['created_at'])) === date('Y-m-d')) {
                return;
            }
        }

        $recipient = $this->getAdminNotificationEmail();
        $reseller = $this->getResellerInfo($resellerId);
        $name = trim((string) ($reseller['ragione_sociale'] ?? 'Rivenditore #' . $resellerId));
        $subject = 'Alert stock card neutre reseller';
        $body = '<p>Stock neutro basso per il rivenditore <b>' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '</b>.</p>'
            . '<p>Disponibilita residua: <b>' . (int) $available . '</b> card.</p>'
            . '<p>Soglia alert: <b>' . (int) $threshold . '</b> card.</p>'
            . '<p>Ultimo riferimento ordine: <b>' . htmlspecialchars((string) $referenceCode, ENT_QUOTES, 'UTF-8') . '</b>.</p>'
            . '<p>Snapshot fatturazione negozio: ' . htmlspecialchars($this->buildBillingSnapshot($resellerId), ENT_QUOTES, 'UTF-8') . '</p>';

        $sent = $this->sendEmailMessage($recipient, $subject, $body);
        if ($sent) {
            $recipientEsc = $this->esc($recipient);
            $this->mydb->query("INSERT INTO reseller_stock_alerts (reseller_id, available_qty, threshold_qty, sent_to)
                VALUES ('$resellerId', '$available', '$threshold', '$recipientEsc')");
        }
    }

    public function getDiscountPercentByCards($cards)
    {
        $cards = (int) $cards;
        if ($cards >= 100) {
            return 25.0;
        }
        if ($cards >= 50) {
            return 20.0;
        }
        return 15.0;
    }

    public function getPriceList()
    {
        $rows = $this->mydb->get_results("SELECT id, prezzo FROM cards WHERE id IN (1,2,3)");
        $prices = array(1 => 0.0, 2 => 0.0, 3 => 0.0);
        foreach ($rows as $row) {
            $prices[(int) $row['id']] = (float) $row['prezzo'];
        }
        return $prices;
    }

    public function getNeutralStockAvailable($resellerId)
    {
        $resellerId = (int) $resellerId;
        $availableCondition = $this->getNeutralResellerAvailableCondition($resellerId);
        $query = "SELECT COUNT(id) AS cnt
            FROM gestione_cards
            WHERE $availableCondition";

        $res = $this->mydb->get_results($query)[0];
        return (int) ($res['cnt'] ?? 0);
    }

    public function validateNeutralCardIdentifier($resellerId, $identifier)
    {
        $resellerId = (int) $resellerId;
        $identifierRaw = $this->normalizeCardIdentifier($identifier);
        if ($identifierRaw === '') {
            return array('success' => false, 'error' => 'Inserisci un identificativo card valido.');
        }

        $identifierEsc = $this->esc($identifierRaw);
        $availableCondition = $this->getNeutralResellerAvailableCondition($resellerId);
        $rows = $this->mydb->get_results("SELECT id, identificativo
            FROM gestione_cards
            WHERE $availableCondition
              AND identificativo = '$identifierEsc'
            LIMIT 1");

        if (count($rows) === 0) {
            return array(
                'success' => false,
                'error' => 'La card neutra indicata non e disponibile nello stock del rivenditore.'
            );
        }

        return array(
            'success' => true,
            'card' => array(
                'id' => (int) $rows[0]['id'],
                'identificativo' => (string) $rows[0]['identificativo']
            )
        );
    }

    private function reserveNeutralCardsForSale($resellerId, $qty, $referenceCode, $specificIdentifiers = array())
    {
        $qty = (int) $qty;
        if ($qty <= 0) {
            return array('success' => true, 'identifiers' => array());
        }

        $resellerId = (int) $resellerId;
        $referenceCode = $this->esc($referenceCode);
        $specificIdentifiers = is_array($specificIdentifiers) ? $specificIdentifiers : array();
        $cards = array();
        $availableCondition = $this->getNeutralResellerAvailableCondition($resellerId);

        if (count($specificIdentifiers) > 0) {
            $cleanIdentifiers = array();
            foreach ($specificIdentifiers as $identifier) {
                $identifier = $this->normalizeCardIdentifier($identifier);
                if ($identifier !== '') {
                    $cleanIdentifiers[$identifier] = $identifier;
                }
            }
            $cleanIdentifiers = array_values($cleanIdentifiers);

            if (count($cleanIdentifiers) !== $qty) {
                return array('success' => false, 'error' => 'Devi associare esattamente ' . $qty . ' card neutre prima del pagamento.');
            }

            $escapedIdentifiers = array();
            foreach ($cleanIdentifiers as $identifier) {
                $escapedIdentifiers[] = "'" . $this->esc($identifier) . "'";
            }
            $cards = $this->mydb->get_results("SELECT id, identificativo
                FROM gestione_cards
                WHERE $availableCondition
                  AND identificativo IN (" . implode(',', $escapedIdentifiers) . ")
                ORDER BY id ASC");

            if (count($cards) !== $qty) {
                return array(
                    'success' => false,
                    'error' => 'Una o piu card neutre selezionate non risultano piu disponibili nello stock del rivenditore.'
                );
            }
        } else {
            $orderBy = 'id ASC';
            if ($this->hasColumn('gestione_cards', 'reseller_assigned_at')) {
                $orderBy = "(reseller_assigned_at IS NULL) ASC, reseller_assigned_at ASC, id ASC";
            }
            $cards = $this->mydb->get_results("SELECT id, identificativo
                FROM gestione_cards
                WHERE $availableCondition
                ORDER BY $orderBy
                LIMIT $qty");
        }

        if (count($cards) < $qty) {
            return array('success' => false, 'error' => 'Card neutre insufficienti in negozio.');
        }

        $ids = array();
        $identifiers = array();
        foreach ($cards as $card) {
            $ids[] = (int) $card['id'];
            $identifiers[] = (string) $card['identificativo'];
        }
        $idsList = implode(',', $ids);

        $this->mydb->query("UPDATE gestione_cards
            SET _ordine = CONCAT('RSL-', '$referenceCode')
            WHERE id IN ($idsList)");

        $this->mydb->query("INSERT INTO reseller_neutral_stock_movements (reseller_id, qty, movement_type, reference_code, notes)
            VALUES ('$resellerId', '" . (0 - $qty) . "', 'sale', '$referenceCode', 'Vendita card neutre in negozio')");

        return array(
            'success' => true,
            'identifiers' => $identifiers
        );
    }

    private function syncReservedNeutralCardsToLegacyOrder($resellerId, $orderCode, $legacyOrderId)
    {
        $resellerId = (int) $resellerId;
        $legacyOrderId = (int) $legacyOrderId;
        if ($legacyOrderId <= 0) {
            return;
        }

        $referenceCodeEsc = $this->esc('RSL-' . $orderCode);
        $assignedCondition = $this->getNeutralAssignedCondition($resellerId);
        $this->mydb->query("UPDATE gestione_cards
            SET _ordine = '$legacyOrderId'
            WHERE $assignedCondition
              AND _ordine = '$referenceCodeEsc'");
    }

    private function releaseReservedNeutralCards($resellerId, $orderCode)
    {
        $resellerId = (int) $resellerId;
        $referenceCodeEsc = $this->esc('RSL-' . $orderCode);
        $assignedCondition = $this->getNeutralAssignedCondition($resellerId);

        $countRows = $this->mydb->get_results("SELECT COUNT(id) AS total
            FROM gestione_cards
            WHERE $assignedCondition
              AND _ordine = '$referenceCodeEsc'
            LIMIT 1");
        $releasedQty = (int) ($countRows[0]['total'] ?? 0);

        if ($releasedQty > 0) {
            $unlockResetSql = $this->hasColumn('gestione_cards', 'unlock_code') ? ', unlock_code = NULL' : '';
            $pendingResetSql = $this->hasColumn('gestione_cards', 'reseller_unlock_pending') ? ', reseller_unlock_pending = 0' : '';
            $this->mydb->query("UPDATE gestione_cards
                SET _ordine = NULL$unlockResetSql$pendingResetSql
                WHERE $assignedCondition
                  AND _ordine = '$referenceCodeEsc'");

            $this->mydb->query("INSERT INTO reseller_neutral_stock_movements (reseller_id, qty, movement_type, reference_code, notes)
                VALUES ('$resellerId', '$releasedQty', 'release', '$orderCode', 'Rilascio stock neutro per pagamento non riuscito')");
        }
    }

    private function createLegacyOrderFromSale($resellerId, $payload, $orderCode, $grossTotal, $shippingAmount, $resellerGroupId = 0)
    {
        $resellerId = (int) $resellerId;
        $resellerGroupId = (int) $resellerGroupId;
        $customerUserId = (int) ($payload['customer_user_id'] ?? 0);
        $orderUserId = $customerUserId > 0 ? $customerUserId : $resellerId;
        $neutralQty = max(0, (int) ($payload['neutral_qty'] ?? 0));
        $logoQty = max(0, (int) ($payload['logo_qty'] ?? 0));
        $customQty = max(0, (int) ($payload['custom_qty'] ?? 0));
        $orderStatus = $this->hasPhysicalFulfillment($logoQty, $customQty) ? '1' : '2';
        $total = round((float) $grossTotal + (float) $shippingAmount, 2);
        $orderCodeEsc = $this->esc($orderCode);
        $prices = $this->getPriceList();

        $shippingAddress = $this->normalizeShippingAddress($payload['shipping_address'] ?? array());
        $carrierId = (int) $this->getCarrierIdFromAddress($shippingAddress);

        $orderColumns = array('_utente', 'numero_ordine', 'stato', 'totale', 'id_corriere', '_rivenditore');
        $orderValues = array("'$orderUserId'", "'$orderCodeEsc'", "'$orderStatus'", "'$total'", "'$carrierId'", "'$resellerId'");
        if ($this->hasColumn('ordini', '_ordine_reseller_group')) {
            $orderColumns[] = '_ordine_reseller_group';
            $orderValues[] = "'$resellerGroupId'";
        }

        $this->mydb->query("INSERT INTO ordini (" . implode(', ', $orderColumns) . ")
            VALUES (" . implode(', ', $orderValues) . ")");

        $legacyOrderId = (int) $this->mydb->lastid();
        if ($legacyOrderId <= 0) {
            return 0;
        }

        if ($neutralQty > 0) {
            $this->mydb->query("INSERT INTO dettagli_ordine (_ordine, _card, grafica_gweb, quantita, prezzo_unitario)
                VALUES ('$legacyOrderId', '1', '0', '$neutralQty', '{$prices[1]}')");
        }
        if ($logoQty > 0) {
            $this->mydb->query("INSERT INTO dettagli_ordine (_ordine, _card, grafica_gweb, quantita, prezzo_unitario)
                VALUES ('$legacyOrderId', '2', '0', '$logoQty', '{$prices[2]}')");
        }
        if ($customQty > 0) {
            $this->mydb->query("INSERT INTO dettagli_ordine (_ordine, _card, grafica_gweb, quantita, prezzo_unitario)
                VALUES ('$legacyOrderId', '3', '1', '$customQty', '{$prices[3]}')");
        }

        return $legacyOrderId;
    }

    public function assignNeutralStockFromInventory($resellerId, $quantity, $fromUserId = 538, $notes = '', $ddtCode = '', $deliveryType = 'shipment')
    {
        $resellerId = (int) $resellerId;
        $fromUserId = (int) $fromUserId;
        $quantity = max(0, (int) $quantity);
        $ddtCode = trim((string) $ddtCode);
        $deliveryType = strtolower(trim((string) $deliveryType)) === 'manual' ? 'manual' : 'shipment';

        if ($quantity <= 0) {
            return array('success' => false, 'error' => 'Quantita non valida.');
        }

        $unassignedCondition = $this->getNeutralUnassignedCondition();
        $availableCentral = (int) $this->mydb->num_rows("SELECT id
            FROM gestione_cards
            WHERE _card = 1
              AND firstTap_Gweb = '0'
              AND (_utente_associato IS NULL OR _utente_associato = '0')
              AND $unassignedCondition");

        $cards = $this->mydb->get_results("SELECT id
            FROM gestione_cards
            WHERE _card = 1
              AND firstTap_Gweb = '0'
              AND (_utente_associato IS NULL OR _utente_associato = '0')
              AND $unassignedCondition
            ORDER BY id ASC
            LIMIT $quantity");

        if (count($cards) < $quantity) {
            return array(
                'success' => false,
                'error' => 'Stock centrale insufficiente. Disponibili: ' . $availableCentral . ' card neutre libere nel magazzino centrale.',
                'available_central' => $availableCentral,
                'source_user_id' => $fromUserId
            );
        }

        $ids = array();
        foreach ($cards as $card) {
            $ids[] = (int) $card['id'];
        }

        $idsList = implode(',', $ids);
        $pendingResetSql = $this->hasColumn('gestione_cards', 'reseller_unlock_pending') ? ", reseller_unlock_pending = 0" : "";
        $unlockResetSql = $this->hasColumn('gestione_cards', 'unlock_code') ? ", unlock_code = NULL" : "";
        $stockReference = 'ADMIN_TRANSFER_' . date('YmdHis') . '_' . $resellerId . '_' . substr(md5(uniqid('', true)), 0, 6);
        $stockReferenceEsc = $this->esc($stockReference);
        $supplyMetaSql = '';
        if ($this->hasColumn('gestione_cards', 'reseller_supply_reference')) {
            $supplyMetaSql .= ", reseller_supply_reference = '$stockReferenceEsc'";
        }
        if ($this->hasColumn('gestione_cards', 'reseller_supply_ddt_code')) {
            $supplyMetaSql .= ", reseller_supply_ddt_code = " . ($ddtCode !== '' ? "'" . $this->esc($ddtCode) . "'" : "NULL");
        }
        if ($this->hasColumn('gestione_cards', 'reseller_supply_delivery_type')) {
            $supplyMetaSql .= ", reseller_supply_delivery_type = '" . $this->esc($deliveryType) . "'";
        }
        if ($this->hasColumn('gestione_cards', 'reseller_assigned_at')) {
            $supplyMetaSql .= ", reseller_assigned_at = NOW()";
        }
        $assignmentSql = $this->getNeutralAssignmentUpdateSql($resellerId);
        $this->mydb->query("UPDATE gestione_cards SET $assignmentSql, firstTap_Gweb = '0'$pendingResetSql$unlockResetSql$supplyMetaSql WHERE id IN ($idsList)");

        $note = $this->esc($notes);
        $ddtCodeEsc = $this->esc($ddtCode);
        $deliveryTypeEsc = $this->esc($deliveryType);
        $movementColumns = array('reseller_id', 'qty', 'movement_type', 'reference_code', 'notes');
        $movementValues = array("'$resellerId'", "'$quantity'", "'assign'", "'$stockReferenceEsc'", "'$note'");
        if ($this->hasColumn('reseller_neutral_stock_movements', 'ddt_code')) {
            $movementColumns[] = 'ddt_code';
            $movementValues[] = ($ddtCode !== '' ? "'$ddtCodeEsc'" : 'NULL');
        }
        if ($this->hasColumn('reseller_neutral_stock_movements', 'delivery_type')) {
            $movementColumns[] = 'delivery_type';
            $movementValues[] = "'$deliveryTypeEsc'";
        }
        $this->mydb->query("INSERT INTO reseller_neutral_stock_movements (" . implode(', ', $movementColumns) . ")
            VALUES (" . implode(', ', $movementValues) . ")");

        return array('success' => true, 'assigned' => $quantity, 'available_now' => $this->getNeutralStockAvailable($resellerId));
    }

    public function assignNeutralCardToResellerByIdentifier($resellerId, $identifier, $adminId = 0, $notes = '', $ddtCode = '', $deliveryType = 'shipment', $supplyReferenceOverride = '')
    {
        $resellerId = (int) $resellerId;
        $adminId = (int) $adminId;
        $identifierRaw = $this->normalizeCardIdentifier($identifier);
        $supplyReferenceOverride = trim((string) $supplyReferenceOverride);
        $ddtCode = trim((string) $ddtCode);
        $deliveryType = strtolower(trim((string) $deliveryType)) === 'manual' ? 'manual' : 'shipment';
        if ($resellerId <= 0 || $identifierRaw === '') {
            return array('success' => false, 'error' => 'Parametri non validi.');
        }

        $identifierEsc = $this->esc($identifierRaw);
        $rivenditoreSelect = $this->hasColumn('gestione_cards', '_rivenditore') ? "_rivenditore" : "NULL";
        $utenteSelect = $this->hasColumn('gestione_cards', '_utente') ? "_utente" : "NULL";
        $supplyReferenceSelect = $this->hasColumn('gestione_cards', 'reseller_supply_reference') ? "reseller_supply_reference" : "NULL";
        $rows = $this->mydb->get_results("SELECT id, identificativo, firstTap_Gweb,
                $rivenditoreSelect AS reseller_owner,
                $utenteSelect AS current_user_owner,
                $supplyReferenceSelect AS supply_reference
            FROM gestione_cards
            WHERE _card = 1
              AND (_utente_associato IS NULL OR _utente_associato = '0')
              AND identificativo = '$identifierEsc'
            LIMIT 1");

        if (count($rows) === 0) {
            return array('success' => false, 'error' => 'Card neutra non trovata o gia associata a un cliente.');
        }

        $card = $rows[0];
        $currentReseller = (int) ($card['reseller_owner'] ?? 0);
        $currentUserOwner = (int) ($card['current_user_owner'] ?? 0);
        if ($currentReseller <= 0 && $currentUserOwner > 0) {
            $userRows = $this->mydb->get_results("SELECT id
                FROM utenti
                WHERE id = '$currentUserOwner' AND _tipologia_utente = '2'
                LIMIT 1");
            if (count($userRows) === 1) {
                $currentReseller = $currentUserOwner;
            }
        }
        if ($currentReseller > 0 && $currentReseller !== $resellerId) {
            return array('success' => false, 'error' => 'Questa card neutra e gia associata a un altro rivenditore.');
        }
        if ($currentReseller === $resellerId) {
            if ($ddtCode !== '' && ($this->hasColumn('gestione_cards', 'reseller_supply_ddt_code') || $this->hasColumn('reseller_neutral_stock_movements', 'ddt_code'))) {
                $cardId = (int) ($card['id'] ?? 0);
                $identifierCardEsc = $this->esc((string) ($card['identificativo'] ?? $identifierRaw));
                $ddtCodeEsc = $this->esc($ddtCode);
                $deliveryTypeEsc = $this->esc($deliveryType);

                if ($cardId > 0 && $this->hasColumn('gestione_cards', 'reseller_supply_ddt_code')) {
                    $deliverySql = $this->hasColumn('gestione_cards', 'reseller_supply_delivery_type')
                        ? ", reseller_supply_delivery_type = '$deliveryTypeEsc'"
                        : "";
                    $this->mydb->query("UPDATE gestione_cards
                        SET reseller_supply_ddt_code = '$ddtCodeEsc'$deliverySql
                        WHERE id = '$cardId'
                        LIMIT 1");
                }

                if ($this->hasColumn('reseller_neutral_stock_movements', 'ddt_code')) {
                    $openWhere = $this->hasColumn('reseller_neutral_stock_movements', 'invoice_batch_id')
                        ? " AND (invoice_batch_id IS NULL OR invoice_batch_id = '0')"
                        : "";
                    $deliverySql = $this->hasColumn('reseller_neutral_stock_movements', 'delivery_type')
                        ? ", delivery_type = '$deliveryTypeEsc'"
                        : "";
                    $referenceForMovement = trim((string) ($card['supply_reference'] ?? ''));
                    if ($referenceForMovement === '') {
                        $referenceForMovement = (string) ($card['identificativo'] ?? $identifierRaw);
                    }
                    $referenceForMovementEsc = $this->esc($referenceForMovement);
                    $this->mydb->query("UPDATE reseller_neutral_stock_movements
                        SET ddt_code = '$ddtCodeEsc'$deliverySql
                        WHERE reseller_id = '$resellerId'
                          AND movement_type = 'assign'
                          AND reference_code = '$referenceForMovementEsc'$openWhere");
                }
            }

            return array(
                'success' => true,
                'already_assigned' => true,
                'identifier' => (string) $card['identificativo'],
                'available_now' => $this->getNeutralStockAvailable($resellerId)
            );
        }

        $supplyMetaSql = '';
        $supplyReferenceValue = $supplyReferenceOverride !== '' ? $supplyReferenceOverride : $identifierRaw;
        $supplyReferenceEsc = $this->esc($supplyReferenceValue);
        if ($this->hasColumn('gestione_cards', 'reseller_supply_reference')) {
            $supplyMetaSql .= ", reseller_supply_reference = '$supplyReferenceEsc'";
        }
        if ($this->hasColumn('gestione_cards', 'reseller_supply_ddt_code')) {
            $supplyMetaSql .= ", reseller_supply_ddt_code = " . ($ddtCode !== '' ? "'" . $this->esc($ddtCode) . "'" : "NULL");
        }
        if ($this->hasColumn('gestione_cards', 'reseller_supply_delivery_type')) {
            $supplyMetaSql .= ", reseller_supply_delivery_type = '" . $this->esc($deliveryType) . "'";
        }
        if ($this->hasColumn('gestione_cards', 'reseller_assigned_at')) {
            $supplyMetaSql .= ", reseller_assigned_at = NOW()";
        }

        $assignmentSql = $this->getNeutralAssignmentUpdateSql($resellerId);
        $this->mydb->query("UPDATE gestione_cards
            SET $assignmentSql, firstTap_Gweb = '0'" . ($this->hasColumn('gestione_cards', 'reseller_unlock_pending') ? ", reseller_unlock_pending = 0" : '') . ($this->hasColumn('gestione_cards', 'unlock_code') ? ", unlock_code = NULL" : '') . $supplyMetaSql . "
            WHERE id = '" . (int) $card['id'] . "'
            LIMIT 1");

        $noteParts = array();
        if ($adminId > 0) {
            $noteParts[] = 'Admin #' . $adminId;
        }
        if (trim((string) $notes) !== '') {
            $noteParts[] = trim((string) $notes);
        }
        $note = $this->esc(implode(' - ', $noteParts));
        $ddtCodeEsc = $this->esc($ddtCode);
        $deliveryTypeEsc = $this->esc($deliveryType);
        $movementColumns = array('reseller_id', 'qty', 'movement_type', 'reference_code', 'notes');
        $movementValues = array("'$resellerId'", "'1'", "'assign'", "'$supplyReferenceEsc'", "'$note'");
        if ($this->hasColumn('reseller_neutral_stock_movements', 'ddt_code')) {
            $movementColumns[] = 'ddt_code';
            $movementValues[] = ($ddtCode !== '' ? "'$ddtCodeEsc'" : 'NULL');
        }
        if ($this->hasColumn('reseller_neutral_stock_movements', 'delivery_type')) {
            $movementColumns[] = 'delivery_type';
            $movementValues[] = "'$deliveryTypeEsc'";
        }
        $this->mydb->query("INSERT INTO reseller_neutral_stock_movements (" . implode(', ', $movementColumns) . ")
            VALUES (" . implode(', ', $movementValues) . ")");

        return array(
            'success' => true,
            'already_assigned' => false,
            'identifier' => (string) $card['identificativo'],
            'available_now' => $this->getNeutralStockAvailable($resellerId)
        );
    }

    public function assignNeutralCardsBatchToReseller($resellerId, $identifiers, $adminId = 0, $notes = '', $ddtCode = '', $deliveryType = 'shipment')
    {
        $items = array();
        if (is_array($identifiers)) {
            foreach ($identifiers as $identifier) {
                $identifier = $this->normalizeCardIdentifier($identifier);
                if ($identifier !== '') {
                    $items[$identifier] = $identifier;
                }
            }
        }
        $items = array_values($items);
        if (count($items) === 0) {
            return array('success' => false, 'error' => 'Nessuna card da associare.');
        }

        $batchReference = 'BATCH_' . date('YmdHis') . '_' . (int) $resellerId . '_' . substr(md5(uniqid('', true)), 0, 6);
        $results = array();
        $successCount = 0;
        $failedCount = 0;
        foreach ($items as $identifier) {
            $result = $this->assignNeutralCardToResellerByIdentifier($resellerId, $identifier, $adminId, $notes, $ddtCode, $deliveryType, $batchReference);
            $results[] = array(
                'identifier' => $identifier,
                'success' => !empty($result['success']),
                'already_assigned' => !empty($result['already_assigned']),
                'error' => (string) ($result['error'] ?? ''),
                'available_now' => (int) ($result['available_now'] ?? 0)
            );
            if (!empty($result['success'])) {
                $successCount++;
            } else {
                $failedCount++;
            }
        }

        return array(
            'success' => ($successCount > 0 && $failedCount === 0),
            'partial' => ($successCount > 0 && $failedCount > 0),
            'assigned_count' => $successCount,
            'failed_count' => $failedCount,
            'results' => $results,
            'available_now' => $this->getNeutralStockAvailable((int) $resellerId)
        );
    }

    private function generatePlatformOrderCode()
    {
        $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $code = '';
        for ($i = 0; $i < 5; $i++) {
            $code .= $characters[rand(0, strlen($characters) - 1)];
        }
        return $code;
    }

    private function generateOrderCode()
    {
        return $this->generatePlatformOrderCode();
    }

    private function generateNeutralUnlockCode()
    {
        return str_pad((string) rand(0, 9999), 4, '0', STR_PAD_LEFT);
    }

    private function persistNeutralUnlockCode($resellerGroupId, $unlockCode, $existingNotes = '')
    {
        $resellerGroupId = (int) $resellerGroupId;
        $unlockCode = trim((string) $unlockCode);
        if ($resellerGroupId <= 0 || $unlockCode === '') {
            return;
        }

        $unlockCodeEsc = $this->esc($unlockCode);
        if ($this->hasColumn('reseller_order_groups', 'unlock_code')) {
            $this->mydb->query("UPDATE reseller_order_groups
                SET unlock_code = '$unlockCodeEsc'
                WHERE id = '$resellerGroupId'
                LIMIT 1");
            return;
        }

        $notesText = trim((string) $existingNotes);
        if ($notesText !== '') {
            $notesText .= "\n";
        }
        $notesText .= 'Codice sblocco neutre: ' . $unlockCode;
        $notesEsc = $this->esc($notesText);
        $this->mydb->query("UPDATE reseller_order_groups
            SET notes = '$notesEsc'
            WHERE id = '$resellerGroupId'
            LIMIT 1");
    }

    private function applyNeutralUnlockCodeToOrderCards($resellerId, $orderReference, $unlockCode)
    {
        $resellerId = (int) $resellerId;
        $unlockCode = trim((string) $unlockCode);
        if ($resellerId <= 0 || $unlockCode === '' || !$this->hasColumn('gestione_cards', 'unlock_code')) {
            return;
        }

        $assignedCondition = $this->getNeutralAssignedCondition($resellerId);
        $unlockCodeEsc = $this->esc($unlockCode);
        $orderReference = trim((string) $orderReference);
        if ($orderReference === '') {
            return;
        }

        if (ctype_digit($orderReference)) {
            $orderWhere = "_ordine = '" . (int) $orderReference . "'";
        } else {
            $orderCodeEsc = $this->esc('RSL-' . $orderReference);
            $orderWhere = "_ordine = '$orderCodeEsc'";
        }

        $pendingSql = $this->hasColumn('gestione_cards', 'reseller_unlock_pending') ? ", reseller_unlock_pending = 1" : '';
        $this->mydb->query("UPDATE gestione_cards
            SET firstTap_Gweb = '1', unlock_code = '$unlockCodeEsc'$pendingSql
            WHERE $assignedCondition
              AND _card = 1
              AND $orderWhere");
    }

    public function getMonthCardsSold($resellerId, $monthKey = null)
    {
        $resellerId = (int) $resellerId;
        if (!$this->hasTable('reseller_order_groups')) {
            return 0;
        }
        $monthKey = $this->esc($monthKey ?: $this->monthKey());

        $query = "SELECT COALESCE(SUM(neutral_qty + logo_qty + custom_qty),0) AS total_cards
            FROM reseller_order_groups
            WHERE reseller_id = '$resellerId'
              AND month_key = '$monthKey'";

        $res = $this->mydb->get_results($query)[0];
        return (int) ($res['total_cards'] ?? 0);
    }

    public function createSale($resellerId, $payload)
    {
        $resellerId = (int) $resellerId;
        $billingStatus = $this->getResellerBillingRequirementStatus($resellerId);
        if (empty($billingStatus['complete'])) {
            return array('success' => false, 'error' => 'Completa i dati fiscali del rivenditore prima di registrare vendite o confermare richieste.');
        }

        $neutralQty = max(0, (int) ($payload['neutral_qty'] ?? 0));
        $logoQty = max(0, (int) ($payload['logo_qty'] ?? 0));
        $customQty = max(0, (int) ($payload['custom_qty'] ?? 0));
        $shippingAmount = max(0.0, (float) ($payload['shipping_amount'] ?? 0));
        $customerEmailRaw = trim((string) ($payload['customer_email'] ?? ''));
        $customerEmail = $this->esc($customerEmailRaw);
        $requireNeutralIdentifiers = !empty($payload['require_neutral_identifiers']);
        $neutralIdentifiers = array();
        if (!empty($payload['neutral_identifiers']) && is_array($payload['neutral_identifiers'])) {
            foreach ($payload['neutral_identifiers'] as $identifier) {
                $identifier = $this->normalizeCardIdentifier($identifier);
                if ($identifier !== '') {
                    $neutralIdentifiers[$identifier] = $identifier;
                }
            }
            $neutralIdentifiers = array_values($neutralIdentifiers);
        }
        $shippingAddressData = $this->normalizeShippingAddress($payload['shipping_address'] ?? array());
        if ($shippingAmount <= 0 && !empty($shippingAddressData)) {
            $shippingAmount = $this->getShippingPriceFromAddress($shippingAddressData);
        }

        $totalQty = $neutralQty + $logoQty + $customQty;
        if ($totalQty <= 0) {
            return array('success' => false, 'error' => 'Seleziona almeno una card.');
        }

        if ($neutralQty > 0) {
            if ($customerEmailRaw === '' || !filter_var($customerEmailRaw, FILTER_VALIDATE_EMAIL)) {
                return array('success' => false, 'error' => 'Per associare le card neutre devi inserire una email cliente valida.');
            }
            if ($requireNeutralIdentifiers && count($neutralIdentifiers) !== $neutralQty) {
                return array('success' => false, 'error' => 'Associa tutte le card neutre al cliente prima del pagamento.');
            }
        }

        $hasPhysicalFulfillment = $this->hasPhysicalFulfillment($logoQty, $customQty);
        if ($hasPhysicalFulfillment) {
            if ($customerEmailRaw === '' || !filter_var($customerEmailRaw, FILTER_VALIDATE_EMAIL)) {
                return array('success' => false, 'error' => 'Per card con logo o personalizzate inserisci una email cliente valida.');
            }
            if (!$this->isShippingAddressComplete($shippingAddressData)) {
                return array('success' => false, 'error' => 'Completa l\'indirizzo di spedizione del cliente.');
            }
            if ($shippingAmount <= 0 || $this->getCarrierIdFromAddress($shippingAddressData) === '') {
                return array('success' => false, 'error' => 'Seleziona un corriere valido per la spedizione.');
            }
        } else if ($customerEmailRaw !== '' && !filter_var($customerEmailRaw, FILTER_VALIDATE_EMAIL)) {
            return array('success' => false, 'error' => 'L\'email cliente non e valida.');
        }

        if (!$hasPhysicalFulfillment) {
            $shippingAmount = 0.0;
            $shippingAddressData = array();
        }

        $customerAccount = null;
        $customerUserId = (int) ($payload['customer_user_id'] ?? 0);
        if ($customerUserId <= 0 && $customerEmailRaw !== '' && filter_var($customerEmailRaw, FILTER_VALIDATE_EMAIL)) {
            $customerAccount = $this->getOrCreateCustomerForRequest($customerEmailRaw);
            $customerUserId = (int) ($customerAccount['user_id'] ?? 0);
            $payload['customer_user_id'] = $customerUserId;
        }
        if ($hasPhysicalFulfillment && $customerUserId > 0 && $this->isShippingAddressComplete($shippingAddressData)) {
            if (($customerAccount && !empty($customerAccount['is_new'])) || !$this->hasDeliveryAddress($customerUserId)) {
                $this->saveCustomerShippingAddress($customerUserId, $shippingAddressData);
            }
        }

        $neutralAvailable = $this->getNeutralStockAvailable($resellerId);
        if ($neutralQty > $neutralAvailable) {
            return array(
                'success' => false,
                'error' => 'Card neutre insufficienti in negozio.',
                'neutral_available' => $neutralAvailable
            );
        }

        $prices = $this->getPriceList();
        $grossTotal = ($neutralQty * $prices[1]) + ($logoQty * $prices[2]) + ($customQty * $prices[3]);

        $monthKey = $this->monthKey();
        $cardsBefore = $this->getMonthCardsSold($resellerId, $monthKey);
        $cardsAfter = $cardsBefore + $totalQty;

        $discountPercent = $this->getDiscountPercentByCards($cardsAfter);
        $discountAmount = round($grossTotal * ($discountPercent / 100), 2);
        $netDueCompany = round(($grossTotal - $discountAmount) + $shippingAmount, 2);
        $resellerMargin = round(($grossTotal + $shippingAmount) - $netDueCompany, 2);

        $orderCode = $this->generateOrderCode();
        $totalToCharge = round($grossTotal + $shippingAmount, 2);
        $reserved = $this->reserveNeutralCardsForSale($resellerId, $neutralQty, $orderCode, $requireNeutralIdentifiers ? $neutralIdentifiers : array());
        if (empty($reserved['success'])) {
            return array('success' => false, 'error' => (string) ($reserved['error'] ?? 'Impossibile riservare le card neutre.'));
        }

        $selectedPaymentMethod = $this->resolvePaymentMethod($resellerId, (int) ($payload['payment_method_id'] ?? 0));
        if (!$selectedPaymentMethod) {
            $this->releaseReservedNeutralCards($resellerId, $orderCode);
            return array('success' => false, 'error' => 'Salva prima un metodo di pagamento reseller da usare per questo ordine.');
        }

        $paymentResult = $this->chargeResellerOrder($resellerId, $selectedPaymentMethod, $totalToCharge, $orderCode, $payload);
        if (empty($paymentResult['success'])) {
            $this->releaseReservedNeutralCards($resellerId, $orderCode);
            return array(
                'success' => false,
                'error' => (string) ($paymentResult['error'] ?? 'Pagamento reseller non riuscito.'),
                'payment_method' => $selectedPaymentMethod,
                'payment_reference' => (string) ($paymentResult['reference'] ?? '')
            );
        }

        $shippingAddress = !empty($shippingAddressData) ? $this->esc(json_encode($shippingAddressData)) : '';
        $billingSnapshot = $this->buildBillingSnapshot($resellerId);
        $customerUserId = (int) ($payload['customer_user_id'] ?? 0);
        $notesRaw = trim((string) ($payload['notes'] ?? ''));
        if ($billingSnapshot !== '') {
            $notesRaw = trim($notesRaw . "\n" . 'Fatturazione reseller: ' . $billingSnapshot);
        }
        $notes = $this->esc($notesRaw);
        $paymentMethodId = (int) ($selectedPaymentMethod['id'] ?? 0);
        $paymentProvider = $this->esc((string) ($paymentResult['provider'] ?? ($selectedPaymentMethod['provider'] ?? '')));
        $paymentReference = $this->esc((string) ($paymentResult['reference'] ?? ''));
        $neutralUnlockCode = $neutralQty > 0 ? $this->generateNeutralUnlockCode() : '';

        $orderGroupColumns = array(
            'reseller_id',
            'order_code'
        );
        $orderGroupValues = array(
            "'$resellerId'",
            "'$orderCode'"
        );
        if ($this->hasColumn('reseller_order_groups', 'payment_method_id')) {
            $orderGroupColumns[] = 'payment_method_id';
            $orderGroupValues[] = "'$paymentMethodId'";
        }
        if ($this->hasColumn('reseller_order_groups', 'payment_provider')) {
            $orderGroupColumns[] = 'payment_provider';
            $orderGroupValues[] = "'$paymentProvider'";
        }
        if ($this->hasColumn('reseller_order_groups', 'payment_reference')) {
            $orderGroupColumns[] = 'payment_reference';
            $orderGroupValues[] = "'$paymentReference'";
        }
        if ($this->hasColumn('reseller_order_groups', 'paid_at')) {
            $orderGroupColumns[] = 'paid_at';
            $orderGroupValues[] = 'NOW()';
        }
        $orderGroupColumns = array_merge($orderGroupColumns, array(
            'customer_email',
            'neutral_qty', 'logo_qty', 'custom_qty',
            'neutral_unit_price', 'logo_unit_price', 'custom_unit_price',
            'shipping_amount', 'gross_total',
            'discount_percent', 'discount_amount',
            'net_due_company', 'reseller_margin',
            'month_key', 'payment_status', 'shipping_address', 'notes'
        ));
        $orderGroupValues = array_merge($orderGroupValues, array(
            "'$customerEmail'",
            "'$neutralQty'", "'$logoQty'", "'$customQty'",
            "'{$prices[1]}'", "'{$prices[2]}'", "'{$prices[3]}'",
            "'$shippingAmount'", "'$grossTotal'",
            "'$discountPercent'", "'$discountAmount'",
            "'$netDueCompany'", "'$resellerMargin'",
            "'$monthKey'", "'paid'", "'$shippingAddress'", "'$notes'"
        ));

        $this->mydb->query("INSERT INTO reseller_order_groups (" . implode(', ', $orderGroupColumns) . ")
            VALUES (" . implode(', ', $orderGroupValues) . ")");
        $resellerGroupId = (int) $this->mydb->lastid();
        if ($neutralUnlockCode !== '') {
            $this->persistNeutralUnlockCode($resellerGroupId, $neutralUnlockCode, $notesRaw);
            $this->applyNeutralUnlockCodeToOrderCards($resellerId, $orderCode, $neutralUnlockCode);
        }

        $payload['reseller_id'] = $resellerId;
        $postPaymentWarnings = array();
        $legacyOrderId = 0;
        $legacyStatus = array('success' => false, 'skipped' => true);
        try {
            $legacyOrderId = $this->createLegacyOrderFromSale($resellerId, $payload, $orderCode, $grossTotal, $shippingAmount, $resellerGroupId);
            if ($legacyOrderId > 0) {
                $this->syncReservedNeutralCardsToLegacyOrder($resellerId, $orderCode, $legacyOrderId);
                if ($neutralUnlockCode !== '') {
                    $this->applyNeutralUnlockCodeToOrderCards($resellerId, (string) $legacyOrderId, $neutralUnlockCode);
                }
                if ($neutralQty > 0 && $customerUserId > 0) {
                    $this->assignReservedNeutralCardsToCustomer($resellerId, (string) $legacyOrderId, $customerUserId);
                }
                if ($this->hasColumn('reseller_order_groups', 'legacy_order_id')) {
                    $orderCodeEsc = $this->esc($orderCode);
                    $this->mydb->query("UPDATE reseller_order_groups
                        SET legacy_order_id = '$legacyOrderId'
                        WHERE reseller_id = '$resellerId' AND order_code = '$orderCodeEsc'
                        LIMIT 1");
                }
                $this->createLegacyTransactionForSale($legacyOrderId, $payload, $totalToCharge, $paymentResult);
                $legacyStatus = array('success' => true, 'legacy_order_id' => $legacyOrderId);
            } else {
                $legacyStatus = array('success' => false, 'error' => 'Ordine piattaforma non creato.');
                $postPaymentWarnings[] = 'Ordine piattaforma non creato automaticamente.';
                if ($neutralQty > 0 && $customerUserId > 0) {
                    $this->assignReservedNeutralCardsToCustomer($resellerId, (string) $orderCode, $customerUserId);
                }
            }
        } catch (\Throwable $e) {
            error_log('Reseller legacy order creation failed: ' . $e->getMessage());
            $legacyStatus = array('success' => false, 'error' => $e->getMessage());
            $postPaymentWarnings[] = 'Ordine piattaforma non sincronizzato: ' . $e->getMessage();
            if ($neutralQty > 0 && $customerUserId > 0) {
                try {
                    $this->assignReservedNeutralCardsToCustomer($resellerId, (string) $orderCode, $customerUserId);
                } catch (\Throwable $assignError) {
                    error_log('Reseller neutral assignment after legacy failure failed: ' . $assignError->getMessage());
                    $postPaymentWarnings[] = 'Associazione card neutre da verificare: ' . $assignError->getMessage();
                }
            }
        }

        try {
            $this->maybeSendLowStockAlert($resellerId, $orderCode);
        } catch (\Throwable $e) {
            error_log('Reseller low stock alert failed: ' . $e->getMessage());
            $postPaymentWarnings[] = 'Alert stock non inviato: ' . $e->getMessage();
        }
        try {
            $teamleaderSync = $this->syncOrderGroupToTeamleader($resellerId, $resellerGroupId);
        } catch (\Throwable $e) {
            error_log('Reseller Teamleader sync failed: ' . $e->getMessage());
            $teamleaderSync = array(
                'success' => false,
                'error' => 'Sincronizzazione Teamleader non completata: ' . $e->getMessage()
            );
            $this->markOrderGroupTeamleaderSync($resellerGroupId, 'failed', $teamleaderSync['error']);
        }

        try {
            $settlement = $this->recomputeSettlement($resellerId, $monthKey);
        } catch (\Throwable $e) {
            error_log('Reseller settlement recompute failed: ' . $e->getMessage());
            $settlement = null;
            $postPaymentWarnings[] = 'Ricalcolo saldo mensile non completato: ' . $e->getMessage();
        }

        $saleResult = array(
            'success' => true,
            'order_code' => $orderCode,
            'month_key' => $monthKey,
            'gross_total' => $grossTotal,
            'shipping_amount' => $shippingAmount,
            'neutral_unit_price' => (float) $prices[1],
            'logo_unit_price' => (float) $prices[2],
            'custom_unit_price' => (float) $prices[3],
            'discount_percent' => $discountPercent,
            'discount_amount' => $discountAmount,
            'net_due_company' => $netDueCompany,
            'reseller_margin' => $resellerMargin,
            'legacy_order_id' => $legacyOrderId,
            'payment_provider' => (string) ($paymentResult['provider'] ?? ''),
            'payment_reference' => (string) ($paymentResult['reference'] ?? ''),
            'neutral_unlock_code' => $neutralUnlockCode,
            'neutral_identifiers' => $reserved['identifiers'] ?? array(),
            'neutral_available' => $this->getNeutralStockAvailable($resellerId),
            'settlement' => $settlement,
            'teamleader_sync' => $teamleaderSync,
            'legacy_order_status' => $legacyStatus,
            'warnings' => $postPaymentWarnings
        );

        $saleResult['notification_status'] = !empty($payload['send_notifications'])
            ? $this->sendDirectSaleConfirmationEmails($resellerId, $payload, $saleResult, $customerAccount)
            : array('success' => true, 'skipped' => true);

        return $saleResult;
    }

    public function recomputeSettlement($resellerId, $monthKey = null)
    {
        $resellerId = (int) $resellerId;
        if (!$this->hasTable('reseller_order_groups') || !$this->hasTable('reseller_settlements')) {
            return null;
        }
        $monthKey = $this->esc($monthKey ?: $this->monthKey());

        $agg = $this->mydb->get_results("SELECT
                COALESCE(SUM(neutral_qty + logo_qty + custom_qty), 0) AS total_cards,
                COALESCE(SUM(gross_total), 0) AS gross_total,
                COALESCE(SUM(shipping_amount), 0) AS shipping_total
            FROM reseller_order_groups
            WHERE reseller_id = '$resellerId'
              AND month_key = '$monthKey'")[0];

        $totalCards = (int) ($agg['total_cards'] ?? 0);
        $grossTotal = round((float) ($agg['gross_total'] ?? 0), 2);
        $shippingTotal = round((float) ($agg['shipping_total'] ?? 0), 2);

        $discountPercent = $this->getDiscountPercentByCards($totalCards);
        $discountAmount = round($grossTotal * ($discountPercent / 100), 2);
        $netDueCompany = round(($grossTotal - $discountAmount) + $shippingTotal, 2);
        $resellerMargin = round(($grossTotal + $shippingTotal) - $netDueCompany, 2);

        $existing = $this->getSettlement($resellerId, $monthKey);

        if (!$existing) {
            $this->mydb->query("INSERT INTO reseller_settlements (
                reseller_id, month_key, total_cards, gross_total, shipping_total,
                discount_percent, discount_amount, net_due_company, reseller_margin, status
            ) VALUES (
                '$resellerId', '$monthKey', '$totalCards', '$grossTotal', '$shippingTotal',
                '$discountPercent', '$discountAmount', '$netDueCompany', '$resellerMargin', 'open'
            )");
        } else if (($existing['status'] ?? '') !== 'paid') {
            $this->mydb->query("UPDATE reseller_settlements SET
                total_cards = '$totalCards',
                gross_total = '$grossTotal',
                shipping_total = '$shippingTotal',
                discount_percent = '$discountPercent',
                discount_amount = '$discountAmount',
                net_due_company = '$netDueCompany',
                reseller_margin = '$resellerMargin'
            WHERE reseller_id = '$resellerId' AND month_key = '$monthKey'");
        }

        return $this->getSettlement($resellerId, $monthKey);
    }

    public function getSettlement($resellerId, $monthKey = null)
    {
        $resellerId = (int) $resellerId;
        if (!$this->hasTable('reseller_settlements')) {
            return null;
        }
        $monthKey = $this->esc($monthKey ?: $this->monthKey());

        $res = $this->mydb->get_results("SELECT * FROM reseller_settlements WHERE reseller_id = '$resellerId' AND month_key = '$monthKey' LIMIT 1");
        if (count($res) === 0) {
            return null;
        }
        return $res[0];
    }

    public function savePaymentMethod($resellerId, $provider, $data = array())
    {
        $resellerId = (int) $resellerId;
        $provider = strtolower(trim((string) $provider));
        if (!$this->hasTable('reseller_payment_methods')) {
            return array('success' => false, 'error' => 'Tabella metodi reseller non disponibile.');
        }

        if ($provider !== 'stripe' && $provider !== 'paypal') {
            return array('success' => false, 'error' => 'Provider non supportato.');
        }

        $label = $this->esc((string) ($data['masked_label'] ?? ''));
        $stripeCustomer = $this->esc((string) ($data['stripe_customer_id'] ?? ''));
        $stripeMethod = $this->esc((string) ($data['stripe_payment_method_id'] ?? ''));
        $paypalAgreement = $this->esc((string) ($data['paypal_billing_agreement'] ?? ''));
        $paypalPayer = $this->esc((string) ($data['paypal_payer_id'] ?? ''));

        if ($provider === 'stripe' && ($stripeCustomer === '' || $stripeMethod === '')) {
            return array('success' => false, 'error' => 'Dati Stripe incompleti.');
        }

        if ($provider === 'paypal' && $paypalPayer === '') {
            return array('success' => false, 'error' => 'Dati PayPal incompleti.');
        }

        $setDefault = !empty($data['set_default']);
        $hasDefault = $this->mydb->num_rows("SELECT id FROM reseller_payment_methods WHERE reseller_id = '$resellerId' AND active = 1 AND is_default = 1 LIMIT 1") > 0;
        if (!$hasDefault) {
            $setDefault = true;
        }

        if ($setDefault) {
            $this->mydb->query("UPDATE reseller_payment_methods SET is_default = 0 WHERE reseller_id = '$resellerId'");
        }

        $isDefault = $setDefault ? 1 : 0;

        $this->mydb->query("INSERT INTO reseller_payment_methods (
            reseller_id, provider,
            stripe_customer_id, stripe_payment_method_id,
            paypal_billing_agreement, paypal_payer_id,
            masked_label, is_default, active
        ) VALUES (
            '$resellerId', '$provider',
            '$stripeCustomer', '$stripeMethod',
            '$paypalAgreement', '$paypalPayer',
            '$label', '$isDefault', 1
        )");

        return array('success' => true, 'payment_method_id' => (int) $this->mydb->lastid(), 'is_default' => $isDefault);
    }

    public function setDefaultPaymentMethod($resellerId, $paymentMethodId)
    {
        $resellerId = (int) $resellerId;
        $paymentMethodId = (int) $paymentMethodId;
        if (!$this->hasTable('reseller_payment_methods')) {
            return array('success' => false, 'error' => 'Tabella metodi reseller non disponibile.');
        }

        $method = $this->getPaymentMethodById($resellerId, $paymentMethodId);
        if (!$method) {
            return array('success' => false, 'error' => 'Metodo di pagamento non trovato.');
        }

        $this->mydb->query("UPDATE reseller_payment_methods SET is_default = 0 WHERE reseller_id = '$resellerId'");
        $this->mydb->query("UPDATE reseller_payment_methods SET is_default = 1 WHERE reseller_id = '$resellerId' AND id = '$paymentMethodId' AND active = 1");

        return array('success' => true, 'payment_method_id' => $paymentMethodId);
    }

    public function deletePaymentMethod($resellerId, $paymentMethodId)
    {
        $resellerId = (int) $resellerId;
        $paymentMethodId = (int) $paymentMethodId;
        if (!$this->hasTable('reseller_payment_methods')) {
            return array('success' => false, 'error' => 'Tabella metodi reseller non disponibile.');
        }

        $method = $this->getPaymentMethodById($resellerId, $paymentMethodId);
        if (!$method) {
            return array('success' => false, 'error' => 'Metodo di pagamento non trovato.');
        }

        $this->mydb->query("UPDATE reseller_payment_methods
            SET active = 0, is_default = 0
            WHERE reseller_id = '$resellerId' AND id = '$paymentMethodId'
            LIMIT 1");

        $next = $this->mydb->get_results("SELECT id
            FROM reseller_payment_methods
            WHERE reseller_id = '$resellerId' AND active = 1
            ORDER BY id DESC
            LIMIT 1");
        if (count($next) === 1) {
            $nextId = (int) ($next[0]['id'] ?? 0);
            if ($nextId > 0) {
                $this->mydb->query("UPDATE reseller_payment_methods
                    SET is_default = 1
                    WHERE reseller_id = '$resellerId' AND id = '$nextId'
                    LIMIT 1");
            }
        }

        return array('success' => true, 'payment_method_id' => $paymentMethodId);
    }

    public function getDefaultPaymentMethod($resellerId)
    {
        $resellerId = (int) $resellerId;
        if (!$this->hasTable('reseller_payment_methods')) {
            return null;
        }
        $res = $this->mydb->get_results("SELECT * FROM reseller_payment_methods
            WHERE reseller_id = '$resellerId' AND active = 1
            ORDER BY is_default DESC, id DESC
            LIMIT 1");
        if (count($res) === 0) {
            return null;
        }
        return $res[0];
    }

    public function listPaymentMethods($resellerId)
    {
        $resellerId = (int) $resellerId;
        if (!$this->hasTable('reseller_payment_methods')) {
            return array();
        }
        return $this->mydb->get_results("SELECT * FROM reseller_payment_methods
            WHERE reseller_id = '$resellerId' AND active = 1
            ORDER BY is_default DESC, id DESC");
    }

    public function getPaymentMethodById($resellerId, $paymentMethodId)
    {
        $resellerId = (int) $resellerId;
        $paymentMethodId = (int) $paymentMethodId;
        if (!$this->hasTable('reseller_payment_methods')) {
            return null;
        }
        if ($paymentMethodId <= 0) {
            return null;
        }

        $rows = $this->mydb->get_results("SELECT * FROM reseller_payment_methods
            WHERE reseller_id = '$resellerId'
              AND id = '$paymentMethodId'
              AND active = 1
            LIMIT 1");

        if (count($rows) === 0) {
            return null;
        }

        return $rows[0];
    }

    private function resolvePaymentMethod($resellerId, $paymentMethodId = 0)
    {
        $paymentMethodId = (int) $paymentMethodId;
        if ($paymentMethodId > 0) {
            return $this->getPaymentMethodById($resellerId, $paymentMethodId);
        }
        return $this->getDefaultPaymentMethod($resellerId);
    }

    public function getPaymentMethodLabel($method)
    {
        if (!is_array($method) || empty($method)) {
            return 'Nessun metodo salvato';
        }

        $provider = strtolower((string) ($method['provider'] ?? ''));
        $label = trim((string) ($method['masked_label'] ?? ''));
        if ($label !== '') {
            return $label;
        }

        if ($provider === 'paypal') {
            return 'Account PayPal salvato';
        }

        return 'Carta salvata';
    }

    public function getPaymentMethodDisplayData($method)
    {
        if (!is_array($method) || empty($method)) {
            return array(
                'provider' => '',
                'provider_label' => 'METODO',
                'title' => 'Nessun metodo salvato',
                'subtitle' => '',
                'icon' => 'bx-credit-card'
            );
        }

        $provider = strtolower((string) ($method['provider'] ?? ''));
        $isPayPal = $provider === 'paypal';
        $label = $this->getPaymentMethodLabel($method);
        $id = (int) ($method['id'] ?? 0);
        $subtitle = ($isPayPal ? 'Account PayPal' : 'Carta salvata') . ($id > 0 ? ' #' . $id : '');

        return array(
            'provider' => $provider,
            'provider_label' => $isPayPal ? 'PAYPAL' : 'CARTA',
            'title' => $label,
            'subtitle' => $subtitle,
            'icon' => $isPayPal ? 'bxl-paypal' : 'bx-credit-card'
        );
    }

    private function chargeResellerOrder($resellerId, $paymentMethod, $amount, $orderCode, $payload = array())
    {
        $resellerId = (int) $resellerId;
        $amount = round((float) $amount, 2);
        if ($amount <= 0) {
            return array(
                'success' => true,
                'provider' => 'free',
                'reference' => 'FREE-' . $orderCode
            );
        }

        if (!is_array($paymentMethod) || empty($paymentMethod)) {
            return array('success' => false, 'error' => 'Salva prima un metodo di pagamento reseller.');
        }

        $provider = strtolower((string) ($paymentMethod['provider'] ?? ''));
        if ($provider === 'stripe') {
            return $this->chargeResellerOrderStripe($resellerId, $paymentMethod, $amount, $orderCode);
        }

        if ($provider === 'paypal') {
            return $this->chargeResellerOrderPayPal($resellerId, $paymentMethod, $amount, $orderCode);
        }

        return array('success' => false, 'error' => 'Metodo di pagamento reseller non supportato.');
    }

    private function chargeResellerOrderStripe($resellerId, $paymentMethod, $amount, $orderCode)
    {
        $candidates = [
            __DIR__ . '/../vendor/autoload.php',
            $_SERVER['DOCUMENT_ROOT'] . '/app/vendor/autoload.php',
        ];
        $autoload = null;
        foreach ($candidates as $path) {
            if (file_exists($path)) { $autoload = $path; break; }
        }
        if ($autoload === null) {
            return array('success' => false, 'error' => 'Libreria Stripe non disponibile sul server.');
        }

        require_once $autoload;

        $customerId = trim((string) ($paymentMethod['stripe_customer_id'] ?? ''));
        $stripePaymentMethodId = trim((string) ($paymentMethod['stripe_payment_method_id'] ?? ''));
        if ($customerId === '' || $stripePaymentMethodId === '') {
            return array('success' => false, 'error' => 'Il metodo Stripe salvato e incompleto.');
        }

        try {
            $stripe = new \Stripe\StripeClient(STRIPE_API_SK);
            $intent = $stripe->paymentIntents->create(array(
                'amount' => (int) round($amount * 100),
                'currency' => 'eur',
                'customer' => $customerId,
                'payment_method' => $stripePaymentMethodId,
                'confirm' => true,
                'off_session' => true,
                'description' => 'Ordine reseller DigiLink #' . $orderCode,
                'metadata' => array(
                    'reseller_id' => (string) $resellerId,
                    'order_code' => (string) $orderCode
                )
            ));

            $status = (string) ($intent->status ?? '');
            if ($status !== 'succeeded' && $status !== 'processing') {
                return array(
                    'success' => false,
                    'error' => 'Pagamento Stripe non autorizzato.',
                    'reference' => (string) ($intent->id ?? '')
                );
            }

            return array(
                'success' => true,
                'provider' => 'stripe',
                'reference' => (string) ($intent->id ?? ''),
                'status' => $status
            );
        } catch (\Stripe\Exception\CardException $e) {
            return array('success' => false, 'error' => $e->getError()->message ?: 'Carta rifiutata.');
        } catch (\Throwable $e) {
            return array('success' => false, 'error' => 'Errore durante il pagamento Stripe: ' . $e->getMessage());
        }
    }

    private function getStripeClient()
    {
        // Try api/vendor first, then fall back to the main platform's /app/vendor
        $candidates = [
            __DIR__ . '/../vendor/autoload.php',
            $_SERVER['DOCUMENT_ROOT'] . '/app/vendor/autoload.php',
        ];
        $autoload = null;
        foreach ($candidates as $path) {
            if (file_exists($path)) { $autoload = $path; break; }
        }
        if ($autoload === null) {
            throw new \RuntimeException('Libreria Stripe non disponibile sul server.');
        }

        require_once $autoload;
        return new \Stripe\StripeClient(STRIPE_API_SK);
    }

    private function ensureStripeCustomerForReseller($resellerId)
    {
        $resellerId = (int) $resellerId;
        $defaultMethod = $this->getDefaultPaymentMethod($resellerId);
        if ($defaultMethod && !empty($defaultMethod['stripe_customer_id'])) {
            return (string) $defaultMethod['stripe_customer_id'];
        }

        $info = $this->getResellerInfo($resellerId);
        $email = trim((string) ($info['email'] ?? ''));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \RuntimeException('Email rivenditore non valida per configurare Stripe.');
        }

        $name = trim((string) (($info['ragione_sociale'] ?? '') ?: trim(($info['nome'] ?? '') . ' ' . ($info['cognome'] ?? ''))));
        $stripe = $this->getStripeClient();
        $customers = $stripe->customers->search(array(
            'query' => 'email:\'' . str_replace("'", "\\'", $email) . '\''
        ));

        if (!empty($customers->data[0]->id)) {
            return (string) $customers->data[0]->id;
        }

        $customer = $stripe->customers->create(array(
            'email' => $email,
            'name' => $name !== '' ? $name : $email,
            'metadata' => array(
                'reseller_id' => (string) $resellerId
            )
        ));

        return (string) $customer->id;
    }

    public function createStripeSetupIntent($resellerId)
    {
        $resellerId = (int) $resellerId;
        if ($resellerId <= 0) {
            return array('success' => false, 'error' => 'Rivenditore non valido.');
        }

        try {
            $customerId = $this->ensureStripeCustomerForReseller($resellerId);
            $stripe = $this->getStripeClient();
            $setupIntent = $stripe->setupIntents->create(array(
                'customer' => $customerId,
                'payment_method_types' => array('card'),
                'usage' => 'off_session',
                'metadata' => array(
                    'reseller_id' => (string) $resellerId
                )
            ));

            return array(
                'success' => true,
                'client_secret' => (string) $setupIntent->client_secret,
                'customer_id' => $customerId,
                'setup_intent_id' => (string) $setupIntent->id
            );
        } catch (\Throwable $e) {
            return array('success' => false, 'error' => 'Errore durante la preparazione del salvataggio carta: ' . $e->getMessage());
        }
    }

    public function saveStripePaymentMethodFromSetupIntent($resellerId, $setupIntentId, $label = '', $setDefault = false)
    {
        $resellerId = (int) $resellerId;
        $setupIntentId = trim((string) $setupIntentId);
        if ($resellerId <= 0 || $setupIntentId === '') {
            return array('success' => false, 'error' => 'Parametri non validi.');
        }

        try {
            $stripe = $this->getStripeClient();
            $setupIntent = $stripe->setupIntents->retrieve($setupIntentId, array());
            if ((string) ($setupIntent->status ?? '') !== 'succeeded') {
                return array('success' => false, 'error' => 'La carta non risulta confermata correttamente.');
            }

            $customerId = (string) ($setupIntent->customer ?? '');
            $paymentMethodId = (string) ($setupIntent->payment_method ?? '');
            if ($customerId === '' || $paymentMethodId === '') {
                return array('success' => false, 'error' => 'Dati Stripe incompleti dopo la conferma della carta.');
            }

            $paymentMethod = $stripe->paymentMethods->retrieve($paymentMethodId, array());
            $brand = strtoupper((string) ($paymentMethod->card->brand ?? 'CARD'));
            $last4 = (string) ($paymentMethod->card->last4 ?? '');
            $expMonth = str_pad((string) ($paymentMethod->card->exp_month ?? ''), 2, '0', STR_PAD_LEFT);
            $expYear = substr((string) ($paymentMethod->card->exp_year ?? ''), -2);
            $cardDescriptor = trim($brand . ($last4 !== '' ? ' •••• ' . $last4 : '') . ($expMonth !== '' && $expYear !== '' ? ' • ' . $expMonth . '/' . $expYear : ''));
            $maskedLabel = trim((string) $label);
            if ($maskedLabel === '') {
                $maskedLabel = $cardDescriptor;
            } elseif ($cardDescriptor !== '' && ($last4 === '' || stripos($maskedLabel, $last4) === false)) {
                $maskedLabel = trim($maskedLabel . ' • ' . $cardDescriptor);
            }

            $saved = $this->savePaymentMethod($resellerId, 'stripe', array(
                'masked_label' => $maskedLabel,
                'stripe_customer_id' => $customerId,
                'stripe_payment_method_id' => $paymentMethodId,
                'set_default' => $setDefault
            ));

            if (empty($saved['success'])) {
                return $saved;
            }

            return array(
                'success' => true,
                'masked_label' => $maskedLabel,
                'stripe_customer_id' => $customerId,
                'stripe_payment_method_id' => $paymentMethodId
            );
        } catch (\Throwable $e) {
            return array('success' => false, 'error' => 'Errore durante il salvataggio della carta: ' . $e->getMessage());
        }
    }

    private function getPayPalApiBaseUrl()
    {
        return IS_DEV_ENVIRONMENT ? 'https://api-m.sandbox.paypal.com' : 'https://api-m.paypal.com';
    }

    private function getPayPalAccessToken()
    {
        $ch = curl_init($this->getPayPalApiBaseUrl() . '/v1/oauth2/token');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_USERPWD, PAYPAL_API_CLIENT . ':' . PAYPAL_API_SK);
        curl_setopt($ch, CURLOPT_POSTFIELDS, 'grant_type=client_credentials');
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            'Accept: application/json',
            'Accept-Language: it_IT',
            'Content-Type: application/x-www-form-urlencoded'
        ));

        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($response === false || $curlError !== '') {
            throw new \RuntimeException('Errore OAuth PayPal: ' . $curlError);
        }

        $decoded = json_decode((string) $response, true);
        if ($httpCode < 200 || $httpCode >= 300 || empty($decoded['access_token'])) {
            throw new \RuntimeException('Access token PayPal non ottenuto.');
        }

        return (string) $decoded['access_token'];
    }

    private function paypalRequest($method, $path, $payload = null, $headers = array())
    {
        $accessToken = $this->getPayPalAccessToken();
        $url = $this->getPayPalApiBaseUrl() . $path;

        $httpHeaders = array(
            'Authorization: Bearer ' . $accessToken,
            'Content-Type: application/json',
            'Accept: application/json',
            'PayPal-Request-Id: ' . uniqid('pp_', true)
        );
        foreach ($headers as $header) {
            $httpHeaders[] = $header;
        }

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, strtoupper((string) $method));
        curl_setopt($ch, CURLOPT_HTTPHEADER, $httpHeaders);
        if ($payload !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        }

        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($response === false || $curlError !== '') {
            throw new \RuntimeException('Errore API PayPal: ' . $curlError);
        }

        $decoded = json_decode((string) $response, true);
        if ($httpCode < 200 || $httpCode >= 300) {
            $message = 'Errore PayPal.';
            if (!empty($decoded['message'])) {
                $message = (string) $decoded['message'];
            } elseif (!empty($decoded['details'][0]['description'])) {
                $message = (string) $decoded['details'][0]['description'];
            }
            $this->logPayPalDebug(array(
                'method' => $method,
                'path' => $path,
                'request' => $payload,
                'response_code' => $httpCode,
                'response' => $decoded
            ));
            throw new \RuntimeException($message);
        }

        return is_array($decoded) ? $decoded : array();
    }

    private function logPayPalDebug($payload)
    {
        $payload = array(
            'timestamp' => date('c'),
            'payload' => $payload
        );
        error_log('[reseller-paypal] ' . json_encode($payload));
    }

    public function createPayPalVaultSetupToken($resellerId)
    {
        $resellerId = (int) $resellerId;
        if ($resellerId <= 0) {
            return array('success' => false, 'error' => 'Rivenditore non valido.');
        }

        try {
            $returnUrl = APP_URL . '/app/reseller/actions/paypal_vault_return_reseller.php?status=success';
            $cancelUrl = APP_URL . '/app/reseller/actions/paypal_vault_return_reseller.php?status=cancel';

            $response = $this->paypalRequest('POST', '/v3/vault/setup-tokens', array(
                'payment_source' => array(
                    'paypal' => array(
                        'usage_type' => 'MERCHANT',
                        'experience_context' => array(
                            'return_url' => $returnUrl,
                            'cancel_url' => $cancelUrl
                        )
                    )
                )
            ));

            $approveUrl = '';
            foreach ((array) ($response['links'] ?? array()) as $link) {
                if (($link['rel'] ?? '') === 'approve') {
                    $approveUrl = (string) ($link['href'] ?? '');
                    break;
                }
            }

            if ($approveUrl === '' || empty($response['id'])) {
                return array('success' => false, 'error' => 'PayPal non ha restituito il link di approvazione.');
            }

            $_SESSION['reseller_paypal_vault_setup_token'] = (string) $response['id'];
            $_SESSION['reseller_paypal_vault_reseller'] = $resellerId;

            return array(
                'success' => true,
                'setup_token_id' => (string) $response['id'],
                'approve_url' => $approveUrl
            );
        } catch (\Throwable $e) {
            return array('success' => false, 'error' => 'Errore durante la preparazione di PayPal: ' . $e->getMessage());
        }
    }

    public function savePayPalPaymentMethodFromSetupToken($resellerId, $setupTokenId, $label = '', $setDefault = false)
    {
        $resellerId = (int) $resellerId;
        $setupTokenId = trim((string) $setupTokenId);
        if ($resellerId <= 0 || $setupTokenId === '') {
            return array('success' => false, 'error' => 'Parametri non validi.');
        }

        try {
            $response = $this->paypalRequest('POST', '/v3/vault/payment-tokens', array(
                'payment_source' => array(
                    'token' => array(
                        'id' => $setupTokenId,
                        'type' => 'SETUP_TOKEN'
                    )
                )
            ));

            $vaultId = trim((string) ($response['id'] ?? ''));
            if ($vaultId === '') {
                return array('success' => false, 'error' => 'PayPal non ha restituito un token riutilizzabile.');
            }

            $customerId = trim((string) ($response['customer']['id'] ?? ''));
            $email = trim((string) ($response['payment_source']['paypal']['email_address'] ?? ''));
            $maskedLabel = trim((string) $label);
            if ($maskedLabel === '') {
                $maskedLabel = 'PayPal' . ($email !== '' ? ' • ' . $email : '');
            }
            if ($customerId === '') {
                $customerId = $vaultId;
            }

            $saved = $this->savePaymentMethod($resellerId, 'paypal', array(
                'masked_label' => $maskedLabel,
                'paypal_billing_agreement' => $vaultId,
                'paypal_payer_id' => $customerId,
                'set_default' => $setDefault
            ));

            if (empty($saved['success'])) {
                return $saved;
            }

            return array(
                'success' => true,
                'vault_id' => $vaultId,
                'customer_id' => $customerId,
                'masked_label' => $maskedLabel
            );
        } catch (\Throwable $e) {
            return array('success' => false, 'error' => 'Errore durante il salvataggio del metodo PayPal: ' . $e->getMessage());
        }
    }

    private function chargeResellerOrderPayPal($resellerId, $paymentMethod, $amount, $orderCode)
    {
        $vaultId = trim((string) ($paymentMethod['paypal_billing_agreement'] ?? ''));
        if ($vaultId === '') {
            return array('success' => false, 'error' => 'Il metodo PayPal salvato non ha un token riutilizzabile valido.');
        }

        try {
            $createPayload = array(
                'intent' => 'CAPTURE',
                'purchase_units' => array(
                    array(
                        'reference_id' => (string) $orderCode,
                        'description' => 'Ordine reseller DigiLink #' . $orderCode,
                        'amount' => array(
                            'currency_code' => 'EUR',
                            'value' => number_format((float) $amount, 2, '.', '')
                        )
                    )
                ),
                'payment_source' => array(
                    'paypal' => array(
                        'vault_id' => $vaultId
                    )
                )
            );

            $order = $this->paypalRequest('POST', '/v2/checkout/orders', $createPayload, array(
                'Prefer: return=representation'
            ));

            $paypalOrderId = (string) ($order['id'] ?? '');
            if ($paypalOrderId === '') {
                return array('success' => false, 'error' => 'Ordine PayPal non creato correttamente.');
            }

            $orderStatus = strtoupper((string) ($order['status'] ?? ''));
            if ($orderStatus === 'COMPLETED') {
                $captureId = '';
                if (!empty($order['purchase_units'][0]['payments']['captures'][0]['id'])) {
                    $captureId = (string) $order['purchase_units'][0]['payments']['captures'][0]['id'];
                }

                return array(
                    'success' => true,
                    'provider' => 'paypal',
                    'reference' => $captureId !== '' ? $captureId : $paypalOrderId,
                    'status' => $orderStatus
                );
            }

            if ($orderStatus !== 'APPROVED' && $orderStatus !== 'CREATED' && $orderStatus !== 'SAVED') {
                $this->logPayPalDebug(array(
                    'stage' => 'unexpected_order_status',
                    'order_code' => $orderCode,
                    'order_status' => $orderStatus,
                    'order_response' => $order
                ));
                return array('success' => false, 'error' => 'PayPal ha restituito uno stato ordine non gestito: ' . $orderStatus);
            }

            $capture = $this->paypalRequest('POST', '/v2/checkout/orders/' . rawurlencode($paypalOrderId) . '/capture', null, array(
                'Prefer: return=representation'
            ));
            $captureId = '';
            if (!empty($capture['purchase_units'][0]['payments']['captures'][0]['id'])) {
                $captureId = (string) $capture['purchase_units'][0]['payments']['captures'][0]['id'];
            }

            return array(
                'success' => true,
                'provider' => 'paypal',
                'reference' => $captureId !== '' ? $captureId : $paypalOrderId,
                'status' => (string) ($capture['status'] ?? 'COMPLETED')
            );
        } catch (\Throwable $e) {
            return array('success' => false, 'error' => 'Errore durante il pagamento PayPal: ' . $e->getMessage());
        }
    }

    private function createLegacyTransactionForSale($legacyOrderId, $payload, $amount, $paymentResult)
    {
        $legacyOrderId = (int) $legacyOrderId;
        if ($legacyOrderId <= 0) {
            return 0;
        }

        $transactionUserId = (int) ($payload['customer_user_id'] ?? 0);
        if ($transactionUserId <= 0) {
            $transactionUserId = (int) ($payload['reseller_id'] ?? 0);
        }
        if ($transactionUserId <= 0) {
            return 0;
        }

        $amount = round((float) $amount, 2);
        $provider = $this->esc((string) ($paymentResult['provider'] ?? ''));
        $reference = $this->esc((string) ($paymentResult['reference'] ?? ''));

        $this->mydb->query("INSERT INTO transazioni (importo, _utente, ref, _ordine, metodo)
            VALUES ('$amount', '$transactionUserId', '$reference', '$legacyOrderId', '$provider')");

        return (int) $this->mydb->lastid();
    }

    public function closeMonth($resellerId, $monthKey = null)
    {
        $resellerId = (int) $resellerId;
        $monthKey = $this->normalizeMonthKey($monthKey);

        $settlement = $this->recomputeSettlement($resellerId, $monthKey);
        if (!$settlement) {
            return array('success' => false, 'error' => 'Nessun dato di saldo trovato.');
        }

        $amount = (float) $settlement['net_due_company'];
        if ($amount <= 0) {
            return array('success' => false, 'error' => 'Nessun importo da fatturare.');
        }

        $monthKeyEsc = $this->esc($monthKey);
        $paymentStatus = 'invoiced';
        $paymentReference = 'INV-RES-' . str_replace('-', '', $monthKey) . '-' . $resellerId;
        $paymentReferenceEsc = $this->esc($paymentReference);

        $query = "UPDATE reseller_settlements SET
            status = '$paymentStatus',
            payment_method = 'invoice',
            payment_reference = '$paymentReferenceEsc',
            payment_error = '',
            closed_at = NOW()
            WHERE reseller_id = '$resellerId' AND month_key = '$monthKeyEsc'";

        $this->mydb->query($query);

        return array(
            'success' => ($paymentStatus === 'paid' || $paymentStatus === 'invoiced'),
            'status' => $paymentStatus,
            'payment_reference' => $paymentReference,
            'settlement' => $this->getSettlement($resellerId, $monthKey)
        );
    }

    public function getDashboardStats($resellerId)
    {
        $resellerId = (int) $resellerId;
        $monthKey = $this->monthKey();

        $settlement = $this->recomputeSettlement($resellerId, $monthKey);
        $monthCards = (int) ($settlement['total_cards'] ?? 0);
        $discount = $this->getDiscountPercentByCards($monthCards);
        $neutralThreshold = $this->getLowStockThreshold();

        $nextTarget = 50;
        if ($monthCards >= 100) {
            $nextTarget = 100;
        } else if ($monthCards >= 50) {
            $nextTarget = 100;
        }

        $cardsToNextTier = max(0, $nextTarget - $monthCards);

        return array(
            'month_key' => $monthKey,
            'neutral_stock_available' => $this->getNeutralStockAvailable($resellerId),
            'month_cards_sold' => $monthCards,
            'gross_total' => (float) ($settlement['gross_total'] ?? 0),
            'shipping_total' => (float) ($settlement['shipping_total'] ?? 0),
            'discount_percent' => $discount,
            'discount_amount' => (float) ($settlement['discount_amount'] ?? 0),
            'net_due_company' => (float) ($settlement['net_due_company'] ?? 0),
            'reseller_margin' => (float) ($settlement['reseller_margin'] ?? 0),
            'settlement_status' => (string) ($settlement['status'] ?? 'open'),
            'cards_to_next_tier' => $cardsToNextTier,
            'neutral_stock_threshold' => $neutralThreshold,
            'neutral_stock_low' => ($this->getNeutralStockAvailable($resellerId) <= $neutralThreshold)
        );
    }

    public function getCentralNeutralStockAvailable($fromUserId = 538)
    {
        $unassignedCondition = $this->getNeutralUnassignedCondition();
        return (int) $this->mydb->num_rows("SELECT id
            FROM gestione_cards
            WHERE _card = '1'
              AND firstTap_Gweb = '0'
              AND $unassignedCondition");
    }

    public function getAdminDashboardStats($monthKey = null)
    {
        $monthKey = $this->esc($this->normalizeMonthKey($monthKey));

        $summary = array(
            'month_key' => $monthKey,
            'resellers_total' => 0,
            'resellers_active_month' => 0,
            'orders_month' => 0,
            'cards_month' => 0,
            'company_revenue_month' => 0.0,
            'customer_total_month' => 0.0,
            'pending_requests' => 0,
            'low_stock_resellers' => 0,
            'central_neutral_stock' => $this->getCentralNeutralStockAvailable(),
            'invoice_ready_month' => 0.0,
            'invoice_missing_ddt' => 0
        );

        $rows = $this->mydb->get_results("SELECT id FROM utenti WHERE _tipologia_utente = '2'");
        $summary['resellers_total'] = count($rows);

        if ($this->hasTable('reseller_order_groups')) {
            $agg = $this->mydb->get_results("SELECT
                    COUNT(*) AS orders_count,
                    COUNT(DISTINCT reseller_id) AS active_resellers,
                    COALESCE(SUM(neutral_qty + logo_qty + custom_qty), 0) AS total_cards,
                    COALESCE(SUM(net_due_company), 0) AS company_revenue,
                    COALESCE(SUM(gross_total + shipping_amount), 0) AS customer_total
                FROM reseller_order_groups
                WHERE month_key = '$monthKey'")[0];

            $summary['orders_month'] = (int) ($agg['orders_count'] ?? 0);
            $summary['resellers_active_month'] = (int) ($agg['active_resellers'] ?? 0);
            $summary['cards_month'] = (int) ($agg['total_cards'] ?? 0);
            $summary['company_revenue_month'] = (float) ($agg['company_revenue'] ?? 0);
            $summary['customer_total_month'] = (float) ($agg['customer_total'] ?? 0);
        }

        if ($this->hasTable('reseller_purchase_requests')) {
            $pending = $this->mydb->get_results("SELECT COUNT(*) AS total
                FROM reseller_purchase_requests
                WHERE status = 'new'")[0];
            $summary['pending_requests'] = (int) ($pending['total'] ?? 0);
        }

        $lowStock = 0;
        foreach ($rows as $row) {
            $stats = $this->getDashboardStats((int) $row['id']);
            if (!empty($stats['neutral_stock_low'])) {
                $lowStock++;
            }
            $invoicePreview = $this->getMonthlyInvoicePreview((int) $row['id'], $monthKey);
            $summary['invoice_ready_month'] += (float) ($invoicePreview['total_amount'] ?? 0);
            $summary['invoice_missing_ddt'] += (int) ($invoicePreview['missing_ddt_count'] ?? 0);
        }
        $summary['low_stock_resellers'] = $lowStock;

        return $summary;
    }

    public function listNeutralSupplyMovements($resellerId, $monthKey = null, $onlyOpen = false)
    {
        $resellerId = (int) $resellerId;
        if (!$this->hasTable('reseller_neutral_stock_movements')) {
            return array();
        }

        $range = $this->getMonthDateRange($monthKey);
        $where = "reseller_id = '$resellerId'
            AND movement_type = 'assign'
            AND qty > 0
            AND created_at >= '" . $this->esc($range['start']) . "'
            AND created_at <= '" . $this->esc($range['end']) . "'";
        if ($onlyOpen && $this->hasColumn('reseller_neutral_stock_movements', 'invoice_batch_id')) {
            $where .= " AND (invoice_batch_id IS NULL OR invoice_batch_id = '0')";
        }

        return $this->mydb->get_results("SELECT *
            FROM reseller_neutral_stock_movements
            WHERE $where
            ORDER BY created_at DESC, id DESC");
    }

    public function saveNeutralSupplyDDT($resellerId, $movementIds, $ddtCode, $deliveryType = 'shipment')
    {
        $resellerId = (int) $resellerId;
        if (!$this->hasTable('reseller_neutral_stock_movements')) {
            return array('success' => false, 'error' => 'Registro rifornimenti non disponibile.');
        }

        $deliveryType = strtolower(trim((string) $deliveryType));
        if (!in_array($deliveryType, array('shipment', 'manual'), true)) {
            $deliveryType = 'shipment';
        }

        $ddtCode = trim((string) $ddtCode);
        if ($ddtCode === '') {
            return array('success' => false, 'error' => 'Inserisci un codice DDT o un riferimento manuale.');
        }

        $ids = array();
        foreach ((array) $movementIds as $movementId) {
            $movementId = (int) $movementId;
            if ($movementId > 0) {
                $ids[] = $movementId;
            }
        }
        $ids = array_values(array_unique($ids));
        if (count($ids) === 0) {
            return array('success' => false, 'error' => 'Seleziona almeno un rifornimento neutre.');
        }

        $idsList = implode(',', $ids);
        $openWhere = '';
        if ($this->hasColumn('reseller_neutral_stock_movements', 'invoice_batch_id')) {
            $openWhere = " AND (invoice_batch_id IS NULL OR invoice_batch_id = '0')";
        }
        $rows = $this->mydb->get_results("SELECT id, reference_code, created_at
            FROM reseller_neutral_stock_movements
            WHERE reseller_id = '$resellerId'
              AND movement_type = 'assign'
              AND qty > 0
              AND id IN ($idsList)$openWhere");
        if (count($rows) === 0) {
            return array('success' => false, 'error' => 'Nessun rifornimento aggiornabile trovato.');
        }

        $ddtCodeEsc = $this->esc($ddtCode);
        $deliveryTypeEsc = $this->esc($deliveryType);
        $this->mydb->query("UPDATE reseller_neutral_stock_movements
            SET ddt_code = '$ddtCodeEsc',
                delivery_type = '$deliveryTypeEsc'
            WHERE reseller_id = '$resellerId'
              AND id IN ($idsList)");

        if ($this->hasColumn('gestione_cards', 'reseller_supply_ddt_code')) {
            $assignedCondition = $this->getNeutralAssignedCondition($resellerId);
            foreach ($rows as $row) {
                $referenceCode = trim((string) ($row['reference_code'] ?? ''));
                if ($referenceCode === '') {
                    continue;
                }
                $referenceEsc = $this->esc($referenceCode);
                $deliverySql = $this->hasColumn('gestione_cards', 'reseller_supply_delivery_type')
                    ? ", reseller_supply_delivery_type = '$deliveryTypeEsc'"
                    : "";
                $this->mydb->query("UPDATE gestione_cards
                    SET reseller_supply_ddt_code = '$ddtCodeEsc'$deliverySql
                    WHERE _card = 1
                      AND $assignedCondition
                      AND reseller_supply_reference = '$referenceEsc'");
            }
        }

        $syncByMonth = array();
        foreach ($rows as $row) {
            $createdAt = trim((string) ($row['created_at'] ?? ''));
            if ($createdAt !== '') {
                $syncByMonth[date('Y-m', strtotime($createdAt))] = true;
            }
        }
        if (count($syncByMonth) === 0) {
            $syncByMonth[$this->monthKey()] = true;
        }

        $syncResults = array();
        foreach (array_keys($syncByMonth) as $monthKey) {
            $syncResults[$monthKey] = $this->syncResellerMonthlyInvoice($resellerId, $monthKey);
        }

        return array(
            'success' => true,
            'updated' => count($rows),
            'teamleader_sync' => $syncResults
        );
    }

    private function buildOrderInvoiceCandidates($resellerId, $monthKey = null, $onlyOpen = true)
    {
        $resellerId = (int) $resellerId;
        if (!$this->hasTable('reseller_order_groups')) {
            return array();
        }

        $monthKeyEsc = $this->esc($this->normalizeMonthKey($monthKey));
        $where = "rog.reseller_id = '$resellerId'
            AND rog.month_key = '$monthKeyEsc'
            AND ((rog.logo_qty > 0) OR (rog.custom_qty > 0))";
        if ($onlyOpen && $this->hasColumn('reseller_order_groups', 'invoice_batch_id')) {
            $where .= " AND (rog.invoice_batch_id IS NULL OR rog.invoice_batch_id = '0')";
        }
        $packlinkRefSelect = $this->hasColumn('ordini', 'packlink_ref') ? 'o.packlink_ref' : "'' AS packlink_ref";
        $trackingSelect = $this->hasColumn('ordini', 'tracking') ? 'o.tracking' : "'' AS tracking";
        $corriereSelect = $this->hasColumn('ordini', 'corriere') ? 'o.corriere' : "'' AS corriere";

        $rows = $this->mydb->get_results("SELECT
                rog.*,
                $packlinkRefSelect,
                $trackingSelect,
                $corriereSelect
            FROM reseller_order_groups AS rog
            LEFT JOIN ordini AS o ON o.id = rog.legacy_order_id
            WHERE $where
            ORDER BY rog.created_at DESC");

        $result = array();
        foreach ($rows as $row) {
            $amount = round(
                ((float) ($row['logo_qty'] ?? 0) * (float) ($row['logo_unit_price'] ?? 0))
                + ((float) ($row['custom_qty'] ?? 0) * (float) ($row['custom_unit_price'] ?? 0))
                + (float) ($row['shipping_amount'] ?? 0),
                2
            );
            $ddtCode = trim((string) (($row['packlink_ref'] ?? '') ?: ($row['tracking'] ?? '')));
            $result[] = array(
                'source_type' => 'order_shipment',
                'source_id' => (int) ($row['id'] ?? 0),
                'date' => (string) ($row['created_at'] ?? ''),
                'order_code' => (string) ($row['order_code'] ?? ''),
                'legacy_order_id' => (int) ($row['legacy_order_id'] ?? 0),
                'ddt_code' => $ddtCode,
                'carrier' => trim((string) ($row['corriere'] ?? '')),
                'description' => 'Ordine #' . (string) ($row['order_code'] ?? '') . ' - spedizione DigiLink al cliente finale',
                'amount' => $amount,
                'missing_ddt' => ($ddtCode === '')
            );
        }

        return $result;
    }

    private function buildNeutralSupplyInvoiceCandidates($resellerId, $monthKey = null, $onlyOpen = true)
    {
        $movements = $this->listNeutralSupplyMovements($resellerId, $monthKey, $onlyOpen);
        $neutralPrice = (float) ($this->getPriceList()[1] ?? 0);
        $result = array();

        foreach ($movements as $movement) {
            $ddtCode = trim((string) ($movement['ddt_code'] ?? ''));
            $deliveryType = strtolower(trim((string) ($movement['delivery_type'] ?? 'shipment')));
            $qty = abs((int) ($movement['qty'] ?? 0));
            $label = $deliveryType === 'manual' ? 'consegna manuale' : 'spedizione stock neutre';
            $result[] = array(
                'source_type' => 'neutral_supply',
                'source_id' => (int) ($movement['id'] ?? 0),
                'date' => (string) ($movement['created_at'] ?? ''),
                'order_code' => (string) ($movement['reference_code'] ?? ''),
                'legacy_order_id' => 0,
                'ddt_code' => $ddtCode,
                'carrier' => $deliveryType === 'manual' ? 'Consegna a mano' : 'Rifornimento',
                'description' => 'Rifornimento card neutre x' . $qty . ' - ' . $label,
                'amount' => round($qty * $neutralPrice, 2),
                'missing_ddt' => ($ddtCode === ''),
                'delivery_type' => $deliveryType
            );
        }

        return $result;
    }

    public function getMonthlyInvoicePreview($resellerId, $monthKey = null, $onlyOpen = true)
    {
        $resellerId = (int) $resellerId;
        $monthKey = $this->normalizeMonthKey($monthKey);
        $orderLines = $this->buildOrderInvoiceCandidates($resellerId, $monthKey, $onlyOpen);
        $neutralLines = $this->buildNeutralSupplyInvoiceCandidates($resellerId, $monthKey, $onlyOpen);
        $lines = array_merge($orderLines, $neutralLines);

        usort($lines, function ($a, $b) {
            return strcmp((string) ($b['date'] ?? ''), (string) ($a['date'] ?? ''));
        });

        $totalAmount = 0.0;
        $missingDdtCount = 0;
        foreach ($lines as $line) {
            $totalAmount += (float) ($line['amount'] ?? 0);
            if (!empty($line['missing_ddt'])) {
                $missingDdtCount++;
            }
        }

        return array(
            'month_key' => $monthKey,
            'lines' => $lines,
            'total_amount' => round($totalAmount, 2),
            'total_lines' => count($lines),
            'missing_ddt_count' => $missingDdtCount,
            'ready' => (count($lines) > 0 && $missingDdtCount === 0)
        );
    }

    public function updateNeutralSupplyDdt($movementId, $ddtCode)
    {
        $movementId = (int) $movementId;
        $ddtCode    = trim((string) $ddtCode);
        if ($movementId <= 0) {
            return array('success' => false, 'error' => 'ID movimento non valido.');
        }
        if (!$this->hasTable('reseller_neutral_stock_movements') || !$this->hasColumn('reseller_neutral_stock_movements', 'ddt_code')) {
            return array('success' => false, 'error' => 'Tabella movimenti non disponibile.');
        }
        $ddtEsc = $this->esc($ddtCode);
        $val    = $ddtCode !== '' ? "'$ddtEsc'" : 'NULL';
        $this->mydb->query("UPDATE reseller_neutral_stock_movements SET ddt_code = $val WHERE id = '$movementId' LIMIT 1");

        // Keep gestione_cards in sync if possible
        if ($this->hasColumn('gestione_cards', 'reseller_supply_ddt_code') && $ddtCode !== '') {
            $this->mydb->query("UPDATE gestione_cards SET reseller_supply_ddt_code = '$ddtEsc'
                WHERE _rivenditore_supply_movement = '$movementId'");
        }

        return array('success' => true);
    }

    public function listNeutralSupplyMissingDdt($resellerId, $limit = 50)
    {
        $resellerId = (int) $resellerId;
        if (!$this->hasTable('reseller_neutral_stock_movements') || !$this->hasColumn('reseller_neutral_stock_movements', 'ddt_code')) {
            return array();
        }
        $rows = $this->mydb->get_results(
            "SELECT id, reference_code, qty, delivery_type, created_at
             FROM reseller_neutral_stock_movements
             WHERE reseller_id = '$resellerId'
               AND type = 'in'
               AND (ddt_code IS NULL OR ddt_code = '')
               AND (invoice_batch_id IS NULL OR invoice_batch_id = '0')
             ORDER BY created_at DESC
             LIMIT " . (int) $limit
        );
        $result = array();
        foreach ($rows as $row) {
            $result[] = array(
                'id'            => (int) ($row['id'] ?? 0),
                'reference'     => (string) ($row['reference_code'] ?? ''),
                'qty'           => (int) ($row['qty'] ?? 0),
                'delivery_type' => (string) ($row['delivery_type'] ?? 'shipment'),
                'date'          => (string) ($row['created_at'] ?? ''),
            );
        }
        return $result;
    }

    public function createMonthlyInvoiceBatch($resellerId, $monthKey = null, $invoiceNumber = '', $notes = '', $adminId = 0, $force = false)
    {
        $resellerId = (int) $resellerId;
        $adminId = (int) $adminId;
        $monthKey = $this->normalizeMonthKey($monthKey);
        if (!$this->hasTable('reseller_invoice_batches') || !$this->hasTable('reseller_invoice_batch_lines')) {
            return array('success' => false, 'error' => 'Registro fatture cumulative non disponibile.');
        }

        $preview = $this->getMonthlyInvoicePreview($resellerId, $monthKey, true);
        if ((int) $preview['total_lines'] <= 0) {
            return array('success' => false, 'error' => 'Nessuna voce disponibile da fatturare per il mese selezionato.');
        }
        if (!$force && (int) $preview['missing_ddt_count'] > 0) {
            return array('success' => false, 'error' => 'Completa prima tutti i riferimenti DDT delle voci da fatturare.', 'missing_ddt_count' => (int) $preview['missing_ddt_count']);
        }

        $invoiceNumber = trim((string) $invoiceNumber);
        if ($invoiceNumber === '') {
            $invoiceNumber = 'FA-RES-' . str_replace('-', '', $monthKey) . '-' . $resellerId;
        }

        $invoiceNumberEsc = $this->esc($invoiceNumber);
        $monthKeyEsc = $this->esc($monthKey);
        $notesEsc = $this->esc($notes);
        $totalAmount = (float) $preview['total_amount'];
        $totalLines = (int) $preview['total_lines'];

        $this->mydb->query("INSERT INTO reseller_invoice_batches
            (reseller_id, month_key, invoice_number, total_amount, total_lines, status, notes, created_by)
            VALUES
            ('$resellerId', '$monthKeyEsc', '$invoiceNumberEsc', '$totalAmount', '$totalLines', 'draft', '$notesEsc', '$adminId')");
        $batchId = (int) $this->mydb->lastid();
        if ($batchId <= 0) {
            return array('success' => false, 'error' => 'Impossibile creare il batch fattura cumulativa.');
        }

        foreach ($preview['lines'] as $line) {
            $sourceTypeEsc = $this->esc((string) ($line['source_type'] ?? ''));
            $sourceId = (int) ($line['source_id'] ?? 0);
            $ddtCodeEsc = $this->esc((string) ($line['ddt_code'] ?? ''));
            $descriptionEsc = $this->esc((string) ($line['description'] ?? ''));
            $amount = round((float) ($line['amount'] ?? 0), 2);

            $this->mydb->query("INSERT INTO reseller_invoice_batch_lines
                (batch_id, source_type, source_id, ddt_code, description, amount)
                VALUES
                ('$batchId', '$sourceTypeEsc', '$sourceId', '$ddtCodeEsc', '$descriptionEsc', '$amount')");

            if ($sourceTypeEsc === 'order_shipment' && $this->hasColumn('reseller_order_groups', 'invoice_batch_id')) {
                $this->mydb->query("UPDATE reseller_order_groups
                    SET invoice_batch_id = '$batchId',
                        payment_status = 'invoiced'
                    WHERE id = '$sourceId'
                    LIMIT 1");
            }
            if ($sourceTypeEsc === 'neutral_supply' && $this->hasColumn('reseller_neutral_stock_movements', 'invoice_batch_id')) {
                $this->mydb->query("UPDATE reseller_neutral_stock_movements
                    SET invoice_batch_id = '$batchId'
                    WHERE id = '$sourceId'
                    LIMIT 1");
            }
        }

        return array(
            'success' => true,
            'batch_id' => $batchId,
            'invoice_number' => $invoiceNumber,
            'preview' => $this->getInvoiceBatch($batchId)
        );
    }

    public function listInvoiceBatches($resellerId, $monthKey = null)
    {
        $resellerId = (int) $resellerId;
        if (!$this->hasTable('reseller_invoice_batches')) {
            return array();
        }

        $whereMonth = '';
        if (!empty($monthKey)) {
            $whereMonth = " AND month_key = '" . $this->esc($this->normalizeMonthKey($monthKey)) . "'";
        }

        return $this->mydb->get_results("SELECT *
            FROM reseller_invoice_batches
            WHERE reseller_id = '$resellerId'$whereMonth
            ORDER BY created_at DESC, id DESC");
    }

    public function getInvoiceBatch($batchId)
    {
        $batchId = (int) $batchId;
        if ($batchId <= 0 || !$this->hasTable('reseller_invoice_batches')) {
            return null;
        }

        $rows = $this->mydb->get_results("SELECT *
            FROM reseller_invoice_batches
            WHERE id = '$batchId'
            LIMIT 1");
        if (count($rows) === 0) {
            return null;
        }

        $batch = $rows[0];
        $batch['lines'] = $this->hasTable('reseller_invoice_batch_lines')
            ? $this->mydb->get_results("SELECT *
                FROM reseller_invoice_batch_lines
                WHERE batch_id = '$batchId'
                ORDER BY id ASC")
            : array();

        return $batch;
    }

    public function listAllResellersWithStats($monthKey = null)
    {
        $monthKey = $monthKey ?: $this->monthKey();
        $rows = $this->mydb->get_results("SELECT *
            FROM utenti
            WHERE _tipologia_utente = '2'
            ORDER BY COALESCE(NULLIF(ragione_sociale, ''), CONCAT(nome, ' ', cognome)) ASC");

        $result = array();
        foreach ($rows as $row) {
            $resellerId = (int) ($row['id'] ?? 0);
            $stats = $this->getDashboardStats($resellerId);
            $paymentMethod = $this->getDefaultPaymentMethod($resellerId);

            $result[] = array(
                'id' => $resellerId,
                'label' => trim((string) ($row['ragione_sociale'] ?: trim((string) (($row['nome'] ?? '') . ' ' . ($row['cognome'] ?? ''))))),
                'email' => (string) ($row['email'] ?? ''),
                'phone' => (string) ($row['telefono'] ?? ''),
                'partita_iva' => (string) ($row['partita_iva'] ?? ''),
                'public_link' => $this->getPublicRequestLink($resellerId),
                'stats' => $stats,
                'payment_label' => $this->getPaymentMethodLabel($paymentMethod),
                'payment_provider' => (string) ($paymentMethod['provider'] ?? ''),
                'pending_requests' => $this->countPurchaseRequestsByStatus($resellerId, 'new'),
                'recent_orders_count' => count($this->listOrders($resellerId, $monthKey))
            );
        }

        return $result;
    }

    public function getAdminResellerDetail($resellerId)
    {
        $resellerId = (int) $resellerId;
        if ($resellerId <= 0 || !$this->isValidPublicReseller($resellerId)) {
            return null;
        }

        $info = $this->getResellerInfo($resellerId);
        $stats = $this->getDashboardStats($resellerId);
        $orders = $this->listOrders($resellerId);
        $settlements = $this->listSettlements($resellerId);
        $paymentMethods = $this->listPaymentMethods($resellerId);
        $monthKey = $this->monthKey();
        $invoicePreview = $this->getMonthlyInvoicePreview($resellerId, $monthKey, true);
        $invoiceBatches = $this->listInvoiceBatches($resellerId, $monthKey);
        $neutralSupply = $this->listNeutralSupplyMovements($resellerId, $monthKey, true);

        return array(
            'info' => $info,
            'stats' => $stats,
            'public_link' => $this->getPublicRequestLink($resellerId),
            'payment_methods' => $paymentMethods,
            'pending_requests' => $this->countPurchaseRequestsByStatus($resellerId, 'new'),
            'confirmed_requests' => $this->countPurchaseRequestsByStatus($resellerId, 'confirmed'),
            'cancelled_requests' => $this->countPurchaseRequestsByStatus($resellerId, 'cancelled'),
            'orders' => array_slice($orders, 0, 20),
            'settlements' => array_slice($settlements, 0, 12),
            'neutral_stock_available' => $this->getNeutralStockAvailable($resellerId),
            'invoice_preview' => $invoicePreview,
            'invoice_batches' => $invoiceBatches,
            'neutral_supply' => $neutralSupply
        );
    }

    public function listOrders($resellerId, $monthKey = null)
    {
        $resellerId = (int) $resellerId;
        if (!$this->hasTable('reseller_order_groups')) {
            return array();
        }
        $whereMonth = '';
        if (!empty($monthKey)) {
            $monthKey = $this->esc($monthKey);
            $whereMonth = " AND month_key = '$monthKey' ";
        }

        return $this->mydb->get_results("SELECT *
            FROM reseller_order_groups
            WHERE reseller_id = '$resellerId' $whereMonth
            ORDER BY created_at DESC");
    }

    public function getOrderByCode($resellerId, $orderCode)
    {
        $resellerId = (int) $resellerId;
        if (!$this->hasTable('reseller_order_groups')) {
            return null;
        }
        $orderCode = $this->esc($orderCode);
        $res = $this->mydb->get_results("SELECT *
            FROM reseller_order_groups
            WHERE reseller_id = '$resellerId'
              AND order_code = '$orderCode'
            LIMIT 1");

        if (count($res) === 0) {
            return null;
        }
        return $res[0];
    }

    public function listSettlements($resellerId)
    {
        $resellerId = (int) $resellerId;
        if (!$this->hasTable('reseller_settlements')) {
            return array();
        }
        return $this->mydb->get_results("SELECT * FROM reseller_settlements
            WHERE reseller_id = '$resellerId'
            ORDER BY month_key DESC");
    }
}
}
