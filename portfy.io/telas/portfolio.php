<?php
require_once dirname(__DIR__) . '/Model/Usuario.php';
require_once dirname(__DIR__) . '/Model/Template.php';
require_once dirname(__DIR__) . '/Model/Projeto.php';
require_once dirname(__DIR__) . '/DAO/Conexao.php';
require_once dirname(__DIR__) . '/DAO/Consultar.php';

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

$corDestaque = htmlspecialchars($usuario->getCorPersonalizada());
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($usuario->getNome()) ?> — Portfólio</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        :root {
            --cor-destaque: <?= $corDestaque ?>;
        }
        body.tema-minimal { background-color: #ffffff; color: #1e293b; }
        body.tema-dark    { background-color: #0b0f19; color: #f1f5f9; }
        body.tema-dark .card { background-color: #131a2a; color: #f1f5f9; border-color: #1e293b; }
        body.tema-criativo { background-color: #f5f2eb; color: #1c1917; }
        .accent-color { color: var(--cor-destaque) !important; }
        .btn-accent { background-color: var(--cor-destaque); border-color: var(--cor-destaque); color: #fff; }
        .btn-accent:hover { opacity: 0.9; color: #fff; }
    </style>
</head>
<body class="<?= htmlspecialchars($classeTema) ?>">

    <!-- Navbar Pública -->
    <nav class="navbar py-4 border-bottom border-opacity-10">
        <div class="container">
            <span class="fw-bold fs-4">
                <?= htmlspecialchars($usuario->getNome()) ?><span class="accent-color">.</span>
            </span>
            <div class="d-flex gap-4 small fw-medium">
                <a href="#sobre" class="text-reset text-decoration-none">Sobre</a>
                <a href="#projetos" class="text-reset text-decoration-none">Projetos</a>
                <a href="#contato" class="text-reset text-decoration-none">Contato</a>
            </div>
        </div>
    </nav>

    <!-- Apresentação / Hero -->
    <header id="sobre" class="py-5">
        <div class="container py-4">
            <div class="row align-items-center g-5">
                <div class="col-md-4 text-center">
                    <?php if ($usuario->getFotoPerfil()): ?>
                        <img src="../assets/uploads/<?= htmlspecialchars($usuario->getFotoPerfil()) ?>"
                             alt="<?= htmlspecialchars($usuario->getNome()) ?>"
                             class="rounded-4 shadow object-fit-cover" style="width: 240px; height: 260px;">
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
                    <h1 class="display-5 fw-bold mb-3"><?= htmlspecialchars($usuario->getNome()) ?></h1>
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
                            <div class="card h-100 rounded-4 shadow-sm overflow-hidden">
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

</body>
</html>