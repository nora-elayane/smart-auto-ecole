<?php 

class examen {
    private $conn ; 
    private $table = "examen" ; 

    public function __construct($db){
        $this->conn = $db; 
    }
}