<?php

include "conexao.php";

if (isset($_SESSION["profissional_id"])) {

    header("Location: painel_profissional.php");
    exit;
}

$erro = "";

$sucesso = isset($_GET["cadastro"]);

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $senha = $_POST["senha"] ?? "";

    $stmt = $conexao->prepare(
        "SELECT
            id,
            nome,
            senha,
            servico,
            email_verificado,
            plano_status
         FROM profissionais
         WHERE email = ?"
    );

    $stmt->bind_param(
        "s",
        $email
    );

    $stmt->execute();

    $profissional =
        $stmt
        ->get_result()
        ->fetch_assoc();

    if ($profissional && empty($profissional["email_verificado"])) {
        $erro = "Confirme seu e-mail antes de entrar. Verifique sua caixa de entrada ou solicite um novo link.";
    } elseif (
        $profissional &&
        !empty($profissional["senha"]) &&
        password_verify(
            $senha,
            $profissional["senha"]
        )
    ) {
        $assinaturaCheck = $conexao->prepare("SELECT status FROM assinaturas WHERE profissional_id = ? ORDER BY id DESC LIMIT 1");
        $assinaturaCheck->bind_param("i", $profissional["id"]);
        $assinaturaCheck->execute();
        $assinaturaAtual = $assinaturaCheck->get_result()->fetch_assoc();
        if ($assinaturaAtual && $assinaturaAtual["status"] !== "ativa") {
            $_SESSION["profissional_id"] = (int)$profissional["id"];
            $_SESSION["profissional_nome"] = $profissional["nome"];
            $_SESSION["profissional_servico"] = $profissional["servico"];
            header("Location: assinatura.php");
            exit;
        } else {
        $_SESSION["profissional_id"] =
            $profissional["id"];

        $_SESSION["profissional_nome"] =
            $profissional["nome"];

        $_SESSION["profissional_servico"] =
            $profissional["servico"];

        header(
            "Location: painel_profissional.php"
        );

        exit;
        }
    }

    if (!$erro) $erro = "E-mail ou senha inválidos.";
}

?>

<!DOCTYPE html>

<html lang="pt-BR">

<head>

<meta charset="UTF-8">

<meta
name="viewport"
content="width=device-width, initial-scale=1.0"
>

<title>
Área profissional | CasaResolve
</title>

<link rel="stylesheet" href="style.css?v=20261117-signature">



</head>

<body>


<!-- =========================
     CABEÇALHO
========================= -->

<header class="header">

    <a
        class="logo"
        href="index.php"
    >

        <img
            src="img/logo_projeto.png"
            alt="CasaResolve"
        >

    </a>


    <nav>

        <a href="index.php">
            Início
        </a>

        <a href="profissionais.php">
            Profissionais
        </a>

        <a href="login.php">
            Cliente
        </a>

        <a
            href="cadastro_profissional.php"
            class="nav-cta"
        >
            Criar conta
        </a>

    </nav>

</header>


<!-- =========================
     LOGIN
========================= -->

<main class="form-page">

    <div class="form-card login-card">


        <div class="login-symbol">

            <svg viewBox="0 0 24 24">

                <path
                    d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z"
                />

                <path
                    d="M4 21a8 8 0 0 1 16 0"
                />

            </svg>

        </div>


        <span class="eyebrow">
            ÁREA PROFISSIONAL
        </span>


        <h1>
            Bem-vindo de volta.
        </h1>


        <p>
            Entre para visualizar e aceitar
            seus pedidos de serviço.
        </p>


        <?php if ($sucesso): ?>

            <div class="alert success">

                Cadastro realizado com sucesso!
                Agora entre na sua conta.

            </div>

        <?php endif; ?>


        <?php if ($erro): ?>

            <div class="alert error">

                <?= htmlspecialchars($erro) ?>

            </div>

        <?php endif; ?>


        <form
            method="POST"
            class="form-grid one"
        >


            <!-- E-MAIL -->

            <label>

                E-mail

                <input
                    required
                    type="email"
                    name="email"
                    placeholder="voce@email.com"
                    value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                >

            </label>


            <!-- SENHA -->

            <label>

                Senha

                <input
                    required
                    type="password"
                    name="senha"
                    placeholder="Sua senha"
                >

            </label>


            <!-- BOTÃO -->

            <button
                type="submit"
                class="btn primary full"
            >

                Entrar na área profissional

                <svg
                    class="btn-icon"
                    viewBox="0 0 24 24"
                    aria-hidden="true"
                >

                    <path d="M5 12h14"/>

                    <path d="m13 6 6 6-6 6"/>

                </svg>

            </button>

        </form>


        <!-- CADASTRO -->

        <p class="form-bottom"><a href="esqueci_senha.php">Esqueci minha senha</a> · <a href="reenviar_verificacao.php">Reenviar confirmação</a></p>

<p class="form-bottom">

            Ainda não sou profissional.

            <a href="cadastro_profissional.php">
                Criar conta
            </a>

        </p>

    </div>

</main>


</body>

</html>