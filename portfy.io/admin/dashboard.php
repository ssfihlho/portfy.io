<?php
session_start();

require_once dirname(__DIR__) . '/Model/Usuario.php';
require_once dirname(__DIR__) . '/Model/Plano.php';
require_once dirname(__DIR__) . '/DAO/Conexao.php';
require_once dirname(__DIR__) . '/DAO/Consultar.php';

use gerador_portfolio\Projeto\DAO\Consultar;

// Proteção estrita: apenas administradores
if (!isset($_SESSION['usuario_id']) || ($_SESSION['usuario_perfil'] ?? '') !== 'admin') {
    header("Location: ../telas/login.php");
    exit;
}

$busca        = trim($_GET['busca'] ?? '');
$filtroPlano  = $_GET['plano'] ?? '';
$filtroStatus = $_GET['status'] ?? '';

$daoConsultar = new Consultar();
$metricas     = $daoConsultar->obterMetricasAdmin();
$usuarios     = $daoConsultar->listarUsuariosAdmin($busca, $filtroPlano, $filtroStatus);
$planos       = $daoConsultar->listarTodosPlanos();

$feedback = $_SESSION['admin_msg'] ?? null;
unset($_SESSION['admin_msg']);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administração — portFY.io</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body class="bg-light">

    <!-- Navbar Admin -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark py-3 shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold" href="dashboard.php">
                portFY<span class="text-info">.io</span> <span class="badge bg-info text-dark ms-2 small">ADMIN</span>
            </a>
            <div class="d-flex align-items-center gap-3">
                <span class="text-light small d-none d-md-inline">
                    <i class="bi bi-shield-lock me-1 text-info"></i> <?= htmlspecialchars($_SESSION['usuario_nome']) ?>
                </span>
                <a href="../telas/logout.php" class="btn btn-outline-light btn-sm rounded-pill px-3">
                    <i class="bi bi-box-arrow-right me-1"></i> Sair
                </a>
            </div>
        </div>
    </nav>

    <div class="container py-5">

        <!-- Cabeçalho -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
            <div>
                <h1 class="h3 fw-bold mb-1">Gestão de Usuários e Planos</h1>
                <p class="text-muted small mb-0">Administre contas, assinaturas, permissões e portfólios publicados</p>
            </div>
            <button type="button" class="btn btn-info text-white rounded-pill px-4 fw-semibold shadow-sm" data-bs-toggle="modal" data-bs-target="#modalNovoUsuario">
                <i class="bi bi-person-plus-fill me-1"></i> Novo Usuário
            </button>
        </div>

        <?php if ($feedback): ?>
            <div class="alert alert-<?= htmlspecialchars($feedback['tipo']) ?> alert-dismissible fade show rounded-3 small" role="alert">
                <?= htmlspecialchars($feedback['texto']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Cards de Métricas -->
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-lg-3">
                <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                    <div class="text-muted small fw-semibold mb-1">Clientes Cadastrados</div>
                    <div class="h3 fw-bold mb-0"><?= $metricas['total_usuarios'] ?></div>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                    <div class="text-muted small fw-semibold mb-1">Assinantes Plano Pro</div>
                    <div class="h3 fw-bold text-info mb-0"><?= $metricas['total_pro'] ?></div>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                    <div class="text-muted small fw-semibold mb-1">Assinantes Avançado</div>
                    <div class="h3 fw-bold text-primary mb-0"><?= $metricas['total_avancado'] ?></div>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                    <div class="text-muted small fw-semibold mb-1">Receita Checkout (Demo)</div>
                    <div class="h3 fw-bold text-success mb-0">R$ <?= number_format($metricas['receita_total'], 2, ',', '.') ?></div>
                </div>
            </div>
        </div>

        <!-- Filtros e Busca -->
        <div class="card border-0 shadow-sm rounded-4 p-3 mb-4">
            <form action="dashboard.php" method="GET" class="row g-2 align-items-center">
                <div class="col-md-5">
                    <input type="text" class="form-control bg-light" name="busca" placeholder="Buscar por nome ou e-mail..." value="<?= htmlspecialchars($busca) ?>">
                </div>
                <div class="col-md-3">
                    <select class="form-select bg-light" name="plano">
                        <option value="">Todos os Planos</option>
                        <?php foreach ($planos as $p): ?>
                            <option value="<?= $p->getId() ?>" <?= (string) $p->getId() === $filtroPlano ? 'selected' : '' ?>>
                                <?= htmlspecialchars($p->getNome()) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select class="form-select bg-light" name="status">
                        <option value="">Todos os Status</option>
                        <option value="ativo" <?= $filtroStatus === 'ativo' ? 'selected' : '' ?>>Ativo</option>
                        <option value="inativo" <?= $filtroStatus === 'inativo' ? 'selected' : '' ?>>Inativo</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-dark w-100">Filtrar</button>
                    <?php if ($busca !== '' || $filtroPlano !== '' || $filtroStatus !== ''): ?>
                        <a href="dashboard.php" class="btn btn-outline-secondary" title="Limpar filtros"><i class="bi bi-x-lg"></i></a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Tabela de Usuários -->
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-uppercase text-muted">
                        <tr>
                            <th class="ps-4">Usuário</th>
                            <th>Plano Atual</th>
                            <th>Projetos</th>
                            <th>Perfil / Login</th>
                            <th>Status</th>
                            <th>Cadastro</th>
                            <th class="text-end pe-4">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        <?php if (empty($usuarios)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">Nenhum usuário encontrado para os filtros informados.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($usuarios as $u): ?>
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-bold text-dark"><?= htmlspecialchars($u['nome']) ?></div>
                                        <div class="text-muted"><?= htmlspecialchars($u['email']) ?></div>
                                    </td>
                                    <td>
                                        <?php
                                            $badgePlano = match ((int) $u['plano_id']) {
                                                3 => 'bg-primary-subtle text-primary',
                                                2 => 'bg-info-subtle text-dark',
                                                default => 'bg-secondary-subtle text-secondary'
                                            };
                                        ?>
                                        <span class="badge rounded-pill <?= $badgePlano ?> px-3 py-1">
                                            <?= htmlspecialchars($u['plano_nome']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="fw-semibold"><?= (int) $u['total_projetos'] ?></span> projeto(s)
                                    </td>
                                    <td>
                                        <span class="badge <?= $u['perfil'] === 'admin' ? 'bg-dark' : 'bg-light text-dark border' ?>">
                                            <?= strtoupper(htmlspecialchars($u['perfil'])) ?>
                                        </span>
                                        <?php if (!empty($u['google_id'])): ?>
                                            <i class="bi bi-google text-danger ms-1" title="Vinculado ao Google"></i>
                                        <?php endif; ?>
                                        <?php if (!empty($u['apple_id'])): ?>
                                            <i class="bi bi-apple text-dark ms-1" title="Vinculado à Apple"></i>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($u['status'] === 'ativo'): ?>
                                            <span class="badge bg-success-subtle text-success">Ativo</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger-subtle text-danger">Inativo</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-muted">
                                        <?= date('d/m/Y', strtotime($u['data_cadastro'])) ?>
                                    </td>
                                    <td class="text-end pe-4">
                                        <div class="d-inline-flex gap-1">
                                            <a href="../telas/portfolio.php?u=<?= (int) $u['id'] ?>" target="_blank" class="btn btn-sm btn-outline-secondary" title="Ver Portfólio Público">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <button type="button" class="btn btn-sm btn-outline-primary" title="Editar Usuário"
                                                    data-bs-toggle="modal" data-bs-target="#modalEditarUsuario"
                                                    onclick='preencherModalEditar(<?= json_encode([
                                                        "id"       => (int) $u["id"],
                                                        "nome"     => $u["nome"],
                                                        "email"    => $u["email"],
                                                        "telefone" => $u["telefone"] ?? "",
                                                        "perfil"   => $u["perfil"],
                                                        "status"   => $u["status"],
                                                        "plano_id" => (int) $u["plano_id"]
                                                    ], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-danger" title="Excluir Usuário"
                                                    data-bs-toggle="modal" data-bs-target="#modalExcluirUsuario"
                                                    onclick="prepararExclusaoAdmin(<?= (int) $u['id'] ?>, '<?= htmlspecialchars($u['nome'], ENT_QUOTES) ?>')">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- MODAL: CADASTRAR NOVO USUÁRIO -->
    <div class="modal fade" id="modalNovoUsuario" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow rounded-4">
                <div class="modal-header border-0 px-4 pt-4">
                    <h5 class="modal-title fw-bold">Cadastrar Novo Usuário</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="salvar_usuario.php" method="POST">
                    <input type="hidden" name="acao" value="cadastrar">
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Nome Completo *</label>
                            <input type="text" class="form-control bg-light" name="nome" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">E-mail *</label>
                            <input type="email" class="form-control bg-light" name="email" required>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Telefone</label>
                                <input type="text" class="form-control bg-light" name="telefone">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Senha Inicial *</label>
                                <input type="password" class="form-control bg-light" name="senha" minlength="6" required>
                            </div>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Perfil de Acesso</label>
                                <select class="form-select bg-light" name="perfil">
                                    <option value="cliente">Cliente</option>
                                    <option value="admin">Administrador</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Plano Inicial</label>
                                <select class="form-select bg-light" name="plano_id">
                                    <?php foreach ($planos as $p): ?>
                                        <option value="<?= $p->getId() ?>"><?= htmlspecialchars($p->getNome()) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 px-4 pb-4">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-info text-white rounded-pill px-4 fw-semibold">Cadastrar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL: EDITAR USUÁRIO -->
    <div class="modal fade" id="modalEditarUsuario" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow rounded-4">
                <div class="modal-header border-0 px-4 pt-4">
                    <h5 class="modal-title fw-bold">Editar Usuário</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="salvar_usuario.php" method="POST">
                    <input type="hidden" name="acao" value="editar">
                    <input type="hidden" name="id" id="edit_id">
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Nome Completo *</label>
                            <input type="text" class="form-control bg-light" name="nome" id="edit_nome" required>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-7">
                                <label class="form-label small fw-semibold">E-mail *</label>
                                <input type="email" class="form-control bg-light" name="email" id="edit_email" required>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label small fw-semibold">Telefone</label>
                                <input type="text" class="form-control bg-light" name="telefone" id="edit_telefone">
                            </div>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Plano</label>
                                <select class="form-select bg-light" name="plano_id" id="edit_plano">
                                    <?php foreach ($planos as $p): ?>
                                        <option value="<?= $p->getId() ?>"><?= htmlspecialchars($p->getNome()) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Perfil</label>
                                <select class="form-select bg-light" name="perfil" id="edit_perfil">
                                    <option value="cliente">Cliente</option>
                                    <option value="admin">Administrador</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Status</label>
                                <select class="form-select bg-light" name="status" id="edit_status">
                                    <option value="ativo">Ativo</option>
                                    <option value="inativo">Inativo</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 px-4 pb-4">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold">Salvar Alterações</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL: EXCLUIR USUÁRIO -->
    <div class="modal fade" id="modalExcluirUsuario" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 shadow rounded-4 text-center p-3">
                <div class="modal-body">
                    <i class="bi bi-exclamation-triangle-fill text-danger fs-1 mb-2"></i>
                    <h5 class="h6 fw-bold mb-2">Excluir Usuário?</h5>
                    <p class="small text-muted mb-4">
                        Tem certeza que deseja excluir <strong id="del_nome"></strong>? Todos os projetos e imagens deste usuário serão apagados.
                    </p>
                    <div class="d-flex justify-content-center gap-2">
                        <button type="button" class="btn btn-light rounded-pill px-3 btn-sm" data-bs-dismiss="modal">Cancelar</button>
                        <a href="#" id="btn_confirmar_exclusao" class="btn btn-danger rounded-pill px-3 btn-sm">Excluir</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function preencherModalEditar(dados) {
            document.getElementById('edit_id').value       = dados.id;
            document.getElementById('edit_nome').value     = dados.nome;
            document.getElementById('edit_email').value    = dados.email;
            document.getElementById('edit_telefone').value = dados.telefone;
            document.getElementById('edit_plano').value    = dados.plano_id;
            document.getElementById('edit_perfil').value   = dados.perfil;
            document.getElementById('edit_status').value   = dados.status;
        }

        function prepararExclusaoAdmin(id, nome) {
            document.getElementById('del_nome').textContent = nome;
            document.getElementById('btn_confirmar_exclusao').href = 'salvar_usuario.php?acao=excluir&id=' + id;
        }
    </script>
</body>
</html>