<?php
//CODE DE CONNEXION A LA BASE DE DONNES
$host = "localhost";
$user = "root";
$password = "";
$dbname= "colis3";
$conn = new mysqli($host,$user,$password,$dbname);
if ($conn->connect_error)
    {
        die ("Erreur de connexion: ".$conn->connect_error);
    }


