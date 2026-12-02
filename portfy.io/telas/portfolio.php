<?php
session_start();

require_once dirname(__DIR__) . '/Model/Usuario.php';
require_once dirname(__DIR__) . '/Model/Template.php';
require_once dirname(__DIR__) . '/Model/Projeto.php';
require_once dirname(__DIR__) . '/DAO/Conexao.php';
require_once dirname(__DIR__) . '/DAO/Consultar.php';

use gerador_portfolio\Projeto\DAO\Consultar;

$usuarioId = (int) ($_GET['u'] ?? ($_SESSION['usuario_id'] ?? 0));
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

// Identifica a classe CSS do template escolhido (ou permite testar via ?tema=...)
$mapaTemas = [
    1 => 'tema-minimal',
    2 => 'tema-dark',
    3 => 'tema-criativo',
    4 => 'tema-split',
    5 => 'tema-bento',
    6 => 'tema-executivo'
];

$classeTema = $mapaTemas[$usuario->getTemplateId()] ?? 'tema-minimal';
foreach ($templates as $tpl) {
    if ($tpl->getId() === $usuario->getTemplateId() && $tpl->getArquivoCss()) {
        $classeTema = pathinfo($tpl->getArquivoCss(), PATHINFO_FILENAME);
        break;
    }
}

$ehDono = isset($_SESSION['usuario_id']) && (int) $_SESSION['usuario_id'] === $usuarioId;
$corDestaque = htmlspecialchars($usuario->getCorPersonalizada() ?: '#00b8c8');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($usuario->getNome()) ?> — Portfólio | portFY.io</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- CSS Exclusivo do Portfólio -->
    <link rel="stylesheet" href="../assets/css/portfolio.css">

    <style>
        :root {
            --cor-destaque: <?= $corDestaque ?>;
        }
    </style>
