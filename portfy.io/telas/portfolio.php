<?php
require_once dirname(__DIR__) . '/Model/Usuario.php';
require_once dirname(__DIR__) . '/Model/Template.php';
require_once dirname(__DIR__) . '/Model/Projeto.php';
require_once dirname(__DIR__) . '/DAO/Conexao.php';
require_once dirname(__DIR__) . '/DAO/Consultar.php';

use gerador_portfolio\Projeto\DAO\Conexao;
use gerador_portfolio\Projeto\DAO\Consultar;

$usuarioId = (int) ($_GET['u'] ?? $_GET['id'] ?? 0);
if ($usuarioId <= 0) {
    http_response_code(404);
    die("Portfólio não encontrado.");
}

$daoConsultar = new Consultar();
$usuario      = $daoConsultar->consultarUsuarioPorId($usuarioId);

if (!$usuario || $usuario->getStatus() !== 'ativo') {
    http_response_code(404);
    die("Este portfólio não está disponível no momento.");
}

$projetos  = $daoConsultar->listarProjetosPorUsuario($usuarioId);
$templates = $daoConsultar->listarTodosTemplates();

// Identifica a classe CSS correspondente ao template escolhido
$classeTema = 'tema-minimal';
foreach ($templates as $tpl) {
    if ((int) $tpl->getId() === (int) $usuario->getTemplateId()) {
        $classeTema = pathinfo($tpl->getArquivoCss(), PATHINFO_FILENAME) ?: 'tema-minimal';
        break;
    }
}

$conn = Conexao::conectar();

// 1. Identidade visual estendida (fonte, paleta, banner e estilo da galeria)
$stmtVis = $conn->prepare("SELECT fonte_familia, cor_secundaria, cor_fundo, banner_titulo, banner_subtitulo, estilo_galeria FROM usuarios WHERE id = ? LIMIT 1");
$stmtVis->bind_param("i", $usuarioId);
$stmtVis->execute();
$vis = $stmtVis->get_result()->fetch_assoc() ?: [];
$stmtVis->close();

// 2. Atuação & Especialidades cadastradas no Estúdio
$especialidades = [];
$stmtEsp = $conn->prepare("SELECT icone, titulo, descricao FROM portfolio_especialidades WHERE usuario_id = ? ORDER BY ordem ASC, id ASC");
$stmtEsp->bind_param("i", $usuarioId);
$stmtEsp->execute();
$resEsp = $stmtEsp->get_result();
while ($row = $resEsp->fetch_assoc()) {
    $especialidades[] = $row;
}
$stmtEsp->close();

// 3. Trajetória Profissional & Acadêmica
$trajetorias = [];
$stmtTraj = $conn->prepare("SELECT categoria, titulo, instituicao, periodo, descricao, imagem FROM portfolio_trajetoria WHERE usuario_id = ? ORDER BY ordem ASC, id DESC");
$stmtTraj->bind_param("i", $usuarioId);
$stmtTraj->execute();
$resTraj = $stmtTraj->get_result();
while ($row = $resTraj->fetch_assoc()) {
    $trajetorias[] = $row;
}
$stmtTraj->close();

// 4. Galeria de Fotos
$fotosGaleria = [];
$stmtGal = $conn->prepare("SELECT imagem, legenda FROM portfolio_galeria WHERE usuario_id = ? ORDER BY ordem ASC, id DESC");
$stmtGal->bind_param("i", $usuarioId);
$stmtGal->execute();
$resGal = $stmtGal->get_result();
while ($row = $resGal->fetch_assoc()) {
    $fotosGaleria[] = $row;
}
$stmtGal->close();

$conn->close();

