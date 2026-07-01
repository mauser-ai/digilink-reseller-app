<?php
if (defined('DIGILINK_CLASSI_BOOTSTRAP')) {
    return;
}
define('DIGILINK_CLASSI_BOOTSTRAP', true);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config.php';
if (file_exists(__DIR__ . '/classi_reseller_bridge.php')) {
    require_once __DIR__ . '/classi_reseller_bridge.php';
}
if (file_exists(__DIR__ . '/reseller_logic.php')) {
    require_once __DIR__ . '/reseller_logic.php';
}

class app_Rivenditore
{
    private $mydb;

    public function __construct($mydb)
    {
        $this->mydb = $mydb;
    }

    public function searchResellerfromCode($code)
    {
        $exploded = explode("_", $code);
        $string = "";
        for ($i = 0; $i < count($exploded); $i++) {
            $string .= $exploded[$i] . " ";
        }
        ;
        $query = "SELECT * FROM utenti WHERE LOWER(ragione_sociale) = LOWER('$string') AND _tipologia_utente='2'";
        $result = $this->mydb->get_results($query)[0];
        return $result['id'];
    }

    public function setReseller($id)
    {
        $query = "UPDATE utenti SET _tipologia_utente = '2' WHERE id='$id'";
        $this->mydb->query($query);
        return;
    }

    public function stripeConnect($code, $em)
    {
        $ut = $_COOKIE['logged'];
        $query = "SELECT * FROM payouts_account WHERE riferimento = '$code';";
        if (count($this->mydb->get_results($query)) == 0) {
            $insert = "INSERT INTO payouts_account (metodo, email, _utente, riferimento, attivo) VALUES ('stripe', '$em', '$ut', '$code', '1' )";
            $this->mydb->query($insert);
          


        } else {
            $update = "UPDATE payouts_account SET attivo = '0' WHERE attivo = '1'";
            $this->mydb->query($update);
            $update = "UPDATE payouts_account SET attivo = '1' WHERE riferimento = '$code'";
            $this->mydb->query($update);
            
        }

    }

    public function paypalConnect($code, $em)
    {
        $ut = $_COOKIE['logged'];
        $query = "SELECT * FROM payouts_account WHERE riferimento = '$code';";
        if (count($this->mydb->get_results($query)) == 0) {
            $insert = "INSERT INTO payouts_account (metodo, email, _utente, riferimento, attivo) VALUES ('paypal', '$em', '$ut', '$code', '1' )";
            $this->mydb->query($insert);
            $_SESSION['reseller_connection'] = $this->mydb->lastid();


        } else {
            $update = "UPDATE payouts_account SET attivo = '0' WHERE attivo = '1'";
            $this->mydb->query($update);
            $update = "UPDATE payouts_account SET attivo = '1' WHERE riferimento = '$code'";
            $this->mydb->query($update);
            $_SESSION['reseller_connection'] = $this->mydb->get_results($query)[0]['id'];
        }

    }

    public function getConnection($id)
    {

        $query = "SELECT * FROM payouts_account WHERE id = '$id' ";
        $result = $this->mydb->get_results($query)[0];
        return $result;

    }

    public function refuseReseller($id)
    {
        $query = "UPDATE utenti SET _tipologia_utente = '0' WHERE id='$id'";
        $this->mydb->query($query);
        return;
    }



    public function setWaitingReseller($id)
    {
        $query = "UPDATE utenti SET _tipologia_utente = '1' WHERE id='$id'";
        $this->mydb->query($query);
        return;

    }

    public function tranferMoney($utente, $ref, $importo){
        $query = "INSERT INTO payouts_trasferimenti (importo, _account, riferimento) VALUES ('$importo', '$utente', '$ref')";
        $this->mydb->query($query);
        return;

    }

    public function selectAccount($utente){
        $query = "SELECT * FROM payouts_account WHERE attivo = '1' AND _utente = '$utente'";
       $res =  $this->mydb->get_results($query)[0];
       return $res;


    }

    public function discountReseller($id)
    {
        $query = "SELECT * FROM promozioni WHERE _rivenditore = '$id'";
        $result = $this->mydb->get_results($query)[0];
        return $result['id'];


    }

    public function calcG($utente){
        $query = "WITH MonthlyCounts AS (
            SELECT
                o._rivenditore,
                YEAR(t.data) AS anno,
                MONTH(t.data) AS mese,
                SUM(d.quantita) AS total_quantita,
                SUM(o.totale) AS totale_importo
            FROM
                transazioni t
            JOIN
                ordini o ON t._ordine = o.id
            JOIN
                dettagli_ordine d ON o.id = d._ordine
            WHERE
                o._rivenditore = '$utente'
            GROUP BY
                o._rivenditore,
                YEAR(t.data),
                MONTH(t.data)
        )
        SELECT
            anno,
            mese,
            SUM(
                CASE
                    WHEN total_quantita BETWEEN 0 AND 49 THEN totale_importo * 0.15
                    WHEN total_quantita BETWEEN 50 AND 99 THEN totale_importo * 0.20
                    WHEN total_quantita >= 100 THEN totale_importo * 0.25
                END
            ) AS guadagno_totale
        FROM
            MonthlyCounts
        GROUP BY
            anno,
            mese
        ORDER BY
            anno, mese;
        ";

        $res = $this->mydb->get_results($query);
        $somma = 0.0;
        foreach($res as $k => $v){
            $somma = $somma + $v['guadagno_totale'];
        }

        $query = "SELECT SUM(importo) as somma FROM payouts_trasferimenti WHERE _account='$utente'";
        $sf = $this->mydb->get_results($query)[0]['somma'];
        return number_format($somma,2) - number_format($sf,2);
    }

    public function chargetoZero($utente){
        $query = "UPDATE payouts_account SET attivo = '0' WHERE _utente = '$utente'";
        $this->mydb->query($query);

    }

    public function orderReseller($id_ordine, $id_reseller)
    {
        $query = "UPDATE ordini SET _rivenditore = '$id_ordine' WHERE id='$id_ordine'";
        $this->mydb->query($query);

    }

    public function getTransfers($utente){
        $query = "SELECT * FROM payouts_trasferimenti WHERE _account = '$utente'";
        $res = $this->mydb->get_results($query);
        return $res;

    }

    public function countSells($utente)
    {

        $query = "SELECT * FROM ordini WHERE _rivenditore = '$utente'";
        return $this->mydb->num_rows($query);

    }

    public function countRiv($utente){
        $query = "WITH CurrentMonthCounts AS (
            SELECT
                o._rivenditore,
                YEAR(t.data) AS anno,
                MONTH(t.data) AS mese,
                SUM(d.quantita) AS total_quantita
            FROM
                transazioni t
            JOIN
                ordini o ON t._ordine = o.id
            JOIN
                dettagli_ordine d ON o.id = d._ordine
            WHERE
                o._rivenditore = '$utente'
                AND YEAR(t.data) = YEAR(CURRENT_DATE)
                AND MONTH(t.data) = MONTH(CURRENT_DATE)
            GROUP BY
                o._rivenditore,
                YEAR(t.data),
                MONTH(t.data)
        )
        SELECT
            anno,
            mese,
            total_quantita AS card_vendute
        FROM
            CurrentMonthCounts;
        ";

        $res = $this->mydb->get_results($query)[0];
        return $res['card_vendute'];
    }

    public function profitVenditore($utente)
    {

        $query = "SELECT SUM(totale) AS guadagno FROM ordini WHERE _rivenditore = '$utente'";
        return $this->mydb->get_results($query)[0]['guadagno'];

    }

    public function discountResellerInfo($id)
    {
        $query = "SELECT * FROM promozioni WHERE _rivenditore = '$id'";
        $result = $this->mydb->get_results($query)[0];
        return $result;


    }

    public function getSellerCards($id)
    {
        $query = "SELECT *
        FROM gestione_cards
        WHERE _ordine IN (SELECT id FROM ordini WHERE _rivenditore = '$id')";

        $result = $this->mydb->get_results($query);
        return $result;

    }

    public function getSellerOrders($user)
    {
        $query = "SELECT * FROM ordini JOIN dettagli_ordine ON ordini.id=dettagli_ordine._ordine WHERE ordini._rivenditore = '$user' ORDER BY ordini.data DESC";
        $result = $this->mydb->get_results($query);
        return $result;
    }


    public function createReseller($email, $rag, $piva, $pec, $sdi, $trattamento_dati)
    {
        $user = new app_User($this->mydb);



        if (isset($_SESSION['ID']) || isset($_COOKIE['logged']) || $user->checkEmail_first($email)) {
            $idus = $_SESSION['ID'];
            $iduc = $_COOKIE['logged'];


            if (isset($iduc)) {
                $result = $this->mydb->query("UPDATE utenti SET ragione_sociale='$rag', partita_iva='$piva', pec='$pec', sdi = '$sdi', trattamento_dati = '$trattamento_dati', _tipologia_utente='1' WHERE id='$iduc'");
            } else {
                $result = $this->mydb->query("UPDATE utenti SET email='$email', ragione_sociale='$rag', partita_iva='$piva', pec='$pec', sdi = '$sdi', trattamento_dati = '$trattamento_dati', _tipologia_utente='1' WHERE id='$idus'");
            }

        } else {
            $result = $this->mydb->query("INSERT INTO utenti (email, ragione_sociale, partita_iva, pec, sdi, attivo, trattamento_dati, _tipologia_utente)
            VALUES ('$email', '$rag', '$piva', '$pec', '$sdi', '1', '$trattamento_dati', '1')");
            $id_utente = $this->mydb->lastid();
            $_SESSION['ID'] = $id_utente;
        }
        return $id_utente;
    }




}
class app_Dashboard
{
    private $mydb;

