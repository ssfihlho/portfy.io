<?php
require_once dirname(__DIR__) . '/Model/Usuario.php';
require_once dirname(__DIR__) . '/Model/Template.php';
require_once dirname(__DIR__) . '/Model/Projeto.php';
require_once dirname(__DIR__) . '/DAO/Conexao.php';
require_once dirname(__DIR__) . '/DAO/Consultar.php';

use gerador_portfolio\Projeto\DAO\Conexao;
use gerador_portfolio\Projeto\DAO\Consultar;

$usuarioId = (int) ($_GET['u'] ?? 0);
if ($usuarioId <= 0) {
    die("Portfólio não encontrado.");
}

$daoConsultar = new Consultar();
$usuario      = $daoConsultar->consultarUsuarioPorId($usuarioId);

if (!$usuario || $usuario->getStatus() !== 'ativo') {
    die("Este portfólio não está disponível no momento.");
}

$projetos  = $daoConsultar->listarProjetosPorUsuario($usuarioId);
$templates = $daoConsultar->listarTodosTemplates();

// Identifica a classe CSS correspondente ao template escolhido
$classeTema = 'tema-minimal';
foreach ($templates as $tpl) {
    if ($tpl->getId() === $usuario->getTemplateId()) {
        $classeTema = pathinfo($tpl->getArquivoCss(), PATHINFO_FILENAME);
        break;
    }
}

// Busca identidade visual estendida (logo, fonte, paleta, banner) e galeria de fotos
$conn = Conexao::conectar();

$stmtVis = $conn->prepare("SELECT logo_url, exibir_logo, fonte_familia, cor_secundaria, cor_fundo, banner_img, banner_titulo, banner_subtitulo FROM usuarios WHERE id = ?");
$stmtVis->bind_param("i", $usuarioId);
$stmtVis->execute();
$vis = $stmtVis->get_result()->fetch_assoc() ?: [];
$stmtVis->close();

$stmtGal = $conn->prepare("SELECT imagem, legenda FROM portfolio_galeria WHERE usuario_id = ? ORDER BY ordem ASC, id DESC");
$stmtGal->bind_param("i", $usuarioId);
$stmtGal->execute();
$fotosGaleria = $stmtGal->get_result()->fetch_all(MYSQLI_ASSOC);
$stmtGal->close();

$conn->close();