$fonteEscolhida  = $vis['fonte_familia'] ?? 'Inter';
$corDestaque     = htmlspecialchars($usuario->getCorPersonalizada() ?: '#00b8c8');
$corTexto        = htmlspecialchars($vis['cor_secundaria'] ?? '#0f172a');
$corFundo        = htmlspecialchars($vis['cor_fundo'] ?? '#ffffff');
$bannerTitulo    = $vis['banner_titulo'] ?? '';
$bannerSubtitulo = $vis['banner_subtitulo'] ?? '';
$estiloGaleria   = $vis['estilo_galeria'] ?? 'posts';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($usuario->getNome()) ?> — Portfólio</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@600;700&family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/portfolio.css?v=<?= time() ?>">

    <style>
        :root {
            --cor-destaque: <?= $corDestaque ?>;
            --cor-texto-custom: <?= $corTexto ?>;
            --cor-fundo-custom: <?= $corFundo ?>;
            --fonte-custom: '<?= htmlspecialchars($fonteEscolhida) ?>', sans-serif;
        }

        body.portfolio-page {
            font-family: var(--fonte-custom);
            background-color: var(--cor-fundo-custom);
            color: var(--cor-texto-custom);
            overflow-wrap: break-word;
            word-wrap: break-word;
        }

        h1, h2, h3, h4, .portfolio-name, .portfolio-brand {
            font-family: var(--fonte-custom);
        }

        .gallery-zoom {
            transition: transform 0.35s ease;
            cursor: pointer;
        }
        .gallery-zoom:hover {
            transform: scale(1.04);
        }
    </style>