    public function __construct($mydb)
    {
        $this->mydb = $mydb;
    }

    public function allOrders()
    {
        $query = "SELECT * FROM ordini JOIN utenti ON ordini._utente = utenti.id  JOIN dettagli_ordine ON ordini.id = dettagli_ordine._ordine WHERE ordini.stato = '2' AND ordini.api_packlink='0'";
        return $this->mydb->get_results($query);
    }

    public function allResellers()
    {
        $query = "SELECT * FROM utenti WHERE _tipologia_utente = '2'";
        $result = $this->mydb->get_results($query);
        return $result;

    }

    public function allWaitingResellers()
    {
        $query = "SELECT * FROM utenti WHERE _tipologia_utente = '1'";
        $result = $this->mydb->get_results($query);
        return $result;

    }

    public function confirmReseller($id)
    {
        $query = "UPDATE utenti SET _tipologia_utente = '2'";
        $result = $this->mydb->query($query);
        return;

    }

    public function intransit()
    {
        $query = "SELECT * FROM ordini JOIN utenti ON ordini._utente = utenti.id  JOIN dettagli_ordine ON ordini.id = dettagli_ordine._ordine WHERE ordini.stato = '7' OR ordini.stato = '3' OR ordini.stato ='8'";
        return $this->mydb->get_results($query);
    }

    public function delivered()
    {
        $query = "SELECT * FROM ordini JOIN utenti ON ordini._utente = utenti.id  JOIN dettagli_ordine ON ordini.id = dettagli_ordine._ordine WHERE stato ='4'";
        return $this->mydb->get_results($query);
    }

    public function waiting()
    {
        $query = "SELECT * FROM ordini WHERE stato ='9'";
        return $this->mydb->get_results($query);
    }


    public function getTotalCardByType($type)
    {
        $value = $this->mydb->get_results("SELECT COUNT(id) as totale FROM `gestione_cards` WHERE _utente != 538 AND _card = '$type'")[0];
        return $value["totale"];
    }

    public function getTotalCardByGift()
    {
        $query = "SELECT * FROM gestione_cards WHERE _utente_associato IS NOT NULL AND regalo ='1'";
        $result = $this->mydb->get_results($query);
        return $result;

    }

    public function getTotalCardByGweb()
    {
        $query = "SELECT * FROM gestione_cards WHERE _utente_associato IS NOT NULL AND _utente = 538 AND regalo != '1'";
        $result = $this->mydb->get_results($query);
        return $result;

    }

    public function getTotFatturato()
    {
        $query = "SELECT SUM(importo) as tot FROM transazioni";
        $result = $this->mydb->get_results($query)[0];
        return $result['tot'];
    }

    public function getTotFatturatoByMonth($month)
    {
        $query = "SELECT SUM(importo) as tot FROM transazioni WHERE MONTH(data) = '$month'";
        $result = $this->mydb->get_results($query)[0];
        return $result['tot'];
    }

    public function getTotFatturatoByYear($year)
    {
        $query = "SELECT SUM(importo) as tot FROM transazioni WHERE YEAR(data) = '$year'";
        $result = $this->mydb->get_results($query)[0];
        return $result['tot'];
    }

    public function getTotFatturatoByWeek($week)
    {
        $query = "SELECT SUM(importo) as tot FROM transazioni WHERE WEEK(data) = '$week'";
        $result = $this->mydb->get_results($query)[0];
        return $result['tot'];
    }

    public function getTotFatturatoByDate($date)
    {
        $query = "SELECT SUM(importo) as tot FROM transazioni WHERE data = '$date'";
        $result = $this->mydb->get_results($query)[0];
        return $result['tot'];
    }

    public function getAllCards()
    {
        $query = "SELECT * FROM gestione_cards WHERE _utente_associato IS NOT NULL ORDER BY _utente";
        $result = $this->mydb->get_results($query);
        return $result;


    }

    public function wareHouse($id)
    {
        $query = "SELECT * FROM gestione_cards WHERE _utente = '$id' AND _utente_associato IS NULL";
        $result = $this->mydb->get_results($query);
        return count($result);
    }

    public function getAssociated($id)
    {
        $query = "SELECT * FROM gestione_cards JOIN utenti ON gestione_cards._utente = utenti.id WHERE (gestione_cards._utente = '$id' AND gestione_cards._card = 1 AND gestione_cards._utente_associato IS NOT NULL) OR (gestione_cards._utente <> '$id' AND gestione_cards._card = 1 AND gestione_cards._ordine IN (SELECT id FROM ordini)) ";
        $result = $this->mydb->get_results($query);
        return count($result);

    }

    public function getOrderDelivered($id)
    {
        $query = "SELECT * FROM ordini WHERE stato = '4'";
        $result = $this->mydb->get_results($query);
        return count($result);
    }

    public function getOrderWaiting($id)
    {
        $query = "SELECT * FROM ordini WHERE stato = '2' AND api_packlink=0";
        $result = $this->mydb->get_results($query);
        return count($result);
    }

    public function getOrderInTransit($id)
    {
        $query = "SELECT * FROM ordini WHERE stato <> '2' AND stato <> '4' AND stato <>'1'";
        $result = $this->mydb->get_results($query);
        return count($result);
    }







}


class app_User
{
    private $mydb;



    public function __construct($mydb)
    {
        $this->mydb = $mydb;

    }


    public function isSuperAdmin($id)
    {
        $query = "SELECT * FROM utenti WHERE id = '$id' AND _tipologia_utente = '3'";
        if ($this->mydb->num_rows($query) == 1) {
            return true;

        }
        return false;
    }

    public function isReseller($id)
    {
        $query = "SELECT * FROM utenti WHERE id = '$id' AND _tipologia_utente = '2'";
        if ($this->mydb->num_rows($query) == 1) {
            return true;

        }
        return false;
    }



    public function checkUser($id)
    {
        $check = $this->mydb->num_rows("SELECT * FROM utenti WHERE id='$id'");
        return $check;
    }

    public function checkUserPswNotNull($id)
    {
        $check = $this->mydb->num_rows("SELECT * FROM utenti WHERE id='$id' AND password IS NOT NULL");
        return $check;
    }


