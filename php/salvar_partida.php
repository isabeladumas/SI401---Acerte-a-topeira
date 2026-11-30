<?php
declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');

function responder(int $status, array $dados): never
{
    http_response_code($status);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (empty($_SESSION['usuario_id'])) {
    responder(401, ['erro' => 'Usuário não autenticado. Faça login para acessar as partidas.']);
}

try {
    require_once __DIR__ . '/conexao_pdo.php';
    $pdo = $conn;

    $metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $usuarioId = (int) $_SESSION['usuario_id'];

    if ($metodo === 'GET') {
        $consulta = $pdo->prepare(
            'SELECT jogador, linhas, colunas, modo, pontos, nivel, data
             FROM partidas
             WHERE usuario_id = :usuario_id
             ORDER BY data DESC, id DESC'
        );
        $consulta->execute([':usuario_id' => $usuarioId]);
        echo json_encode(
            $consulta->fetchAll(),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
        exit;
    }

    if ($metodo === 'POST') {
        $conteudo = file_get_contents('php://input');
        $partida = json_decode($conteudo ?: '', true);

        if (!is_array($partida)) {
            responder(400, ['erro' => 'O corpo da requisição deve conter um objeto JSON válido.']);
        }

        $linhas = filter_var($partida['linhas'] ?? null, FILTER_VALIDATE_INT);
        $colunas = filter_var($partida['colunas'] ?? null, FILTER_VALIDATE_INT);
        $pontos = filter_var($partida['pontos'] ?? null, FILTER_VALIDATE_INT);
        $nivel = filter_var($partida['nivel'] ?? null, FILTER_VALIDATE_INT);
        $modo = trim((string) ($partida['modo'] ?? ''));
        $data = trim((string) ($partida['data'] ?? ''));

        if ($linhas === false || $linhas < 1 || $colunas === false || $colunas < 1
            || $linhas * $colunas < 4 || $linhas * $colunas > 64
            || $pontos === false || $nivel === false || $nivel < 1
            || !in_array($modo, ['Clássico', 'Explosivo'], true) || $data === '') {
            responder(400, ['erro' => 'Dados da partida ausentes ou inválidos.']);
        }

        // O nome vem da sessão, nunca de um nome informado pelo navegador.
        $jogador = trim((string) (
            $_SESSION['nome_completo'] ?? $_SESSION['nome'] ?? $_SESSION['username'] ?? 'Jogador'
        ));

        $inserir = $pdo->prepare(
            'INSERT INTO partidas (usuario_id, jogador, linhas, colunas, modo, pontos, nivel, data)
             VALUES (:usuario_id, :jogador, :linhas, :colunas, :modo, :pontos, :nivel, :data)'
        );
        $inserir->execute([
            ':usuario_id' => $usuarioId,
            ':jogador' => mb_substr($jogador, 0, 150, 'UTF-8'),
            ':linhas' => $linhas,
            ':colunas' => $colunas,
            ':modo' => $modo,
            ':pontos' => $pontos,
            ':nivel' => $nivel,
            ':data' => $data,
        ]);

        responder(201, [
            'sucesso' => true,
            'id' => (int) $pdo->lastInsertId(),
            'mensagem' => 'Partida salva com sucesso.'
        ]);
    }

    header('Allow: GET, POST');
    responder(405, ['erro' => 'Método não permitido. Use GET ou POST.']);
} catch (Throwable $erro) {
    error_log('Erro em salvarpartida.php: ' . $erro->getMessage());
    responder(500, ['erro' => 'Erro interno ao acessar o histórico de partidas.']);
}
