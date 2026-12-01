<?php
session_start();

require_once dirname(__DIR__) . '/Model/Usuario.php';
require_once dirname(__DIR__) . '/Model/Plano.php';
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

$planos       = $daoConsultar->listarTodosPlanos();
$planoAtualId = $usuarioLogado->getPlanoId();
$mensagemErro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $novoPlanoId = (int) ($_POST['plano_id'] ?? 1);

    if ($novoPlanoId === $planoAtualId) {
        header("Location: dashboard.php");
        exit;
    }

    if ($novoPlanoId === 1) {
        // Mudança para o Plano Gratuito ativa imediatamente
        $daoAtualizar = new Atualizar();
        if ($daoAtualizar->atualizarPlano($usuarioId, 1)) {
            $_SESSION['plano_id'] = 1;
            $_SESSION['flash_sucesso'] = "Seu plano foi alterado para o Plano Gratuito.";
            header("Location: dashboard.php");
            exit;
        } else {
            $mensagemErro = "Não foi possível alterar o plano no momento.";
        }
    } elseif (in_array($novoPlanoId, [2, 3], true)) {
        // Planos Pagos seguem para o Checkout Ilustrativo
        header("Location: checkout.php?plano_id=" . $novoPlanoId);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meu Plano — portFY.io</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="bg-light">
    <div class="d-flex min-vh-100">
        <!-- Sidebar do Painel Logado -->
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
                    <a href="configuracoes.php" class="nav-link text-dark">
                        <i class="bi bi-person-gear me-2"></i> Perfil & Conta
                    </a>
                </li>
                <li class="nav-item">
                    <a href="planos.php" class="nav-link active bg-dark text-white">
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

        <!-- Conteúdo Principal -->
        <main class="flex-grow-1 p-4 p-md-5">
            <div class="mb-4">
                <h1 class="h3 fw-bold mb-1">Gerenciar Assinatura</h1>
                <p class="text-muted small mb-0">
                    Logado como <strong><?= htmlspecialchars($usuarioLogado->getNome()) ?></strong> • Escolha ou altere seu plano abaixo.
                </p>
            </div>

            <?php if (!empty($mensagemErro)): ?>
                <div class="alert alert-danger small rounded-3"><?= htmlspecialchars($mensagemErro) ?></div>
            <?php endif; ?>

            <div class="row g-4 align-items-stretch">
                <?php foreach ($planos as $plano): ?>
                    <?php $ehPlanoAtual = ($plano->getId() === $planoAtualId); ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card h-100 rounded-4 p-4 shadow-sm <?= $ehPlanoAtual ? 'border border-2 border-info' : 'border-0' ?>">
                            <div class="card-body d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <h3 class="h5 fw-bold mb-0"><?= htmlspecialchars($plano->getNome()) ?></h3>
                                    <?php if ($ehPlanoAtual): ?>
                                        <span class="badge bg-info text-white rounded-pill">Plano Atual</span>
                                    <?php endif; ?>
                                </div>
                                <p class="text-muted small mb-4"><?= htmlspecialchars($plano->getDescricao() ?? '') ?></p>

                                <div class="mb-4">
                                    <span class="display-6 fw-bold">R$ <?= number_format($plano->getPreco(), 2, ',', '.') ?></span>
                                    <span class="text-muted small">/mês</span>
                                </div>

                                <ul class="list-unstyled d-flex flex-column gap-2 mb-5 small">
                                    <li>
                                        <i class="bi bi-check-circle-fill text-info me-2"></i>
                                        <?= $plano->getLimiteProjetos() >= 999 ? '<strong>Projetos ilimitados</strong>' : 'Até <strong>' . $plano->getLimiteProjetos() . ' projetos</strong> publicados' ?>
                                    </li>
                                    <li>
                                        <?php if ($plano->isAcessoTemplatesPro()): ?>
                                            <i class="bi bi-check-circle-fill text-info me-2"></i> <strong>Templates Pro</strong> liberados
                                        <?php else: ?>
                                            <i class="bi bi-x-circle text-muted me-2"></i> <span class="text-muted">Apenas templates básicos</span>
                                        <?php endif; ?>
                                    </li>
                                </ul>

                                <form action="planos.php" method="POST" class="mt-auto">
                                    <input type="hidden" name="plano_id" value="<?= $plano->getId() ?>">
                                    <?php if ($ehPlanoAtual): ?>
                                        <button type="button" class="btn btn-secondary rounded-pill w-100 py-2 fw-semibold" disabled>
                                            <i class="bi bi-check2-circle me-1"></i> Plano Ativo
                                        </button>
                                    <?php elseif ($plano->getId() < $planoAtualId): ?>
                                        <button type="submit" class="btn btn-outline-dark rounded-pill w-100 py-2 fw-semibold">
                                            Mudar para <?= htmlspecialchars($plano->getNome()) ?>
                                        </button>
                                    <?php else: ?>
                                        <button type="submit" class="btn btn-info text-white rounded-pill w-100 py-2 fw-semibold shadow-sm">
                                            Fazer Upgrade
                                        </button>
                                    <?php endif; ?>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </main>
    </div>
</body>
</html>