$fonteEscolhida = $vis['fonte_familia'] ?? 'Inter';
$corDestaque    = htmlspecialchars($usuario->getCorPersonalizada() ?: '#00b8c8');
$corTexto       = htmlspecialchars($vis['cor_secundaria'] ?? '#0f172a');
$corFundo       = htmlspecialchars($vis['cor_fundo'] ?? '#ffffff');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($usuario->getNome()) ?> — Portfólio</title>

    <!-- Google Fonts (todas as fontes disponíveis no Estúdio) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;600&family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@600;700&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- CSS do Portfólio e dos Templates -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/portfolio.css?v=<?= time() ?>">

    <style>
        :root {
            --cor-destaque: <?= $corDestaque ?>;
            --cor-texto-custom: <?= $corTexto ?>;
            --cor-fundo-custom: <?= $corFundo ?>;
            --fonte-custom: '<?= htmlspecialchars($fonteEscolhida) ?>', sans-serif;
        }

        /* Aplica a fonte e a paleta escolhidas pelo usuário */
        body {
            font-family: var(--fonte-custom) !important;
            background-color: var(--cor-fundo-custom) !important;
            color: var(--cor-texto-custom) !important;
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        h1, h2, h3, h4, .portfolio-name, .portfolio-brand {
            font-family: var(--fonte-custom) !important;
        }

        /* Fallbacks dos temas */
        body.tema-minimal { background-color: var(--cor-fundo-custom, #ffffff); color: var(--cor-texto-custom, #1e293b); }
        body.tema-dark    { background-color: var(--cor-fundo-custom, #0b0f19); color: var(--cor-texto-custom, #f1f5f9); }
        body.tema-dark .card { background-color: #131a2a; color: #f1f5f9; border-color: #1e293b; }
        body.tema-criativo { background-color: var(--cor-fundo-custom, #f5f2eb); color: var(--cor-texto-custom, #1c1917); }

        .accent-color { color: var(--cor-destaque) !important; }
        .btn-accent { background-color: var(--cor-destaque); border-color: var(--cor-destaque); color: #fff; }
        .btn-accent:hover { opacity: 0.9; color: #fff; }

        .gallery-zoom {
            transition: transform 0.35s ease;
            cursor: pointer;
        }
        .gallery-zoom:hover {
            transform: scale(1.05);
        }
    </style>
</head>
<body class="portfolio-page <?= htmlspecialchars($classeTema) ?>">

    <!-- Navbar Pública -->
    <nav class="navbar py-4 border-bottom border-opacity-10">
        <div class="container">
            <span class="fw-bold fs-4 d-inline-flex align-items-center gap-2 portfolio-brand">
                <?php if (!empty($vis['exibir_logo']) && !empty($vis['logo_url'])): ?>
                    <img src="../assets/uploads/<?= htmlspecialchars($vis['logo_url']) ?>"
                         alt="Logo" style="height: 38px; width: auto; max-width: 140px;"
                         class="rounded-2 object-fit-contain">
                <?php endif; ?>
                <span><?= htmlspecialchars($usuario->getNome()) ?><span class="accent-color">.</span></span>
            </span>
            <div class="d-flex gap-4 small fw-medium">
                <a href="#sobre" class="text-reset text-decoration-none">Sobre</a>
                <a href="#projetos" class="text-reset text-decoration-none">Projetos</a>
                <?php if (!empty($fotosGaleria)): ?>
                    <a href="#galeria" class="text-reset text-decoration-none">Galeria</a>
                <?php endif; ?>
                <a href="#contato" class="text-reset text-decoration-none">Contato</a>
            </div>
        </div>
    </nav>

    <!-- Banner Inicial (Destaque) -->
    <?php if (!empty($vis['banner_img']) || !empty($vis['banner_titulo'])): ?>
    <section class="position-relative overflow-hidden"
             style="min-height: 280px; background: linear-gradient(135deg, var(--cor-texto-custom), var(--cor-destaque));">
        <?php if (!empty($vis['banner_img'])): ?>
            <img src="../assets/uploads/<?= htmlspecialchars($vis['banner_img']) ?>"
                 class="w-100 h-100 object-fit-cover position-absolute top-0 start-0" style="opacity: 0.42;" alt="Banner">
        <?php endif; ?>
        <div class="container position-relative py-5 text-white d-flex flex-column justify-content-center" style="min-height: 280px;">
            <?php if (!empty($vis['banner_titulo'])): ?>
                <h2 class="display-6 fw-bold mb-2"><?= htmlspecialchars($vis['banner_titulo']) ?></h2>
            <?php endif; ?>
            <?php if (!empty($vis['banner_subtitulo'])): ?>
                <p class="lead mb-0 opacity-90" style="max-width: 640px;"><?= htmlspecialchars($vis['banner_subtitulo']) ?></p>
            <?php endif; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- Apresentação / Hero -->
    <header id="sobre" class="py-5">
        <div class="container py-4">
            <div class="row align-items-center g-5">
                <div class="col-md-4 text-center">
                    <?php if ($usuario->getFotoPerfil()): ?>
                        <img src="../assets/uploads/<?= htmlspecialchars($usuario->getFotoPerfil()) ?>"
                             alt="<?= htmlspecialchars($usuario->getNome()) ?>"
                             class="rounded-4 shadow object-fit-cover portfolio-avatar-box" style="width: 240px; height: 260px;">
                    <?php else: ?>
                        <div class="rounded-4 bg-secondary-subtle d-inline-flex align-items-center justify-content-center"
                             style="width: 240px; height: 260px;">
                            <i class="bi bi-person display-1 text-secondary"></i>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="col-md-8">
                    <p class="accent-color fw-semibold mb-1">
                        <?= htmlspecialchars($usuario->getTituloProfissional() ?? 'Profissional & Criador') ?>
                    </p>
                    <h1 class="display-5 fw-bold mb-3 portfolio-name"><?= htmlspecialchars($usuario->getNome()) ?></h1>
                    <p class="lead opacity-75 mb-4" style="max-width: 620px;">
                        <?= nl2br(htmlspecialchars($usuario->getBiografia() ?? 'Bem-vindo ao meu portfólio profissional.')) ?>
                    </p>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="#projetos" class="btn btn-accent rounded-pill px-4 py-2 fw-semibold">Ver Projetos</a>
                        <a href="mailto:<?= htmlspecialchars($usuario->getEmail()) ?>" class="btn btn-outline-secondary rounded-pill px-4 py-2">Entrar em Contato</a>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Vitrine de Projetos -->
    <section id="projetos" class="py-5">
        <div class="container">
            <h2 class="h3 fw-bold mb-4">Projetos em Destaque</h2>

            <?php if (empty($projetos)): ?>
                <p class="opacity-75">Nenhum projeto publicado ainda.</p>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($projetos as $proj): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="card portfolio-work-card h-100 rounded-4 shadow-sm overflow-hidden">
                                <?php if ($proj->getImagem()): ?>
                                    <img src="../assets/uploads/<?= htmlspecialchars($proj->getImagem()) ?>"
                                         class="card-img-top object-fit-cover" style="height: 210px;"
                                         alt="<?= htmlspecialchars($proj->getTitulo()) ?>">
                                <?php endif; ?>
                                <div class="card-body p-4 d-flex flex-column">
                                    <h3 class="h5 fw-bold mb-1"><?= htmlspecialchars($proj->getTitulo()) ?></h3>
                                    <?php if ($proj->getTecnologias()): ?>
                                        <div class="small accent-color fw-semibold mb-2"><?= htmlspecialchars($proj->getTecnologias()) ?></div>
                                    <?php endif; ?>
                                    <p class="small opacity-75 flex-grow-1 mb-3">
                                        <?= nl2br(htmlspecialchars($proj->getDescricao())) ?>
                                    </p>
                                    <?php if ($proj->getLinkProjeto()): ?>
                                        <a href="<?= htmlspecialchars($proj->getLinkProjeto()) ?>" target="_blank"
                                           class="btn btn-sm btn-accent rounded-pill align-self-start px-3">
                                            Ver Projeto <i class="bi bi-arrow-up-right ms-1"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Galeria de Fotos -->
    <?php if (!empty($fotosGaleria)): ?>
    <section id="galeria" class="py-5">
        <div class="container">
            <h2 class="h3 fw-bold mb-4">Galeria de Fotos</h2>
            <div class="row g-3">
                <?php foreach ($fotosGaleria as $foto): ?>
                    <div class="col-6 col-md-4">
                        <figure class="mb-0 overflow-hidden rounded-4 border shadow-sm" style="height: 220px;">
                            <img src="../assets/uploads/<?= htmlspecialchars($foto['imagem']) ?>"
                                 alt="<?= htmlspecialchars($foto['legenda'] ?? '') ?>"
                                 class="w-100 h-100 object-fit-cover gallery-zoom"
                                 onclick="abrirLightbox(this.src, this.alt)">
                        </figure>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Rodapé / Contato -->
    <footer id="contato" class="py-5 border-top border-opacity-10 mt-5">
        <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-3 small">
            <div>
                <strong><?= htmlspecialchars($usuario->getNome()) ?></strong>
                <?php if ($usuario->getEndereco()): ?>
                    • <?= htmlspecialchars($usuario->getEndereco()) ?>
                <?php endif; ?>
            </div>
            <div class="d-flex gap-3">
                <span><i class="bi bi-envelope me-1 accent-color"></i> <?= htmlspecialchars($usuario->getEmail()) ?></span>
                <?php if ($usuario->getTelefone()): ?>
                    <span><i class="bi bi-telephone me-1 accent-color"></i> <?= htmlspecialchars($usuario->getTelefone()) ?></span>
                <?php endif; ?>
            </div>
            <div class="opacity-50">Criado com portFY.io</div>
        </div>
    </footer>

    <!-- Modal Lightbox para ampliar fotos da galeria -->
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