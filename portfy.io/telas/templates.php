<?php
session_start();

require_once dirname(__DIR__) . '/Model/Usuario.php';
require_once dirname(__DIR__) . '/Model/Plano.php';
require_once dirname(__DIR__) . '/Model/Template.php';
require_once dirname(__DIR__) . '/Model/Projeto.php';
require_once dirname(__DIR__) . '/DAO/Conexao.php';
require_once dirname(__DIR__) . '/DAO/Consultar.php';
require_once dirname(__DIR__) . '/DAO/Cadastrar.php';
require_once dirname(__DIR__) . '/DAO/Atualizar.php';
require_once dirname(__DIR__) . '/DAO/Excluir.php';

use gerador_portfolio\Projeto\Model\Projeto;
use gerador_portfolio\Projeto\DAO\Conexao;
use gerador_portfolio\Projeto\DAO\Consultar;
use gerador_portfolio\Projeto\DAO\Cadastrar;
use gerador_portfolio\Projeto\DAO\Atualizar;
use gerador_portfolio\Projeto\DAO\Excluir;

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

$planoAtual = $daoConsultar->consultarPlanoPorId($usuarioLogado->getPlanoId());
$templates  = $daoConsultar->listarTodosTemplates();
$projetos   = $daoConsultar->listarProjetosPorUsuario($usuarioId);

$totalProjetos   = count($projetos);
$limiteProjetos  = $planoAtual ? $planoAtual->getLimiteProjetos() : 5;
$limiteTemplates = ($planoAtual && method_exists($planoAtual, 'getLimiteTemplates'))
    ? $planoAtual->getLimiteTemplates()
    : ($usuarioLogado->getPlanoId() === 1 ? 1 : ($usuarioLogado->getPlanoId() === 2 ? 4 : 99));

function uploadImagemEstudio(array $file, int $usuarioId, string $prefixo): ?string
{
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) || $file['size'] > 4 * 1024 * 1024) {
        return null;
    }

    $pasta = dirname(__DIR__) . '/assets/uploads/';
    if (!is_dir($pasta)) {
        mkdir($pasta, 0755, true);
    }

    $nomeArquivo = $prefixo . '_' . $usuarioId . '_' . uniqid('', true) . '.' . $ext;
    if (move_uploaded_file($file['tmp_name'], $pasta . $nomeArquivo)) {
        return $nomeArquivo;
    }

    return null;
}

function carregarDadosEstudio($conn, int $usuarioId): array
{
    $stmtUser = $conn->prepare("SELECT estilo_galeria, cor_secundaria, cor_fundo FROM usuarios WHERE id = ?");
    $stmtUser->bind_param("i", $usuarioId);
    $stmtUser->execute();
    $resUser       = $stmtUser->get_result()->fetch_assoc();
    $estiloGaleria = $resUser['estilo_galeria'] ?? 'posts';
    $corSecundaria = $resUser['cor_secundaria'] ?? '#0f172a';
    $corFundo      = $resUser['cor_fundo'] ?? '#ffffff';
    $stmtUser->close();

    $trajetorias = [];
    $stmtTraj = $conn->prepare("SELECT id, categoria, titulo, instituicao, periodo, descricao, imagem FROM portfolio_trajetoria WHERE usuario_id = ? ORDER BY ordem ASC, id DESC");
    $stmtTraj->bind_param("i", $usuarioId);
    $stmtTraj->execute();
    $resTraj = $stmtTraj->get_result();
    while ($row = $resTraj->fetch_assoc()) {
        $trajetorias[] = $row;
    }
    $stmtTraj->close();

    $galeria = [];
    $stmtGal = $conn->prepare("SELECT id, imagem, legenda FROM portfolio_galeria WHERE usuario_id = ? ORDER BY ordem ASC, id DESC");
    $stmtGal->bind_param("i", $usuarioId);
    $stmtGal->execute();
    $resGal = $stmtGal->get_result();
    while ($row = $resGal->fetch_assoc()) {
        $galeria[] = $row;
    }
    $stmtGal->close();

    return [
        'estilo_galeria' => $estiloGaleria,
        'cor_secundaria' => $corSecundaria,
        'cor_fundo'      => $corFundo,
        'trajetorias'    => $trajetorias,
        'galeria'        => $galeria,
    ];
}

$mensagemSucesso = '';
$mensagemErro    = '';
$abaAtiva        = $_POST['aba_ativa'] ?? 'aba-textos';

