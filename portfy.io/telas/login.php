<?php
session_start();

require_once dirname(__DIR__) . '/Model/Usuario.php';
require_once dirname(__DIR__) . '/DAO/Conexao.php';
require_once dirname(__DIR__) . '/DAO/Consultar.php';

use gerador_portfolio\Projeto\DAO\Consultar;

$mensagemErro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';

    if (empty($email) || empty($senha)) {
        $mensagemErro = "Preencha seu e-mail e senha.";
    } else {
        $daoConsultar = new Consultar();
        $usuario = $daoConsultar->consultarUsuarioPorEmail($email);

        if ($usuario !== null && $usuario->getSenha() !== null && password_verify($senha, $usuario->getSenha())) {
            if ($usuario->getStatus() !== 'ativo') {
                $mensagemErro = "Sua conta está inativa. Entre em contato com o suporte.";
            } else {
                $_SESSION['usuario_id']     = $usuario->getId();
                $_SESSION['usuario_nome']   = $usuario->getNome();
                $_SESSION['usuario_perfil'] = $usuario->getPerfil();

                if ($usuario->getPerfil() === 'admin') {
                    header("Location: ../admin/dashboard.php");
                } else {
                    header("Location: dashboard.php");
                }
                exit;
            }
        } else {
            $mensagemErro = "E-mail ou senha incorretos.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log In — portFY.io</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="bg-light">
    <div class="container min-vh-100 d-flex flex-column justify-content-center py-5">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-4">
                <div class="text-center mb-4">
                    <a href="../index.php" class="text-decoration-none fw-bold fs-4 text-dark">portFY<span class="text-info">.io</span></a>
                </div>

                <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5">
                    <div class="text-center mb-4">
                        <h1 class="h4 fw-bold mb-1">Bem-vindo de volta</h1>
                        <p class="text-muted small">Acesse seu painel para gerenciar seu portfólio</p>
                    </div>

                    <?php if (!empty($mensagemErro)): ?>
                        <div class="alert alert-danger small py-2"><?= htmlspecialchars($mensagemErro) ?></div>
                    <?php endif; ?>

                    <!-- Login Social (Google e Apple) -->
                    <div class="d-grid gap-2 mb-3">
                        <a href="oauth_callback.php?provider=google" class="btn btn-outline-dark rounded-pill py-2 fw-medium small">
                            <i class="bi bi-google me-2 text-danger"></i> Continuar com Google
                        </a>
                        <a href="oauth_callback.php?provider=apple" class="btn btn-dark rounded-pill py-2 fw-medium small">
                            <i class="bi bi-apple me-2"></i> Continuar com Apple
                        </a>
                    </div>

                    <div class="d-flex align-items-center my-3">
                        <hr class="flex-grow-1">
                        <span class="px-2 small text-muted">ou com e-mail</span>
                        <hr class="flex-grow-1">
                    </div>

                    <form action="login.php" method="POST">
                        <div class="mb-3">
                            <label for="email" class="form-label small fw-semibold">E-mail</label>
                            <input type="email" class="form-control bg-light" id="email" name="email" placeholder="seu@email.com" required>
                        </div>

                        <div class="mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label for="senha" class="form-label small fw-semibold mb-0">Senha</label>
                                <a href="recuperar_senha.php" class="small text-info text-decoration-none">Esqueceu a senha?</a>
                            </div>
                            <input type="password" class="form-control bg-light" id="senha" name="senha" placeholder="••••••••" required>
                        </div>

                        <button type="submit" class="btn btn-info text-white w-100 rounded-pill py-2 fw-semibold shadow-sm mb-3">
                            Entrar na Conta
                        </button>
                    </form>

                    <div class="text-center mt-2">
                        <p class="small text-muted mb-0">
                            Ainda não tem conta? 
                            <a href="cadastro.php" class="fw-semibold text-decoration-none text-info">Cadastre-se grátis</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>