</head>
<body class="portfolio-page <?= htmlspecialchars($classeTema) ?>">

    <!-- Navbar de Navegação -->
    <nav class="navbar sticky-top py-3 portfolio-navbar">
        <div class="container">
            <a href="#sobre" class="fw-bold text-decoration-none portfolio-brand">
                <?= htmlspecialchars($usuario->getNome()) ?><span class="accent-dot">.</span>
            </a>
            <div class="d-flex flex-wrap gap-3 gap-md-4 portfolio-nav">
                <a href="#sobre" class="nav-link p-0">Sobre</a>
                <a href="#atuacao" class="nav-link p-0">Atuação</a>
                <?php if (!empty($trajetorias)): ?>
                    <a href="#trajetoria" class="nav-link p-0">Trajetória</a>
                <?php endif; ?>
                <a href="#projetos" class="nav-link p-0">Projetos</a>
                <?php if (!empty($fotosGaleria)): ?>
                    <a href="#galeria" class="nav-link p-0">Galeria</a>
                <?php endif; ?>
                <a href="#contato" class="nav-link p-0">Contato</a>
            </div>
        </div>
    </nav>

    <!-- Banner de Destaque (Opcional) -->
    <?php if ($bannerTitulo !== '' || $bannerSubtitulo !== ''): ?>
        <section class="py-4" style="background: linear-gradient(135deg, var(--cor-destaque), rgba(15, 23, 42, 0.9)); color: #ffffff;">
            <div class="container py-2">
                <?php if ($bannerTitulo !== ''): ?>
                    <h2 class="h3 fw-bold mb-1"><?= htmlspecialchars($bannerTitulo) ?></h2>
                <?php endif; ?>
                <?php if ($bannerSubtitulo !== ''): ?>
                    <p class="mb-0 opacity-90" style="max-width: 680px;"><?= htmlspecialchars($bannerSubtitulo) ?></p>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>

    <!-- Wrapper Principal (Suporta Fluxo Vertical e Split Lateral Fixo) -->
    <div class="portfolio-main-wrapper py-4">

        <!-- Apresentação / Hero -->
        <header id="sobre" class="portfolio-hero py-4">
            <div class="container">
                <div class="row align-items-center g-4 hero-row">
                    <div class="col-md-auto text-center hero-avatar-col">
                        <div class="portfolio-avatar-box mx-auto">
                            <?php if ($usuario->getFotoPerfil()): ?>
                                <img src="../assets/uploads/<?= htmlspecialchars($usuario->getFotoPerfil()) ?>"
                                     alt="<?= htmlspecialchars($usuario->getNome()) ?>">
                            <?php else: ?>
                                <div class="w-100 h-100 d-flex align-items-center justify-content-center fw-bold display-3 text-white"
                                     style="background-color: var(--cor-destaque);">
                                    <?= mb_strtoupper(mb_substr($usuario->getNome(), 0, 1)) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="col hero-info-col">
                        <p class="accent-link fw-semibold mb-1">
                            <?= htmlspecialchars($usuario->getTituloProfissional() ?? 'Profissional & Criador') ?>
                        </p>
                        <h1 class="portfolio-name mb-3"><?= htmlspecialchars($usuario->getNome()) ?></h1>
                        <p class="portfolio-bio mb-4">
                            <?= nl2br(htmlspecialchars($usuario->getBiografia() ?? 'Bem-vindo ao meu portfólio profissional.')) ?>
                        </p>
                        <div class="d-flex flex-wrap gap-2 hero-actions">
                            <a href="#projetos" class="btn btn-portfolio-accent rounded-pill px-4 py-2 fw-semibold">
                                Ver Projetos
                            </a>
                            <a href="mailto:<?= htmlspecialchars($usuario->getEmail()) ?>" class="btn btn-portfolio-outline rounded-pill px-4 py-2 fw-semibold">
                                Entrar em Contato
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Coluna de Conteúdo -->
        <div class="portfolio-content-column">

            <!-- SEÇÃO 1: ATUAÇÃO — ESPECIALIDADES & PROCESSO -->
            <section id="atuacao" class="py-5">
                <div class="container">
                    <span class="small fw-bold text-uppercase accent-link d-block mb-1">Atuação</span>
                    <h2 class="h3 fw-bold mb-4">Especialidades & Processo</h2>

                    <div class="row g-4">
                        <?php if (!empty($especialidades)): ?>
                            <?php foreach ($especialidades as $esp): ?>
                                <div class="col-md-4">
                                    <div class="portfolio-work-card p-4 rounded-4 border h-100">
                                        <i class="bi <?= htmlspecialchars($esp['icone']) ?> fs-3 mb-3 d-inline-block accent-link"></i>
                                        <h3 class="h5 fw-bold mb-2"><?= htmlspecialchars($esp['titulo']) ?></h3>
                                        <p class="small opacity-75 mb-0" style="line-height: 1.65;">
                                            <?= nl2br(htmlspecialchars($esp['descricao'])) ?>
                                        </p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="col-md-4">
                                <div class="portfolio-work-card p-4 rounded-4 border h-100">
                                    <i class="bi bi-layers fs-3 mb-3 d-inline-block accent-link"></i>
                                    <h3 class="h5 fw-bold mb-2">Planejamento & Estratégia</h3>
                                    <p class="small opacity-75 mb-0" style="line-height: 1.65;">
                                        Estruturação clara de objetivos, arquitetura da solução e foco na experiência final.
                                    </p>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="portfolio-work-card p-4 rounded-4 border h-100">
                                    <i class="bi bi-code-square fs-3 mb-3 d-inline-block accent-link"></i>
                                    <h3 class="h5 fw-bold mb-2">Execução & Qualidade</h3>
                                    <p class="small opacity-75 mb-0" style="line-height: 1.65;">
                                        Desenvolvimento responsivo, atenção aos detalhes visuais e entrega otimizada.
                                    </p>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="portfolio-work-card p-4 rounded-4 border h-100">
                                    <i class="bi bi-rocket-takeoff fs-3 mb-3 d-inline-block accent-link"></i>
                                    <h3 class="h5 fw-bold mb-2">Resultados & Evolução</h3>
                                    <p class="small opacity-75 mb-0" style="line-height: 1.65;">
                                        Acompanhamento contínuo e melhorias orientadas a desempenho e conversão.
                                    </p>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </section>

            <!-- SEÇÃO 2: TRAJETÓRIA PROFISSIONAL & ACADÊMICA -->
            <?php if (!empty($trajetorias)): ?>
                <section id="trajetoria" class="py-5">
                    <div class="container">
                        <span class="small fw-bold text-uppercase accent-link d-block mb-1">Experiência</span>
                        <h2 class="h3 fw-bold mb-4">Trajetória Profissional & Acadêmica</h2>

                        <div class="d-flex flex-column gap-3">
                            <?php foreach ($trajetorias as $t): ?>
                                <div class="portfolio-work-card p-4 rounded-4 border d-flex flex-column flex-sm-row align-items-start gap-3">
                                    <?php if (!empty($t['imagem'])): ?>
                                        <img src="../assets/uploads/<?= htmlspecialchars($t['imagem']) ?>"
                                             alt="<?= htmlspecialchars($t['titulo']) ?>"
                                             class="rounded-3 object-fit-cover flex-shrink-0 border"
                                             style="width: 72px; height: 72px;">
                                    <?php endif; ?>

                                    <div class="flex-grow-1">
                                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                                            <h3 class="h5 fw-bold mb-0"><?= htmlspecialchars($t['titulo']) ?></h3>
                                            <span class="badge rounded-pill badge-accent">
                                                <?= $t['categoria'] === 'academica' ? 'Acadêmica' : 'Profissional' ?>
                                            </span>
                                        </div>

                                        <?php if (!empty($t['instituicao']) || !empty($t['periodo'])): ?>
                                            <div class="small fw-semibold accent-link mb-2">
                                                <?= htmlspecialchars(implode(' • ', array_filter([$t['instituicao'], $t['periodo']]))) ?>
                                            </div>
                                        <?php endif; ?>

                                        <p class="small opacity-75 mb-0" style="line-height: 1.65;">
                                            <?= nl2br(htmlspecialchars($t['descricao'])) ?>
                                        </p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </section>
            <?php endif; ?>

            <!-- SEÇÃO 3: VITRINE DE PROJETOS -->
            <section id="projetos" class="py-5">
                <div class="container">
                    <span class="small fw-bold text-uppercase accent-link d-block mb-1">Portfólio</span>
                    <h2 class="h3 fw-bold mb-4">Projetos em Destaque</h2>

                    <?php if (empty($projetos)): ?>
                        <p class="opacity-75">Nenhum projeto publicado ainda.</p>
                    <?php else: ?>
                        <div class="row g-4">
                            <?php foreach ($projetos as $idx => $proj): ?>
                                <div class="col-md-6 col-lg-4 project-col <?= $idx === 0 ? 'project-featured-col' : '' ?>">
                                    <article class="portfolio-work-card rounded-4 border overflow-hidden h-100 d-flex flex-column">
                                        <?php if ($proj->getImagem()): ?>
                                            <div class="project-media-wrapper">
                                                <img src="../assets/uploads/<?= htmlspecialchars($proj->getImagem()) ?>"
                                                     alt="<?= htmlspecialchars($proj->getTitulo()) ?>">
                                            </div>
                                        <?php endif; ?>

                                        <div class="p-4 d-flex flex-column flex-grow-1 project-body-wrapper">
                                            <h3 class="h5 fw-bold mb-1"><?= htmlspecialchars($proj->getTitulo()) ?></h3>

                                            <?php if ($proj->getTecnologias()): ?>
                                                <div class="small accent-link fw-semibold mb-2">
                                                    <?= htmlspecialchars($proj->getTecnologias()) ?>
                                                </div>
                                            <?php endif; ?>

                                            <p class="small opacity-75 flex-grow-1 mb-3" style="line-height: 1.6;">
                                                <?= nl2br(htmlspecialchars($proj->getDescricao())) ?>
                                            </p>

                                            <?php if ($proj->getLinkProjeto()): ?>
                                                <div>
                                                    <a href="<?= htmlspecialchars($proj->getLinkProjeto()) ?>"
                                                       target="_blank"
                                                       rel="noopener noreferrer"
                                                       class="btn btn-sm btn-portfolio-accent rounded-pill px-3 fw-semibold">
                                                        Ver Projeto <i class="bi bi-arrow-up-right ms-1"></i>
                                                    </a>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </article>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <!-- SEÇÃO 4: GALERIA DE FOTOS -->
            <?php if (!empty($fotosGaleria)): ?>
                <section id="galeria" class="py-5">
                    <div class="container">
                        <span class="small fw-bold text-uppercase accent-link d-block mb-1">Registros</span>
                        <h2 class="h3 fw-bold mb-4">Galeria</h2>

                        <?php if ($estiloGaleria === 'grade'): ?>
                            <div class="row g-3">
                                <?php foreach ($fotosGaleria as $foto): ?>
                                    <div class="col-6 col-md-4">
                                        <figure class="mb-0 overflow-hidden rounded-4 border shadow-sm" style="height: 220px;">
                                            <img src="../assets/uploads/<?= htmlspecialchars($foto['imagem']) ?>"
                                                 alt="<?= htmlspecialchars($foto['legenda'] ?? '') ?>"
                                                 class="w-100 h-100 object-fit-cover gallery-zoom"
                                                 onclick="abrirLightbox(this.src, this.alt)">
                                        </figure>
                                        <?php if (!empty($foto['legenda'])): ?>
                                            <p class="small opacity-75 mt-2 mb-0"><?= htmlspecialchars($foto['legenda']) ?></p>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                        <?php elseif ($estiloGaleria === 'carrossel'): ?>
                            <div id="carouselGaleria" class="carousel slide rounded-4 overflow-hidden shadow" data-bs-ride="carousel">
                                <div class="carousel-inner">
                                    <?php foreach ($fotosGaleria as $idx => $foto): ?>
                                        <div class="carousel-item <?= $idx === 0 ? 'active' : '' ?>">
                                            <img src="../assets/uploads/<?= htmlspecialchars($foto['imagem']) ?>"
                                                 class="d-block w-100 object-fit-cover" style="height: 420px;"
                                                 alt="<?= htmlspecialchars($foto['legenda'] ?? '') ?>">
                                            <?php if (!empty($foto['legenda'])): ?>
                                                <div class="carousel-caption d-block rounded-3 px-3 py-2" style="background: rgba(15, 23, 42, 0.75);">
                                                    <p class="mb-0 small"><?= htmlspecialchars($foto['legenda']) ?></p>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php if (count($fotosGaleria) > 1): ?>
                                    <button class="carousel-control-prev" type="button" data-bs-target="#carouselGaleria" data-bs-slide="prev">
                                        <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                                    </button>
                                    <button class="carousel-control-next" type="button" data-bs-target="#carouselGaleria" data-bs-slide="next">
                                        <span class="carousel-control-next-icon" aria-hidden="true"></span>
                                    </button>
                                <?php endif; ?>
                            </div>

                        <?php else: ?>
                            <div class="d-flex flex-column gap-4" style="max-width: 720px;">
                                <?php foreach ($fotosGaleria as $foto): ?>
                                    <article class="portfolio-work-card p-3 rounded-4 border">
                                        <img src="../assets/uploads/<?= htmlspecialchars($foto['imagem']) ?>"
                                             alt="<?= htmlspecialchars($foto['legenda'] ?? '') ?>"
                                             class="w-100 rounded-3 object-fit-cover gallery-zoom"
                                             style="max-height: 460px;"
                                             onclick="abrirLightbox(this.src, this.alt)">
                                        <?php if (!empty($foto['legenda'])): ?>
                                            <p class="small opacity-75 mt-3 mb-0 px-1" style="line-height: 1.6;">
                                                <?= nl2br(htmlspecialchars($foto['legenda'])) ?>
                                            </p>
                                        <?php endif; ?>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </section>
            <?php endif; ?>

        </div>
    </div>

    <!-- Rodapé / Contato -->
    <footer id="contato" class="py-5 border-top border-opacity-10 mt-5">
        <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-3 small">
            <div>
                <strong><?= htmlspecialchars($usuario->getNome()) ?></strong>
                <?php if ($usuario->getEndereco()): ?>
                    • <?= htmlspecialchars($usuario->getEndereco()) ?>
                <?php endif; ?>
            </div>
            <div class="d-flex flex-wrap gap-3 justify-content-center">
                <span><i class="bi bi-envelope me-1 accent-link"></i> <?= htmlspecialchars($usuario->getEmail()) ?></span>
                <?php if ($usuario->getTelefone()): ?>
                    <span><i class="bi bi-telephone me-1 accent-link"></i> <?= htmlspecialchars($usuario->getTelefone()) ?></span>
                <?php endif; ?>
            </div>
            <div class="opacity-50">Criado com portFY.io</div>
        </div>
    </footer>

    <!-- Modal Lightbox -->
    <div class="modal fade" id="modalLightbox" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content bg-transparent border-0 text-center">
                <div class="modal-body p-0 position-relative">
                    <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3 bg-dark p-2 rounded-circle"
                            data-bs-dismiss="modal" aria-label="Fechar"></button>
                    <img id="lightboxImg" src="" alt="" class="img-fluid rounded-4 shadow-lg" style="max-height: 82vh;">
                    <p id="lightboxLegenda" class="text-white small mt-2 mb-0"></p>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function abrirLightbox(src, legenda) {
            document.getElementById('lightboxImg').src = src;
            document.getElementById('lightboxLegenda').textContent = legenda || '';
            new bootstrap.Modal(document.getElementById('modalLightbox')).show();
        }
    </script>
</body>
</html>