<?php
session_start();

// Quem ja esta logado nao precisa se cadastrar
if (isset($_SESSION["usuario_id"])) {
    header("Location: ../jogo.html");
    exit;
}

$erros = [];

// Valores que voltam para o formulario quando ha erro (senhas nunca voltam)
$nome = "";
$nascimento = "";
$cpf = "";
$telefone = "";
$email = "";
$username = "";

// Confere os digitos verificadores do CPF
function cpfValido($cpf)
{
    if (strlen($cpf) != 11 || preg_match('/^(\d)\1{10}$/', $cpf)) {
        return false;
    }
    for ($t = 9; $t < 11; $t++) {
        $soma = 0;
        for ($i = 0; $i < $t; $i++) {
            $soma += (int) $cpf[$i] * (($t + 1) - $i);
        }
        $digito = ((10 * $soma) % 11) % 10;
        if ((int) $cpf[$t] != $digito) {
            return false;
        }
    }
    return true;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nome = trim($_POST["nome"] ?? "");
    $nascimento = trim($_POST["nascimento"] ?? "");
    $cpf = trim($_POST["cpf"] ?? "");
    $telefone = trim($_POST["telefone"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $username = trim($_POST["usuario"] ?? "");
    $senha = $_POST["senha"] ?? "";
    $confirmarSenha = $_POST["confirmar-senha"] ?? "";

    $cpfNumeros = preg_replace('/\D/', '', $cpf);  // tira pontos e traco

    // ---------- Validacoes ----------
    if ($nome == "" || $nascimento == "" || $cpf == "" || $telefone == "" ||
        $email == "" || $username == "" || $senha == "") {
        $erros[] = "Preencha todos os campos.";
    }

    if (mb_strlen($nome) > 100) {
        $erros[] = "O nome pode ter no máximo 100 caracteres.";
    }

    $data = DateTime::createFromFormat("Y-m-d", $nascimento);
    if ($nascimento != "" && (!$data || $data->format("Y-m-d") != $nascimento || $data > new DateTime())) {
        $erros[] = "Data de nascimento inválida.";
    }

    if ($cpf != "" && !cpfValido($cpfNumeros)) {
        $erros[] = "CPF inválido.";
    }

    if ($telefone != "" && !preg_match('/^[\d\s()+-]{8,20}$/', $telefone)) {
        $erros[] = "Telefone inválido.";
    }

    if ($email != "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erros[] = "E-mail inválido.";
    }

    if ($username != "" && !preg_match('/^[A-Za-z0-9_. -]{3,30}$/', $username)) {
        $erros[] = "O username deve ter de 3 a 30 caracteres (letras, números, espaço, ponto, _ ou -).";
    }

    if ($senha != "" && strlen($senha) < 6) {
        $erros[] = "A senha deve ter pelo menos 6 caracteres.";
    }

    if ($senha != $confirmarSenha) {
        $erros[] = "As senhas não conferem.";
    }


    if (empty($erros)) {
        require "conexao_pdo.php";   
        try {
            $usernameSql = $conn->quote($username);
            $cpfSql = $conn->quote($cpfNumeros);

            $stmt = $conn->query("SELECT username, cpf FROM usuarios
                                  WHERE username = $usernameSql OR cpf = $cpfSql");
            while ($linha = $stmt->fetch(PDO::FETCH_ASSOC)) {
                if (strcasecmp($linha["username"], $username) == 0) {
                    $erros[] = "Esse username já está em uso.";
                }
                if ($linha["cpf"] == $cpfNumeros) {
                    $erros[] = "Já existe uma conta com esse CPF.";
                }
            }

            if (empty($erros)) {
                $hash = password_hash($senha, PASSWORD_DEFAULT);

                $valores = implode(", ", [
                    $conn->quote($nome),
                    $conn->quote($nascimento),
                    $cpfSql,
                    $conn->quote($telefone),
                    $conn->quote($email),
                    $usernameSql,
                    $conn->quote($hash)
                ]);

                $conn->exec("INSERT INTO usuarios
                             (nome, data_nascimento, cpf, telefone, email, username, senha)
                             VALUES ($valores)");

                $conn = null;   // fecha a conexao
                header("Location: ../login.html?cadastro=ok");
                exit;
            }
        } catch (PDOException $ex) {
            if (($ex->errorInfo[1] ?? 0) == 1062) {
                $erros[] = "Username ou CPF já cadastrado.";
            } else {
                $erros[] = "Erro ao salvar o cadastro. Tente novamente.";
            }
        }
        $conn = null;
    }
}

// Atalho para escrever valores no HTML com seguranca
function e($texto)
{
    return htmlspecialchars($texto, ENT_QUOTES, "UTF-8");
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Zumbee - Cadastro</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Pixelify+Sans:wght@400..700&family=Press+Start+2P&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

    <main class="pagina-auth">
        <section class="cartao cartao--cadastro">

            <h1 class="titulo titulo--marca">
                Zumbee
                <img src="../Imgs/vaso.png" alt="">
            </h1>

            <?php if (!empty($erros)): ?>
            <ul class="mensagem-erro">
                <?php foreach ($erros as $erro): ?>
                <li><?= e($erro) ?></li>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>

            <form class="formulario formulario--grade" method="post" action="cadastro.php">
                <div class="campo">
                    <label for="nome">Nome completo</label>
                    <input type="text" id="nome" name="nome" placeholder="Nome" maxlength="100" value="<?= e($nome) ?>" required>
                </div>

                <div class="campo">
                    <label for="nascimento">Data de nascimento</label>
                    <input type="date" id="nascimento" name="nascimento" value="<?= e($nascimento) ?>" required>
                </div>

                <div class="campo">
                    <label for="cpf">CPF</label>
                    <input type="text" id="cpf" name="cpf" inputmode="numeric" maxlength="14" placeholder="000.000.000-00" value="<?= e($cpf) ?>" required>
                </div>

                <div class="campo">
                    <label for="telefone">Telefone</label>
                    <input type="tel" id="telefone" name="telefone" maxlength="20" placeholder="xx xxxxx-xxxx" value="<?= e($telefone) ?>" required>
                </div>

                <div class="campo">
                    <label for="email">E-mail</label>
                    <input type="email" id="email" name="email" maxlength="100" placeholder="maria@email.com" value="<?= e($email) ?>" required>
                </div>

                <div class="campo">
                    <label for="usuario">Username</label>
                    <input type="text" id="usuario" name="usuario" maxlength="30" placeholder="JOGADOR 1" value="<?= e($username) ?>" required>
                </div>

                <div class="campo">
                    <label for="senha">Senha</label>
                    <input type="password" id="senha" name="senha" minlength="6" required>
                </div>

                <div class="campo">
                    <label for="confirmar-senha">Confirme a senha</label>
                    <input type="password" id="confirmar-senha" name="confirmar-senha" minlength="6" required>
                </div>

                <button type="submit" class="botao">Criar conta</button>
            </form>

            <a class="link-auxiliar" href="../login.html">Voltar para login</a>
        </section>
    </main>

</body>
</html>
