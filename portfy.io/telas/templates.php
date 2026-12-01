<?php
session_start();

require_once dirname(__DIR__) . '/Model/Usuario.php';
require_once dirname(__DIR__) . '/Model/Template.php';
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
$templates     = $daoConsultar->listarTodosTemplates();

$mensagemSucesso = '';
$mensagemErro    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $templateId = (int) ($_POST['template_id'] ?? 1);
    $cor        = trim($_POST['cor_personalizada'] ?? '#00b8c8');

    if (!preg_match('/^#[0-9a-fA-F]{6}$/', $cor)) {
        $cor = '#00b8c8';
    }

    // Valida se o usuário possui plano compatível com o template escolhido
    $templateValido = false;
    foreach ($templates as $tpl) {
        if ($tpl->getId() === $templateId) {
            if ($usuarioLogado->getPlanoId() >= $tpl->getPlanoMinimoId()) {
                $templateValido = true;
            }
            break;
        }
    }

    if (!$templateValido) {
        $mensagemErro = "Este template exige o Plano Pro ou Avançado. Faça upgrade para utilizá-lo.";
    } else {
        $daoAtualizar = new Atualizar();
        if ($daoAtualizar->atualizarPersonalizacao($usuarioId, $templateId, $cor)) {
            $usuarioLogado->setTemplateId($templateId);
            $usuarioLogado->setCorPersonalizada($cor);
            $mensagemSucesso = "Template e cor do portfólio salvos com sucesso!";
        } else {
            $mensagemErro = "Erro ao salvar personalização.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Templates & Personalização — portFY.io</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body class="bg-light">
    <div class="d-flex min-vh-100">
        <!-- Sidebar -->
        <aside class="bg-white border-end p-3 d-flex flex-column" style="width: 260px;">
            <a href="../index.php" class="text-decoration-none fw-bold fs-4 text-dark mb-4 px-2">
                portFY<span class="text-info">.io</span>
            </a>
            <ul class="nav nav-pills flex-column gap-1 mb-auto">
                <li class="nav-item"><a href="dashboard.php" class="nav-link text-dark"><i class="bi bi-folder2-open me-2"></i> Meus Projetos</a></li>
                <li class="nav-item"><a href="templates.php" class="nav-link active bg-dark text-white"><i class="bi bi-palette me-2"></i> Templates & Cor</a></li>
                <li class="nav-item"><a href="configuracoes.php" class="nav-link text-dark"><i class="bi bi-person-gear me-2"></i> Perfil & Conta</a></li>
                <li class="nav-item"><a href="planos.php" class="nav-link text-dark"><i class="bi bi-gem me-2"></i> Meu Plano</a></li>
            </ul>
            <div class="border-top pt-3 mt-3 d-grid gap-2">
                <a href="portfolio.php?u=<?= $usuarioId ?>" target="_blank" class="btn btn-info text-white rounded-pill fw-semibold btn-sm">
                    <i class="bi bi-box-arrow-up-right me-1"></i> Ver Meu Portfólio
                </a>
                <a href="logout.php" class="btn btn-outline-secondary rounded-pill btn-sm">Sair</a>
            </div>
        </aside>

        <!-- Conteúdo -->
        <main class="flex-grow-1 p-4 p-md-5">
            <h1 class="h3 fw-bold mb-1">Templates e Identidade Visual</h1>
            <p class="text-muted small mb-4">Escolha um layout pronto liberado para o seu plano e personalize a cor principal do seu portfólio.</p>

            <?php if ($mensagemSucesso): ?>
                <div class="alert alert-success small rounded-3"><?= htmlspecialchars($mensagemSucesso) ?></div>
            <?php endif; ?>
            <?php if ($mensagemErro): ?>
                <div class="alert alert-danger small rounded-3"><?= htmlspecialchars($mensagemErro) ?></div>
            <?php endif; ?>

            <form action="templates.php" method="POST">
                <div class="row g-4 mb-4">
                    <?php foreach ($templates as $tpl): ?>
                        <?php
                            $liberado  = $usuarioLogado->getPlanoId() >= $tpl->getPlanoMinimoId();
                            $selecionado = $usuarioLogado->getTemplateId() === $tpl->getId();
                        ?>
                        <div class="col-md-4">
                            <div class="card h-100 rounded-4 border-2 shadow-sm <?= $selecionado ? 'border-info' : 'border-0' ?>">
                                <div class="card-body p-4 d-flex flex-column">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <span class="fw-bold"><?= htmlspecialchars($tpl->getNome()) ?></span>
                                        <?php if ($tpl->getPlanoMinimoId() > 1): ?>
                                            <span class="badge bg-warning text-dark">PRO</span>
                                        <?php else: ?>
                                            <span class="badge bg-success-subtle text-success">Grátis</span>
                                        <?php endif; ?>
                                    </div>

                                    <p class="small text-muted flex-grow-1">
                                        Arquivo de tema: <code><?= htmlspecialchars($tpl->getArquivoCss()) ?></code>
                                    </p>

                                    <?php if ($liberado): ?>
                                        <div class="form-check mt-3">
                                            <input class="form-check-input" type="radio" name="template_id"
                                                   id="tpl_<?= $tpl->getId() ?>" value="<?= $tpl->getId() ?>"
                                                   <?= $selecionado ? 'checked' : '' ?>>
                                            <label class="form-check-label fw-semibold small" for="tpl_<?= $tpl->getId() ?>">
                                                Usar este template
                                            </label>
                                        </div>
                                    <?php else: ?>
                                        <div class="mt-3 pt-2 border-top d-flex justify-content-between align-items-center">
                                            <span class="small text-muted"><i class="bi bi-lock-fill"></i> Bloqueado no Gratuito</span>
                                            <a href="planos.php" class="btn btn-sm btn-outline-dark rounded-pill">Upgrade</a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="card border-0 shadow-sm rounded-4 p-4 mb-4" style="max-width: 480px;">
                    <label for="cor_personalizada" class="form-label fw-bold small mb-2">Cor Principal de Destaque</label>
                    <div class="d-flex align-items-center gap-3">
                        <input type="color" class="form-control form-control-color" id="cor_personalizada"
                               name="cor_personalizada" value="<?= htmlspecialchars($usuarioLogado->getCorPersonalizada()) ?>">
                        <span class="small text-muted">Aplicada em botões, links e detalhes do seu portfólio.</span>
                    </div>
                </div>

                <button type="submit" class="btn btn-info text-white rounded-pill px-5 py-2 fw-semibold shadow-sm">
                    Salvar Portfólio e Aparência
                </button>
            </form>
        </main>
    </div>
</body>
</html>