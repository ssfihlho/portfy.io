<?php
session_start();

require_once dirname(__DIR__) . '/Model/Usuario.php';
require_once dirname(__DIR__) . '/DAO/Conexao.php';
require_once dirname(__DIR__) . '/DAO/Consultar.php';
require_once dirname(__DIR__) . '/DAO/Atualizar.php';

use gerador_portfolio\Projeto\DAO\Consultar;
use gerador_portfolio\Projeto\DAO\Atualizar;

$token = trim($_GET['token'] ?? $_POST['token'] ?? '');
$daoConsultar = new Consultar();
$usuario = !empty($token) ? $daoConsultar->consultarUsuarioPorToken($token) : null;

$mensagemErro = '';
$sucesso = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $usuario !== null) {
    $novaSenha = $_POST['nova_senha'] ?? '';
    $confirmar = $_POST['confirmar_senha'] ?? '';

    if (strlen($novaSenha) < 6) {
        $mensagemErro = "A nova senha deve ter no mínimo 6 caracteres.";
    } elseif ($novaSenha !== $confirmar) {
        $mensagemErro = "As senhas não coincidem.";
    } else {
        $hash = password_hash($novaSenha, PASSWORD_DEFAULT);
        $daoAtualizar = new Atualizar();

        if ($daoAtualizar->redefinirSenhaPorToken($usuario->getId(), $hash)) {
            $sucesso = true;
        } else {
            $mensagemErro = "Erro ao redefinir a senha. Tente novamente.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nova Senha — portFY.io</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container min-vh-100 d-flex flex-column justify-content-center py-5">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-4">
                <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5">
                    <h1 class="h4 fw-bold mb-3">Definir Nova Senha</h1>

                    <?php if ($sucesso): ?>
                        <div class="alert alert-success small">
                            Senha alterada com sucesso!
                        </div>
                        <a href="login.php" class="btn btn-info text-white w-100 rounded-pill py-2 fw-semibold">Ir para o Login</a>
                    <?php elseif ($usuario === null): ?>
                        <div class="alert alert-danger small">
                            Link inválido ou expirado. Solicite uma nova recuperação de senha.
                        </div>
                        <a href="recuperar_senha.php" class="btn btn-outline-secondary w-100 rounded-pill">Solicitar Novamente</a>
                    <?php else: ?>
                        <?php if (!empty($mensagemErro)): ?>
                            <div class="alert alert-danger small py-2"><?= htmlspecialchars($mensagemErro) ?></div>
                        <?php endif; ?>

                        <form action="redefinir_senha.php" method="POST">
                            <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Nova Senha</label>
                                <input type="password" class="form-control bg-light" name="nova_senha" required>
                            </div>
                            <div class="mb-4">
                                <label class="form-label small fw-semibold">Confirmar Nova Senha</label>
                                <input type="password" class="form-control bg-light" name="confirmar_senha" required>
                            </div>
                            <button type="submit" class="btn btn-info text-white w-100 rounded-pill py-2 fw-semibold">
                                Salvar Nova Senha
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>