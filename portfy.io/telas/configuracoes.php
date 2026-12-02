<?php
session_start();

require_once dirname(__DIR__) . '/Model/Usuario.php';
require_once dirname(__DIR__) . '/DAO/Conexao.php';
require_once dirname(__DIR__) . '/DAO/Consultar.php';
require_once dirname(__DIR__) . '/DAO/Atualizar.php';

use gerador_portfolio\Projeto\DAO\Consultar;
use gerador_portfolio\Projeto\DAO\Atualizar;

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

$usuarioId     = (int) $_SESSION['usuario_id'];
$daoConsultar  = new Consultar();
$usuarioLogado = $daoConsultar->consultarUsuarioPorId($usuarioId);

if (!$usuarioLogado) {
    session_destroy();
    header("Location: login.php");
    exit;
}

$mensagemSucesso = '';
$mensagemErro    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome           = trim($_POST['nome'] ?? '');
    $email          = trim($_POST['email'] ?? '');
    $telefone       = trim($_POST['telefone'] ?? '');
    $endereco       = trim($_POST['endereco'] ?? '');
    $novaSenha      = $_POST['nova_senha'] ?? '';
    $confirmarSenha = $_POST['confirmar_senha'] ?? '';

    if (empty($nome) || empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mensagemErro = "Informe um nome e um endereço de e-mail válidos.";
    } else {
        // Verifica se o e-mail já pertence a outro usuário
        $usuarioComMesmoEmail = $daoConsultar->consultarUsuarioPorEmail($email);
        if ($usuarioComMesmoEmail !== null && $usuarioComMesmoEmail->getId() !== $usuarioId) {
            $mensagemErro = "Este e-mail já está sendo utilizado por outra conta.";
        } elseif (!empty($novaSenha) && strlen($novaSenha) < 6) {
            $mensagemErro = "A nova senha deve ter no mínimo 6 caracteres.";
        } elseif (!empty($novaSenha) && $novaSenha !== $confirmarSenha) {
            $mensagemErro = "A confirmação da nova senha não coincide.";
        } else {
            $novaSenhaHash = !empty($novaSenha) ? password_hash($novaSenha, PASSWORD_DEFAULT) : null;

            $daoAtualizar = new Atualizar();
            $atualizou = $daoAtualizar->atualizarContaUsuario(
                $usuarioId,
                $nome,
                $email,
                $telefone !== '' ? $telefone : null,
                $endereco !== '' ? $endereco : null,
                $novaSenhaHash
            );

            if ($atualizou) {
                $_SESSION['usuario_nome'] = $nome;
                $usuarioLogado = $daoConsultar->consultarUsuarioPorId($usuarioId);
                $mensagemSucesso = "Seus dados da conta foram atualizados com sucesso!";
            } else {
                $mensagemErro = "Não foi possível salvar as alterações. Tente novamente.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perfil & Conta — portFY.io</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- CSS Principal -->
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="bg-light">
    <div class="d-flex min-vh-100">

        <!-- SIDEBAR LATERAL -->
        <aside class="dashboard-sidebar bg-white border-end p-3 d-flex flex-column" style="width: 260px;">
            <a href="../index.php" class="text-decoration-none fw-bold fs-4 text-dark mb-4 px-2">
                portFY<span class="text-info">.io</span>
            </a>

            <ul class="nav nav-pills flex-column gap-1 mb-auto">
                <li class="nav-item">
                    <a href="dashboard.php" class="nav-link text-dark">
                        <i class="bi bi-folder2-open me-2"></i> Meus Projetos
                    </a>
                </li>
                <li class="nav-item">
                    <a href="templates.php" class="nav-link text-dark">
                        <i class="bi bi-palette me-2"></i> Templates & Cor
                    </a>
                </li>
                <li class="nav-item">
                    <a href="configuracoes.php" class="nav-link active bg-dark text-white">
                        <i class="bi bi-person-gear me-2"></i> Perfil & Conta
                    </a>
                </li>
                <li class="nav-item">
                    <a href="planos.php" class="nav-link text-dark">
                        <i class="bi bi-gem me-2"></i> Meu Plano
                    </a>
                </li>
            </ul>

            <div class="border-top pt-3 mt-3 d-grid gap-2">
                <a href="portfolio.php?u=<?= $usuarioId ?>" target="_blank" class="btn btn-info text-white rounded-pill fw-semibold btn-sm">
                    <i class="bi bi-box-arrow-up-right me-1"></i> Ver Meu Portfólio
                </a>
                <a href="logout.php" class="btn btn-outline-secondary rounded-pill btn-sm">
                    <i class="bi bi-box-arrow-right me-1"></i> Sair
                </a>
            </div>
        </aside>

        <!-- CONTEÚDO PRINCIPAL -->
        <main class="flex-grow-1 p-4 p-md-5">
            <div style="max-width: 760px;">

                <div class="mb-4">
                    <h1 class="h3 fw-bold mb-1" style="font-family: 'Plus Jakarta Sans', sans-serif;">Perfil & Conta</h1>
                    <p class="text-muted small mb-0">Visualize e atualize seus dados pessoais, informações de contato e senha de acesso.</p>
                </div>

                <?php if (!empty($mensagemSucesso)): ?>
                    <div class="alert alert-success small rounded-3 py-2">
                        <i class="bi bi-check-circle-fill me-1"></i> <?= htmlspecialchars($mensagemSucesso) ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($mensagemErro)): ?>
                    <div class="alert alert-danger small rounded-3 py-2">
                        <i class="bi bi-exclamation-circle-fill me-1"></i> <?= htmlspecialchars($mensagemErro) ?>
                    </div>
                <?php endif; ?>

                <form action="configuracoes.php" method="POST">

                    <!-- BLOCO 1: DADOS PESSOAIS E CONTATO -->
                    <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h2 class="h6 fw-bold mb-0">Dados Pessoais & Contato</h2>
                            <?php if ($usuarioLogado->getDataCadastro()): ?>
                                <span class="badge bg-light text-muted border fw-normal">
                                    Conta criada em <?= date('d/m/Y', strtotime($usuarioLogado->getDataCadastro())) ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="nome" class="form-label small fw-semibold">Nome Completo *</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-person"></i></span>
                                    <input type="text" class="form-control bg-light border-start-0" id="nome" name="nome"
                                           value="<?= htmlspecialchars($usuarioLogado->getNome()) ?>" required>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="email" class="form-label small fw-semibold">E-mail de Acesso *</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-envelope"></i></span>
                                    <input type="email" class="form-control bg-light border-start-0" id="email" name="email"
                                           value="<?= htmlspecialchars($usuarioLogado->getEmail()) ?>" required>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="telefone" class="form-label small fw-semibold">Telefone / WhatsApp</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-telephone"></i></span>
                                    <input type="tel" class="form-control bg-light border-start-0" id="telefone" name="telefone"
                                           placeholder="(11) 99999-9999"
                                           value="<?= htmlspecialchars($usuarioLogado->getTelefone() ?? '') ?>">
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="endereco" class="form-label small fw-semibold">Endereço / Cidade</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-geo-alt"></i></span>
                                    <input type="text" class="form-control bg-light border-start-0" id="endereco" name="endereco"
                                           placeholder="Ex: São Paulo, SP"
                                           value="<?= htmlspecialchars($usuarioLogado->getEndereco() ?? '') ?>">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- BLOCO 2: SEGURANÇA (ALTERAR SENHA) -->
                    <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                        <h2 class="h6 fw-bold mb-1">Segurança & Senha</h2>
                        <p class="small text-muted mb-3">Preencha os campos abaixo apenas se desejar alterar sua senha atual.</p>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="nova_senha" class="form-label small fw-semibold">Nova Senha</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-lock"></i></span>
                                    <input type="password" class="form-control bg-light border-start-0" id="nova_senha" name="nova_senha"
                                           placeholder="Mínimo 6 caracteres" minlength="6">
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="confirmar_senha" class="form-label small fw-semibold">Confirmar Nova Senha</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-lock-fill"></i></span>
                                    <input type="password" class="form-control bg-light border-start-0" id="confirmar_senha" name="confirmar_senha"
                                           placeholder="Repita a nova senha" minlength="6">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-info text-white rounded-pill px-5 py-2 fw-semibold shadow-sm">
                            Salvar Alterações
                        </button>
                    </div>

                </form>

            </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>