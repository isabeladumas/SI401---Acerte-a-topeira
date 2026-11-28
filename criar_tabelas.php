<?php
header("Content-Type: text/plain; charset=utf-8");

$conn = new mysqli("localhost", "root", "");
if ($conn->connect_error) {
    die("Erro na conexão: " . $conn->connect_error);
}

$conn->query("CREATE DATABASE IF NOT EXISTS zumbee
              CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$conn->select_db("zumbee");

$sqlUsuarios = "CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    data_nascimento DATE NOT NULL,
    cpf CHAR(11) NOT NULL UNIQUE,
    telefone VARCHAR(20) NOT NULL,
    email VARCHAR(100) NOT NULL,
    username VARCHAR(30) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL
) ENGINE=InnoDB";

$sqlPartidas = "CREATE TABLE IF NOT EXISTS partidas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    linhas TINYINT NOT NULL,
    colunas TINYINT NOT NULL,
    modo VARCHAR(10) NOT NULL,
    pontos INT NOT NULL,
    nivel INT NOT NULL,
    data_hora DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB";

if ($conn->query($sqlUsuarios) && $conn->query($sqlPartidas)) {
    echo "Banco 'zumbee' e tabelas criados com sucesso!";
} else {
    echo "Erro ao criar tabelas: " . $conn->error;
}
$conn->close();