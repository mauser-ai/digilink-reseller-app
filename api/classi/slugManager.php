<?php

require_once __DIR__ . '/../config.php';

class SlugManager {
    private $mydb;

    public function __construct($mydb) {
        $this->mydb = $mydb;
    }

    static function cleanOne($url) {

        return str_replace("-1","",$url);

    }

    public function generateSlug($id_contatto, $nome_cognome) {
        $response = array();
        $nome_cognome = str_replace(' ', '-', $nome_cognome);

        // Verifica se esiste già uno slug per lo stesso contatto
        $existing_slug = $this->getExistingSlug($id_contatto, $nome_cognome);

        if ($existing_slug !== null) {
            $response['original_url'] = $existing_slug;
 
            // Aggiorna la data per lo slug esistente
            $this->updateSlugDate($id_contatto, $nome_cognome);

            $new_slug = $this->getCurrentSlug($id_contatto, $nome_cognome);

            $response['new_url'] = $new_slug;
            $response['status'] = true;

        } else {
            // Cerca il massimo slug_id per lo stesso nome_cognome e identificativo
            $new_slug_id = $this->getMaxSlugId($id_contatto, $nome_cognome);

            //var_dump($new_slug_id);

            // Incrementa il valore massimo slug_id trovato di uno per ottenere il nuovo slug_id
            $new_slug_id++;

            // Crea il nuovo slug
            $new_slug = $nome_cognome;

            $response['original_url'] = $nome_cognome;
            $response['new_url'] = $new_slug.'-'.$new_slug_id;

            // Salva il nuovo slug nella tabella
            if ($this->saveSlugToDatabase($id_contatto, $nome_cognome, $new_slug, $new_slug_id)) {
                $response['status'] = true;
                $response['message'] = 'URL generato e salvato con successo.';
            } else {
                $response['status'] = false;
                $response['message'] = 'Errore durante il salvataggio dell\'URL.';
            }
        }

        return $response;
    }

    private function getMaxSlugId($id_contatto, $nome_cognome) {
        // Trova il massimo slug_id per lo stesso nome_cognome e identificativo
        $query = "SELECT MAX(slug_id) FROM gestione_cards_slug WHERE slug = :nome_cognome";
        $stmt = $this->mydb->prepare($query);
        $max_slug_id = $stmt->execute(array(":nome_cognome" => $nome_cognome));
        $max_slug_id = $stmt->fetchColumn();
        //var_dump($max_slug_id);
        return ($max_slug_id == NULL) ? 0 : $max_slug_id;
    }

    private function getCurrentSlug($id_contatto, $nome_cognome) {
        // Verifica se esiste uno slug per lo stesso contatto e nome-cognome
        $query = "SELECT CONCAT( slug, '-', slug_id) FROM gestione_cards_slug WHERE _identificativo = :id_contatto AND slug = :nome_cognome";
        //var_dump($query);

        $stmt = $this->mydb->prepare($query);
        $stmt->execute(array(":id_contatto" => $id_contatto, ":nome_cognome" => $nome_cognome));
        $existing_slug = $stmt->fetchColumn();
        return ($existing_slug === false) ? null : $existing_slug;
    }

    private function getExistingSlug($id_contatto, $nome_cognome) {
        // Verifica se esiste uno slug per lo stesso contatto e nome-cognome
        $query = "SELECT slug FROM gestione_cards_slug WHERE _identificativo = :id_contatto AND slug = :nome_cognome";
        $stmt = $this->mydb->prepare($query);
        $stmt->execute(array(":id_contatto" => $id_contatto, ":nome_cognome" => $nome_cognome));
        $existing_slug = $stmt->fetchColumn();
        return ($existing_slug === false) ? null : $existing_slug;
    }

    private function updateSlugDate($id_contatto, $nome_cognome) {
        // Aggiorna la data per lo slug esistente
        $query = "UPDATE gestione_cards_slug SET data = NOW() WHERE _identificativo = :id_contatto AND slug = :nome_cognome";
        $stmt = $this->mydb->prepare($query);
        $stmt->execute(array(":id_contatto" => $id_contatto, ":nome_cognome" => $nome_cognome));
    }

    private function saveSlugToDatabase($id_contatto, $nome_cognome, $new_slug, $new_slug_id) {
        // Salva il nuovo slug nella tabella
        $query = "INSERT INTO gestione_cards_slug (_identificativo, slug, slug_id, data) VALUES (:id_contatto, :new_slug, :new_slug_id, NOW())";
        $stmt = $this->mydb->prepare($query);
        return $stmt->execute(array(":id_contatto" => $id_contatto, ":new_slug" => $new_slug, ":new_slug_id" => $new_slug_id));
    }
}




// class app_SlugManager
// {
//     private $mydb;

//     public function __construct($mydb)
//     {
//         $this->mydb = $mydb;
//     }


//     public function checkSlugExistCurrent($identificativo, $slug) {
//         $query = "SELECT * FROM gestione_cards_slug WHERE slug LIKE '$slug%' AND _identificativo = '$identificativo' ";
//         $result = $this->mydb->get_results($query)[0];
        
//         return $result['id']?true:false;
//     }

//     public function checkSlugExistNotCurrent($identificativo, $slug) {
//         $query = "SELECT * FROM gestione_cards_slug WHERE slug LIKE '$slug%' AND _identificativo != '$identificativo' ";
//         $result = $this->mydb->get_results($query)[0];
        
         
//         return $result['id']?true:false;
//     }

//     public function addSlugId($slug) {
//         $query = "SELECT COUNT(id) as total FROM gestione_cards_slug WHERE slug LIKE '$slug%' ";
//         $result = $this->mydb->get_results($query)[0];
        
//         //var_dump($result['total']);
        

//         return $result['total']+1;
//     }

//     public function insertSlug($identificativo, $slug) {
//         $query = "INSERT INTO gestione_cards_slug (id, _identificativo, slug) VALUES (NULL, '$identificativo', '$slug')";
//         $result = $this->mydb->query($query);
         

//         return  $this->mydb->lastid()?true:false;
//     }

     


// }
