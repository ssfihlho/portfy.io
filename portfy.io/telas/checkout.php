<?php
session_start();

require_once dirname(__DIR__) . '/Model/Plano.php';
require_once dirname(__DIR__) . '/Model/Pagamento.php';
require_once dirname(__DIR__) . '/DAO/Conexao.php';
require_once dirname(__DIR__) . '/DAO/Consultar.php';
require_once dirname(__DIR__) . '/DAO/Cadastrar.php';
require_once dirname(__DIR__) . '/DAO/Atualizar.php';

use gerador_portfolio\Projeto\Model\Pagamento;
use gerador_portfolio\Projeto\DAO\Consultar;
use gerador_portfolio\Projeto\DAO\Cadastrar;
use gerador_portfolio\Projeto\DAO\Atualizar;

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

$planoId = (int) ($_GET['plano_id'] ?? $_POST['plano_id'] ?? 2);
if (!in_array($planoId, [2, 3], true)) {
    header("Location: planos.php");
    exit;
}

$daoConsultar = new Consultar();
$plano = $daoConsultar->consultarPlanoPorId($planoId);

if (!$plano) {
    header("Location: planos.php");
    exit;
}

$mensagemErro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $metodo    = ($_POST['metodo'] ?? 'cartao') === 'pix' ? 'pix' : 'cartao';
    $usuarioId = (int) $_SESSION['usuario_id'];

    if ($metodo === 'cartao') {
        $titular  = trim($_POST['titular'] ?? '');
        $numero   = preg_replace('/\D/', '', $_POST['numero_cartao'] ?? '');
        $validade = trim($_POST['validade'] ?? '');
        $cvv      = preg_replace('/\D/', '', $_POST['cvv'] ?? '');

        if (empty($titular) || strlen($numero) < 13 || strlen($numero) > 19) {
            $mensagemErro = "Informe o nome do titular e um número de cartão válido (13 a 19 dígitos).";
        } elseif (!preg_match('/^(0[1-9]|1[0-2])\/\d{2}$/', $validade)) {
            $mensagemErro = "Informe a validade no formato MM/AA.";
        } elseif (strlen($cvv) < 3 || strlen($cvv) > 4) {
            $mensagemErro = "Informe um código CVV válido (3 ou 4 dígitos).";
        }
    }

    if (empty($mensagemErro)) {
        $pagamento = new Pagamento(
            $usuarioId,
            $plano->getId(),
            $metodo,
            $plano->getPreco(),
            'aprovado'
        );

        $daoCadastrar = new Cadastrar();
        $daoAtualizar = new Atualizar();

        if ($daoCadastrar->registrarPagamento($pagamento) && $daoAtualizar->atualizarPlano($usuarioId, $plano->getId())) {
            $_SESSION['plano_id'] = $plano->getId();
            $_SESSION['flash_sucesso'] = "Pagamento ilustrativo aprovado! Seu {$plano->getNome()} já está ativo.";
            header("Location: dashboard.php");
            exit;
        } else {
            $mensagemErro = "Erro ao processar a assinatura demonstrativa.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout Ilustrativo — portFY.io</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body class="bg-light">

    <nav class="navbar py-3 bg-white border-bottom">
        <div class="container">
            <a class="navbar-brand fw-bold text-dark" href="../index.php">portFY<span class="text-info">.io</span></a>
            <a href="planos.php" class="small text-muted text-decoration-none"><i class="bi bi-arrow-left me-1"></i> Alterar plano</a>
        </div>
    </nav>

    <div class="container py-5">
        <div class="alert alert-warning border-0 shadow-sm rounded-4 small d-flex align-items-center gap-2 mb-4">
            <i class="bi bi-info-circle-fill fs-5"></i>
            <div><strong>Ambiente Ilustrativo:</strong> Esta tela demonstra o fluxo de pagamento SaaS. Nenhuma cobrança real será efetuada.</div>
        </div>

        <?php if (!empty($mensagemErro)): ?>
            <div class="alert alert-danger small rounded-3"><?= htmlspecialchars($mensagemErro) ?></div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Coluna Esquerda: Métodos de Pagamento -->
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm rounded-4 p-4">
                    <h2 class="h5 fw-bold mb-3">Forma de Pagamento</h2>

                    <ul class="nav nav-pills mb-4 gap-2" id="pills-tab" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active rounded-pill px-4" id="tab-cartao" data-bs-toggle="pill" data-bs-target="#pane-cartao" type="button">
                                <i class="bi bi-credit-card me-1"></i> Cartão de Crédito
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link rounded-pill px-4" id="tab-pix" data-bs-toggle="pill" data-bs-target="#pane-pix" type="button">
                                <i class="bi bi-qr-code me-1"></i> PIX Instantâneo
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content">
                        <!-- Aba Cartão -->
                        <div class="tab-pane fade show active" id="pane-cartao">
                            <form action="checkout.php" method="POST">
                                <input type="hidden" name="plano_id" value="<?= $plano->getId() ?>">
                                <input type="hidden" name="metodo" value="cartao">

                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Nome Impresso no Cartão</label>
                                    <input type="text" class="form-control bg-light" name="titular" placeholder="Ex: MARIA S OLIVEIRA" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Número do Cartão (Simulado)</label>
                                    <input type="text" class="form-control bg-light" name="numero_cartao" id="numero_cartao" maxlength="19" placeholder="4532 0151 1283 0366" required>
                                </div>
                                <div class="row g-3 mb-4">
                                    <div class="col-6">
                                        <label class="form-label small fw-semibold">Validade (MM/AA)</label>
                                        <input type="text" class="form-control bg-light" name="validade" id="validade" maxlength="5" placeholder="12/29" required>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small fw-semibold">CVV</label>
                                        <input type="text" class="form-control bg-light" name="cvv" maxlength="4" placeholder="123" required>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-info text-white w-100 rounded-pill py-2 fw-semibold shadow-sm">
                                    Confirmar Pagamento Ilustrativo
                                </button>
                            </form>
                        </div>

                        <!-- Aba PIX -->
                        <div class="tab-pane fade text-center" id="pane-pix">
                            <div class="p-4 bg-light rounded-4 border mb-3">
                                <i class="bi bi-qr-code-scan display-1 text-dark"></i>
                                <p class="small text-muted mt-2 mb-2">Código PIX Copia e Cola (Demonstração):</p>
                                <code class="d-block p-2 bg-white border rounded small text-truncate">
                                    00020126580014BR.GOV.BCB.PIX0136portfy-demo-checkout-<?= $plano->getId() ?>5204000053039865802BR
                                </code>
                            </div>
                            <form action="checkout.php" method="POST">
                                <input type="hidden" name="plano_id" value="<?= $plano->getId() ?>">
                                <input type="hidden" name="metodo" value="pix">
                                <button type="submit" class="btn btn-success w-100 rounded-pill py-2 fw-semibold">
                                    Simular Confirmação do PIX
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Coluna Direita: Resumo do Pedido -->
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm rounded-4 p-4">
                    <h3 class="h6 fw-bold text-uppercase text-muted mb-3">Resumo da Assinatura</h3>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-bold"><?= htmlspecialchars($plano->getNome()) ?></span>
                        <span class="fw-bold">R$ <?= number_format($plano->getPreco(), 2, ',', '.') ?>/mês</span>
                    </div>
                    <p class="small text-muted mb-3"><?= htmlspecialchars($plano->getDescricao() ?? '') ?></p>
                    <hr>
                    <div class="d-flex justify-content-between align-items-center fw-bold fs-5">
                        <span>Total Hoje</span>
                        <span class="text-info">R$ <?= number_format($plano->getPreco(), 2, ',', '.') ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Máscaras simples para validação visual no front-end
        document.getElementById('numero_cartao').addEventListener('input', function (e) {
            let v = e.target.value.replace(/\D/g, '').substring(0, 16);
            e.target.value = v.replace(/(\d{4})(?=\d)/g, '$1 ');
        });

        document.getElementById('validade').addEventListener('input', function (e) {
            let v = e.target.value.replace(/\D/g, '').substring(0, 4);
            if (v.length >= 3) {
                v = v.substring(0, 2) + '/' + v.substring(2);
            }
            e.target.value = v;
        });
    </script>
</body>
</html>