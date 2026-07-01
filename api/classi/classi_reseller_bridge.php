<?php

if (!class_exists('app_ResellerBridge')) {
class app_ResellerBridge
{
    private $mydb;

    public function __construct($mydb)
    {
        $this->mydb = $mydb;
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

    private function esc($value)
    {
        return $this->mydb->escape((string) $value);
    }

    public function getNeutralResellerColumn()
    {
        return $this->hasColumn('gestione_cards', '_rivenditore') ? '_rivenditore' : '_utente';
    }

    public function getResellerJoinCondition()
    {
        $conditions = array();
        if ($this->hasColumn('gestione_cards', '_rivenditore')) {
            $conditions[] = "reseller.id = gestione_cards._rivenditore";
        }
        $conditions[] = "reseller.id = gestione_cards._utente";
        return '(' . implode(' OR ', $conditions) . ')';
    }

    public function requiresResellerUnlock($identificativo)
    {
        $identificativo = $this->esc($identificativo);
        if ($identificativo === '') {
            return false;
        }

        $resellerJoinCondition = $this->getResellerJoinCondition();
        $query = "SELECT gestione_cards.id
            FROM gestione_cards
            JOIN utenti AS reseller
                ON $resellerJoinCondition
               AND reseller._tipologia_utente = '2'
            WHERE gestione_cards.identificativo = '$identificativo'
              AND gestione_cards._card = '1'
              AND gestione_cards.firstTap_Gweb = '1'
              AND (gestione_cards._utente_associato IS NULL OR gestione_cards._utente_associato = '0')
              " . ($this->hasColumn('gestione_cards', 'reseller_unlock_pending') ? "AND gestione_cards.reseller_unlock_pending = '1'" : '') . "
            LIMIT 1";

        return $this->mydb->num_rows($query) >= 1;
    }

    public function checkResellerUnlockPin($identificativo, $pin)
    {
        $identificativo = $this->esc($identificativo);
        $pin = preg_replace('/[^0-9]/', '', (string) $pin);
        if ($identificativo === '' || $pin === '' || !$this->hasColumn('gestione_cards', 'unlock_code')) {
            return false;
        }

        $resellerJoinCondition = $this->getResellerJoinCondition();
        $query = "SELECT gestione_cards.id
            FROM gestione_cards
            JOIN utenti AS reseller
                ON $resellerJoinCondition
               AND reseller._tipologia_utente = '2'
            WHERE gestione_cards.identificativo = '$identificativo'
              AND gestione_cards._card = '1'
              AND gestione_cards.firstTap_Gweb = '1'
              AND (gestione_cards._utente_associato IS NULL OR gestione_cards._utente_associato = '0')
              " . ($this->hasColumn('gestione_cards', 'reseller_unlock_pending') ? "AND gestione_cards.reseller_unlock_pending = '1'" : '') . "
              AND gestione_cards.unlock_code = '$pin'
            LIMIT 1";

        return $this->mydb->num_rows($query) >= 1;
    }

    public function getPacklinkOrderLookupVariants($orderCode)
    {
        $raw = trim((string) $orderCode);
        $normalized = ltrim($raw, '#');
        $variants = array();
        foreach (array($raw, $normalized, 'RSL-' . $normalized) as $variant) {
            $variant = trim((string) $variant);
            if ($variant !== '') {
                $variants[$variant] = $variant;
            }
        }

        return array_values($variants);
    }

    public function syncTeamleaderByOrderNumber($orderCode)
    {
        if (!class_exists('app_ResellerLogic')) {
            return false;
        }

        try {
            $logic = new app_ResellerLogic($this->mydb);
            $logic->syncOrderToTeamleaderByOrderNumber((string) $orderCode);
            return true;
        } catch (Exception $e) {
            error_log('[reseller-bridge] teamleader_order_sync_failed ' . $e->getMessage());
            return false;
        }
    }

    public function syncTeamleaderByLegacyOrderId($legacyOrderId)
    {
        if (!class_exists('app_ResellerLogic')) {
            return false;
        }

        try {
            $logic = new app_ResellerLogic($this->mydb);
            $logic->syncOrderToTeamleaderByLegacyOrderId((int) $legacyOrderId);
            return true;
        } catch (Exception $e) {
            error_log('[reseller-bridge] teamleader_legacy_sync_failed ' . $e->getMessage());
            return false;
        }
    }
}
}
