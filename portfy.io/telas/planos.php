<?php
session_start();

require_once dirname(__DIR__) . '/Model/Plano.php';
require_once dirname(__DIR__) . '/DAO/Conexao.php';
require_once dirname(__DIR__) . '/DAO/Consultar.php';
require_once dirname(__DIR__) . '/DAO/Atualizar.php';

use gerador_portfolio\Projeto\DAO\Consultar;
use gerador_portfolio\Projeto\DAO\Atualizar;

if (!isset($_SESSION['usuario_id'])) {
    header("Location: cadastro.php");
    exit;
}

$daoConsultar = new Consultar();
$planos = $daoConsultar->listarTodosPlanos();
$mensagemErro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $planoId   = (int) ($_POST['plano_id'] ?? 1);
    $usuarioId = (int) $_SESSION['usuario_id'];

    if ($planoId === 1) {
        // Plano Gratuito: ativa imediatamente e vai para o Dashboard
        $daoAtualizar = new Atualizar();
        if ($daoAtualizar->atualizarPlano($usuarioId, 1)) {
            $_SESSION['plano_id'] = 1;
            header("Location: dashboard.php");
            exit;
        } else {
            $mensagemErro = "Não foi possível ativar o plano gratuito.";
        }
    } elseif (in_array($planoId, [2, 3], true)) {
        // Planos Pagos: redireciona para o Checkout ilustrativo
        header("Location: checkout.php?plano_id=" . $planoId);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Escolha seu Plano — portFY.io</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="bg-light">

    <nav class="navbar py-3 bg-white border-bottom">
        <div class="container">
            <a class="navbar-brand fw-bold text-dark" href="../index.php">portFY<span class="text-info">.io</span></a>
            <span class="small text-muted">Olá, <strong><?= htmlspecialchars($_SESSION['usuario_nome'] ?? 'Usuário') ?></strong></span>
        </div>
    </nav>

    <div class="container py-5">
        <div class="text-center mx-auto mb-5" style="max-width: 600px;">
            <span class="badge rounded-pill bg-info-subtle text-dark px-3 py-2 mb-2">Assinatura</span>
            <h1 class="h2 fw-bold mb-2">Escolha o plano ideal para você</h1>
            <p class="text-muted small">O Plano Gratuito libera o acesso imediato. Os planos pagos passam pela demonstração de checkout.</p>
        </div>

        <?php if (!empty($mensagemErro)): ?>
            <div class="alert alert-danger text-center small"><?= htmlspecialchars($mensagemErro) ?></div>
        <?php endif; ?>

        <div class="row g-4 justify-content-center align-items-stretch">
            <?php foreach ($planos as $plano): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 rounded-4 p-4 border-0 shadow-sm <?= $plano->getId() === 2 ? 'border border-2 border-info' : '' ?>">
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <h3 class="h5 fw-bold mb-0"><?= htmlspecialchars($plano->getNome()) ?></h3>
                                <?php if ($plano->getId() === 2): ?>
                                    <span class="badge bg-info text-white rounded-pill">Popular</span>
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
                                <button type="submit" class="btn <?= $plano->getId() === 1 ? 'btn-outline-dark' : 'btn-info text-white' ?> rounded-pill w-100 py-2 fw-semibold">
                                    <?= $plano->getId() === 1 ? 'Começar Grátis' : 'Assinar ' . htmlspecialchars($plano->getNome()) ?>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</body>
</html>