</head>
<body class="portfolio-page <?= htmlspecialchars($classeTema) ?>" data-bs-spy="scroll" data-bs-target="#portfolioNavbar" data-bs-offset="90">

    <!-- BARRA DE PRÉ-VISUALIZAÇÃO DO DONO (Permite testar os 6 layouts na hora) -->
    <?php if ($ehDono): ?>
        <div class="bg-dark text-white py-2 px-3 small d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex flex-wrap align-items-center gap-1">
                <span class="badge bg-info text-dark me-1">Pré-visualização</span>
                <span class="opacity-75 me-1">Testar 6 layouts:</span>
                <button type="button" class="btn btn-xs btn-outline-light py-0 px-2" onclick="mudarLayout('tema-minimal')">1. Minimal</button>
                <button type="button" class="btn btn-xs btn-outline-light py-0 px-2" onclick="mudarLayout('tema-dark')">2. Dark Pro</button>
                <button type="button" class="btn btn-xs btn-outline-light py-0 px-2" onclick="mudarLayout('tema-criativo')">3. Editorial</button>
                <button type="button" class="btn btn-xs btn-outline-light py-0 px-2" onclick="mudarLayout('tema-split')">4. Split Lateral</button>
                <button type="button" class="btn btn-xs btn-outline-light py-0 px-2" onclick="mudarLayout('tema-bento')">5. Bento Grid</button>
                <button type="button" class="btn btn-xs btn-outline-light py-0 px-2" onclick="mudarLayout('tema-executivo')">6. Executivo</button>
            </div>
            <a href="dashboard.php" class="text-white text-decoration-none fw-semibold">
                <i class="bi bi-arrow-left me-1"></i> Voltar ao Painel
            </a>
        </div>
    <?php endif; ?>

    <!-- =================================================================
         NAVBAR FIXA PARA PERCORRER A PÁGINA
    ================================================================== -->
    <nav id="portfolioNavbar" class="navbar navbar-expand-md sticky-top portfolio-navbar py-3">
        <div class="container">
            <a class="navbar-brand portfolio-brand fw-bold" href="#topo">
                <?= htmlspecialchars($usuario->getNome()) ?><span class="accent-dot">.</span>
            </a>

            <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#menuPortfolio" aria-controls="menuPortfolio" aria-expanded="false" aria-label="Alternar navegação">
                <i class="bi bi-list fs-2 text-reset"></i>
            </button>

            <div class="collapse navbar-collapse justify-content-end" id="menuPortfolio">
                <ul class="navbar-nav align-items-md-center gap-md-4 gap-2 pt-3 pt-md-0 portfolio-nav">
                    <li class="nav-item">
                        <a class="nav-link" href="#sobre">Sobre</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#projetos">Projetos</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#diferenciais">Especialidades</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#contato">Contato</a>
                    </li>
                    <li class="nav-item ms-md-2">
                        <a href="#contato" class="btn btn-sm btn-portfolio-accent rounded-pill px-3 py-1.5 fw-semibold">
                            Falar comigo
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- WRAPPER PRINCIPAL (Adapta-se ao layout Split Lateral ou Página Corrida) -->
    <div id="topo" class="portfolio-main-wrapper">

        <!-- =============================================================
             SEÇÃO 1: SOBRE / APRESENTAÇÃO
        ============================================================== -->
        <header id="sobre" class="portfolio-hero py-5">
            <div class="container">
                <div class="row align-items-center g-4 g-lg-5 hero-row">
                    <!-- Foto de Perfil -->
                    <div class="col-md-4 text-center hero-avatar-col">
                        <div class="portfolio-avatar-box mx-auto">
                            <?php if ($usuario->getFotoPerfil()): ?>
                                <img src="../assets/uploads/<?= htmlspecialchars($usuario->getFotoPerfil()) ?>"
                                     alt="<?= htmlspecialchars($usuario->getNome()) ?>">
                            <?php else: ?>
                                <div class="w-100 h-100 d-flex align-items-center justify-content-center bg-secondary-subtle">
                                    <i class="bi bi-person display-1 text-secondary"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Informações Pessoais -->
                    <div class="col-md-8 hero-info-col">
                        <span class="badge rounded-pill badge-accent mb-2">
                            <?= htmlspecialchars($usuario->getTituloProfissional() ?? 'Profissional & Criador') ?>
                        </span>
                        <h1 class="portfolio-name mb-3"><?= htmlspecialchars($usuario->getNome()) ?></h1>
                        <p class="portfolio-bio mb-4">
                            <?= nl2br(htmlspecialchars($usuario->getBiografia() ?? 'Bem-vindo ao meu portfólio profissional. Confira abaixo meus principais projetos e experiências.')) ?>
                        </p>

                        <div class="d-flex flex-wrap gap-2 hero-actions">
                            <a href="#projetos" class="btn btn-portfolio-accent rounded-pill px-4 py-2 fw-semibold">
                                Ver Projetos
                            </a>
                            <a href="mailto:<?= htmlspecialchars($usuario->getEmail()) ?>" class="btn btn-portfolio-outline rounded-pill px-4 py-2 fw-medium">
                                <i class="bi bi-envelope me-1"></i> E-mail
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- CONTEÚDO ROLÁVEL (Projetos + Especialidades + Contato) -->
        <div class="portfolio-content-column">

            <!-- =========================================================
                 SEÇÃO 2: VITRINE DE PROJETOS
            ========================================================== -->
            <section id="projetos" class="py-5">
                <div class="container">
                    <div class="d-flex justify-content-between align-items-end mb-4">
                        <div>
                            <span class="small text-uppercase fw-bold accent-link">Portfólio</span>
                            <h2 class="h3 fw-bold mb-0">Projetos em Destaque</h2>
                        </div>
                        <span class="small opacity-75"><?= count($projetos) ?> trabalho(s)</span>
                    </div>

                    <?php if (empty($projetos)): ?>
                        <div class="portfolio-work-card rounded-4 border p-5 text-center">
                            <i class="bi bi-folder2-open fs-1 opacity-50 d-block mb-2"></i>
                            <p class="mb-0 opacity-75">Nenhum projeto publicado ainda.</p>
                        </div>
                    <?php else: ?>
                        <div class="row g-4 projects-grid">
                            <?php foreach ($projetos as $index => $proj): ?>
                                <?php
                                    // No layout Criativo Editorial (tema-criativo), o primeiro card ocupa 12 colunas
                                    $isDestaqueEditorial = ($index === 0);
                                ?>
                                <div class="col-md-6 col-lg-4 project-col <?= $isDestaqueEditorial ? 'project-featured-col' : '' ?>">
                                    <article class="portfolio-work-card h-100 rounded-4 border overflow-hidden d-flex flex-column">
                                        <div class="project-media-wrapper bg-secondary-subtle">
                                            <?php if ($proj->getImagem()): ?>
                                                <img src="../assets/uploads/<?= htmlspecialchars($proj->getImagem()) ?>"
                                                     alt="<?= htmlspecialchars($proj->getTitulo()) ?>">
                                            <?php else: ?>
                                                <div class="w-100 h-100 d-flex align-items-center justify-content-center text-muted">
                                                    <i class="bi bi-image fs-1"></i>
                                                </div>
                                            <?php endif; ?>
                                        </div>

                                        <div class="p-4 d-flex flex-column flex-grow-1 project-body-wrapper">
                                            <?php if ($proj->getTecnologias()): ?>
                                                <div class="small accent-link fw-semibold mb-1">
                                                    <?= htmlspecialchars($proj->getTecnologias()) ?>
                                                </div>
                                            <?php endif; ?>

                                            <h3 class="h5 fw-bold mb-2"><?= htmlspecialchars($proj->getTitulo()) ?></h3>

                                            <p class="small opacity-75 flex-grow-1 mb-3">
                                                <?= nl2br(htmlspecialchars($proj->getDescricao())) ?>
                                            </p>

                                            <?php if ($proj->getLinkProjeto()): ?>
                                                <div>
                                                    <a href="<?= htmlspecialchars($proj->getLinkProjeto()) ?>" target="_blank"
                                                       class="btn btn-sm btn-portfolio-accent rounded-pill px-3">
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

            <!-- =========================================================
                 SEÇÃO 3: ESPECIALIDADES & FORMA DE TRABALHO
            ========================================================== -->
            <section id="diferenciais" class="py-5">
                <div class="container">
                    <div class="mb-4">
                        <span class="small text-uppercase fw-bold accent-link">Atuação</span>
                        <h2 class="h3 fw-bold mb-0">Especialidades & Processo</h2>
                    </div>

                    <div class="row g-4">
                        <div class="col-md-4">
                            <div class="portfolio-work-card h-100 rounded-4 border p-4">
                                <i class="bi bi-layers fs-3 accent-link mb-3 d-inline-block"></i>
                                <h3 class="h6 fw-bold">Planejamento & Estratégia</h3>
                                <p class="small opacity-75 mb-0">Estruturação clara de objetivos, arquitetura da solução e foco na experiência final.</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="portfolio-work-card h-100 rounded-4 border p-4">
                                <i class="bi bi-code-square fs-3 accent-link mb-3 d-inline-block"></i>
                                <h3 class="h6 fw-bold">Execução & Qualidade</h3>
                                <p class="small opacity-75 mb-0">Desenvolvimento responsivo, atenção aos detalhes visuais e entrega otimizada.</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="portfolio-work-card h-100 rounded-4 border p-4">
                                <i class="bi bi-rocket-takeoff fs-3 accent-link mb-3 d-inline-block"></i>
                                <h3 class="h6 fw-bold">Resultados & Evolução</h3>
                                <p class="small opacity-75 mb-0">Acompanhamento contínuo e melhorias orientadas a desempenho e conversão.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- =========================================================
                 SEÇÃO 4: CONTATO & RODAPÉ
            ========================================================== -->
            <footer id="contato" class="py-5 border-top border-opacity-10 mt-4">
                <div class="container">
                    <div class="portfolio-work-card rounded-4 border p-4 p-md-5 mb-4">
                        <div class="row align-items-center gy-3">
                            <div class="col-md-7">
                                <h2 class="h4 fw-bold mb-1">Vamos conversar sobre seu próximo projeto?</h2>
                                <p class="small opacity-75 mb-0">
                                    <?php if ($usuario->getEndereco()): ?>
                                        <i class="bi bi-geo-alt me-1 accent-link"></i> <?= htmlspecialchars($usuario->getEndereco()) ?> •
                                    <?php endif; ?>
                                    <i class="bi bi-envelope me-1 accent-link"></i> <?= htmlspecialchars($usuario->getEmail()) ?>
                                    <?php if ($usuario->getTelefone()): ?>
                                        • <i class="bi bi-telephone ms-1 me-1 accent-link"></i> <?= htmlspecialchars($usuario->getTelefone()) ?>
                                    <?php endif; ?>
                                </p>
                            </div>
                            <div class="col-md-5 text-md-end">
                                <a href="mailto:<?= htmlspecialchars($usuario->getEmail()) ?>" class="btn btn-portfolio-accent rounded-pill px-4 py-2 fw-semibold">
                                    Enviar Mensagem
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center small opacity-50 gap-2">
                        <span>© <?= date('Y') ?> <?= htmlspecialchars($usuario->getNome()) ?></span>
                        <span>Criado com <strong>portFY.io</strong></span>
                    </div>
                </div>
            </footer>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Fecha o menu mobile automaticamente ao clicar em um link da navbar
        document.querySelectorAll('#menuPortfolio .nav-link').forEach(link => {
            link.addEventListener('click', () => {
                const navbarCollapse = document.getElementById('menuPortfolio');
                if (navbarCollapse.classList.contains('show')) {
                    new bootstrap.Collapse(navbarCollapse).hide();
                }
            });
        });

        // Alterna entre as 6 estruturas de layout no modo pré-visualização
        function mudarLayout(classeLayout) {
            document.body.className = 'portfolio-page ' + classeLayout;
        }
    </script>
</body>
</html>