$conn = Conexao::conectar();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? 'salvar_geral';

    // 1. ADICIONAR ITEM NA TRAJETÓRIA
    if ($acao === 'add_trajetoria') {
        $abaAtiva    = 'aba-trajetoria';
        $categoria   = ($_POST['categoria'] ?? 'profissional') === 'academica' ? 'academica' : 'profissional';
        $titulo      = trim($_POST['traj_titulo'] ?? '');
        $instituicao = trim($_POST['traj_instituicao'] ?? '');
        $periodo     = trim($_POST['traj_periodo'] ?? '');
        $descricao   = trim($_POST['traj_descricao'] ?? '');
        $imagemTraj  = null;

        if (empty($titulo) || empty($descricao)) {
            $mensagemErro = "Informe pelo menos o título e a descrição da trajetória.";
        } else {
            if (isset($_FILES['traj_imagem']) && $_FILES['traj_imagem']['error'] !== UPLOAD_ERR_NO_FILE) {
                $imagemTraj = uploadImagemEstudio($_FILES['traj_imagem'], $usuarioId, 'traj');
                if ($imagemTraj === null) {
                    $mensagemErro = "Imagem da trajetória inválida. Use JPG, PNG ou WEBP de até 4MB.";
                }
            }

            if (empty($mensagemErro)) {
                $stmt = $conn->prepare("INSERT INTO portfolio_trajetoria (usuario_id, categoria, titulo, instituicao, periodo, descricao, imagem) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $instVal = $instituicao !== '' ? $instituicao : null;
                $perVal  = $periodo !== '' ? $periodo : null;
                $stmt->bind_param("issssss", $usuarioId, $categoria, $titulo, $instVal, $perVal, $descricao, $imagemTraj);
                if ($stmt->execute()) {
                    $mensagemSucesso = "Item adicionado à sua trajetória!";
                } else {
                    $mensagemErro = "Erro ao salvar item de trajetória.";
                }
                $stmt->close();
            }
        }
    }

    // 2. EXCLUIR ITEM DA TRAJETÓRIA
    elseif ($acao === 'del_trajetoria') {
        $abaAtiva = 'aba-trajetoria';
        $trajId   = (int) ($_POST['item_id'] ?? 0);

        $stmtBusca = $conn->prepare("SELECT imagem FROM portfolio_trajetoria WHERE id = ? AND usuario_id = ?");
        $stmtBusca->bind_param("ii", $trajId, $usuarioId);
        $stmtBusca->execute();
        $item = $stmtBusca->get_result()->fetch_assoc();
        $stmtBusca->close();

        if ($item) {
            if (!empty($item['imagem'])) {
                $arq = dirname(__DIR__) . '/assets/uploads/' . $item['imagem'];
                if (file_exists($arq)) {
                    @unlink($arq);
                }
            }
            $stmtDel = $conn->prepare("DELETE FROM portfolio_trajetoria WHERE id = ? AND usuario_id = ?");
            $stmtDel->bind_param("ii", $trajId, $usuarioId);
            $stmtDel->execute();
            $stmtDel->close();
            $mensagemSucesso = "Item de trajetória removido.";
        }
    }

    // 3. ADICIONAR FOTO NA GALERIA
    elseif ($acao === 'add_galeria') {
        $abaAtiva = 'aba-galeria';
        $legenda  = trim($_POST['gal_legenda'] ?? '');
        $imgGal   = isset($_FILES['gal_imagem']) ? uploadImagemEstudio($_FILES['gal_imagem'], $usuarioId, 'gal') : null;

        if (!$imgGal) {
            $mensagemErro = "Selecione uma imagem válida (JPG, PNG ou WEBP até 4MB) para a galeria.";
        } else {
            $legVal = $legenda !== '' ? $legenda : null;
            $stmt = $conn->prepare("INSERT INTO portfolio_galeria (usuario_id, imagem, legenda) VALUES (?, ?, ?)");
            $stmt->bind_param("iss", $usuarioId, $imgGal, $legVal);
            if ($stmt->execute()) {
                $mensagemSucesso = "Foto adicionada à galeria!";
            } else {
                $mensagemErro = "Erro ao adicionar foto na galeria.";
            }
            $stmt->close();
        }
    }

    // 4. EXCLUIR FOTO DA GALERIA
    elseif ($acao === 'del_galeria') {
        $abaAtiva = 'aba-galeria';
        $galId    = (int) ($_POST['item_id'] ?? 0);

        $stmtBusca = $conn->prepare("SELECT imagem FROM portfolio_galeria WHERE id = ? AND usuario_id = ?");
        $stmtBusca->bind_param("ii", $galId, $usuarioId);
        $stmtBusca->execute();
        $item = $stmtBusca->get_result()->fetch_assoc();
        $stmtBusca->close();

        if ($item) {
            if (!empty($item['imagem'])) {
                $arq = dirname(__DIR__) . '/assets/uploads/' . $item['imagem'];
                if (file_exists($arq)) {
                    @unlink($arq);
                }
            }
            $stmtDel = $conn->prepare("DELETE FROM portfolio_galeria WHERE id = ? AND usuario_id = ?");
            $stmtDel->bind_param("ii", $galId, $usuarioId);
            $stmtDel->execute();
            $stmtDel->close();
            $mensagemSucesso = "Foto removida da galeria.";
        }
    }

    // 5. ADICIONAR PROJETO
    elseif ($acao === 'add_projeto') {
        $abaAtiva   = 'aba-projetos';
        $projTitulo = trim($_POST['proj_titulo'] ?? '');
        $projDesc   = trim($_POST['proj_descricao'] ?? '');
        $projTec    = trim($_POST['proj_tecnologias'] ?? '');
        $projLink   = trim($_POST['proj_link'] ?? '');
        $projImagem = null;

        if ($totalProjetos >= $limiteProjetos) {
            $mensagemErro = "Limite de {$limiteProjetos} projeto(s) atingido no seu plano atual. Faça upgrade para adicionar mais.";
        } elseif (empty($projTitulo) || empty($projDesc)) {
            $mensagemErro = "Informe o título e a descrição do projeto.";
        } else {
            if (isset($_FILES['proj_imagem']) && $_FILES['proj_imagem']['error'] !== UPLOAD_ERR_NO_FILE) {
                $projImagem = uploadImagemEstudio($_FILES['proj_imagem'], $usuarioId, 'proj');
                if ($projImagem === null) {
                    $mensagemErro = "Imagem de capa inválida. Utilize JPG, PNG ou WEBP de até 4MB.";
                }
            }

            if (empty($mensagemErro)) {
                $novoProjeto = new Projeto(
                    $usuarioId,
                    $projTitulo,
                    $projDesc,
                    $projImagem,
                    $projLink !== '' ? $projLink : null,
                    $projTec !== '' ? $projTec : null
                );

                $daoCadastrar = new Cadastrar();
                if ($daoCadastrar->cadastrarProjeto($novoProjeto)) {
                    $projetos      = $daoConsultar->listarProjetosPorUsuario($usuarioId);
                    $totalProjetos = count($projetos);
                    $mensagemSucesso = "Projeto adicionado ao portfólio!";
                } else {
                    $mensagemErro = "Erro ao salvar o projeto no banco de dados.";
                }
            }
        }
    }

    // 6. EXCLUIR PROJETO
    elseif ($acao === 'del_projeto') {
        $abaAtiva = 'aba-projetos';
        $projId   = (int) ($_POST['item_id'] ?? 0);

        if ($projId > 0) {
            $daoExcluir = new Excluir();
            if ($daoExcluir->excluirProjeto($projId, $usuarioId)) {
                $projetos      = $daoConsultar->listarProjetosPorUsuario($usuarioId);
                $totalProjetos = count($projetos);
                $mensagemSucesso = "Projeto removido do portfólio.";
            } else {
                $mensagemErro = "Não foi possível remover o projeto.";
            }
        }
    }

    // 7. SALVAR CONFIGURAÇÕES GERAIS (PERFIL, LAYOUT, PALETA DE CORES E FORMATO DA GALERIA)
    elseif ($acao === 'salvar_geral') {
        $templateId    = (int) ($_POST['template_id'] ?? $usuarioLogado->getTemplateId());
        $cor           = trim($_POST['cor_personalizada'] ?? '#00b8c8');
        $corSecundaria = trim($_POST['cor_secundaria'] ?? '#0f172a');
        $corFundo      = trim($_POST['cor_fundo'] ?? '#ffffff');
        $nome          = trim($_POST['nome'] ?? '');
        $titulo        = trim($_POST['titulo_profissional'] ?? '');
        $bio           = trim($_POST['biografia'] ?? '');
        $telefone      = trim($_POST['telefone'] ?? '');
        $endereco      = trim($_POST['endereco'] ?? '');
        $estiloGaleria = $_POST['estilo_galeria'] ?? 'posts';
        $fotoAtual     = $usuarioLogado->getFotoPerfil();

        if (!in_array($estiloGaleria, ['posts', 'grade', 'carrossel'], true)) {
            $estiloGaleria = 'posts';
        }

        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $cor)) $cor = '#00b8c8';
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $corSecundaria)) $corSecundaria = '#0f172a';
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $corFundo)) $corFundo = '#ffffff';

        $templateValido = false;
        foreach ($templates as $idx => $tpl) {
            if ($tpl->getId() === $templateId) {
                if (($idx + 1) <= $limiteTemplates && $usuarioLogado->getPlanoId() >= $tpl->getPlanoMinimoId()) {
                    $templateValido = true;
                }
                break;
            }
        }

        if (empty($nome)) {
            $mensagemErro = "O nome de exibição não pode ficar vazio.";
        } elseif (!$templateValido) {
            $mensagemErro = "Layout não liberado no seu plano atual.";
        } else {
            if (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] !== UPLOAD_ERR_NO_FILE) {
                $novaFoto = uploadImagemEstudio($_FILES['foto_perfil'], $usuarioId, 'avatar');
                if ($novaFoto) {
                    if (!empty($fotoAtual) && file_exists(dirname(__DIR__) . '/assets/uploads/' . $fotoAtual)) {
                        @unlink(dirname(__DIR__) . '/assets/uploads/' . $fotoAtual);
                    }
                    $fotoAtual = $novaFoto;
                } else {
                    $mensagemErro = "Foto de perfil inválida (JPG, PNG ou WEBP até 4MB).";
                }
            }

            if (empty($mensagemErro)) {
                $daoAtualizar = new Atualizar();
                $usuarioLogado->setNome($nome);
                $usuarioLogado->setTituloProfissional($titulo ?: null);
                $usuarioLogado->setBiografia($bio ?: null);
                $usuarioLogado->setTelefone($telefone ?: null);
                $usuarioLogado->setEndereco($endereco ?: null);
                $usuarioLogado->setFotoPerfil($fotoAtual);

                $okPerfil = $daoAtualizar->atualizarPerfilCliente($usuarioLogado);
                $okVisual = $daoAtualizar->atualizarPersonalizacao($usuarioId, $templateId, $cor);

                $stmtEst = $conn->prepare("UPDATE usuarios SET estilo_galeria = ?, cor_secundaria = ?, cor_fundo = ? WHERE id = ?");
                $stmtEst->bind_param("sssi", $estiloGaleria, $corSecundaria, $corFundo, $usuarioId);
                $okGal = $stmtEst->execute();
                $stmtEst->close();

                if ($okPerfil && $okVisual && $okGal) {
                    $usuarioLogado->setTemplateId($templateId);
                    $usuarioLogado->setCorPersonalizada($cor);
                    $_SESSION['usuario_nome'] = $nome;
                    $mensagemSucesso = "Todas as alterações foram salvas com sucesso!";
                } else {
                    $mensagemErro = "Erro ao salvar alterações.";
                }
            }
        }
    }
}

