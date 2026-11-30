<?php
session_start();
header("Content-Type: application/json; charset=utf-8");

// So quem esta logado pode ver os dados
if (!isset($_SESSION["usuario_id"])) {
    http_response_code(401);
    echo json_encode(["sucesso" => false, "erros" => ["Sessão expirada. Faça login novamente."]]);
    exit;
}

require "conexao_pdo.php";

try {
    $id = (int) $_SESSION["usuario_id"];

    $stmt = $conn->query(
        "SELECT nome, data_nascimento, cpf, telefone, email, username
         FROM usuarios WHERE id = $id"
    );
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
    $conn = null;

    if (!$usuario) {
        http_response_code(401);
        echo json_encode(["sucesso" => false, "erros" => ["Usuário não encontrado."]]);
        exit;
    }

    $c = $usuario["cpf"];
    $usuario["cpf"] = substr($c, 0, 3) . "." . substr($c, 3, 3) . "." .
                      substr($c, 6, 3) . "-" . substr($c, 9, 2);

    echo json_encode(["sucesso" => true, "usuario" => $usuario]);
} catch (PDOException $ex) {
    http_response_code(500);
    echo json_encode(["sucesso" => false, "erros" => ["Erro ao carregar os dados."]]);
}
