<?php
session_start();

require_once dirname(__DIR__) . '/Model/Usuario.php';
require_once dirname(__DIR__) . '/DAO/Conexao.php';
require_once dirname(__DIR__) . '/DAO/Consultar.php';
require_once dirname(__DIR__) . '/DAO/Atualizar.php';

use gerador_portfolio\Projeto\DAO\Consultar;
use gerador_portfolio\Projeto\DAO\Atualizar;

$mensagemSucesso = '';
$linkDemonstracao = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (!empty($email)) {
        $daoConsultar = new Consultar();
        $usuario = $daoConsultar->consultarUsuarioPorEmail($email);

        if ($usuario !== null) {
            $token = bin2hex(random_bytes(32));
            $expiracao = date('Y-m-d H:i:s', strtotime('+1 hour'));

            $daoAtualizar = new Atualizar();
            $daoAtualizar->salvarTokenRecuperacao($email, $token, $expiracao);

            // Em produção, envie este link por e-mail (PHPMailer/SMTP)
            $linkDemonstracao = "redefinir_senha.php?token=" . urlencode($token);
        }

        // Resposta neutra por segurança (evita enumeração de e-mails)
        $mensagemSucesso = "Se o e-mail estiver cadastrado, enviamos as instruções para redefinir sua senha.";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Senha — portFY.io</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container min-vh-100 d-flex flex-column justify-content-center py-5">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-4">
                <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5">
                    <h1 class="h4 fw-bold mb-2">Recuperar Senha</h1>
                    <p class="text-muted small mb-4">Informe seu e-mail cadastrado para receber o link de redefinição.</p>

                    <?php if (!empty($mensagemSucesso)): ?>
                        <div class="alert alert-success small">
                            <?= htmlspecialchars($mensagemSucesso) ?>
                            <?php if (!empty($linkDemonstracao)): ?>
                                <hr>
                                <a href="<?= htmlspecialchars($linkDemonstracao) ?>" class="fw-bold text-decoration-none">
                                    [Link de Teste Local: Redefinir Senha Agora]
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <form action="recuperar_senha.php" method="POST">
                        <div class="mb-3">
                            <label for="email" class="form-label small fw-semibold">E-mail</label>
                            <input type="email" class="form-control bg-light" id="email" name="email" required>
                        </div>
                        <button type="submit" class="btn btn-info text-white w-100 rounded-pill py-2 fw-semibold">
                            Enviar Link de Recuperação
                        </button>
                    </form>

                    <div class="text-center mt-3">
                        <a href="login.php" class="small text-muted text-decoration-none">Voltar para o Login</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>