$dadosEstudio  = carregarDadosEstudio($conn, $usuarioId);
$estiloGaleria = $dadosEstudio['estilo_galeria'];
$corSecundaria = $dadosEstudio['cor_secundaria'];
$corFundo      = $dadosEstudio['cor_fundo'];
$trajetorias   = $dadosEstudio['trajetorias'];
$galeria       = $dadosEstudio['galeria'];
$conn->close();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Estúdio Visual — portFY.io</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        .barra-lateral-estudio { transition: all 0.25s ease; }
        .barra-oculta { display: none !important; }

        .layout-card { cursor: pointer; transition: all .2s ease; }
        .layout-card.bloqueado { opacity: .65; cursor: not-allowed; }
        .preview-box {
            border-radius: 16px;
            transition: all .25s ease;
            border: 1px solid #e2e8f0;
            background-color: var(--cor-fundo);
            color: var(--cor-secundaria);
        }

        /* 6 Estruturas de Layout */
        .layout-2, .layout-6 { color: #f8fafc; }
        .layout-3, .layout-6 { font-family: Georgia, serif; }
        .layout-5 { border-left: 8px solid var(--cor-tema); }

        /* Modos de Exibição da Galeria no Preview */
        .galeria-modo-posts { display: flex; flex-direction: column; gap: 1rem; }
        .galeria-modo-posts .galeria-item img { width: 100%; max-height: 280px; object-fit: cover; border-radius: 12px; }

        .galeria-modo-grade { display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.75rem; }
        .galeria-modo-grade .galeria-item img { width: 100%; height: 130px; object-fit: cover; border-radius: 10px; }

        .galeria-modo-carrossel { display: flex; gap: 0.75rem; overflow-x: auto; scroll-snap-type: x mandatory; padding-bottom: 6px; }
        .galeria-modo-carrossel .galeria-item { min-width: 220px; flex: 0 0 auto; scroll-snap-align: start; }
        .galeria-modo-carrossel .galeria-item img { width: 100%; height: 150px; object-fit: cover; border-radius: 10px; }
    </style>
</head>
<body class="bg-light">
    <div class="d-flex min-vh-100">
        <!-- Sidebar de Navegação -->
        <aside id="sidebar-navegacao" class="bg-white border-end p-3 d-flex flex-column barra-lateral-estudio" style="width: 240px; flex-shrink: 0;">
            <a href="../index.php" class="text-decoration-none fw-bold fs-4 text-dark mb-4 px-2">
                portFY<span class="text-info">.io</span>
            </a>
            <ul class="nav nav-pills flex-column gap-1 mb-auto">
                <li class="nav-item"><a href="dashboard.php" class="nav-link text-dark"><i class="bi bi-folder2-open me-2"></i> Meus Projetos</a></li>
                <li class="nav-item"><a href="templates.php" class="nav-link active bg-dark text-white"><i class="bi bi-palette me-2"></i> Estúdio Visual</a></li>
                <li class="nav-item"><a href="configuracoes.php" class="nav-link text-dark"><i class="bi bi-person-gear me-2"></i> Conta & Senha</a></li>
                <li class="nav-item"><a href="planos.php" class="nav-link text-dark"><i class="bi bi-gem me-2"></i> Meu Plano</a></li>
            </ul>
            <div class="border-top pt-3 mt-3 d-grid gap-2">
                <a href="portfolio.php?u=<?= $usuarioId ?>" target="_blank" class="btn btn-info text-white rounded-pill fw-semibold btn-sm">
                    <i class="bi bi-box-arrow-up-right me-1"></i> Ver Portfólio Público
                </a>
                <a href="logout.php" class="btn btn-outline-secondary rounded-pill btn-sm">Sair</a>
            </div>
        </aside>

        <!-- Área Principal -->
        <main class="flex-grow-1 p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h1 class="h4 fw-bold mb-0">Estúdio Visual do Portfólio</h1>
                    <small class="text-muted">
                        Plano atual: <strong><?= htmlspecialchars($planoAtual ? $planoAtual->getNome() : 'Plano Gratuito') ?></strong>
                        • <?= $limiteTemplates >= 99 ? 'Todos os layouts liberados' : $limiteTemplates . ' layout(s)' ?>
                        • <?= $limiteProjetos >= 999 ? 'Projetos ilimitados' : 'Até ' . $limiteProjetos . ' projetos' ?>
                    </small>
                </div>

                <button type="button" id="btn-toggle-barras" class="btn btn-outline-dark btn-sm rounded-pill px-3 fw-semibold">
                    <i class="bi bi-layout-sidebar-inset me-1"></i> Esconder Barras
                </button>
            </div>

            <?php if ($mensagemSucesso): ?>
                <div class="alert alert-success small py-2 rounded-3"><?= htmlspecialchars($mensagemSucesso) ?></div>
            <?php endif; ?>
            <?php if ($mensagemErro): ?>
                <div class="alert alert-danger small py-2 rounded-3"><?= htmlspecialchars($mensagemErro) ?></div>
            <?php endif; ?>

            <div class="row g-4">
                <!-- COLUNA ESQUERDA: ABAS DE CONTROLE -->
                <div id="painel-controles" class="col-lg-5 barra-lateral-estudio">
                    <div class="card border-0 shadow-sm rounded-4 p-3">
                        <ul class="nav nav-tabs nav-fill mb-3" role="tablist">
                            <li class="nav-item">
                                <button class="nav-link <?= $abaAtiva === 'aba-textos' ? 'active' : '' ?> fw-semibold small px-1" data-bs-toggle="tab" data-bs-target="#aba-textos" type="button">Perfil</button>
                            </li>
                            <li class="nav-item">
                                <button class="nav-link <?= $abaAtiva === 'aba-layouts' ? 'active' : '' ?> fw-semibold small px-1" data-bs-toggle="tab" data-bs-target="#aba-layouts" type="button">Layouts</button>
                            </li>
                            <li class="nav-item">
                                <button class="nav-link <?= $abaAtiva === 'aba-projetos' ? 'active' : '' ?> fw-semibold small px-1" data-bs-toggle="tab" data-bs-target="#aba-projetos" type="button">Projetos</button>
                            </li>
                            <li class="nav-item">
                                <button class="nav-link <?= $abaAtiva === 'aba-trajetoria' ? 'active' : '' ?> fw-semibold small px-1" data-bs-toggle="tab" data-bs-target="#aba-trajetoria" type="button">Trajetória</button>
                            </li>
                            <li class="nav-item">
                                <button class="nav-link <?= $abaAtiva === 'aba-galeria' ? 'active' : '' ?> fw-semibold small px-1" data-bs-toggle="tab" data-bs-target="#aba-galeria" type="button">Galeria</button>
                            </li>
                        </ul>

                        <div class="tab-content">
                            <!-- ABA 1: PERFIL (APENAS DADOS DO PERFIL) -->
                            <div class="tab-pane fade <?= $abaAtiva === 'aba-textos' ? 'show active' : '' ?>" id="aba-textos">
                                <form action="templates.php" method="POST" enctype="multipart/form-data" id="form-geral">
                                    <input type="hidden" name="acao" value="salvar_geral">
                                    <input type="hidden" name="aba_ativa" value="aba-textos">

                                    <div class="mb-2">
                                        <label class="form-label small fw-semibold mb-1">Nome de Exibição *</label>
                                        <input type="text" class="form-control form-control-sm bg-light" name="nome" id="input-nome" value="<?= htmlspecialchars($usuarioLogado->getNome()) ?>" required>
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label small fw-semibold mb-1">Título Profissional</label>
                                        <input type="text" class="form-control form-control-sm bg-light" name="titulo_profissional" id="input-titulo" value="<?= htmlspecialchars($usuarioLogado->getTituloProfissional() ?? '') ?>">
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label small fw-semibold mb-1">Biografia</label>
                                        <textarea class="form-control form-control-sm bg-light" name="biografia" id="input-bio" rows="3"><?= htmlspecialchars($usuarioLogado->getBiografia() ?? '') ?></textarea>
                                    </div>
                                    <div class="row g-2 mb-2">
                                        <div class="col-6">
                                            <label class="form-label small fw-semibold mb-1">Telefone</label>
                                            <input type="text" class="form-control form-control-sm bg-light" name="telefone" id="input-telefone" value="<?= htmlspecialchars($usuarioLogado->getTelefone() ?? '') ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small fw-semibold mb-1">Localização</label>
                                            <input type="text" class="form-control form-control-sm bg-light" name="endereco" id="input-endereco" value="<?= htmlspecialchars($usuarioLogado->getEndereco() ?? '') ?>">
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold mb-1">Foto de Perfil</label>
                                        <input type="file" class="form-control form-control-sm bg-light" name="foto_perfil" accept=".jpg,.jpeg,.png,.webp">
                                    </div>

                                    <button type="submit" class="btn btn-info text-white rounded-pill w-100 fw-semibold shadow-sm">
                                        <i class="bi bi-check2-circle me-1"></i> Salvar Perfil
                                    </button>
                                </form>
                            </div>

                            <!-- ABA 2: LAYOUTS + PALETA DE CORES -->
                            <div class="tab-pane fade <?= $abaAtiva === 'aba-layouts' ? 'show active' : '' ?>" id="aba-layouts">
                                <label class="form-label small fw-semibold mb-1">Estrutura do Layout</label>
                                <div class="d-flex flex-column gap-2 mb-3">
                                    <?php foreach ($templates as $idx => $tpl): ?>
                                        <?php
                                            $posicao     = $idx + 1;
                                            $liberado    = ($posicao <= $limiteTemplates) && ($usuarioLogado->getPlanoId() >= $tpl->getPlanoMinimoId());
                                            $selecionado = ($usuarioLogado->getTemplateId() === $tpl->getId());
                                        ?>
                                        <label class="card p-2 border rounded-3 layout-card <?= !$liberado ? 'bloqueado bg-light' : ($selecionado ? 'border-info border-2' : '') ?>">
                                            <div class="d-flex align-items-center justify-content-between">
                                                <div class="d-flex align-items-center gap-2">
                                                    <input type="radio" form="form-geral" class="form-check-input mt-0 radio-layout"
                                                           name="template_id"
                                                           value="<?= $tpl->getId() ?>"
                                                           data-layout-id="<?= $tpl->getId() ?>"
                                                           <?= $selecionado ? 'checked' : '' ?>
                                                           <?= !$liberado ? 'disabled' : '' ?>>
                                                    <div>
                                                        <div class="fw-semibold small"><?= htmlspecialchars($tpl->getNome()) ?></div>
                                                        <div class="text-muted" style="font-size: 0.72rem;">Estrutura #<?= $posicao ?></div>
                                                    </div>
                                                </div>
                                                <?php if ($liberado): ?>
                                                    <span class="badge bg-success-subtle text-success">Liberado</span>
                                                <?php else: ?>
                                                    <a href="planos.php" class="badge bg-warning text-dark text-decoration-none">
                                                        <i class="bi bi-lock-fill"></i> <?= $tpl->getPlanoMinimoId() === 3 ? 'Cachorro Belga' : 'Pro' ?>
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </label>
                                    <?php endforeach; ?>
                                </div>

                                <!-- PALETA DE CORES NO BLOCO DE LAYOUTS -->
                                <div class="border-top pt-3 mb-3">
                                    <label class="form-label small fw-semibold mb-1">Paletas Prontas</label>
                                    <div class="d-flex flex-wrap gap-1 mb-2">
                                        <button type="button" class="btn btn-sm border rounded-pill px-2 py-1 d-flex align-items-center gap-1 btn-paleta"
                                                data-destaque="#00b8c8" data-secundaria="#0f172a" data-fundo="#ffffff" title="Ciano Moderno">
                                            <span class="rounded-circle d-inline-block" style="width:11px;height:11px;background:#00b8c8;"></span>
                                            <span class="rounded-circle d-inline-block" style="width:11px;height:11px;background:#0f172a;"></span>
                                            <span style="font-size:0.72rem;">Ciano</span>
                                        </button>
                                        <button type="button" class="btn btn-sm border rounded-pill px-2 py-1 d-flex align-items-center gap-1 btn-paleta"
                                                data-destaque="#6366f1" data-secundaria="#1e1b4b" data-fundo="#f8fafc" title="Índigo Tech">
                                            <span class="rounded-circle d-inline-block" style="width:11px;height:11px;background:#6366f1;"></span>
                                            <span class="rounded-circle d-inline-block" style="width:11px;height:11px;background:#1e1b4b;"></span>
                                            <span style="font-size:0.72rem;">Índigo</span>
                                        </button>
                                        <button type="button" class="btn btn-sm border rounded-pill px-2 py-1 d-flex align-items-center gap-1 btn-paleta"
                                                data-destaque="#10b981" data-secundaria="#064e3b" data-fundo="#ffffff" title="Esmeralda">
                                            <span class="rounded-circle d-inline-block" style="width:11px;height:11px;background:#10b981;"></span>
                                            <span class="rounded-circle d-inline-block" style="width:11px;height:11px;background:#064e3b;"></span>
                                            <span style="font-size:0.72rem;">Esmeralda</span>
                                        </button>
                                        <button type="button" class="btn btn-sm border rounded-pill px-2 py-1 d-flex align-items-center gap-1 btn-paleta"
                                                data-destaque="#f59e0b" data-secundaria="#1c1917" data-fundo="#f5f2eb" title="Editorial Creme">
                                            <span class="rounded-circle d-inline-block" style="width:11px;height:11px;background:#f59e0b;"></span>
                                            <span class="rounded-circle d-inline-block" style="width:11px;height:11px;background:#1c1917;"></span>
                                            <span style="font-size:0.72rem;">Editorial</span>
                                        </button>
                                        <button type="button" class="btn btn-sm border rounded-pill px-2 py-1 d-flex align-items-center gap-1 btn-paleta"
                                                data-destaque="#38bdf8" data-secundaria="#f8fafc" data-fundo="#0b0f19" title="Dark Dev">
                                            <span class="rounded-circle d-inline-block" style="width:11px;height:11px;background:#38bdf8;"></span>
                                            <span class="rounded-circle d-inline-block" style="width:11px;height:11px;background:#0b0f19;"></span>
                                            <span style="font-size:0.72rem;">Dark</span>
                                        </button>
                                    </div>

                                    <label class="form-label small fw-semibold mb-1">Cores Personalizadas</label>
                                    <div class="row g-2">
                                        <div class="col-4">
                                            <label class="text-muted d-block mb-1" style="font-size:0.7rem;">Destaque</label>
                                            <input type="color" form="form-geral" class="form-control form-control-color w-100" name="cor_personalizada" id="input-cor"
                                                   value="<?= htmlspecialchars($usuarioLogado->getCorPersonalizada()) ?>">
                                        </div>
                                        <div class="col-4">
                                            <label class="text-muted d-block mb-1" style="font-size:0.7rem;">Texto / Sec.</label>
                                            <input type="color" form="form-geral" class="form-control form-control-color w-100" name="cor_secundaria" id="input-cor-secundaria"
                                                   value="<?= htmlspecialchars($corSecundaria) ?>">
                                        </div>
                                        <div class="col-4">
                                            <label class="text-muted d-block mb-1" style="font-size:0.7rem;">Fundo</label>
                                            <input type="color" form="form-geral" class="form-control form-control-color w-100" name="cor_fundo" id="input-cor-fundo"
                                                   value="<?= htmlspecialchars($corFundo) ?>">
                                        </div>
                                    </div>
                                </div>

                                <button type="submit" form="form-geral" class="btn btn-info text-white rounded-pill w-100 fw-semibold shadow-sm">
                                    <i class="bi bi-check2-circle me-1"></i> Aplicar Layout & Paleta
                                </button>
                            </div>

                            <!-- ABA 3: PROJETOS -->
                            <div class="tab-pane fade <?= $abaAtiva === 'aba-projetos' ? 'show active' : '' ?>" id="aba-projetos">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="small fw-semibold">Projetos cadastrados</span>
                                    <span class="badge bg-info-subtle text-dark">
                                        <?= $totalProjetos ?> / <?= $limiteProjetos >= 999 ? '∞' : $limiteProjetos ?>
                                    </span>
                                </div>

                                <?php if ($totalProjetos >= $limiteProjetos): ?>
                                    <div class="alert alert-warning small py-2 rounded-3 mb-3">
                                        Limite de <strong><?= $limiteProjetos ?> projeto(s)</strong> atingido.
                                        <a href="planos.php" class="fw-bold text-dark">Fazer upgrade</a>
                                    </div>
                                <?php else: ?>
                                    <form action="templates.php" method="POST" enctype="multipart/form-data" class="border-bottom pb-3 mb-3">
                                        <input type="hidden" name="acao" value="add_projeto">
                                        <input type="hidden" name="aba_ativa" value="aba-projetos">

                                        <div class="mb-2">
                                            <label class="form-label small fw-semibold mb-1">Título do Projeto *</label>
                                            <input type="text" name="proj_titulo" class="form-control form-control-sm bg-light" placeholder="Ex: App Delivery" required>
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label small fw-semibold mb-1">Descrição *</label>
                                            <textarea name="proj_descricao" class="form-control form-control-sm bg-light" rows="2" placeholder="Resumo do trabalho..." required></textarea>
                                        </div>
                                        <div class="row g-2 mb-2">
                                            <div class="col-6">
                                                <label class="form-label small fw-semibold mb-1">Tecnologias</label>
                                                <input type="text" name="proj_tecnologias" class="form-control form-control-sm bg-light" placeholder="PHP, MySQL">
                                            </div>
                                            <div class="col-6">
                                                <label class="form-label small fw-semibold mb-1">Link</label>
                                                <input type="url" name="proj_link" class="form-control form-control-sm bg-light" placeholder="https://...">
                                            </div>
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label small fw-semibold mb-1">Imagem de Capa (Opcional)</label>
                                            <input type="file" name="proj_imagem" class="form-control form-control-sm bg-light" accept=".jpg,.jpeg,.png,.webp">
                                        </div>
                                        <button type="submit" class="btn btn-dark btn-sm rounded-pill w-100 fw-semibold">
                                            <i class="bi bi-plus-lg me-1"></i> Adicionar Projeto
                                        </button>
                                    </form>
                                <?php endif; ?>

                                <div class="d-flex flex-column gap-2" style="max-height: 220px; overflow-y: auto;">
                                    <?php foreach ($projetos as $p): ?>
                                        <div class="border rounded-3 p-2 bg-light d-flex justify-content-between align-items-center gap-2">
                                            <div class="d-flex align-items-center gap-2 overflow-hidden">
                                                <?php if ($p->getImagem()): ?>
                                                    <img src="../assets/uploads/<?= htmlspecialchars($p->getImagem()) ?>" alt="" class="rounded object-fit-cover" style="width: 38px; height: 38px;">
                                                <?php endif; ?>
                                                <div class="text-truncate">
                                                    <div class="fw-semibold small text-truncate"><?= htmlspecialchars($p->getTitulo()) ?></div>
                                                    <div class="text-muted" style="font-size: 0.72rem;"><?= htmlspecialchars($p->getTecnologias() ?? 'Sem tags') ?></div>
                                                </div>
                                            </div>
                                            <form action="templates.php" method="POST" class="m-0">
                                                <input type="hidden" name="acao" value="del_projeto">
                                                <input type="hidden" name="aba_ativa" value="aba-projetos">
                                                <input type="hidden" name="item_id" value="<?= (int) $p->getId() ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" title="Excluir projeto">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <!-- ABA 4: TRAJETÓRIA -->
                            <div class="tab-pane fade <?= $abaAtiva === 'aba-trajetoria' ? 'show active' : '' ?>" id="aba-trajetoria">
                                <form action="templates.php" method="POST" enctype="multipart/form-data" class="border-bottom pb-3 mb-3">
                                    <input type="hidden" name="acao" value="add_trajetoria">
                                    <input type="hidden" name="aba_ativa" value="aba-trajetoria">

                                    <div class="row g-2 mb-2">
                                        <div class="col-5">
                                            <label class="form-label small fw-semibold mb-1">Tipo</label>
                                            <select name="categoria" class="form-select form-select-sm bg-light">
                                                <option value="profissional">Profissional</option>
                                                <option value="academica">Acadêmica</option>
                                            </select>
                                        </div>
                                        <div class="col-7">
                                            <label class="form-label small fw-semibold mb-1">Período</label>
                                            <input type="text" name="traj_periodo" class="form-control form-control-sm bg-light" placeholder="Ex: 2023 - Atual">
                                        </div>
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label small fw-semibold mb-1">Cargo ou Curso *</label>
                                        <input type="text" name="traj_titulo" class="form-control form-control-sm bg-light" required>
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label small fw-semibold mb-1">Empresa ou Instituição</label>
                                        <input type="text" name="traj_instituicao" class="form-control form-control-sm bg-light">
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label small fw-semibold mb-1">Descrição *</label>
                                        <textarea name="traj_descricao" class="form-control form-control-sm bg-light" rows="2" required></textarea>
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label small fw-semibold mb-1">Imagem / Logo / Certificado (Opcional)</label>
                                        <input type="file" name="traj_imagem" class="form-control form-control-sm bg-light" accept=".jpg,.jpeg,.png,.webp">
                                    </div>
                                    <button type="submit" class="btn btn-dark btn-sm rounded-pill w-100 fw-semibold">
                                        <i class="bi bi-plus-lg me-1"></i> Adicionar na Trajetória
                                    </button>
                                </form>

                                <div class="d-flex flex-column gap-2" style="max-height: 220px; overflow-y: auto;">
                                    <?php foreach ($trajetorias as $t): ?>
                                        <div class="border rounded-3 p-2 bg-light d-flex justify-content-between align-items-center gap-2">
                                            <div class="d-flex align-items-center gap-2 overflow-hidden">
                                                <?php if (!empty($t['imagem'])): ?>
                                                    <img src="../assets/uploads/<?= htmlspecialchars($t['imagem']) ?>" alt="" class="rounded object-fit-cover" style="width: 38px; height: 38px;">
                                                <?php endif; ?>
                                                <div class="text-truncate">
                                                    <div class="fw-semibold small text-truncate"><?= htmlspecialchars($t['titulo']) ?></div>
                                                    <div class="text-muted" style="font-size: 0.72rem;"><?= ucfirst($t['categoria']) ?> • <?= htmlspecialchars($t['periodo'] ?? '') ?></div>
                                                </div>
                                            </div>
                                            <form action="templates.php" method="POST" class="m-0">
                                                <input type="hidden" name="acao" value="del_trajetoria">
                                                <input type="hidden" name="aba_ativa" value="aba-trajetoria">
                                                <input type="hidden" name="item_id" value="<?= (int) $t['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2"><i class="bi bi-trash"></i></button>
                                            </form>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <!-- ABA 5: GALERIA DE FOTOS + FORMATO DE EXIBIÇÃO (EXCLUSIVO AQUI) -->
                            <div class="tab-pane fade <?= $abaAtiva === 'aba-galeria' ? 'show active' : '' ?>" id="aba-galeria">
                                <form action="templates.php" method="POST" enctype="multipart/form-data" class="border-bottom pb-3 mb-3">
                                    <input type="hidden" name="acao" value="add_galeria">
                                    <input type="hidden" name="aba_ativa" value="aba-galeria">

                                    <div class="mb-2">
                                        <label class="form-label small fw-semibold mb-1">Escolher Foto *</label>
                                        <input type="file" name="gal_imagem" class="form-control form-control-sm bg-light" accept=".jpg,.jpeg,.png,.webp" required>
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label small fw-semibold mb-1">Legenda (Opcional)</label>
                                        <input type="text" name="gal_legenda" class="form-control form-control-sm bg-light" placeholder="Descreva esta imagem...">
                                    </div>
                                    <button type="submit" class="btn btn-dark btn-sm rounded-pill w-100 fw-semibold">
                                        <i class="bi bi-upload me-1"></i> Enviar Foto para Galeria
                                    </button>
                                </form>

                                <div class="mb-3">
                                    <label class="form-label small fw-semibold mb-1">Formato de Exibição da Galeria</label>
                                    <div class="d-flex gap-2">
                                        <select form="form-geral" name="estilo_galeria" id="select-estilo-galeria" class="form-select form-select-sm bg-light">
                                            <option value="posts" <?= $estiloGaleria === 'posts' ? 'selected' : '' ?>>Feed / Posts</option>
                                            <option value="grade" <?= $estiloGaleria === 'grade' ? 'selected' : '' ?>>Grade (3 Colunas)</option>
                                            <option value="carrossel" <?= $estiloGaleria === 'carrossel' ? 'selected' : '' ?>>Carrossel Horizontal</option>
                                        </select>
                                        <button type="submit" form="form-geral" class="btn btn-info text-white btn-sm rounded-pill px-3 fw-semibold">Salvar</button>
                                    </div>
                                </div>

                                <div class="row g-2" style="max-height: 220px; overflow-y: auto;">
                                    <?php foreach ($galeria as $g): ?>
                                        <div class="col-4 position-relative">
                                            <img src="../assets/uploads/<?= htmlspecialchars($g['imagem']) ?>" alt="" class="w-100 rounded-3 object-fit-cover" style="height: 75px;">
                                            <form action="templates.php" method="POST" class="position-absolute top-0 end-0 m-1">
                                                <input type="hidden" name="acao" value="del_galeria">
                                                <input type="hidden" name="aba_ativa" value="aba-galeria">
                                                <input type="hidden" name="item_id" value="<?= (int) $g['id'] ?>">
                                                <button type="submit" class="btn btn-danger btn-sm p-0 px-1" style="font-size: 0.7rem;"><i class="bi bi-x-lg"></i></button>
                                            </form>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- COLUNA DIREITA: PREVIEW AO VIVO -->
                <div id="coluna-preview" class="col-lg-7">
                    <div class="card border-0 shadow-sm rounded-4 p-3">
                        <div class="d-flex justify-content-between align-items-center mb-2 px-1">
                            <span class="small fw-semibold text-muted"><i class="bi bi-eye me-1"></i> Pré-visualização ao vivo</span>
                            <span class="badge bg-light text-dark border" id="badge-layout-ativo">Layout #<?= (int) $usuarioLogado->getTemplateId() ?></span>
                        </div>

                        <div id="preview-canvas"
                             class="preview-box p-4 layout-<?= (int) $usuarioLogado->getTemplateId() ?>"
                             style="--cor-tema: <?= htmlspecialchars($usuarioLogado->getCorPersonalizada()) ?>; --cor-secundaria: <?= htmlspecialchars($corSecundaria) ?>; --cor-fundo: <?= htmlspecialchars($corFundo) ?>;">

                            <!-- Cabeçalho -->
                            <div class="d-flex flex-column flex-sm-row align-items-sm-center gap-3 mb-3">
                                <?php if ($usuarioLogado->getFotoPerfil()): ?>
                                    <img src="../assets/uploads/<?= htmlspecialchars($usuarioLogado->getFotoPerfil()) ?>" alt="Avatar" class="rounded-4 object-fit-cover shadow-sm" style="width: 84px; height: 84px;">
                                <?php else: ?>
                                    <div class="rounded-4 d-flex align-items-center justify-content-center fw-bold fs-3 text-white shadow-sm"
                                         id="preview-avatar-fallback"
                                         style="width: 84px; height: 84px; background-color: <?= htmlspecialchars($usuarioLogado->getCorPersonalizada()) ?>;">
                                        <?= mb_strtoupper(mb_substr($usuarioLogado->getNome(), 0, 1)) ?>
                                    </div>
                                <?php endif; ?>

                                <div>
                                    <h2 class="h4 fw-bold mb-1" id="preview-nome"><?= htmlspecialchars($usuarioLogado->getNome()) ?></h2>
                                    <div class="fw-semibold small mb-1" id="preview-titulo" style="color: <?= htmlspecialchars($usuarioLogado->getCorPersonalizada()) ?>;">
                                        <?= htmlspecialchars($usuarioLogado->getTituloProfissional() ?: 'Seu Título Profissional') ?>
                                    </div>
                                    <div class="small opacity-75" id="preview-contato">
                                        <?= htmlspecialchars(implode(' • ', array_filter([$usuarioLogado->getEndereco(), $usuarioLogado->getTelefone()]))) ?>
                                    </div>
                                </div>
                            </div>

                            <p class="small opacity-75 mb-4" id="preview-bio">
                                <?= nl2br(htmlspecialchars($usuarioLogado->getBiografia() ?: 'Sua biografia aparecerá aqui.')) ?>
                            </p>

                            <!-- Preview da Trajetória -->
                            <?php if (!empty($trajetorias)): ?>
                                <h6 class="fw-bold small text-uppercase opacity-75 mb-2">Trajetória</h6>
                                <div class="d-flex flex-column gap-2 mb-4">
                                    <?php foreach ($trajetorias as $t): ?>
                                        <div class="p-3 rounded-3 border d-flex align-items-start gap-3" style="border-color: rgba(148,163,184,.3) !important;">
                                            <?php if (!empty($t['imagem'])): ?>
                                                <img src="../assets/uploads/<?= htmlspecialchars($t['imagem']) ?>" alt="<?= htmlspecialchars($t['titulo']) ?>" class="rounded-3 object-fit-cover flex-shrink-0" style="width: 56px; height: 56px;">
                                            <?php endif; ?>
                                            <div>
                                                <div class="fw-bold small"><?= htmlspecialchars($t['titulo']) ?></div>
                                                <div class="small opacity-75">
                                                    <?= htmlspecialchars(implode(' • ', array_filter([$t['instituicao'], $t['periodo']]))) ?>
                                                </div>
                                                <p class="small opacity-75 mb-0 mt-1"><?= nl2br(htmlspecialchars($t['descricao'])) ?></p>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <!-- Preview dos Projetos -->
                            <?php if (!empty($projetos)): ?>
                                <h6 class="fw-bold small text-uppercase opacity-75 mb-2">Projetos</h6>
                                <div class="row g-3 mb-4">
                                    <?php foreach ($projetos as $proj): ?>
                                        <div class="col-md-6">
                                            <div class="rounded-3 border overflow-hidden h-100 d-flex flex-column" style="border-color: rgba(148,163,184,.3) !important;">
                                                <?php if ($proj->getImagem()): ?>
                                                    <img src="../assets/uploads/<?= htmlspecialchars($proj->getImagem()) ?>"
                                                         alt="<?= htmlspecialchars($proj->getTitulo()) ?>"
                                                         class="w-100 object-fit-cover" style="height: 130px;">
                                                <?php endif; ?>
                                                <div class="p-3 d-flex flex-column flex-grow-1">
                                                    <div class="fw-bold small mb-1"><?= htmlspecialchars($proj->getTitulo()) ?></div>
                                                    <?php if ($proj->getTecnologias()): ?>
                                                        <div class="small fw-semibold mb-1" style="color: var(--cor-tema); font-size: 0.75rem;">
                                                            <?= htmlspecialchars($proj->getTecnologias()) ?>
                                                        </div>
                                                    <?php endif; ?>
                                                    <p class="small opacity-75 mb-2 flex-grow-1">
                                                        <?= nl2br(htmlspecialchars(mb_strimwidth($proj->getDescricao(), 0, 95, '...'))) ?>
                                                    </p>
                                                    <?php if ($proj->getLinkProjeto()): ?>
                                                        <div>
                                                            <a href="<?= htmlspecialchars($proj->getLinkProjeto()) ?>" target="_blank"
                                                               class="badge text-decoration-none" style="background-color: var(--cor-tema);">
                                                                Ver Projeto <i class="bi bi-arrow-up-right"></i>
                                                            </a>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <!-- Preview da Galeria -->
                            <?php if (!empty($galeria)): ?>
                                <h6 class="fw-bold small text-uppercase opacity-75 mb-2">Galeria (<?= ucfirst($estiloGaleria) ?>)</h6>
                                <div id="preview-galeria-container" class="galeria-modo-<?= htmlspecialchars($estiloGaleria) ?>">
                                    <?php foreach ($galeria as $g): ?>
                                        <div class="galeria-item">
                                            <img src="../assets/uploads/<?= htmlspecialchars($g['imagem']) ?>" alt="<?= htmlspecialchars($g['legenda'] ?? '') ?>">
                                            <?php if (!empty($g['legenda'])): ?>
                                                <div class="small opacity-75 mt-1"><?= htmlspecialchars($g['legenda']) ?></div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle para esconder/mostrar as barras laterais
        const btnToggleBarras = document.getElementById('btn-toggle-barras');
        const sidebarNav      = document.getElementById('sidebar-navegacao');
        const painelControles = document.getElementById('painel-controles');
        const colunaPreview   = document.getElementById('coluna-preview');
        let barrasEscondidas  = false;

        if (btnToggleBarras) {
            btnToggleBarras.addEventListener('click', () => {
                barrasEscondidas = !barrasEscondidas;

                sidebarNav.classList.toggle('barra-oculta', barrasEscondidas);
                painelControles.classList.toggle('barra-oculta', barrasEscondidas);

                if (barrasEscondidas) {
                    colunaPreview.classList.replace('col-lg-7', 'col-12');
                    btnToggleBarras.classList.replace('btn-outline-dark', 'btn-dark');
                    btnToggleBarras.innerHTML = '<i class="bi bi-layout-sidebar me-1"></i> Mostrar Barras';
                } else {
                    colunaPreview.classList.replace('col-12', 'col-lg-7');
                    btnToggleBarras.classList.replace('btn-dark', 'btn-outline-dark');
                    btnToggleBarras.innerHTML = '<i class="bi bi-layout-sidebar-inset me-1"></i> Esconder Barras';
                }
            });
        }

        // Atualização ao vivo dos textos
        const inputNome     = document.getElementById('input-nome');
        const inputTitulo   = document.getElementById('input-titulo');
        const inputBio      = document.getElementById('input-bio');
        const inputTelefone = document.getElementById('input-telefone');
        const inputEndereco = document.getElementById('input-endereco');

        inputNome.addEventListener('input', () => {
            document.getElementById('preview-nome').textContent = inputNome.value || 'Seu Nome';
            const av = document.getElementById('preview-avatar-fallback');
            if (av) av.textContent = (inputNome.value || 'U').charAt(0).toUpperCase();
        });
        inputTitulo.addEventListener('input', () => {
            document.getElementById('preview-titulo').textContent = inputTitulo.value || 'Seu Título Profissional';
        });
        inputBio.addEventListener('input', () => {
            document.getElementById('preview-bio').textContent = inputBio.value || '';
        });

        function atualizarContato() {
            const p = [inputEndereco.value.trim(), inputTelefone.value.trim()].filter(Boolean);
            document.getElementById('preview-contato').textContent = p.join(' • ');
        }
        inputTelefone.addEventListener('input', atualizarContato);
        inputEndereco.addEventListener('input', atualizarContato);

        // Paleta de Cores ao vivo (Destaque, Secundária e Fundo)
        const inputCor           = document.getElementById('input-cor');
        const inputCorSecundaria = document.getElementById('input-cor-secundaria');
        const inputCorFundo      = document.getElementById('input-cor-fundo');
        const prevCanvas         = document.getElementById('preview-canvas');

        function aplicarCoresPreview(destaque, secundaria, fundo) {
            prevCanvas.style.setProperty('--cor-tema', destaque);
            prevCanvas.style.setProperty('--cor-secundaria', secundaria);
            prevCanvas.style.setProperty('--cor-fundo', fundo);
            prevCanvas.style.backgroundColor = fundo;
            prevCanvas.style.color = secundaria;

            document.getElementById('preview-titulo').style.color = destaque;
            const av = document.getElementById('preview-avatar-fallback');
            if (av) av.style.backgroundColor = destaque;
        }

        inputCor.addEventListener('input', () => aplicarCoresPreview(inputCor.value, inputCorSecundaria.value, inputCorFundo.value));
        inputCorSecundaria.addEventListener('input', () => aplicarCoresPreview(inputCor.value, inputCorSecundaria.value, inputCorFundo.value));
        inputCorFundo.addEventListener('input', () => aplicarCoresPreview(inputCor.value, inputCorSecundaria.value, inputCorFundo.value));

        document.querySelectorAll('.btn-paleta').forEach(btn => {
            btn.addEventListener('click', () => {
                const d = btn.getAttribute('data-destaque');
                const s = btn.getAttribute('data-secundaria');
                const f = btn.getAttribute('data-fundo');
                inputCor.value = d;
                inputCorSecundaria.value = s;
                inputCorFundo.value = f;
                aplicarCoresPreview(d, s, f);
            });
        });

        // Seleção de Layout
        document.querySelectorAll('.radio-layout').forEach(radio => {
            radio.addEventListener('change', () => {
                const id = radio.getAttribute('data-layout-id');
                prevCanvas.className = 'preview-box p-4 layout-' + id;
                document.getElementById('badge-layout-ativo').textContent = 'Layout #' + id;
            });
        });

        // Modo de exibição da galeria no preview
        const selGal       = document.getElementById('select-estilo-galeria');
        const galContainer = document.getElementById('preview-galeria-container');
        if (selGal && galContainer) {
            selGal.addEventListener('change', () => {
                galContainer.className = 'galeria-modo-' + selGal.value;
            });
        }
    </script>
</body>
</html>