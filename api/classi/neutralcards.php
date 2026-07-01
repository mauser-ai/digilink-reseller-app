<?php

require_once __DIR__ . '/../config.php';
include_once __DIR__ . '/slugManager.php';


class app_NeutralCards
{
    private $mydb;

    public function __construct($mydb)
    {
        $this->mydb = $mydb;
    }


    public function getLastUrl($identificativo) {

        // verifico se c'è un utente associato
        $query = "SELECT _utente_associato  FROM gestione_cards WHERE identificativo = '$identificativo' LIMIT 1";
         
        $result = $this->mydb->get_results($query)[0];

         
        
        if ( !$this->checkUserLinked($identificativo)) {

            return APP_URL.'/app/card/';

        }
        else {
        
            $query = "SELECT id, CONCAT(slug, '-', slug_id) as url  FROM gestione_cards_slug WHERE _identificativo = '$identificativo' ORDER BY data DESC LIMIT 1";
            
            //var_dump($query);
    
            $result = $this->mydb->get_results($query)[0];

            if (!$result['id']) {
        
                $result['url'] = $identificativo;
            }

            //var_dump($result['url']);

            return APP_URL.'/app/card/'.SlugManager::cleanOne($result['url']);

        }
    }


    public function checkUserLinked($identificativo) {

        // verifico se c'è un utente associato
        $query = "SELECT _utente_associato  FROM gestione_cards WHERE identificativo = '$identificativo' LIMIT 1";
         
        $result = $this->mydb->get_results($query)[0];

         
      
        return $result['_utente_associato'] === NULL ? false : true;

        
        
    }

    public function checkCardExist($identificativo, $slug = false) {
        
        //var_dump($identificativo, $slug);

        if ($slug) {
            $number = explode("-", $identificativo);
            $number = end($number);
             

            if (!is_numeric($number)) {
                $number = 1;
                $identificativo = $identificativo . '-' . $number;
            }

            $query = "SELECT id, _identificativo as identificativo  FROM gestione_cards_slug WHERE CONCAT(slug, '-', slug_id) = '$identificativo'";
        } else {
            $query = "SELECT id, identificativo FROM gestione_cards WHERE identificativo = '$identificativo'";
        }

        $result = $this->mydb->get_results($query)[0];

        return $result['id'] ? $result['identificativo'] : false;
    }


    public function getContactFromCards($id)
    {

        // Recupero l'id del contatto, oppure false
        $query = "SELECT _contatto FROM gestione_cards WHERE identificativo = '$id'";
        $result = $this->mydb->get_results($query)[0];
        return $result["_contatto"];
    }

    public function createContactFromCards($id) {
        $this->mydb->query("INSERT INTO contatti(id) VALUES (NULL)");
        $id_contatto =  $this->mydb->lastid();

        $this->mydb->query("UPDATE gestione_cards SET _contatto = '$id_contatto' WHERE identificativo = '$id' ");

        return $id_contatto;
        
    }

    public function updateContactFromCards($id_contatto,$data) {

        $data = json_decode($data, true);

        //var_dump($data);
        
        //$this->mydb->set_charset("utf8");


        // Pulisci la citazione da caratteri di escape indesiderati

        foreach ($data["telefono"] as $key => $value) {
       
            $data["telefono"][$key]["valore"] = $this->cleanSpecialChars($value["valore"]);

        }

        foreach ($data["email"] as $key => $value) {
       
            $data["email"][$key]["valore"] = $this->cleanSpecialCharsEmail($value["valore"]);

        }

  
            

        $anagrafica = $this->mydb->escape(json_encode($data["anagrafica"], JSON_UNESCAPED_UNICODE));
        $email = $this->mydb->escape(json_encode($data["email"], JSON_UNESCAPED_UNICODE));
        $telefono = $this->mydb->escape(json_encode($data["telefono"], JSON_UNESCAPED_UNICODE));
        $indirizzo = $this->mydb->escape(json_encode($data["indirizzo"], JSON_UNESCAPED_UNICODE));
        $social = $this->mydb->escape(json_encode($data["social"], JSON_UNESCAPED_UNICODE));
        $links = $this->mydb->escape(json_encode($data["links"], JSON_UNESCAPED_UNICODE));
        $extra = $this->mydb->escape(json_encode($data["extra"], JSON_UNESCAPED_UNICODE));

        $query = "UPDATE contatti
                SET anagrafica = '$anagrafica',
                    email = '$email',
                    telefono = '$telefono',
                    indirizzo = '$indirizzo',
                    social = '$social',
                    links = '$links',
                    extra = '$extra'
                WHERE contatti.id = '$id_contatto'";

        return $this->mydb->query($query);

         
        
    }



    public function saveContactToCards($id, $data)
    {



        // controllo se è gia presente un contatto
        $id_contatto = $this->getContactFromCards($id);
        
        // se esiste aggiorno, senno lo creo
        if (!$id_contatto)
            $id_contatto = $this->createContactFromCards($id);
           
        $response = $this->updateContactFromCards($id_contatto, $data);
        
        return $response;

    }


    public function cleanSpecialChars($input_string) {
        // Lista dei caratteri speciali da rimuovere
        $special_chars = array(
            '!', '@', '#', '$', '%', '^', '&', '*', '(', ')',
            '_', '-', '=', '{', '}', '[', ']', '|', '\\',
            ':', ';', '"', "'", '<', '>', ',', '.', '?', '/'
        );

        // Sostituisci i caratteri speciali con una stringa vuota
        $cleaned_string = str_replace($special_chars, '', $input_string);

        return $cleaned_string;
    }

    public function cleanSpecialCharsEmail($input_string) {
        // Lista dei caratteri speciali da rimuovere
        $special_chars = array(
            '!', '^', '*', '(', ')',
            '+', '=', '{', '}', '[', ']', '|', '\\',
            ':', ';', '"', "'", '<', '>', ',', '?', '/'
        );

        // Sostituisci i caratteri speciali con una stringa vuota
        $cleaned_string = str_replace($special_chars, '', $input_string);

        return $cleaned_string;
    }



    public function getDataFromContact($id_contattato) {


        $query = "SELECT * FROM contatti WHERE id = '$id_contattato'";
        $result = $this->mydb->get_results($query)[0];
        return $result;
   
   
    }

    public function getOrderByIdCard($id) {


        $query = "SELECT ordini.* FROM gestione_cards INNER JOIN ordini ON gestione_cards._ordine = ordini.id
        WHERE gestione_cards.identificativo = '$id'";
        $result = $this->mydb->get_results($query)[0];
        return $result;
   
   
    }


}
