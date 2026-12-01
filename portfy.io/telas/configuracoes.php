<?php
session_start();

require_once dirname(__DIR__) . '/Model/Usuario.php';
require_once dirname(__DIR__) . '/DAO/Conexao.php';
require_once dirname(__DIR__) . '/DAO/Consultar.php';
require_once dirname(__DIR__) . '/DAO/Atualizar.php';

use gerador_portfolio\Projeto\DAO\Consultar;
use gerador_portfolio\Projeto\DAO\Atualizar;

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

$usuarioId     = (int) $_SESSION['usuario_id'];
$daoConsultar  = new Consultar();
$usuarioLogado = $daoConsultar->consultarUsuarioPorId($usuarioId);

$mensagemSucesso = '';
$mensagemErro    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome     = trim($_POST['nome'] ?? '');
    $telefone = trim($_POST['telefone'] ?? '');
    $endereco = trim($_POST['endereco'] ?? '');
    $titulo   = trim($_POST['titulo_profissional'] ?? '');
    $bio      = trim($_POST['biografia'] ?? '');
    $fotoAtual = $usuarioLogado->getFotoPerfil();

    if (empty($nome)) {
        $mensagemErro = "O nome é obrigatório.";
    } else {
        if (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['foto_perfil']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) && $_FILES['foto_perfil']['size'] <= 3 * 1024 * 1024) {
                $pasta = dirname(__DIR__) . '/assets/uploads/';
                if (!is_dir($pasta)) mkdir($pasta, 0755, true);

                $novoNome = 'avatar_' . $usuarioId . '_' . uniqid('', true) . '.' . $ext;
                if (move_uploaded_file($_FILES['foto_perfil']['tmp_name'], $pasta . $novoNome)) {
                    if (!empty($fotoAtual) && file_exists($pasta . $fotoAtual)) {
                        @unlink($pasta . $fotoAtual);
                    }
                    $fotoAtual = $novoNome;
                }
            } else {
                $mensagemErro = "Foto de perfil inválida (use JPG/PNG/WEBP até 3MB).";
            }
        }

        if (empty($mensagemErro)) {
            $usuarioLogado->setNome($nome);
            $usuarioLogado->setTelefone($telefone ?: null);
            $usuarioLogado->setEndereco($endereco ?: null);
            $usuarioLogado->setTituloProfissional($titulo ?: null);
            $usuarioLogado->setBiografia($bio ?: null);
            $usuarioLogado->setFotoPerfil($fotoAtual);

            $daoAtualizar = new Atualizar();
            if ($daoAtualizar->atualizarPerfilCliente($usuarioLogado)) {
                $_SESSION['usuario_nome'] = $nome;
                $mensagemSucesso = "Informações do portfólio atualizadas com sucesso!";
            } else {
                $mensagemErro = "Erro ao atualizar perfil.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perfil & Conta — portFY.io</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body class="bg-light">
    <div class="d-flex min-vh-100">
        <!-- Sidebar -->
        <aside class="bg-white border-end p-3 d-flex flex-column" style="width: 260px;">
            <a href="../index.php" class="text-decoration-none fw-bold fs-4 text-dark mb-4 px-2">
                portFY<span class="text-info">.io</span>
            </a>
            <ul class="nav nav-pills flex-column gap-1 mb-auto">
                <li class="nav-item"><a href="dashboard.php" class="nav-link text-dark"><i class="bi bi-folder2-open me-2"></i> Meus Projetos</a></li>
                <li class="nav-item"><a href="templates.php" class="nav-link text-dark"><i class="bi bi-palette me-2"></i> Templates & Cor</a></li>
                <li class="nav-item"><a href="configuracoes.php" class="nav-link active bg-dark text-white"><i class="bi bi-person-gear me-2"></i> Perfil & Conta</a></li>
                <li class="nav-item"><a href="planos.php" class="nav-link text-dark"><i class="bi bi-gem me-2"></i> Meu Plano</a></li>
            </ul>
            <div class="border-top pt-3 mt-3 d-grid gap-2">
                <a href="portfolio.php?u=<?= $usuarioId ?>" target="_blank" class="btn btn-info text-white rounded-pill fw-semibold btn-sm">
                    <i class="bi bi-box-arrow-up-right me-1"></i> Ver Meu Portfólio
                </a>
                <a href="logout.php" class="btn btn-outline-secondary rounded-pill btn-sm">Sair</a>
            </div>
        </aside>

        <!-- Conteúdo -->
        <main class="flex-grow-1 p-4 p-md-5">
            <h1 class="h3 fw-bold mb-1">Informações do Portfólio e Conta</h1>
            <p class="text-muted small mb-4">Edite os textos e a foto exibidos na apresentação pública do seu portfólio.</p>

            <?php if ($mensagemSucesso): ?>
                <div class="alert alert-success small rounded-3"><?= htmlspecialchars($mensagemSucesso) ?></div>
            <?php endif; ?>
            <?php if ($mensagemErro): ?>
                <div class="alert alert-danger small rounded-3"><?= htmlspecialchars($mensagemErro) ?></div>
            <?php endif; ?>

            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5" style="max-width: 760px;">
                <form action="configuracoes.php" method="POST" enctype="multipart/form-data">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Nome de Exibição *</label>
                            <input type="text" class="form-control bg-light" name="nome" value="<?= htmlspecialchars($usuarioLogado->getNome()) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Título Profissional</label>
                            <input type="text" class="form-control bg-light" name="titulo_profissional" placeholder="Ex: Desenvolvedor Full-Stack & UI Designer" value="<?= htmlspecialchars($usuarioLogado->getTituloProfissional() ?? '') ?>">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Biografia / Sobre Mim</label>
                        <textarea class="form-control bg-light" name="biografia" rows="4" placeholder="Conte sua experiência, formação e objetivos..."><?= htmlspecialchars($usuarioLogado->getBiografia() ?? '') ?></textarea>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Telefone / WhatsApp</label>
                            <input type="text" class="form-control bg-light" name="telefone" value="<?= htmlspecialchars($usuarioLogado->getTelefone() ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Cidade / Localização</label>
                            <input type="text" class="form-control bg-light" name="endereco" placeholder="São Paulo, SP" value="<?= htmlspecialchars($usuarioLogado->getEndereco() ?? '') ?>">
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label small fw-semibold">Foto de Perfil</label>
                        <input type="file" class="form-control bg-light" name="foto_perfil" accept=".jpg,.jpeg,.png,.webp">
                    </div>

                    <button type="submit" class="btn btn-info text-white rounded-pill px-5 py-2 fw-semibold shadow-sm">
                        Salvar Informações
                    </button>
                </form>
            </div>
        </main>
    </div>
</body>
</html>