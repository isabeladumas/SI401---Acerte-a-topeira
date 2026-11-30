<?php

session_start();
header("Content-Type: application/json; charset=utf-8");

if (!isset($_SESSION["usuario_id"])) {
    http_response_code(401);
    echo json_encode(["sucesso" => false, "erros" => ["Sessão expirada. Faça login novamente."]]);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] != "POST") {
    http_response_code(405);
    echo json_encode(["sucesso" => false, "erros" => ["Método não permitido."]]);
    exit;
}


$nome = trim($_POST["nome"] ?? "");
$telefone = trim($_POST["telefone"] ?? "");
$email = trim($_POST["email"] ?? "");

$erros = [];

if ($nome == "" || $telefone == "" || $email == "") {
    $erros[] = "Preencha todos os campos.";
}

if (mb_strlen($nome) > 100) {
    $erros[] = "O nome pode ter no máximo 100 caracteres.";
}

if ($telefone != "" && !preg_match('/^[\d\s()+-]{8,20}$/', $telefone)) {
    $erros[] = "Telefone inválido.";
}

if ($email != "" && (mb_strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
    $erros[] = "E-mail inválido.";
}

// Erros de validacao: resposta 200 com sucesso = false (o JS mostra a lista)
if (!empty($erros)) {
    echo json_encode(["sucesso" => false, "erros" => $erros]);
    exit;
}

require "conexao_pdo.php";

try {
    $id = (int) $_SESSION["usuario_id"];

    $nomeSql = $conn->quote($nome);
    $telefoneSql = $conn->quote($telefone);
    $emailSql = $conn->quote($email);

    // So nome, telefone e e-mail entram no UPDATE
    $conn->exec(
        "UPDATE usuarios
         SET nome = $nomeSql, telefone = $telefoneSql, email = $emailSql
         WHERE id = $id"
    );
    $conn = null;

    echo json_encode([
        "sucesso" => true,
        "mensagem" => "Dados atualizados com sucesso!",
        "usuario" => ["nome" => $nome, "telefone" => $telefone, "email" => $email]
    ]);
} catch (PDOException $ex) {
    http_response_code(500);
    echo json_encode(["sucesso" => false, "erros" => ["Erro ao salvar as alterações."]]);
}
