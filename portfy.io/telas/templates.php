<?php
session_start();

require_once dirname(__DIR__) . '/Model/Usuario.php';
require_once dirname(__DIR__) . '/Model/Template.php';
require_once dirname(__DIR__) . '/DAO/Conexao.php';
require_once dirname(__DIR__) . '/DAO/Consultar.php';
require_once dirname(__DIR__) . '/DAO/Atualizar.php';

use gerador_portfolio\Projeto\DAO\Conexao;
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

$conn = Conexao::conectar();

// Busca configurações visuais estendidas e galeria do usuário
$stmtUser = $conn->prepare("SELECT logo_url, exibir_logo, fonte_familia, cor_secundaria, cor_fundo, banner_img, banner_titulo, banner_subtitulo FROM usuarios WHERE id = ?");
$stmtUser->bind_param("i", $usuarioId);
$stmtUser->execute();
$visual = $stmtUser->get_result()->fetch_assoc() ?: [];
$stmtUser->close();

$stmtGal = $conn->prepare("SELECT id, imagem, legenda FROM portfolio_galeria WHERE usuario_id = ? ORDER BY ordem ASC, id DESC");
$stmtGal->bind_param("i", $usuarioId);
$stmtGal->execute();
$galeria = $stmtGal->get_result()->fetch_all(MYSQLI_ASSOC);
$stmtGal->close();

$mensagemSucesso = '';
$mensagemErro    = '';

