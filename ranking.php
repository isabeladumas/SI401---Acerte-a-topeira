<?php
session_start();

// Pagina protegida: so quem esta logado ve o ranking.
if (!isset($_SESSION["usuario_id"])) {
    header("Location: login.html");
    exit;
}

$meuId = (int) $_SESSION["usuario_id"];
$limite = 50;   // quantas posicoes aparecem no ranking

// Atalho para escrever valores no HTML com seguranca
function e($texto)
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, "UTF-8");
}

require "php/conexao_pdo.php";

$ranking = [];
$erroBanco = false;

$sql = "SELECT u.username, p.linhas, p.colunas, p.modo, p.pontos, p.nivel, p.usuario_id
        FROM partidas p
        INNER JOIN usuarios u ON u.id = p.usuario_id
        WHERE NOT EXISTS (
            SELECT 1 FROM partidas p2
            WHERE p2.usuario_id = p.usuario_id
              AND (   p2.nivel > p.nivel
                   OR (p2.nivel = p.nivel AND p2.pontos > p.pontos)
                   OR (p2.nivel = p.nivel AND p2.pontos = p.pontos AND p2.data_hora < p.data_hora)
                   OR (p2.nivel = p.nivel AND p2.pontos = p.pontos AND p2.data_hora = p.data_hora AND p2.id < p.id)
                  )
        )
        ORDER BY p.nivel DESC, p.pontos DESC, p.data_hora ASC, p.id ASC
        LIMIT " . (int) $limite;

try {
    $ranking = $conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $ex) {
    $erroBanco = true;
}
$conn = null;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Zumbee - Ranking</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&amp;display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header class="topo">
        <h1 class="logo">
            Zumbee
            <img src="Imgs/vaso.png" alt="">
        </h1>

        <nav class="menu">
            <a class="menu-link" href="jogo.php">Jogo <img src="Imgs/bonsai.png" alt=""></a>
            <a class="menu-link" href="ranking.php" aria-current="page">Ranking <img src="Imgs/trofeu.png" alt=""></a>
            <a class="menu-link" href="editar-infos.php">Perfil <img src="Imgs/perfil.png" alt=""></a>
            <a class="menu-link" href="php/logout.php">Sair <img src="Imgs/sair.png" alt=""></a>
        </nav>
    </header>

    <main class="pagina">
        <section class="cartao cartao--estreito">
            <h2 class="titulo">Global <span>Ranking</span></h2>

            <?php if ($erroBanco): ?>
            <p class="mensagem-erro">Não foi possível carregar o ranking. Tente novamente mais tarde.</p>
            <?php endif; ?>

            <div class="tabela-container">
                <table class="tabela">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>JOGADOR</th>
                            <th>MODO</th>
                            <th>TAMANHO</th>
                            <th>PONTOS</th>
                            <th>NÍVEL</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($ranking) && !$erroBanco): ?>
                        <tr>
                            <td colspan="6">Ninguém jogou ainda. Seja o primeiro!</td>
                        </tr>
                        <?php endif; ?>
                        <?php foreach ($ranking as $posicao => $linha): ?>
                        <tr<?= ((int) $linha["usuario_id"] === $meuId) ? ' class="linha-jogador"' : '' ?>>
                            <td><?= $posicao + 1 ?></td>
                            <td><?= e($linha["username"]) ?></td>
                            <td><?= e($linha["modo"]) ?></td>
                            <td><?= (int) $linha["linhas"] ?> × <?= (int) $linha["colunas"] ?></td>
                            <td><?= (int) $linha["pontos"] ?></td>
                            <td><?= (int) $linha["nivel"] ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <p class="dica">Cada jogador aparece uma vez, com a sua melhor partida: maior nível, depois mais pontos.</p>
        </section>
    </main>
</body>
</html>