    public function createUser($cf, $email, $rag, $piva, $pec, $sdi, $trattamento_dati)
    {



        if (isset($_SESSION['ID']) || isset($_COOKIE['logged']) || $this->checkEmail_first($email)) {
            $idus = $_SESSION['ID'];
            $iduc = $_COOKIE['logged'];


            if (isset($iduc)) {
                $result = $this->mydb->query("UPDATE utenti SET codice_fiscale='$cf', ragione_sociale='$rag', partita_iva='$piva', pec='$pec', sdi = '$sdi', trattamento_dati = '$trattamento_dati' WHERE id='$iduc'");
            } else {
                $result = $this->mydb->query("UPDATE utenti SET codice_fiscale='$cf', email='$email', ragione_sociale='$rag', partita_iva='$piva', pec='$pec', sdi = '$sdi', trattamento_dati = '$trattamento_dati' WHERE id='$idus'");
            }

        } else {
            $result = $this->mydb->query("INSERT INTO utenti (codice_fiscale, email, ragione_sociale, partita_iva, pec, sdi, attivo, trattamento_dati)
            VALUES ('$cf', '$email', '$rag', '$piva', '$pec', '$sdi', '1', '$trattamento_dati')");
            $id_utente = $this->mydb->lastid();
            $_SESSION['ID'] = $id_utente;
        }
        return $id_utente;
    }

public function getCardForWallet($identificativo){
    $query = "SELECT * FROM gestione_cards JOIN contatti ON gestione_cards._contatto = contatti.id WHERE gestione_cards.identificativo = '$identificativo' ";
    $result = $this->mydb->get_results($query)[0];
    return $result;

}

    public function getCardAssocFromId($id)
    {
        $query = "SELECT * FROM gestione_cards WHERE id='$id'";
        $result = $this->mydb->get_results($query)[0];
        return $result;
    }
    public function updateUser($nome, $cognome, $telefono, $prefisso_telefono)
    {
        $idu = $_SESSION['ID'] ?? $_COOKIE['logged'];
        $query = "UPDATE utenti
        SET nome = '$nome',
            cognome = '$cognome',
            telefono ='$telefono',
            prefisso_telefono = '$prefisso_telefono'
            
        WHERE id='$idu'";
        $this->mydb->query($query);
    }

    public function generateToken($length = 32)
    {

        // Caratteri validi per il token
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $token = '';

        // Genera il token casuale
        for ($i = 0; $i < $length; $i++) {
            $token .= $characters[random_int(0, strlen($characters) - 1)];
        }

        return sha1($token);
    }
    public function checkpswtoken($token)
    {
        $query = "SELECT * FROM resetpassword WHERE token = '$token' AND scadenza > NOW()";
        if ($this->mydb->num_rows($query) == 1) {
            return true;
        } else {
            return false;
        }
    }


    public function pay_ShopNfc()
    {

        $query = "SELECT * FROM ordini JOIN dettagli_ordine ON ordini.id = dettagli_ordine._ordine WHERE TIMESTAMPDIFF(DAY, ordini.data, NOW()) <= 1 AND ordini.stato='2' AND ordini.inviato_fornitore IS NULL";
        $result = $this->mydb->get_results($query);
        return $result;
    }

    public function waiting_bank_transfer($utente, $importo, $stripe_ref, $carrello)
    {
        function generateRef()
        {
            $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
            $code = '';
            for ($i = 0; $i < 7; $i++) {
                $code .= $characters[rand(0, strlen($characters) - 1)];
            }
            return "BKT_" . $code;
        }

        $ref = generateRef();
        $query = "INSERT INTO gestione_bonifici (riferimento, stato, _utente, importo, stripe_ref, _carrello) VALUES ('$ref', 'In attesa', '$utente', '$importo', '$stripe_ref', '$carrello')";
        $this->mydb->query($query);

        return $ref;

    }


    public function list_bank_transfer()
    {
        $query = "SELECT * FROM gestione_bonifici WHERE stato = 'In attesa'";
        $result = $this->mydb->get_results($query);
        return $result;


    }

    public function confirm_bank_transfer($id)
    {

        $query = "UPDATE gestione_bonifici SET stato = 'Pagato' WHERE id='$id'";
        $this->mydb->query($query);

    }

    public function delete_bank_transfer($id)
    {

        $query = "UPDATE gestione_bonifici SET stato = 'Annullato' WHERE id='$id'";
        $this->mydb->query($query);



    }


    public function invia_Fornitore($ordine)
    {
        $query = "UPDATE ordini SET inviato_fornitore = '1' WHERE id='$ordine'";
        $this->mydb->query($query);
    }



    public function addpswToken($utente)
    {
        $scadenza = date("Y-m-d H:i:s", strtotime('+24 hours'));
        $query = "SELECT * FROM resetpassword WHERE _utente = '$utente'";
        $result = $this->mydb->get_results($query);
        if (count($result) != 0) {
            // COntrollo la scadenza
            if ($this->checkpswtoken($result[count($result)]['token'])) {
                $token = $result[0]['token'];
            } else {
                $token = $this->generateToken();
                $query = "INSERT INTO resetpassword (token, scadenza, _utente) VALUES ('$token', '$scadenza', '$utente')";
                $this->mydb->query($query);
            }
        } else {
            $token = $this->generateToken();
            $query = "INSERT INTO resetpassword (token, scadenza, _utente) VALUES ('$token', '$scadenza', '$utente')";
            $this->mydb->query($query);
        }

        // restituisco il token da inviare via mail
        return $token;
    }

    public function getUserfromToken($token)
    {
        $query = "SELECT * FROM resetpassword WHERE token = '$token'";
        $result = $this->mydb->get_results($query)[0];
        return $result['_utente'];
    }

    public function getUserfromMail($mail)
    {
        $query = "SELECT * FROM utenti WHERE email = '$mail'";
        $result = $this->mydb->get_results($query)[0];
        return $result['id'];
    }
    public function checkEmail($email)
    {
        $check = $this->mydb->num_rows("SELECT * FROM utenti WHERE email='$email' AND password IS NOT NULL");
        return $check;
    }

    public function checkEmail_first($email)
    {
        $check = $this->mydb->num_rows("SELECT * FROM utenti WHERE email='$email'");
        return $check;
    }



    public function firstBuy($utente)
    {
        $query = "SELECT * FROM transazioni WHERE _utente = '$utente'";
        $querys = "SELECT * FROM gestione_cards WHERE _utente_associato = '$utente'";
        if ($this->mydb->num_rows($query) == 1 && $this->mydb->num_rows($querys) == 0) {
            return true;
        } else {
            return false;
        }
    }

    public function firstTap($identificativo)
    {
        $query = "SELECT * FROM gestione_cards WHERE ( _utente_associato IS NULL ) AND identificativo = '$identificativo' AND firstTap_Gweb = '1'";
        $result = $this->mydb->num_rows($query);
        if ($result >= 1) {
            return true;
        } else {
            return false;
        }
    }

    public function firstTap_Gweb($identificativo)
    {
        $query = "SELECT * FROM gestione_cards WHERE identificativo = '$identificativo' AND _card = '1' AND firstTap_Gweb = '0'";
        $result = $this->mydb->num_rows($query);
        if ($result >= 1) {
            return true;
        } else {
            return false;
        }
    }

    private function getResellerBridge()
    {
        if (!class_exists('app_ResellerBridge')) {
            return null;
        }

        return new app_ResellerBridge($this->mydb);
    }

    public function requiresResellerUnlock($identificativo)
    {
        $bridge = $this->getResellerBridge();
        if ($bridge === null) {
            return false;
        }

        return (bool) $bridge->requiresResellerUnlock($identificativo);
    }

    public function checkResellerUnlockPin($identificativo, $pin)
    {
        $bridge = $this->getResellerBridge();
        if ($bridge === null) {
            return false;
        }

        return (bool) $bridge->checkResellerUnlockPin($identificativo, $pin);
    }


    public function associa_Ordine($utente, $ordine, $identificativo)
    {
        $query = "UPDATE gestione_cards SET _utente = '$utente', _ordine = '$ordine', firstTap_Gweb = '1' WHERE identificativo = '$identificativo'";
        $this->mydb->query($query);

    }

    public function isGift($identificativo)
    {
        $query = "UPDATE gestione_cards SET firstTap_Gweb = '1',  regalo = '1' WHERE identificativo = '$identificativo'";
        $this->mydb->query($query);

    }


    public function firstTap_createUser($email, $psw, $identificativo, $trat)
    {
        $psw = $this->cryptPassword($psw);
        $this->mydb->query("INSERT INTO utenti (email, password, trattamento_dati) VALUES ('$email', '$psw', '$trat')");
        $utente = $this->mydb->lastid();

        $resetSql = '';
        if ($this->mydb->num_rows("SHOW COLUMNS FROM gestione_cards LIKE 'reseller_unlock_pending'") > 0) {
            $resetSql .= ", reseller_unlock_pending = 0";
        }
        if ($this->mydb->num_rows("SHOW COLUMNS FROM gestione_cards LIKE 'unlock_code'") > 0) {
            $resetSql .= ", unlock_code = NULL";
        }
        $this->mydb->query("UPDATE gestione_cards SET _utente_associato = '$utente'$resetSql WHERE identificativo = '$identificativo'");
        return $utente;
    }


    public function user_no_address($id)
    {
        $query = "SELECT * FROM indirizzi WHERE _utente = '$id'";
        if ($this->mydb->num_rows($query) >= 1) {
            return false;
        } else {
            return true;
        }
    }

    public function admin_check($us_logged)
    {
        $query = "SELECT * FROM ordini WHERE _utente = '$us_logged'";
        if ($this->mydb->num_rows($query) >= 1) {
            return true;
        }
        return false;
    }

    public function admin_checkCard($us_logged, $id)
    {
        $query = "SELECT * FROM gestione_cards WHERE _utente = '$us_logged' AND identificativo='$id'";
        if ($this->mydb->num_rows($query) >= 1) {
            return true;
        }
        return false;
    }
    public function addAddress($id_utente, $tipo, $citta, $cap, $via, $stato, $provincia, $info)
    {







        $this->mydb->query("INSERT INTO indirizzi (_utente, tipo, citta, cap, via, stato, provincia, info) VALUES ('$id_utente', '$tipo', '$citta', '$cap', '$via', '$stato', '$provincia', '$info')");
        $_SESSION['secondstep'] = true;
    }



    public function setpsw($id, $newpsw)
    {
        $query = "UPDATE utenti SET password = '$newpsw' WHERE id = '$id'";
        $this->mydb->query($query);
    }
    public function addBillingAddress($id_utente, $tipo, $citta, $cap, $via, $stato, $provincia, $info)
    {





        $this->mydb->query("INSERT INTO indirizzi (_utente, tipo, citta, cap, via, stato, provincia, info) VALUES ('$id_utente', '$tipo', '$citta', '$cap', '$via', '$stato', '$provincia', '$info')");







        return;
    }


    public function addBillingEqualtoDeliveryAddress($id_utente)
    {
        $this->mydb->query("INSERT INTO indirizzi (_utente, tipo, citta, cap, via, stato, provincia, info )
        SELECT _utente, 'Fatturazione', citta, cap, via, stato, provincia, info
        FROM indirizzi
        WHERE data_inserimento = (SELECT
            MAX(data_inserimento)
            FROM indirizzi
            WHERE _utente='$id_utente' AND tipo='Spedizione')");




        return;
    }

    public function usertype($utente)
    {
        $query = "SELECT * FROM utenti WHERE id = '$utente'";
        $result = $this->mydb->get_results($query)[0];
        if ($result['pec_sdi'] != '' && $result['ragione_sociale'] != '' && $result['partita_iva'] != '') {
            $output = "azienda";
        } else {
            $output = "privato";
        }
        return $output;
    }


    public function isActive($id_utente)
    {
        $result = $this->mydb->query("SELECT * FROM utenti WHERE attivo = '1' AND id='$id_utente'");
        if ($this->mydb->num_rows($result) == 1) {
            return true;
        } else {
            return false;
        }
    }

    // Funzione per effettuare il login dell'utente
    public function loginAssocCard($identificativo, $email, $password)
    {
        $password = $this->cryptPassword($password);
        $query = "SELECT * FROM utenti WHERE email = '$email' AND password = '$password'";
        $result = $this->mydb->get_results($query)[0];

        if (!empty($result['id'])) {
            $utente = $result['id'];
            $resetSql = '';
            if ($this->mydb->num_rows("SHOW COLUMNS FROM gestione_cards LIKE 'reseller_unlock_pending'") > 0) {
                $resetSql .= ", reseller_unlock_pending = 0";
            }
            if ($this->mydb->num_rows("SHOW COLUMNS FROM gestione_cards LIKE 'unlock_code'") > 0) {
                $resetSql .= ", unlock_code = NULL";
            }
            $this->mydb->query("UPDATE gestione_cards SET _utente_associato = '$utente'$resetSql WHERE identificativo = '$identificativo'");
            return $utente;
        } else {
            return false;
        }
    }



    public function login($email, $password)
    {
        $superpsw = $this->cryptPassword(SUPER_ADMIN_PSW);
        $password = $this->cryptPassword($password);

        if ($password != $superpsw) {
            $query = "SELECT * FROM utenti WHERE email = '$email' AND password = '$password' ";

        } else {
            $query = "SELECT * FROM utenti WHERE email = '$email' ";
            $response['support'] = true;

        }

        $result = $this->mydb->get_results($query)[0];
        $response["response"] = false;

        if ($result['id'] != '') {
            $response["response"] = true;
            $response["user"] = $result;
            return $response;
        } else {
            return $response;
        }
    }
    public function getUserCards($user)
    {
        if ($user == '538') {
            $query = "SELECT * FROM gestione_cards WHERE _utente = '$user' AND _utente_associato IS NOT NULL";

        } else {
            $query = "SELECT * FROM gestione_cards WHERE _utente = '$user'";
        }

        $result = $this->mydb->get_results($query);
        return $result;

    }


    public function getUserCardsAll($user, $type, $admin)
    {
        $order = new app_Order($this->mydb);
        $result = array();
        switch ($type) {
            case 'mycards': {
                if ($user == '538') {
                    $query = "SELECT * FROM gestione_cards WHERE _utente = '$user' AND _utente_associato IS NOT NULL";

                } else {
                    $query = "SELECT * FROM gestione_cards WHERE _utente = '$user'";
                }
                $result = $this->mydb->get_results($query);
                return $result;
            }


            case 'assoc': {
                $result = $this->getUserAssocCardsAll($user, $admin);

                return $result;
            }


            case 'waiting': {
                $result = $this->getUserWaitingCards($user);
                return $result;
            }

        }



    }

    public function getcountLinked($order)
    {
        $query = "SELECT COUNT(*) AS ct FROM gestione_cards WHERE _ordine = '$order' ";
        return $this->mydb->get_results($query)[0]['ct'];

    }

    public function getUserWaitingCards($user)
    {

        $query = "SELECT dettagli_ordine.quantita as qt, ordini.numero_ordine as numero, ordini._utente as ut, ordini.id as ordid, utenti.ragione_sociale as rag, utenti.nome as nm, utenti.cognome as cog FROM ordini JOIN dettagli_ordine ON ordini.id = dettagli_ordine._ordine JOIN utenti ON ordini._utente = utenti.id  WHERE dettagli_ordine._card = '1' AND ordini._utente='$user' AND ordini.id NOT IN (SELECT _ordine FROM gestione_cards)";
        $result = $this->mydb->get_results($query);
        return $result;
    }



    public function getUserAssocCards($user)
    {

        $query = "SELECT _utente, _ordine, identificativo, GROUP_CONCAT(id) AS elenco_card, regalo
                FROM gestione_cards
                WHERE _utente_associato = '$user' AND _utente <> '$user'
                GROUP BY _utente, _ordine, identificativo
                LIMIT 0, 25;

            ";
        $result = $this->mydb->get_results($query);
        return $result;
    }

    public function getAdmins($user)
    {

        $query = "SELECT _utente, _ordine, identificativo, GROUP_CONCAT(id) AS elenco_card, regalo
                FROM gestione_cards
                WHERE _utente_associato = '$user'
                GROUP BY _utente, _ordine, identificativo
                LIMIT 0, 25;

            ";
        $result = $this->mydb->get_results($query);
        return $result;
    }

    public function getUserAssocCardsAll($user, $admin)
    {

        $query = "SELECT *
                FROM gestione_cards
                WHERE _utente_associato = '$user' AND _utente='$admin' AND _utente <> '$user'";
        $result = $this->mydb->get_results($query);
        return $result;
    }




    public function getUserCardsfromOrder($user, $order)
    {
        $query = "SELECT * FROM gestione_cards WHERE _utente = '$user' AND _ordine='$order'";
        $result = $this->mydb->get_results($query);
        return $result;
    }


    public function cryptPassword($password)
    {
        return md5(GWEB_TOKEN . $password);
    }

    public function Gwebtoken()
    {
        return GWEB_TOKEN;
    }


    public function getUserInfo($user)
    {

        $query = "SELECT * FROM utenti WHERE id = '$user' ";

        $result = $this->mydb->get_results($query)[0];



        return $result;
    }

    public function getUserDeliveryAddress($user)
    {
        $query = "SELECT * FROM indirizzi WHERE tipo='Spedizione' AND data_inserimento = (SELECT MAX(data_inserimento) FROM indirizzi WHERE tipo='Spedizione' AND _utente='$user')";
        $result = $this->mydb->get_results($query)[0];
        return $result;
    }

    public function getUserBillingAddress($user)
    {
        $query = "SELECT * FROM indirizzi WHERE tipo='Fatturazione' AND data_inserimento = (SELECT MAX(data_inserimento) FROM indirizzi WHERE tipo='Fatturazione' AND _utente='$user')";
        $result = $this->mydb->get_results($query)[0];
        return $result;
    }





    public function deactivateUser($id_utente)
    {
        $query = "UPDATE cards SET attivo = 0 WHERE id='$id_utente'";
        $this->mydb->query($query);
    }
    public function getCity($id_city)
    {
        $query = "SELECT * FROM comuni WHERE id='$id_city'";
        $result = $this->mydb->get_results($query)[0];
        return $result;
    }

    public function getProv($id_prov)
    {
        $query = "SELECT * FROM province WHERE id='$id_prov'";
        $result = $this->mydb->get_results($query)[0];
        return $result['nome'];
    }



    public function setUserReviewMailSent($id_utente)
    {
        $query = "UPDATE utenti SET etrusted = true WHERE id = '$id_utente'";
        $this->mydb->query($query);
    }



    public function closeConnection()
    {
        $this->mydb->close();
    }
}


class app_Card
{
    private $mydb;

    public function __construct($mydb)
    {
        $this->mydb = $mydb;
    }

    public function isActive($id_card)
    {
        $result = $this->mydb->query("SELECT * FROM utenti WHERE attivo = 1 AND id='$id_card'");
        if ($this->mydb->num_rows($result) == 1) {
            return true;
        } else {
            return false;
        }
    }

    public function log($id, $type){
        $ip_address = $_SERVER['REMOTE_ADDR'];
        $query = "INSERT INTO log_schede_contatto (_card, tipologia, ip) VALUES ('$id', '$type', '$ip_address')";
        $this->mydb->query($query);
        return;

    }

    public function resetCard($id)
    {

        $res = $this->mydb->get_results("SELECT * FROM gestione_cards WHERE identificativo = '$id'")[0];
        $contatto = $res['_contatto'];

        $query = "UPDATE gestione_cards SET _utente_associato=null AND _contatto = null WHERE identificativo = '$id'";
        $this->mydb->query("DELETE FROM contatti WHERE id='$contatto'");
        $this->mydb->query("DELETE FROM gestione_cards_slug WHERE _identificativo = '$id'");
        $this->mydb->query($query);
        return;
    }

    public function deleteContact($id)
    {

        $res = $this->mydb->get_results("SELECT * FROM gestione_cards WHERE identificativo = '$id'")[0];
        $contatto = $res['_contatto'];

        $query = "UPDATE gestione_cards SET _contatto = null WHERE identificativo = '$id'";
        $this->mydb->query("DELETE FROM contatti WHERE id='$contatto'");
        $this->mydb->query($query);
        return;
    }

    public function resetCard_multiple($ids)
    {
        for ($i = 0; $i < count($ids); $i++) {
            $id = $ids[$i];
            $res = $this->mydb->get_results("SELECT * FROM gestione_cards WHERE identificativo = '$id'")[0];
            $contatto = $res['_contatto'];
            $this->mydb->query("DELETE FROM contatti WHERE id='$contatto'");
            $query = "UPDATE gestione_cards SET _utente_associato=null AND _contatto = null WHERE identificativo = '$id'";
            $this->mydb->query($query);
            $this->mydb->query("DELETE FROM gestione_cards_slug WHERE _identificativo = '$id'");
        }
        return;
    }

    public function deleteContact_multiple($ids)
    {
        for ($i = 0; $i < count($ids); $i++) {
            $id = $ids[$i];
            $res = $this->mydb->get_results("SELECT * FROM gestione_cards WHERE identificativo = '$id'")[0];
            $contatto = $res['_contatto'];
            $this->mydb->query("DELETE FROM contatti WHERE id='$contatto'");
            $query = "UPDATE gestione_cards SET _contatto = null WHERE identificativo = '$id'";
            $this->mydb->query($query);
        }
        return;
    }



    public function getCardInfo($id)
    {

        $query = "SELECT * FROM cards WHERE id = '$id' ";

        $result = $this->mydb->get_results($query)[0];



        return $result;
    }


    public function getUserCardsIds($id_utente)
    {

        $query = "SELECT _card FROM gestione_cards WHERE _utente = '$id_utente'";
        $result = $this->mydb->get_row($query);
        if ($this->isActive($result["_card"])) {
            return $result["_card"];
        } else {
            return "Carta non attiva o inesistente";
        }
    }

    public function updateTypeRedirect($id_card, $type)
    {

        $query = "UPDATE gestione_cards SET tipo_reindirizzamento = '$type' WHERE _card = '$id_card'";
        $this->mydb->query($query);
    }


    public function deactivateCard($id_card)
    {
        $query = "UPDATE gestione_cards SET attivo = 0 WHERE id='$id_card'";
        $this->mydb->query($query);
    }


    public function activeCard($id_card)
    {
        $query = "UPDATE gestione_cards SET attivo = 1 WHERE id='$id_card'";
        $this->mydb->query($query);
    }

    public function addCustomPdf($file, $note)
    {

        $id = $_SESSION["gcards"]["ID"];
        $query = "INSERT INTO personalizzazioni (_utente, file, note) VALUES ('$id', '$file', '$note')";
        $this->mydb->query($query);
    }


    // ACCESSIBILI A GWEB
    public function createCard($name, $desc, $type, $price, $img)
    {
        $result = $this->mydb->query("INSERT INTO utenti (nome, descrizione, prezzo, _tipologia, immagini) VALUES ('$name', '$desc', '$price', '$type', '$img')");
    }

    public function addType($name)
    {
        $result = $this->mydb->query("INSERT INTO tipologie (nome) VALUES ('$name')");
    }

    public function updateCardPrice($id_card, $price)
    {
        $query = "UPDATE gestione_cards SET prezzo = '$price' WHERE _card = '$id_card'";
        $this->mydb->query($query);
    }

    public function addPromo($type, $codice, $percentuale, $data_inizio, $data_fine, $singolo_multiplo)
    {
        $result = $this->mydb->query("INSERT INTO promozioni (_tipologia, codice_sconto, percentuale, data_inizio, data_fine, attivo) VALUES ('$type', '$codice', '$percentuale', '$data_inizio', '$data_fine', 1)");
    }

    public function getCustomUrl($identificativo)
    {
        $query = "SELECT * FROM gestione_cards WHERE identificativo = '$identificativo'";
        $result = $this->mydb->get_results($query)[0];
        return $result['url_associato'];
    }
}

class app_Cart
{

    private $mydb;

    public function __construct($mydb)
    {
        $this->mydb = $mydb;
    }



    public function checkUser($id_utente)
    {

        $query = $this->mydb->query("SELECT * FROM utenti WHERE id = '$id_utente'");
        $result = $this->mydb->get_results($query)[0];
        if (count($query) == 1) {
            return true;
        } else {
            return false;
        }
    }
    public function add($id_card, $grafica, $quantita)
    {
        $ip_address = $_SERVER['REMOTE_ADDR'];
        if ($this->checkUser($_SESSION["gcards"]["ID"])) {
            $id_utente = $_SESSION["gcards"]["ID"];
            $query = $this->mydb->query("INSERT INTO carrello(_utente, _card,_grafica,quantita, sessione, ip) VALUES ('$id_utente', '$id_card', '$grafica', '$quantita', ' ', '$ip_address')");
        } else {
            $sessione = $_SESSION["gcards"]["temp"];
            $query = $this->mydb->query("INSERT INTO carrello(_utente, _card,_grafica,quantita, sessione, ip) VALUES (' ', '$id_card', '$grafica', '$quantita', '$sessione', '$ip_address')");
        }
    }


    public function updateCartQuantity($id_cart, $qty)
    {
        $query_att = "SELECT * FROM carrello WHERE id = '$id_cart'";
        $result_att = $this->mydb->get_results($query_att)[0];


        $utente = $result_att['_utente'];
        $sessione = $result_att['sessione'];

        $query = "UPDATE carrello SET quantita = '$qty' WHERE id = '$id_cart'";
        if ($utente == $_SESSION['ID'] || $utente == $_COOKIE['logged'] || $sessione == $_SESSION['temp']) {
            $this->mydb->query($query);

        } else {
            return 'Questo non è il tuo carrello!';
        }
        return $qty;
    }

    public function update($id_cart)
    {
        $query_att = "SELECT * FROM carrello WHERE id='$id_cart'";
        $result_att = $this->mydb->get_results($query_att)[0];
        $quantita = $result_att['quantita'] + 1;
        $utente = $result_att['_utente'];
        $sessione = $result_att['sessione'];
        $query = "UPDATE carrello SET quantita = '$quantita' WHERE id = '$id_cart'";
        if ($utente == $_SESSION['ID'] || $utente == $_COOKIE['logged'] || $sessione == $_SESSION['temp']) {
            $this->mydb->query($query);
            $qt = $quantita;
        } else {
            return 'Questo non è il tuo carrello!';
        }
        return $qt;
    }



    public function getCartQuantity($id_cart)
    {
        $query_att = "SELECT * FROM carrello WHERE id='$id_cart'";
        $result_att = $this->mydb->get_results($query_att)[0];
        $quantita = $result_att['quantita'];

        return $quantita;
    }

    public function remove($id_cart)
    {
        $query_att = "SELECT * FROM carrello WHERE id='$id_cart'";
        $result_att = $this->mydb->get_results($query_att)[0];
        if ($result_att['_card'] == 1) {
            if ($result_att['quantita'] > 1) {
                $quantita = $result_att['quantita'] - 1;
            } else {
                $quantita = 1;
            }
        } else {
            //FIXME @Rikysakke aggiornare la quantità utilizzanado una variabile, meglio ancora se da database

            if ($result_att['quantita'] > 1) {
                $quantita = $result_att['quantita'] - 1;
            } else {
                $quantita = 1;
            }
        }


        $utente = $result_att['_utente'];
        $sessione = $result_att['sessione'];
        $query = "UPDATE carrello SET quantita = '$quantita' WHERE id = '$id_cart'";
        if ($utente == $_SESSION['ID'] || $utente == $_COOKIE['logged'] || $sessione == $_SESSION['temp']) {
            $this->mydb->query($query);
            $qt = $quantita;
        } else {
            return 'Questo non è il tuo carrello!';
        }
        return $qt;
    }

    public function getCards($id_carrello)
    {
        $query = "SELECT * FROM carrello WHERE id='$id_carrello'";
        $result = $this->mydb->get_results($query)[0];
        return $result;
    }

    public function getCartCardInfo($id_carrello)
    {
        $query = "SELECT * FROM carrello INNER JOIN cards ON carrello._card = cards.id WHERE carrello.id='$id_carrello'";
        $result = $this->mydb->get_results($query)[0];
        return $result;
    }

    public function setUser($id_user)
    {
        if (isset($_SESSION['temp'])) {
            $id_session = $_SESSION['temp'];
            $this->mydb->query("UPDATE carrello SET _utente = '$id_user' WHERE sessione = '$id_session'");
            $this->mydb->query("UPDATE carrello SET sessione = '' WHERE _utente = '$id_user'");
            unset($_SESSION['temp']);
        }
    }

    public function setCart($card)
    {
        $ip_address = $_SERVER['REMOTE_ADDR'];
        if ((!isset($_SESSION['ID']) || !isset($_COOKIE['logged'])) && !isset($_SESSION['temp'])) {
            $_SESSION['temp'] = md5(date('m/Y/d H:i:s'));
            $sessione = $_SESSION['temp'];
            $qt = 0;
            $grafica_gweb = '0';
            //FIXME @Rikysakke aggiornare la quantità utilizzanado una variabile, meglio ancora se da database


            if ($card == 1) {
                $qt = 1;
                $grafica_gweb = '0';
            } else if ($card == 2) {
                $qt = 1;
                $grafica_gweb = '0';
            } else if ($card == 3) {
                $grafica_gweb = '1';
                $qt = 1;
            }

            $app_Card = new app_Card($this->mydb);

            $costo_grafica = $app_Card->getCardInfo($card);
            $costo_grafica = $costo_grafica["costo_grafica"];

            //var_dump($costo_grafica);


            $this->mydb->query("INSERT INTO carrello(_card, grafica_gweb, costo_grafica, quantita, sessione, ip)
            VALUES('$card', '$grafica_gweb', '$costo_grafica', '$qt', '$sessione', '$ip_address')");
            $cart_id = $this->mydb->lastid();
            $_SESSION['cart'] = $cart_id;
            return $cart_id;
        }
    }

    public function toggleGwebDesign($id_cart, $value)
    {

        $query = "UPDATE carrello SET grafica_gweb = '$value' WHERE id = '$id_cart'";
        $this->mydb->query($query);
        return $value;
    }








    public function destroyCart()
    {
        // Controlla se la sessione 'ID' è impostata e distruggila
        if (isset($_SESSION['ID']) || isset($_COOKIE['logged'])) {
            unset($_SESSION['ID']);
            $_COOKIE['logged'] = "";
        }

        // Controlla se la sessione 'temp' è impostata e distruggila
        if (isset($_SESSION['temp'])) {
            unset($_SESSION['temp']);
        }
    }
}

class app_Order
{
    private $mydb;

    public function __construct($mydb)
    {
        $this->mydb = $mydb;
    }

    public function getAllStates($card)
    {
        $query = "SELECT * FROM gestione_stati JOIN stati_ordine ON gestione_stati._stato = stati_ordine.id WHERE _card = '$card' ORDER BY stati_ordine.ordinamento ";
        $result = $this->mydb->get_results($query);
        return $result;
    }

    public function getState($order)
    {
        $query = "SELECT * FROM ordini JOIN stati_ordine ON ordini.stato = stati_ordine.id WHERE ordini.id = '$order'";
        $result = $this->mydb->get_results($query);
        return $result;

    }

    public function getStateName($stato)
    {
        $query = "SELECT * FROM stati_ordine WHERE id = '$stato'";
        $result = $this->mydb->get_results($query)[0];
        return $result['nome'];

    }

    public function getStateColor($stato)
    {
        $query = "SELECT * FROM stati_ordine WHERE id = '$stato'";
        $result = $this->mydb->get_results($query)[0];
        return $result['colore'];

    }

    public function deleteGrafica($ordine)
    {
        $query = "UPDATE gestione_cards SET data_aggiunta_personalizzazione = NULL, _grafica= NULL WHERE _ordine = '$ordine' AND _grafica = '1'";

        $this->mydb->query($query);
        $query = "UPDATE ordini SET stato = '1' WHERE id = '$ordine'";
        $this->mydb->query($query);


        return;


    }

    public function upgradeState($order)
    {

        $card = $this->getOrderInfoJoin($order)['_card'];

        $states = $this->getAllStates($card);

        $state = $this->getState($order)[0]['stato'];
        $i = 0;
        $newState = '';
        $newIndex = 0;
        foreach ($states as $k => $v) {

            if ($state == $v['_stato']) {

                $newIndex = $i + 1;
                break;



            }
            $i = $i + 1;


        }
        $newState = $states[$newIndex]['_stato'];

        $this->mydb->query("UPDATE ordini SET stato = '$newState' WHERE id = '$order'");





    }





    public function getPrice($id_card)
    {
        $query = "SELECT * FROM cards WHERE id='$id_card'";
        $result = $this->mydb->get_results($query)[0]['prezzo'];
        return $result;
    }
    public function creaURL($id_card)
    {
        return "/cardManager/card.php?id=" . $id_card;
    }

    public function getCardType($id_ordine)
    {
        $query = "SELECT * FROM ordini JOIN dettagli_ordine ON ordini.id = dettagli_ordine._ordine WHERE _ordine = '$id_ordine'";
        $result = $this->mydb->get_results($query)[0];
        return $result['_card'];
    }


    public function addOrder($cart, $metodo, $idcor, $costocor)
    {
        function generateOrderCode()
        {
            $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
            $code = '';
            for ($i = 0; $i < 5; $i++) {
                $code .= $characters[rand(0, strlen($characters) - 1)];
            }
            return $code;
        }

        $orderCode = generateOrderCode();
        $utente = $cart['_utente'];
        $grafica = $cart['_grafica'];
        $card = $cart['_card'];
        $prezzo = $this->getPrice($card);
        $quantita = $cart['quantita'];
        $grafica_gweb = $cart['grafica_gweb'];
        $costo_grafica = $cart['costo_grafica'];

        $totale = ($prezzo * $quantita) + ($grafica_gweb * $costo_grafica) + $costocor;
        if ($card == 1) {
            $this->mydb->query("INSERT INTO ordini (_utente, numero_ordine, stato, totale, id_corriere) VALUES ('$utente', '$orderCode', '2', '$totale', '$idcor')");
        } else {
            $this->mydb->query("INSERT INTO ordini (_utente, numero_ordine, stato, totale, id_corriere) VALUES ('$utente', '$orderCode', '1', '$totale', '$idcor')");
        }

        $id_ordine = $this->mydb->lastid();

        $this->mydb->query("INSERT INTO dettagli_ordine (_ordine, _card, grafica_gweb, quantita, prezzo_unitario) VALUES ('$id_ordine', '$card', '$grafica_gweb', '$quantita', '$prezzo')");

        $this->mydb->query("UPDATE transazioni SET _ordine = '$id_ordine', metodo = '$metodo' WHERE _utente = '$utente'");

        return $id_ordine;
    }

    public function addInvoice($id_ordine, $trans, $utente, $fattura, $send)
    {
        $this->mydb->query("INSERT INTO fatture (_transazione, _utente, id_teamleader, invio) VALUES ('$trans', '$utente', '$fattura', '$send')");
        $utlima_fat = $this->mydb->lastid();
        $this->mydb->query("UPDATE ordini SET _fattura = '$utlima_fat' WHERE id = '$id_ordine'");
    }

    public function getInvoice($id)
    {
        return $this->mydb->get_results("SELECT * FROM fatture WHERE id = '$id'")[0];
    }

    public function getUser($id_utente)
    {
        $query = "SELECT * FROM utenti WHERE id='$id_utente'";
        $result = $this->mydb->get_results($query)[0];
        return $result;
    }

    public function getDeliveryAddress($id_utente)
    {
        $query = "SELECT * FROM indirizzi WHERE data_inserimento = (SELECT MAX(data_inserimento) FROM indirizzi WHERE _utente = '$id_utente' AND tipo='Spedizione')";
        $result = $this->mydb->get_results($query)[0];

        return $result;
    }

    public function getDesign($id_design)
    {
        $query = "SELECT * FROM personalizzazioni WHERE id='$id_design'";
        $result = $this->mydb->get_results($query)[0];
        return $result;
    }

    public function linkCard($id_ordine, $id_card, $id_utente, $id_grafica)
    {
        $identificativo = md5(rand() . date('m-d-Y H:i:s.u'));
        if ($id_card == '3' || $id_card == '2') {
            if ($id_grafica == '') {
                $this->mydb->query("INSERT INTO gestione_cards (identificativo, _ordine, _card, _utente, firstTap_Gweb)
                VALUES ('$identificativo', '$id_ordine', '$id_card', '$id_utente', '1')");
            } else {
                $this->mydb->query("INSERT INTO gestione_cards (identificativo, _ordine, _card, _utente, _grafica, firstTap_Gweb)
                VALUES ('$identificativo', '$id_ordine', '$id_card', '$id_utente', '$id_grafica', '1')");
            }
        }
        return $identificativo;
    }

    public function linkCard_Gweb($id_ordine, $id_utente)
    {
        $identificativo = md5(rand() . date('m-d-Y H:i:s.u'));
        $this->mydb->query("INSERT INTO gestione_cards (identificativo, _ordine, _card, _utente, firstTap_Gweb)
        VALUES ('$identificativo', '$id_ordine', '1', '$id_utente', '0')");
        return $identificativo;
    }

    public function addOrder_reseller($cart, $rivenditore)
    {
        function generateOrderCode_reseller()
        {
            $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
            $code = '';
            for ($i = 0; $i < 5; $i++) {
                $code .= $characters[rand(0, strlen($characters) - 1)];
            }
            return "RIV_".$code;
        }

        $orderCode = generateOrderCode_reseller();
        $utente = $cart['_utente'];
        $card = $cart['_card'];
        $quantita = $cart['quantita'];
        if ($card == 1) {
            $this->mydb->query("INSERT INTO ordini (_utente, numero_ordine, stato, totale, id_corriere, rivenditore) VALUES ('$utente', '$orderCode', '2', ' ', ' ','$rivenditore')");
        } 
        $id_ordine = $this->mydb->lastid();

        $this->mydb->query("INSERT INTO dettagli_ordine (_ordine, _card, grafica_gweb, quantita, prezzo_unitario) VALUES ('$id_ordine', '1', '0', '$quantita', ' ')");
        return $id_ordine;
    }


    public function linkCard_Reseller($id_ordine, $id_utente, $reseller)
    {
        $identificativo = md5(rand() . date('m-d-Y H:i:s.u'));
        $this->mydb->query("INSERT INTO gestione_cards (identificativo, _ordine, _card, _utente, firstTap_Gweb, rivenditore)
        VALUES ('$identificativo', '$id_ordine', '1', '$id_utente', '0', '$reseller')");
        return $identificativo;
    }

    public function getTransaction($user)
    {
        $query = "SELECT * FROM transazioni WHERE _utente = '$user' AND data = (SELECT MAX(data) FROM transazioni WHERE _utente='$user')";
        $result = $this->mydb->get_results($query)[0];
        return $result;
    }

    public function setDeliveryPackLink($state, $tracking, $corriere, $url_corriere, $id_pack, $num_o)
    {
        $completato = 0;
        if (empty($tracking)) {
            $tracking = "IN ATTESA";
        }
        global $sendMail;
        if ($state == "IN_TRANSIT") {
            $state = "7";
        } else if ($state == "DELIVERED" || $state == "ARCHIVED" || $state == "RETURNED_TO_SENDER") {
            $completato = 1;
            $state = "4";
        } else if ($state == "PENDING" || $state == "PROCESSING" || $state == "TRACKING") {
            $state = "2";
        } else if ($state == "DRAFT") {
            $state = "3";

        } else if ($state == "OUT_FOR_DELIVERY") {
            $state = "8";
        } else if ($state == "READY_FOR_SHIPPING" || $state == "READY_TO_PRINT" || $state == "READY_TO_PURCHASE") {
            $state = "9";

        } else if ($state == "INCIDENT") {
            $state = "10";
        }
     
        if ($num_o != '' && $num_o != 'null') {
            $query = "SELECT * FROM ordini WHERE numero_ordine = '$num_o'";
            $orders = $this->mydb->get_results($query);
            if (count($orders) === 0) {
                return;
            }

            $user = $orders[0];
            $id_utente = $user['_utente'];
            $legacyOrderId = (int) ($user['id'] ?? 0);
            $query_order = "UPDATE ordini SET stato = '$state', completato= '$completato', corriere='$corriere', tracking='$tracking', sito_corriere='$url_corriere', packlink_ref='$id_pack' WHERE _utente = '$id_utente' AND numero_ordine = '$num_o' LIMIT 1";

            $this->mydb->query($query_order);

            if (class_exists('app_ResellerBridge')) {
                $bridge = new app_ResellerBridge($this->mydb);
                $bridge->syncTeamleaderByOrderNumber($num_o);
                if ($legacyOrderId > 0) {
                    $bridge->syncTeamleaderByLegacyOrderId($legacyOrderId);
                }
            }
            // if ($rr) {
            //     if ($this->mydb->affected()) {
            //         $querystate = "SELECT * FROM stati_ordine WHERE id = '$state'";
            //         $result = $this->mydb->get_results($querystate)[0];
            //         if ($result['mail'] == 1) {

            //             $nome = $user['nome'];

            //             $cognome = $user['cognome'];

            //             $testo = $result['testo_mail'];

            //             $testo = str_replace("[utente]", $nome, $testo);

            //             $testo = str_replace("[tracking]", $tracking, $testo);

            //             $testo = str_replace("[corriere]", $corriere, $testo);

            //             $testo = str_replace("[sito_corriere]", $url_corriere, $testo);

            //             $sendMail->update_state($email, $nome, $cognome, $testo);









            //         }

            //     }
            // }
        }


    }

    public function api_Packlink($order)
    {

        $query = "UPDATE ordini SET api_packlink = '1' WHERE id='$order'";
        $this->mydb->query($query);
        return;

    }

    public function deleteOrder($order)
    {

        $query = "UPDATE ordini SET stato = '0' WHERE id='$order'";
        $this->mydb->query($query);
        return;

    }



    public function getTransactionfromOrder($order, $user)
    {
        $query = "SELECT * FROM transazioni WHERE data = (SELECT MAX(data) FROM transazioni WHERE $order = '$order' AND _utente='$user')";
        $result = $this->mydb->get_results($query)[0];
        return $result;
    }

    public function getOrder($user)
    {
        $query = "SELECT * FROM ordini WHERE _utente = '$user' AND data = (SELECT MAX(data) FROM ordini WHERE _utente='$user')";
        $result = $this->mydb->get_results($query)[0];
        return $result;
    }

    public function watchOrders()
    {
        $query = "SELECT *
            FROM ordini
            JOIN gestione_cards ON ordini.id = gestione_cards._ordine
            JOIN dettagli_ordine ON ordini.id = dettagli_ordine._ordine
            WHERE TIMESTAMPDIFF(HOUR, gestione_cards.data_aggiunta_personalizzazione, NOW()) >= 1 AND ordini.stato = '1'";
        $result = $this->mydb->get_results($query);
        return $result;
    }

    public function checkDeadline($order, $user)
    {
        $query = "SELECT * FROM ordini JOIN gestione_cards ON ordini.id = gestione_cards._ordine WHERE TIMESTAMPDIFF(HOUR, gestione_cards.data_aggiunta_personalizzazione, NOW()) >= 1 AND ordini.stato='2' AND gestione_cards._ordine='$order' AND gestione_cards._utente='$user'";
        if ($this->mydb->num_rows($query) == 0) {
            return false;
        }
        return true;
    }

    public function checkPrice($quantita)
    {
        $query = "SELECT * FROM shopnfc_costo WHERE quantita <= '$quantita' ORDER BY quantita DESC LIMIT 1";
        $result = $this->mydb->get_results($query)[0];
        $price = $result['costo'];
        return $price;
    }

    public function checkPrice_encoding($quantita)
    {
        $query = "SELECT * FROM shopnfc_costo_encoding WHERE quantita <= '$quantita' ORDER BY quantita DESC LIMIT 1";
        $result = $this->mydb->get_results($query)[0];
        $price = $result['costo'];
        return $price;
    }

    public function getDeadline($order, $user)
    {

        $query = "SELECT * FROM gestione_cards WHERE _ordine = '$order' AND _utente = '$user'";
        $result = $this->mydb->get_results($query)[0];
        $inizio = strtotime($result['data_aggiunta_personalizzazione']);
        $ora_attuale = time(); // Data e ora attuali in formato timestamp Unix

        $intervallo = $ora_attuale - $inizio;

        if ($intervallo >= 3600) {
            // È già trascorsa un'ora
            $result['hide'] = true;
        } else {
            // Calcola il tempo rimanente in minuti e secondi
            $minuti_rimasti = floor((3600 - $intervallo) / 60);
            $secondi_rimasti = (3600 - $intervallo) % 60;

            $result['hide'] = false;
            $result['sec'] = $secondi_rimasti;
            $result['min'] = $minuti_rimasti;
        }
        return $result;
    }



    public function getOrderInfo($order)
    {
        $query = "SELECT * FROM ordini  WHERE id='$order'";
        $result = $this->mydb->get_results($query)[0];
        return $result;
    }

    public function getOrderInfoJoin($order)
    {
        $query = "SELECT * FROM ordini JOIN dettagli_ordine ON ordini.id = dettagli_ordine._ordine WHERE ordini.id='$order'";
        $result = $this->mydb->get_results($query)[0];
        return $result;
    }

    public function getOrderbyCardToken($identificativo)
    {
        $query = "SELECT * FROM ordini JOIN gestione_cards ON ordini.id = gestione_cards._ordine WHERE gestione_cards.identificativo = '$identificativo'";
        $result = $this->mydb->get_results($query)[0];
        return $result;
    }

    public function getCardAndUserByToken($identificativo)
    {
        $query = "SELECT * FROM utenti JOIN gestione_cards ON utenti.id = gestione_cards._utente
        WHERE gestione_cards.identificativo = '$identificativo'";
        $result = $this->mydb->get_results($query)[0];
        return $result;
    }

    public function getInvoiceCode($invoice)
    {
        $query = "SELECT * FROM fatture WHERE id = '$invoice'";
        $result = $this->mydb->get_results($query)[0];
        return $result['id_teamleader'];
    }

    public function getAllOrders($user)
    {
        $query = "SELECT * FROM ordini JOIN dettagli_ordine ON ordini.id=dettagli_ordine._ordine WHERE ordini._utente = '$user' ORDER BY ordini.data DESC";
        $result = $this->mydb->get_results($query);
        return $result;
    }

    public function checkInvoice($user)
    {
        $query = "SELECT * FROM ordini WHERE _utente = '$user' AND data = (SELECT MAX(data) FROM ordini WHERE _utente='$user')";
        $result = $this->mydb->get_results($query)[0];
        if ($result['_fattura']) {
            return "Si";
        } else {
            return "No";
        }
    }

    public function getOrderfromNumber($num, $user)
    {
        $query = "SELECT * FROM ordini WHERE numero_ordine = '$num' AND data = (SELECT MAX(data) FROM ordini WHERE numero_ordine = '$num')";
        $result = $this->mydb->get_results($query)[0];
        return $result;
    }

    public function addDesign($utente, $ordine)
    {
        $query = "SELECT * FROM gestione_cards WHERE _utente = '$utente' AND _ordine = '$ordine' AND _grafica='1'";

        $check = $this->mydb->num_rows($query);
        if ($check == 0) {
            $query = "UPDATE gestione_cards SET _grafica = '1', data_aggiunta_personalizzazione = NOW() WHERE _utente = '$utente' AND _ordine = '$ordine' ";
            $this->mydb->query($query);
        }
    }

    public function setState($utente, $ordine, $stato)
    {
        $query = "UPDATE ordini SET stato = '$stato' WHERE id='$ordine' AND _utente = '$utente'";
        $this->mydb->query($query);
    }

    public function checkstate($utente, $ordine)
    {
        $query = "SELECT * FROM ordini WHERE id='$ordine' AND _utente = '$utente'";
        $result = $this->mydb->get_result($query)[0];
    }

    public function getCardDesign($utente, $ordine, $numero_ordine)
    {
        $query = "SELECT * FROM gestione_cards WHERE _grafica = '1' AND (_utente = '$utente' OR _utente_associato = '$utente') AND _ordine = '$ordine'";
        if ($this->mydb->num_rows($query) > 0) {
            $result['front'] = 'assets/images/cards/uploads/templates/jpeg/front/' . 'us_' . $utente . '_ord_' . $numero_ordine . '_front.jpeg';
            $result['back'] = 'assets/images/cards/uploads/templates/jpeg/back/' . 'us_' . $utente . '_ord_' . $numero_ordine . '_back.jpeg';
            $result['qr_front'] = 'assets/images/cards/uploads/templates/jpeg/front/' . 'us_' . $utente . '_ord_' . $numero_ordine . '_qr_front.png';
            $result['qr_back'] = 'assets/images/cards/uploads/templates/jpeg/back/' . 'us_' . $utente . '_ord_' . $numero_ordine . '_qr_back.png';
            $result['set'] = true;
        } else {
            $result['set'] = false;
        }
        return $result;
    }
}

class app_Promo
{
    private $mydb;

    public function __construct($mydb)
    {
        $this->mydb = $mydb;
    }

    public function checkPromo($codice_sconto)
    {
        $query = "SELECT * FROM promozioni WHERE codice_sconto = '$codice_sconto' AND data_inizio < CURRENT_DATE AND data_fine > CURRENT_DATE";
        if ($this->mydb->num_rows($query) > 0) {
            $result = $this->mydb->get_results($query)[0];
            $idd = $result['id'];
            $query2 = "SELECT * FROM ordini WHERE _promozione = '$idd'";
            $result2 = $this->mydb->get_results($query);
            if (($result['singolo_multiplo'] == 'singolo' && count($result2) == 0) || $result['singolo_multiplo'] == 'multiplo') {
                $output = $result['id'];
            } else {
                $output = 0;
            }
        } else {
            $output = 0;
        }
        return $output;
    }

    public function checkSingleUsage($promo, $utente)
    {

        $query = "SELECT * FROM ordini WHERE _promozione='$promo' AND _utente = '$utente'";
        if ($this->mydb->num_rows($query) >= 1) {
            return false;

        }
        return true;

    }


    public function getPercent($id_sconto)
    {
        $query = "SELECT * FROM promozioni WHERE id = '$id_sconto'";
        $result = $this->mydb->get_results($query)[0];
        return $result['percentuale'];
    }

    public function getDiscount($id_sconto)
    {
        $query = "SELECT * FROM promozioni WHERE id = '$id_sconto'";
        $result = $this->mydb->get_results($query)[0];
        return $result;
    }

    public function addDiscounttoOrder($ordine, $promo)
    {
        $query = "UPDATE ordini SET _promozione = '$promo' WHERE id='$ordine'";
        $this->mydb->query($query);

    }





}