// Processamento do formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? 'salvar_visual';

    // Excluir foto da galeria
    if ($acao === 'remover_foto_galeria') {
        $fotoId = (int) ($_POST['foto_id'] ?? 0);
        $stmtDel = $conn->prepare("SELECT imagem FROM portfolio_galeria WHERE id = ? AND usuario_id = ?");
        $stmtDel->bind_param("ii", $fotoId, $usuarioId);
        $stmtDel->execute();
        $row = $stmtDel->get_result()->fetch_assoc();
        $stmtDel->close();

        if ($row) {
            $caminho = dirname(__DIR__) . '/assets/uploads/' . $row['imagem'];
            if (file_exists($caminho)) @unlink($caminho);

            $del = $conn->prepare("DELETE FROM portfolio_galeria WHERE id = ? AND usuario_id = ?");
            $del->bind_param("ii", $fotoId, $usuarioId);
            $del->execute();
            $del->close();
            $mensagemSucesso = "Foto removida da galeria.";
        }
    } else {
        $templateId      = (int) ($_POST['template_id'] ?? 1);
        $corPrincipal    = preg_match('/^#[0-9a-fA-F]{6}$/', $_POST['cor_personalizada'] ?? '') ? $_POST['cor_personalizada'] : '#00b8c8';
        $corSecundaria   = preg_match('/^#[0-9a-fA-F]{6}$/', $_POST['cor_secundaria'] ?? '') ? $_POST['cor_secundaria'] : '#0f172a';
        $corFundo        = preg_match('/^#[0-9a-fA-F]{6}$/', $_POST['cor_fundo'] ?? '') ? $_POST['cor_fundo'] : '#ffffff';
        $fontesPermitidas = ['Inter', 'Plus Jakarta Sans', 'Playfair Display', 'Space Grotesk', 'JetBrains Mono'];
        $fonteFamilia    = in_array($_POST['fonte_familia'] ?? '', $fontesPermitidas, true) ? $_POST['fonte_familia'] : 'Inter';
        $exibirLogo      = isset($_POST['exibir_logo']) ? 1 : 0;
        $bannerTitulo    = trim($_POST['banner_titulo'] ?? '');
        $bannerSubtitulo = trim($_POST['banner_subtitulo'] ?? '');

        // Valida plano do template
        $templateValido = false;
        foreach ($templates as $tpl) {
            if ($tpl->getId() === $templateId && $usuarioLogado->getPlanoId() >= $tpl->getPlanoMinimoId()) {
                $templateValido = true;
                break;
            }
        }

        if (!$templateValido) {
            $mensagemErro = "Este template exige upgrade de plano.";
        } else {
            $pastaUpload = dirname(__DIR__) . '/assets/uploads/';
            if (!is_dir($pastaUpload)) mkdir($pastaUpload, 0755, true);

            $logoAtual   = $visual['logo_url'] ?? null;
            $bannerAtual = $visual['banner_img'] ?? null;

            // Upload da Logo (opcional)
            if (isset($_FILES['logo_arquivo']) && $_FILES['logo_arquivo']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['logo_arquivo']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'svg'], true) && $_FILES['logo_arquivo']['size'] <= 2 * 1024 * 1024) {
                    $novoLogo = 'logo_' . $usuarioId . '_' . uniqid() . '.' . $ext;
                    if (move_uploaded_file($_FILES['logo_arquivo']['tmp_name'], $pastaUpload . $novoLogo)) {
                        if ($logoAtual && file_exists($pastaUpload . $logoAtual)) @unlink($pastaUpload . $logoAtual);
                        $logoAtual = $novoLogo;
                    }
                }
            }

            // Upload do Banner Inicial
            if (isset($_FILES['banner_arquivo']) && $_FILES['banner_arquivo']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['banner_arquivo']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true) && $_FILES['banner_arquivo']['size'] <= 4 * 1024 * 1024) {
                    $novoBanner = 'banner_' . $usuarioId . '_' . uniqid() . '.' . $ext;
                    if (move_uploaded_file($_FILES['banner_arquivo']['tmp_name'], $pastaUpload . $novoBanner)) {
                        if ($bannerAtual && file_exists($pastaUpload . $bannerAtual)) @unlink($pastaUpload . $bannerAtual);
                        $bannerAtual = $novoBanner;
                    }
                }
            }

            // Upload múltiplo para Galeria de Fotos
            if (!empty($_FILES['galeria_fotos']['name'][0])) {
                $totalArquivos = count($_FILES['galeria_fotos']['name']);
                $stmtInsGal = $conn->prepare("INSERT INTO portfolio_galeria (usuario_id, imagem, legenda) VALUES (?, ?, ?)");
                for ($i = 0; $i < $totalArquivos; $i++) {
                    if ($_FILES['galeria_fotos']['error'][$i] === UPLOAD_ERR_OK) {
                        $ext = strtolower(pathinfo($_FILES['galeria_fotos']['name'][$i], PATHINFO_EXTENSION));
                        if (in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true) && $_FILES['galeria_fotos']['size'][$i] <= 3 * 1024 * 1024) {
                            $nomeFoto = 'gal_' . $usuarioId . '_' . uniqid() . '.' . $ext;
                            if (move_uploaded_file($_FILES['galeria_fotos']['tmp_name'][$i], $pastaUpload . $nomeFoto)) {
                                $legendaPadrao = pathinfo($_FILES['galeria_fotos']['name'][$i], PATHINFO_FILENAME);
                                $stmtInsGal->bind_param("iss", $usuarioId, $nomeFoto, $legendaPadrao);
                                $stmtInsGal->execute();
                            }
                        }
                    }
                }
                $stmtInsGal->close();
            }

            // Atualiza tabela usuarios
            $stmtUpd = $conn->prepare("UPDATE usuarios SET template_id = ?, cor_personalizada = ?, cor_secundaria = ?, cor_fundo = ?, fonte_familia = ?, logo_url = ?, exibir_logo = ?, banner_img = ?, banner_titulo = ?, banner_subtitulo = ? WHERE id = ?");
            $stmtUpd->bind_param(
                "isssssisssi",
                $templateId, $corPrincipal, $corSecundaria, $corFundo, $fonteFamilia,
                $logoAtual, $exibirLogo, $bannerAtual, $bannerTitulo, $bannerSubtitulo, $usuarioId
            );

            if ($stmtUpd->execute()) {
                $usuarioLogado->setTemplateId($templateId);
                $usuarioLogado->setCorPersonalizada($corPrincipal);
                $visual = [
                    'logo_url' => $logoAtual, 'exibir_logo' => $exibirLogo, 'fonte_familia' => $fonteFamilia,
                    'cor_secundaria' => $corSecundaria, 'cor_fundo' => $corFundo, 'banner_img' => $bannerAtual,
                    'banner_titulo' => $bannerTitulo, 'banner_subtitulo' => $bannerSubtitulo
                ];
                $mensagemSucesso = "Identidade visual, layout e mídia salvos com sucesso!";
            } else {
                $mensagemErro = "Erro ao salvar alterações.";
            }
            $stmtUpd->close();
        }
    }

    // Recarrega galeria atualizada
    $stmtGal = $conn->prepare("SELECT id, imagem, legenda FROM portfolio_galeria WHERE usuario_id = ? ORDER BY ordem ASC, id DESC");
    $stmtGal->bind_param("i", $usuarioId);
    $stmtGal->execute();
    $galeria = $stmtGal->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmtGal->close();
}

$conn->close();

