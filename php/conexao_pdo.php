<?php
$sname = "localhost";
$uname = "root";
$pwd = "";
$banco = "zumbee";

try {
    $conn = new PDO("mysql:host=$sname;dbname=$banco;charset=utf8mb4", $uname, $pwd);
    // Todo erro passa a lancar uma PDOException
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    http_response_code(500); 
    die("Erro na conexão com o banco.");
}
