<?php
session_start();

require_once dirname(__DIR__) . '/Model/Usuario.php';
require_once dirname(__DIR__) . '/Model/Plano.php';
require_once dirname(__DIR__) . '/Model/Projeto.php';
require_once dirname(__DIR__) . '/DAO/Conexao.php';
require_once dirname(__DIR__) . '/DAO/Consultar.php';

use gerador_portfolio\Projeto\DAO\Consultar;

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

$planoAtual     = $daoConsultar->consultarPlanoPorId($usuarioLogado->getPlanoId());
$projetos       = $daoConsultar->listarProjetosPorUsuario($usuarioId);
$totalProjetos  = count($projetos);
$limiteProjetos = $planoAtual ? $planoAtual->getLimiteProjetos() : 3;
$atingiuLimite  = $totalProjetos >= $limiteProjetos;

$flashSucesso = $_SESSION['flash_sucesso'] ?? null;
$flashErro    = $_SESSION['flash_erro'] ?? null;
unset($_SESSION['flash_sucesso'], $_SESSION['flash_erro']);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meus Projetos — portFY.io</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="bg-light">
    <div class="d-flex min-vh-100">
        <!-- Sidebar -->
        <aside class="dashboard-sidebar bg-white border-end p-3 d-flex flex-column" style="width: 260px;">
            <a href="dashboard.php" class="text-decoration-none fw-bold fs-4 text-dark mb-4 px-2">
                portFY<span class="text-info">.io</span>
            </a>

            <ul class="nav nav-pills flex-column gap-1 mb-auto">
                <li class="nav-item">
                    <a href="dashboard.php" class="nav-link active bg-dark text-white">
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

        <!-- Conteúdo Principal -->
        <main class="flex-grow-1 p-4 p-md-5">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                <div>
                    <h1 class="h3 fw-bold mb-1">Meus Projetos</h1>
                    <p class="text-muted small mb-0">
                        Olá, <strong><?= htmlspecialchars($usuarioLogado->getNome()) ?></strong> •
                        <span class="badge bg-info-subtle text-dark">
                            <?= htmlspecialchars($planoAtual ? $planoAtual->getNome() : 'Plano Gratuito') ?>:
                            <?= $totalProjetos ?> de <?= $limiteProjetos >= 999 ? '∞' : $limiteProjetos ?> projetos
                        </span>
                    </p>
                </div>

                <?php if ($atingiuLimite): ?>
                    <a href="planos.php" class="btn btn-warning rounded-pill px-4 fw-semibold shadow-sm">
                        <i class="bi bi-arrow-up-circle-fill me-1"></i> Limite Atingido — Fazer Upgrade
                    </a>
                <?php else: ?>
                    <button type="button" class="btn btn-info text-white rounded-pill px-4 fw-semibold shadow-sm"
                            data-bs-toggle="modal" data-bs-target="#modalProjeto" onclick="novoProjetoModal()">
                        <i class="bi bi-plus-lg me-1"></i> Novo Projeto
                    </button>
                <?php endif; ?>
            </div>

            <?php if ($flashSucesso): ?>
                <div class="alert alert-success alert-dismissible fade show small rounded-3">
                    <?= htmlspecialchars($flashSucesso) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($flashErro): ?>
                <div class="alert alert-danger alert-dismissible fade show small rounded-3">
                    <?= htmlspecialchars($flashErro) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($atingiuLimite): ?>
                <div class="alert alert-warning border-0 shadow-sm rounded-4 small d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <i class="bi bi-lock-fill me-1"></i>
                        Você atingiu o limite máximo de <strong><?= $limiteProjetos ?> projeto(s)</strong> do seu plano atual.
                    </div>
                    <a href="planos.php" class="btn btn-sm btn-dark rounded-pill px-3">Ver Planos</a>
                </div>
            <?php endif; ?>

            <!-- Grade de Projetos -->
            <div class="row g-4">
                <?php if (empty($projetos)): ?>
                    <div class="col-12">
                        <div class="card border-0 shadow-sm rounded-4 p-5 text-center">
                            <i class="bi bi-folder-plus display-4 text-muted mb-3"></i>
                            <h3 class="h5 fw-bold">Nenhum projeto cadastrado ainda</h3>
                            <p class="text-muted small mb-4">Adicione seu primeiro trabalho para exibi-lo no seu portfólio público.</p>
                            <div>
                                <button type="button" class="btn btn-info text-white rounded-pill px-4 fw-semibold"
                                        data-bs-toggle="modal" data-bs-target="#modalProjeto" onclick="novoProjetoModal()">
                                    Cadastrar Primeiro Projeto
                                </button>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($projetos as $proj): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="card border-0 shadow-sm rounded-4 h-100 overflow-hidden">
                                <div class="bg-secondary-subtle" style="height: 180px; overflow: hidden;">
                                    <?php if ($proj->getImagem()): ?>
                                        <img src="../assets/uploads/<?= htmlspecialchars($proj->getImagem()) ?>" class="w-100 h-100 object-fit-cover" alt="<?= htmlspecialchars($proj->getTitulo()) ?>">
                                    <?php else: ?>
                                        <div class="w-100 h-100 d-flex align-items-center justify-content-center text-muted">
                                            <i class="bi bi-image fs-1"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="card-body d-flex flex-column p-4">
                                    <h5 class="fw-bold mb-1"><?= htmlspecialchars($proj->getTitulo()) ?></h5>
                                    <?php if ($proj->getTecnologias()): ?>
                                        <div class="small text-info fw-medium mb-2"><?= htmlspecialchars($proj->getTecnologias()) ?></div>
                                    <?php endif; ?>
                                    <p class="text-muted small flex-grow-1 mb-3">
                                        <?= nl2br(htmlspecialchars(mb_strimwidth($proj->getDescricao(), 0, 120, '...'))) ?>
                                    </p>
                                    <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                        <?php if ($proj->getLinkProjeto()): ?>
                                            <a href="<?= htmlspecialchars($proj->getLinkProjeto()) ?>" target="_blank" class="small text-decoration-none fw-semibold">
                                                <i class="bi bi-link-45deg"></i> Acessar
                                            </a>
                                        <?php else: ?>
                                            <span class="small text-muted">Sem link externo</span>
                                        <?php endif; ?>

                                        <div class="d-flex gap-1">
                                            <button type="button" class="btn btn-sm btn-outline-primary"
                                                    data-bs-toggle="modal" data-bs-target="#modalProjeto"
                                                    onclick='editarProjetoModal(<?= json_encode([
                                                        "id"          => $proj->getId(),
                                                        "titulo"      => $proj->getTitulo(),
                                                        "descricao"   => $proj->getDescricao(),
                                                        "tecnologias" => $proj->getTecnologias() ?? "",
                                                        "link"        => $proj->getLinkProjeto() ?? "",
                                                        "imagem"      => $proj->getImagem() ?? ""
                                                    ], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-danger"
                                                    data-bs-toggle="modal" data-bs-target="#modalExcluir"
                                                    onclick="prepararExclusao(<?= $proj->getId() ?>, '<?= htmlspecialchars($proj->getTitulo(), ENT_QUOTES) ?>')">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- MODAL: NOVO / EDITAR PROJETO -->
    <div class="modal fade" id="modalProjeto" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow rounded-4">
                <div class="modal-header border-0 px-4 pt-4">
                    <h5 class="modal-title fw-bold" id="modalProjetoTitulo">Novo Projeto</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="salvar_projeto.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="id" id="proj_id" value="0">
                    <input type="hidden" name="imagem_atual" id="proj_imagem_atual" value="">

                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Título do Projeto *</label>
                            <input type="text" class="form-control bg-light" name="titulo" id="proj_titulo" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Descrição *</label>
                            <textarea class="form-control bg-light" name="descricao" id="proj_descricao" rows="3" required></textarea>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Tecnologias</label>
                                <input type="text" class="form-control bg-light" name="tecnologias" id="proj_tecnologias" placeholder="PHP, MySQL, Bootstrap">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Link do Projeto</label>
                                <input type="url" class="form-control bg-light" name="link_projeto" id="proj_link" placeholder="https://...">
                            </div>
                        </div>
                        <div>
                            <label class="form-label small fw-semibold">Imagem de Capa (JPG, PNG, WEBP — máx. 3MB)</label>
                            <input type="file" class="form-control bg-light" name="imagem" accept=".jpg,.jpeg,.png,.webp">
                        </div>
                    </div>
                    <div class="modal-footer border-0 px-4 pb-4">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-info text-white rounded-pill px-4 fw-semibold">Salvar Projeto</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL: CONFIRMAR EXCLUSÃO -->
    <div class="modal fade" id="modalExcluir" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 shadow rounded-4 text-center p-3">
                <div class="modal-body">
                    <i class="bi bi-trash3 text-danger fs-1 mb-2"></i>
                    <h5 class="h6 fw-bold mb-2">Excluir Projeto?</h5>
                    <p class="small text-muted mb-4">Deseja remover <strong id="del_proj_nome"></strong> permanentemente?</p>
                    <div class="d-flex justify-content-center gap-2">
                        <button type="button" class="btn btn-light rounded-pill px-3 btn-sm" data-bs-dismiss="modal">Cancelar</button>
                        <a href="#" id="btn_excluir_confirmar" class="btn btn-danger rounded-pill px-3 btn-sm">Excluir</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function novoProjetoModal() {
            document.getElementById('modalProjetoTitulo').textContent = 'Novo Projeto';
            document.getElementById('proj_id').value           = 0;
            document.getElementById('proj_imagem_atual').value = '';
            document.getElementById('proj_titulo').value       = '';
            document.getElementById('proj_descricao').value    = '';
            document.getElementById('proj_tecnologias').value  = '';
            document.getElementById('proj_link').value         = '';
        }

        function editarProjetoModal(p) {
            document.getElementById('modalProjetoTitulo').textContent = 'Editar Projeto';
            document.getElementById('proj_id').value           = p.id;
            document.getElementById('proj_imagem_atual').value = p.imagem;
            document.getElementById('proj_titulo').value       = p.titulo;
            document.getElementById('proj_descricao').value    = p.descricao;
            document.getElementById('proj_tecnologias').value  = p.tecnologias;
            document.getElementById('proj_link').value         = p.link;
        }

        function prepararExclusao(id, nome) {
            document.getElementById('del_proj_nome').textContent = nome;
            document.getElementById('btn_excluir_confirmar').href = 'excluir_projeto.php?id=' + id;
        }
    </script>
</body>
</html>