// Mapeia ID -> classe CSS do template
$mapaClassesTema = [
    1 => 'tema-minimal',
    2 => 'tema-dark',
    3 => 'tema-criativo',
    4 => 'tema-bento',
    5 => 'tema-sidebar',
    6 => 'tema-executivo'
];
$classeTemaAtual = $mapaClassesTema[$usuarioLogado->getTemplateId()] ?? 'tema-minimal';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Estúdio Visual & Templates — portFY.io</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;600&family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@600;700&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/portfolio.css">
    <style>
        body { overflow-x: hidden; background: #f1f5f9; font-family: 'Inter', sans-serif; }
        .studio-wrapper { display: flex; min-height: 100vh; }
        .studio-controls { width: 440px; flex-shrink: 0; background: #fff; border-right: 1px solid #e2e8f0; height: 100vh; overflow-y: auto; }
        .studio-preview-area { flex: 1; background: #e2e8f0; background-image: radial-gradient(#cbd5e1 1px, transparent 1px); background-size: 18px 18px; height: 100vh; overflow-y: auto; padding: 1.5rem; }
        .preview-frame { background: var(--pv-bg, #ffffff); color: var(--pv-sec, #0f172a); font-family: var(--pv-font, 'Inter'), sans-serif; border-radius: 16px; box-shadow: 0 20px 50px rgba(15,23,42,.12); overflow: hidden; transition: all .3s ease; margin: 0 auto; max-width: 100%; }
        .preview-frame.mobile-mode { max-width: 390px; }
        .palette-chip { cursor: pointer; border: 2px solid #e2e8f0; border-radius: 12px; padding: 8px 10px; transition: all .2s; background: #fff; }
        .palette-chip:hover, .palette-chip.active { border-color: #00b8c8; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,.06); }
        .tpl-option { cursor: pointer; border: 2px solid #e2e8f0; border-radius: 12px; padding: 10px; transition: all .2s; }
        .tpl-option.active { border-color: #00b8c8; background: #f0fdfa; }
        @media (max-width: 992px) {
            .studio-wrapper { flex-direction: column; }
            .studio-controls, .studio-preview-area { width: 100%; height: auto; }
        }
    </style>
</head>
<body>

<div class="studio-wrapper">
    <!-- =========================================================
         COLUNA ESQUERDA: PAINEL DE CONTROLE UX
    ========================================================== -->
    <aside class="studio-controls p-4">
        <div class="d-flex align-items-center justify-content-between mb-3 pb-3 border-bottom">
            <div class="d-flex align-items-center gap-2">
                <a href="dashboard.php" class="btn btn-sm btn-light border rounded-circle" title="Voltar ao Painel">
                    <i class="bi bi-arrow-left"></i>
                </a>
                <div>
                    <h1 class="h6 fw-bold mb-0">Estúdio de Design</h1>
                    <span class="small text-muted">Alterações refletidas ao vivo</span>
                </div>
            </div>
            <a href="portfolio.php?u=<?= $usuarioId ?>" target="_blank" class="btn btn-sm btn-outline-dark rounded-pill px-3">
                <i class="bi bi-box-arrow-up-right me-1"></i> Abrir Público
            </a>
        </div>

        <?php if ($mensagemSucesso): ?>
            <div class="alert alert-success py-2 small rounded-3"><?= htmlspecialchars($mensagemSucesso) ?></div>
        <?php endif; ?>
        <?php if ($mensagemErro): ?>
            <div class="alert alert-danger py-2 small rounded-3"><?= htmlspecialchars($mensagemErro) ?></div>
        <?php endif; ?>

        <form action="templates.php" method="POST" enctype="multipart/form-data" id="formStudio">
            <input type="hidden" name="acao" value="salvar_visual">

            <!-- SEÇÃO 1: LAYOUT / TEMPLATES -->
            <div class="mb-4">
                <label class="form-label small fw-bold text-uppercase text-muted mb-2">1. Estrutura de Layout</label>
                <div class="row g-2">
                    <?php foreach ($templates as $tpl): ?>
                        <?php
                            $liberado = $usuarioLogado->getPlanoId() >= $tpl->getPlanoMinimoId();
                            $ativo    = $usuarioLogado->getTemplateId() === $tpl->getId();
                            $classeCss = $mapaClassesTema[$tpl->getId()] ?? 'tema-minimal';
                        ?>
                        <div class="col-6">
                            <label class="tpl-option d-block h-100 <?= $ativo ? 'active' : '' ?> <?= !$liberado ? 'opacity-50' : '' ?>"
                                   data-tema-class="<?= $classeCss ?>" data-liberado="<?= $liberado ? '1' : '0' ?>">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <input type="radio" name="template_id" value="<?= $tpl->getId() ?>" class="form-check-input mt-0"
                                           <?= $ativo ? 'checked' : '' ?> <?= !$liberado ? 'disabled' : '' ?>>
                                    <?php if ($tpl->getPlanoMinimoId() > 1): ?>
                                        <span class="badge bg-warning text-dark" style="font-size: 0.65rem;">PRO</span>
                                    <?php else: ?>
                                        <span class="badge bg-success-subtle text-success" style="font-size: 0.65rem;">Grátis</span>
                                    <?php endif; ?>
                                </div>
                                <div class="fw-semibold small text-dark"><?= htmlspecialchars($tpl->getNome()) ?></div>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- SEÇÃO 2: COMBO DE PALETAS + CORES -->
            <div class="mb-4 pt-3 border-top">
                <label class="form-label small fw-bold text-uppercase text-muted mb-2">2. Combo de Paletas de Cores</label>
                <div class="row g-2 mb-3">
                    <?php
                    $combos = [
                        ['nome' => 'Ciano Clean',   'pri' => '#00b8c8', 'sec' => '#0f172a', 'bg' => '#ffffff'],
                        ['nome' => 'Noite Neon',    'pri' => '#38bdf8', 'sec' => '#f8fafc', 'bg' => '#0b0f19'],
                        ['nome' => 'Editorial Areia','pri' => '#d97706', 'sec' => '#1c1917', 'bg' => '#f5f2eb'],
                        ['nome' => 'Índigo SaaS',   'pri' => '#6366f1', 'sec' => '#1e1b4b', 'bg' => '#f8fafc'],
                        ['nome' => 'Esmeralda',     'pri' => '#10b981', 'sec' => '#064e3b', 'bg' => '#f0fdf4'],
                        ['nome' => 'Coral Studio',  'pri' => '#f43f5e', 'sec' => '#18181b', 'bg' => '#fff1f2'],
                    ];
                    foreach ($combos as $c): ?>
                        <div class="col-4">
                            <button type="button" class="palette-chip w-100 text-start"
                                    data-pri="<?= $c['pri'] ?>" data-sec="<?= $c['sec'] ?>" data-bg="<?= $c['bg'] ?>">
                                <div class="d-flex gap-1 mb-1">
                                    <span class="rounded-circle" style="width:14px;height:14px;background:<?= $c['pri'] ?>;"></span>
                                    <span class="rounded-circle" style="width:14px;height:14px;background:<?= $c['sec'] ?>;"></span>
                                    <span class="rounded-circle border" style="width:14px;height:14px;background:<?= $c['bg'] ?>;"></span>
                                </div>
                                <div style="font-size:0.7rem;" class="fw-semibold text-truncate"><?= $c['nome'] ?></div>
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Ajuste fino das 3 cores -->
                <div class="row g-2">
                    <div class="col-4">
                        <label class="small text-muted d-block mb-1" style="font-size:0.72rem;">Destaque</label>
                        <input type="color" class="form-control form-control-color w-100" id="cor_personalizada" name="cor_personalizada"
                               value="<?= htmlspecialchars($usuarioLogado->getCorPersonalizada()) ?>">
                    </div>
                    <div class="col-4">
                        <label class="small text-muted d-block mb-1" style="font-size:0.72rem;">Texto / Títulos</label>
                        <input type="color" class="form-control form-control-color w-100" id="cor_secundaria" name="cor_secundaria"
                               value="<?= htmlspecialchars($visual['cor_secundaria'] ?? '#0f172a') ?>">
                    </div>
                    <div class="col-4">
                        <label class="small text-muted d-block mb-1" style="font-size:0.72rem;">Fundo Página</label>
                        <input type="color" class="form-control form-control-color w-100" id="cor_fundo" name="cor_fundo"
                               value="<?= htmlspecialchars($visual['cor_fundo'] ?? '#ffffff') ?>">
                    </div>
                </div>
            </div>

            <!-- SEÇÃO 3: TIPOGRAFIA -->
            <div class="mb-4 pt-3 border-top">
                <label for="fonte_familia" class="form-label small fw-bold text-uppercase text-muted mb-2">3. Fonte das Letras</label>
                <select class="form-select form-select-sm" id="fonte_familia" name="fonte_familia">
                    <?php
                    $fontes = [
                        'Inter'             => 'Inter — Moderna & Neutra',
                        'Plus Jakarta Sans' => 'Plus Jakarta Sans — Geométrica Tech',
                        'Playfair Display'  => 'Playfair Display — Editorial & Luxo',
                        'Space Grotesk'     => 'Space Grotesk — Criativa & Arrojada',
                        'JetBrains Mono'    => 'JetBrains Mono — Código & Developer'
                    ];
                    $fonteAtual = $visual['fonte_familia'] ?? 'Inter';
                    foreach ($fontes as $val => $rotulo): ?>
                        <option value="<?= $val ?>" <?= $fonteAtual === $val ? 'selected' : '' ?>><?= $rotulo ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- SEÇÃO 4: LOGO JUNTO AO NOME (OPCIONAL) -->
            <div class="mb-4 pt-3 border-top">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <label class="form-label small fw-bold text-uppercase text-muted mb-0">4. Logo no Cabeçalho</label>
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" id="exibir_logo" name="exibir_logo"
                               <?= !empty($visual['exibir_logo']) ? 'checked' : '' ?>>
                        <label class="form-check-label small" for="exibir_logo">Ativar logo</label>
                    </div>
                </div>
                <div id="boxUploadLogo" class="<?= empty($visual['exibir_logo']) ? 'd-none' : '' ?>">
                    <input type="file" class="form-control form-control-sm" id="logo_arquivo" name="logo_arquivo" accept=".png,.jpg,.jpeg,.webp,.svg">
                    <div class="form-text" style="font-size:0.72rem;">Aparece ao lado do seu nome no topo (PNG, SVG ou WEBP).</div>
                </div>
            </div>

            <!-- SEÇÃO 5: BANNER INICIAL -->
            <div class="mb-4 pt-3 border-top">
                <label class="form-label small fw-bold text-uppercase text-muted mb-2">5. Banner de Destaque (Início)</label>
                <input type="file" class="form-control form-control-sm mb-2" id="banner_arquivo" name="banner_arquivo" accept=".png,.jpg,.jpeg,.webp">
                <input type="text" class="form-control form-control-sm mb-2" id="banner_titulo" name="banner_titulo"
                       placeholder="Título sobre o banner (opcional)" value="<?= htmlspecialchars($visual['banner_titulo'] ?? '') ?>">
                <input type="text" class="form-control form-control-sm" id="banner_subtitulo" name="banner_subtitulo"
                       placeholder="Subtítulo / chamada curta (opcional)" value="<?= htmlspecialchars($visual['banner_subtitulo'] ?? '') ?>">
            </div>

            <!-- SEÇÃO 6: GALERIA DE FOTOS -->
            <div class="mb-4 pt-3 border-top">
                <label class="form-label small fw-bold text-uppercase text-muted mb-2">6. Galeria de Fotos & Bastidores</label>
                <input type="file" class="form-control form-control-sm mb-2" id="galeria_fotos" name="galeria_fotos[]" multiple accept=".png,.jpg,.jpeg,.webp">
                <div class="form-text mb-2" style="font-size:0.72rem;">Selecione uma ou mais imagens para exibir na seção de galeria.</div>

                <?php if (!empty($galeria)): ?>
                    <div class="d-flex flex-wrap gap-2 mt-2">
                        <?php foreach ($galeria as $foto): ?>
                            <div class="position-relative border rounded-2 overflow-hidden" style="width:64px; height:64px;">
                                <img src="../assets/uploads/<?= htmlspecialchars($foto['imagem']) ?>" class="w-100 h-100 object-fit-cover" alt="">
                                <button type="button" class="btn btn-danger btn-sm p-0 position-absolute top-0 end-0 d-flex align-items-center justify-content-center"
                                        style="width:20px;height:20px;font-size:0.65rem;"
                                        onclick="removerFotoGaleria(<?= (int)$foto['id'] ?>)" title="Excluir foto">
                                    <i class="bi bi-x"></i>
                                </button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="sticky-bottom bg-white pt-3 pb-2 border-top d-grid">
                <button type="submit" class="btn btn-info text-white rounded-pill fw-semibold py-2 shadow-sm">
                    <i class="bi bi-check2-circle me-1"></i> Publicar Alterações no Portfólio
                </button>
            </div>
        </form>

        <!-- Form oculto para exclusão rápida de foto da galeria -->
        <form id="formRemoverFoto" action="templates.php" method="POST" class="d-none">
            <input type="hidden" name="acao" value="remover_foto_galeria">
            <input type="hidden" name="foto_id" id="inputFotoIdRemover">
        </form>
    </aside>

    <!-- =========================================================
         COLUNA DIREITA: PREVIEW INTERATIVO EM TEMPO REAL
    ========================================================== -->
    <main class="studio-preview-area">
        <!-- Barra Superior do Preview (Desktop / Mobile) -->
        <div class="d-flex justify-content-between align-items-center mb-3 px-2">
            <span class="badge bg-dark text-white rounded-pill px-3 py-2">
                <i class="bi bi-broadcast text-info me-1"></i> Pré-visualização ao Vivo
            </span>
            <div class="btn-group bg-white rounded-pill p-1 shadow-sm border">
                <button type="button" class="btn btn-sm btn-dark rounded-pill px-3" id="btnPrevDesktop">
                    <i class="bi bi-laptop me-1"></i> Desktop
                </button>
                <button type="button" class="btn btn-sm btn-light rounded-pill px-3" id="btnPrevMobile">
                    <i class="bi bi-phone me-1"></i> Mobile
                </button>
            </div>
        </div>

        <!-- FRAME DO PORTFÓLIO RENDERIZADO AO VIVO -->
        <div id="livePreviewFrame" class="preview-frame portfolio-page <?= $classeTemaAtual ?>"
             style="--cor-destaque: <?= htmlspecialchars($usuarioLogado->getCorPersonalizada()) ?>;
                    --pv-bg: <?= htmlspecialchars($visual['cor_fundo'] ?? '#ffffff') ?>;
                    --pv-sec: <?= htmlspecialchars($visual['cor_secundaria'] ?? '#0f172a') ?>;
                    --pv-font: '<?= htmlspecialchars($fonteAtual) ?>';">

            <!-- Header com Logo Opcional + Nome -->
            <header class="py-3 px-4 border-bottom border-opacity-10">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center gap-2">
                        <img id="pvLogoImg"
                             src="<?= !empty($visual['logo_url']) ? '../assets/uploads/' . htmlspecialchars($visual['logo_url']) : '' ?>"
                             alt="Logo"
                             class="rounded-2 object-fit-contain <?= (empty($visual['exibir_logo']) || empty($visual['logo_url'])) ? 'd-none' : '' ?>"
                             style="height: 36px; width: auto; max-width: 120px;">
                        <span class="fw-bold fs-5"><?= htmlspecialchars($usuarioLogado->getNome()) ?><span style="color: var(--cor-destaque);">.</span></span>
                    </div>
                    <div class="d-flex gap-3 small opacity-75">
                        <span>projetos</span>
                        <span>galeria</span>
                        <span>contato</span>
                    </div>
                </div>
            </header>

            <!-- Banner Inicial (Aparece se houver imagem ou título) -->
            <div id="pvBannerBox" class="position-relative overflow-hidden <?= (empty($visual['banner_img']) && empty($visual['banner_titulo'])) ? 'd-none' : '' ?>"
                 style="min-height: 210px; background: linear-gradient(135deg, var(--pv-sec), var(--cor-destaque));">
                <img id="pvBannerImg"
                     src="<?= !empty($visual['banner_img']) ? '../assets/uploads/' . htmlspecialchars($visual['banner_img']) : '' ?>"
                     class="w-100 h-100 object-fit-cover position-absolute top-0 start-0 <?= empty($visual['banner_img']) ? 'd-none' : '' ?>"
                     style="opacity: 0.45;" alt="Banner">
                <div class="position-relative p-4 p-md-5 text-white d-flex flex-column justify-content-center" style="min-height: 210px;">
                    <h2 id="pvBannerTitulo" class="h3 fw-bold mb-1"><?= htmlspecialchars($visual['banner_titulo'] ?? '') ?></h2>
                    <p id="pvBannerSub" class="small mb-0 opacity-90"><?= htmlspecialchars($visual['banner_subtitulo'] ?? '') ?></p>
                </div>
            </div>

            <!-- Hero do Perfil -->
            <section id="sobre" class="p-4 p-md-5">
                <div class="row align-items-center gy-3">
                    <div class="col-md-4 text-center text-md-start">
                        <div class="portfolio-avatar-box mx-auto mx-md-0" style="width:150px; height:160px;">
                            <?php if ($usuarioLogado->getFotoPerfil()): ?>
                                <img src="../assets/uploads/<?= htmlspecialchars($usuarioLogado->getFotoPerfil()) ?>" alt="Foto">
                            <?php else: ?>
                                <div class="w-100 h-100 bg-secondary-subtle d-flex align-items-center justify-content-center">
                                    <i class="bi bi-person fs-1 text-muted"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-md-8 text-center text-md-start">
                        <h2 class="h2 fw-bold mb-1"><?= htmlspecialchars($usuarioLogado->getNome()) ?></h2>
                        <p class="fw-semibold mb-2" style="color: var(--cor-destaque);">
                            <?= htmlspecialchars($usuarioLogado->getTituloProfissional() ?: 'Profissional Criativo & Especialista') ?>
                        </p>
                        <p class="small opacity-75 mb-3">
                            <?= htmlspecialchars($usuarioLogado->getBiografia() ?: 'Esta é a pré-visualização em tempo real do seu portfólio. Altere cores, fontes e layouts ao lado.') ?>
                        </p>
                        <span class="btn btn-sm rounded-pill px-4 py-2 text-white fw-semibold" style="background: var(--cor-destaque);">
                            Entrar em contato
                        </span>
                    </div>
                </div>
            </section>

            <!-- Projetos Simulados no Preview -->
            <section id="projetos" class="px-4 pb-4">
                <h3 class="h6 text-uppercase fw-bold opacity-75 mb-3">Projetos em Destaque</h3>
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="portfolio-work-card p-3 rounded-4 border">
                            <div class="rounded-3 bg-secondary-subtle mb-2 d-flex align-items-center justify-content-center" style="height:110px;">
                                <i class="bi bi-layers fs-3 opacity-50"></i>
                            </div>
                            <span class="badge rounded-pill mb-1" style="background: var(--cor-destaque);">UI/UX Design</span>
                            <h4 class="h6 fw-bold mb-1">Projeto Exemplo 01</h4>
                            <p class="small opacity-75 mb-0">Visualização dinâmica adaptada ao template escolhido.</p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="portfolio-work-card p-3 rounded-4 border">
                            <div class="rounded-3 bg-secondary-subtle mb-2 d-flex align-items-center justify-content-center" style="height:110px;">
                                <i class="bi bi-code-square fs-3 opacity-50"></i>
                            </div>
                            <span class="badge rounded-pill mb-1" style="background: var(--cor-destaque);">Desenvolvimento</span>
                            <h4 class="h6 fw-bold mb-1">Projeto Exemplo 02</h4>
                            <p class="small opacity-75 mb-0">Tipografia e paleta aplicadas instantaneamente.</p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Galeria de Fotos no Preview -->
            <section id="pvGaleriaSection" class="px-4 pb-5 <?= empty($galeria) ? 'd-none' : '' ?>">
                <h3 class="h6 text-uppercase fw-bold opacity-75 mb-3">Galeria de Fotos</h3>
                <div class="row g-2" id="pvGaleriaGrid">
                    <?php foreach ($galeria as $foto): ?>
                        <div class="col-4">
                            <img src="../assets/uploads/<?= htmlspecialchars($foto['imagem']) ?>"
                                 class="w-100 rounded-3 object-fit-cover" style="height: 110px;" alt="">
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        </div>
    </main>
</div>

<script>
    const frame       = document.getElementById('livePreviewFrame');
    const corPriInput = document.getElementById('cor_personalizada');
    const corSecInput = document.getElementById('cor_secundaria');
    const corBgInput  = document.getElementById('cor_fundo');
    const fonteSelect = document.getElementById('fonte_familia');

    // 1. Troca de Template em Tempo Real
    document.querySelectorAll('.tpl-option').forEach(opt => {
        opt.addEventListener('click', () => {
            if (opt.getAttribute('data-liberado') !== '1') return;
            document.querySelectorAll('.tpl-option').forEach(o => o.classList.remove('active'));
            opt.classList.add('active');
            opt.querySelector('input[type="radio"]').checked = true;

            const novaClasse = opt.getAttribute('data-tema-class');
            frame.className = 'preview-frame portfolio-page ' + novaClasse;
            if (document.getElementById('btnPrevMobile').classList.contains('btn-dark')) {
                frame.classList.add('mobile-mode');
            }
        });
    });

    // 2. Combos de Paletas de Cores (1 Clique)
    document.querySelectorAll('.palette-chip').forEach(chip => {
        chip.addEventListener('click', () => {
            document.querySelectorAll('.palette-chip').forEach(c => c.classList.remove('active'));
            chip.classList.add('active');

            corPriInput.value = chip.dataset.pri;
            corSecInput.value = chip.dataset.sec;
            corBgInput.value  = chip.dataset.bg;
            atualizarCoresPreview();
        });
    });

    function atualizarCoresPreview() {
        frame.style.setProperty('--cor-destaque', corPriInput.value);
        frame.style.setProperty('--pv-sec', corSecInput.value);
        frame.style.setProperty('--pv-bg', corBgInput.value);
        frame.style.backgroundColor = corBgInput.value;
        frame.style.color = corSecInput.value;
    }

    [corPriInput, corSecInput, corBgInput].forEach(inp => inp.addEventListener('input', atualizarCoresPreview));

    // 3. Fonte das Letras em Tempo Real
    fonteSelect.addEventListener('change', () => {
        frame.style.setProperty('--pv-font', `'${fonteSelect.value}'`);
        frame.style.fontFamily = `'${fonteSelect.value}', sans-serif`;
    });

    // 4. Logo Opcional (Toggle + Preview Instantâneo de Arquivo)
    const chkLogo     = document.getElementById('exibir_logo');
    const boxLogo     = document.getElementById('boxUploadLogo');
    const logoArquivo = document.getElementById('logo_arquivo');
    const pvLogoImg   = document.getElementById('pvLogoImg');

    chkLogo.addEventListener('change', () => {
        boxLogo.classList.toggle('d-none', !chkLogo.checked);
        if (!chkLogo.checked) {
            pvLogoImg.classList.add('d-none');
        } else if (pvLogoImg.getAttribute('src')) {
            pvLogoImg.classList.remove('d-none');
        }
    });

    logoArquivo.addEventListener('change', (e) => {
        const file = e.target.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = ev => {
            pvLogoImg.src = ev.target.result;
            pvLogoImg.classList.remove('d-none');
        };
        reader.readAsDataURL(file);
    });

    // 5. Banner Inicial ao Vivo
    const bannerArquivo = document.getElementById('banner_arquivo');
    const bannerTitulo  = document.getElementById('banner_titulo');
    const bannerSub     = document.getElementById('banner_subtitulo');
    const pvBannerBox   = document.getElementById('pvBannerBox');
    const pvBannerImg   = document.getElementById('pvBannerImg');

    function checarVisibilidadeBanner() {
        const temConteudo = bannerTitulo.value.trim() !== '' || bannerSub.value.trim() !== '' || !pvBannerImg.classList.contains('d-none');
        pvBannerBox.classList.toggle('d-none', !temConteudo);
    }

    bannerTitulo.addEventListener('input', () => {
        document.getElementById('pvBannerTitulo').textContent = bannerTitulo.value;
        checarVisibilidadeBanner();
    });

    bannerSub.addEventListener('input', () => {
        document.getElementById('pvBannerSub').textContent = bannerSub.value;
        checarVisibilidadeBanner();
    });

    bannerArquivo.addEventListener('change', (e) => {
        const file = e.target.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = ev => {
            pvBannerImg.src = ev.target.result;
            pvBannerImg.classList.remove('d-none');
            checarVisibilidadeBanner();
        };
        reader.readAsDataURL(file);
    });

    // 6. Preview de Novas Fotos da Galeria antes mesmo de salvar
    document.getElementById('galeria_fotos').addEventListener('change', (e) => {
        const files = Array.from(e.target.files);
        if (!files.length) return;
        const secGal  = document.getElementById('pvGaleriaSection');
        const gridGal = document.getElementById('pvGaleriaGrid');
        secGal.classList.remove('d-none');

        files.forEach(file => {
            const reader = new FileReader();
            reader.onload = ev => {
                const col = document.createElement('div');
                col.className = 'col-4';
                col.innerHTML = `<img src="${ev.target.result}" class="w-100 rounded-3 object-fit-cover border border-info" style="height:110px;">`;
                gridGal.prepend(col);
            };
            reader.readAsDataURL(file);
        });
    });

    // 7. Alternar Desktop / Mobile no Preview
    const btnDesk = document.getElementById('btnPrevDesktop');
    const btnMob  = document.getElementById('btnPrevMobile');

    btnDesk.addEventListener('click', () => {
        frame.classList.remove('mobile-mode');
        btnDesk.classList.replace('btn-light', 'btn-dark');
        btnMob.classList.replace('btn-dark', 'btn-light');
    });

    btnMob.addEventListener('click', () => {
        frame.classList.add('mobile-mode');
        btnMob.classList.replace('btn-light', 'btn-dark');
        btnDesk.classList.replace('btn-dark', 'btn-light');
    });

    function removerFotoGaleria(id) {
        if (!confirm('Remover esta foto da galeria?')) return;
        document.getElementById('inputFotoIdRemover').value = id;
        document.getElementById('formRemoverFoto').submit();
    }
</script>
</body>
</html>