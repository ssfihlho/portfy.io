<?php
session_start();

require_once dirname(__DIR__) . '/Model/Usuario.php';
require_once dirname(__DIR__) . '/Model/Plano.php';
require_once dirname(__DIR__) . '/Model/Projeto.php';
require_once dirname(__DIR__) . '/DAO/Conexao.php';
require_once dirname(__DIR__) . '/DAO/Consultar.php';
require_once dirname(__DIR__) . '/DAO/Cadastrar.php';
require_once dirname(__DIR__) . '/DAO/Atualizar.php';

use gerador_portfolio\Projeto\Model\Projeto;
use gerador_portfolio\Projeto\DAO\Consultar;
use gerador_portfolio\Projeto\DAO\Cadastrar;
use gerador_portfolio\Projeto\DAO\Atualizar;

if (!isset($_SESSION['usuario_id']) ||$_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: login.php");
    exit;
}

$usuarioId   = (int)$_SESSION['usuario_id'];
$projetoId   = (int) ($_POST['id'] ?? 0);
$titulo      = trim($_POST['titulo'] ?? '');
$descricao   = trim($_POST['descricao'] ?? '');
$tecnologias = trim($_POST['tecnologias'] ?? '');
$linkProjeto = trim($_POST['link_projeto'] ?? '');

if (empty($titulo) || empty($descricao)) {$_SESSION['flash_erro'] = "Título e descrição do projeto são obrigatórios.";
    header("Location: dashboard.php");
    exit;
}

$daoConsultar = new Consultar();
$usuario      =$daoConsultar->consultarUsuarioPorId($usuarioId);$plano        = $daoConsultar->consultarPlanoPorId($usuario->getPlanoId());

// Trava de limite no back-end apenas para NOVOS cadastros ($projetoId === 0)
if ($projetoId === 0) {$totalAtual = $daoConsultar->contarProjetosPorUsuario($usuarioId);
    if ($plano &&$totalAtual >= $plano->getLimiteProjetos()) {$_SESSION['flash_erro'] = "Você atingiu o limite de {$plano->getLimiteProjetos()} projeto(s) do seu {$plano->getNome()}. Faça upgrade para adicionar mais!";
        header("Location: dashboard.php");
        exit;
    }
}

// Busca imagem atual (caso seja edição)
$imagemFinal = trim($_POST['imagem_atual'] ?? '') ?: null;

if (isset($_FILES['imagem']) &&$_FILES['imagem']['error'] === UPLOAD_ERR_OK) {
    $arquivoTmp  =$_FILES['imagem']['tmp_name'];
    $tamanhoMax  = 3 * 1024 * 1024; 
    $extensao    = strtolower(pathinfo($_FILES['imagem']['name'], PATHINFO_EXTENSION));$permitidas  = ['jpg', 'jpeg', 'png', 'webp'];

    if (!in_array($extensao, $permitidas, true)) {$_SESSION['flash_erro'] = "Formato inválido. Envie apenas JPG, PNG ou WEBP.";
        header("Location: dashboard.php");
        exit;
    }

    if ($_FILES['imagem']['size'] > $tamanhoMax) {$_SESSION['flash_erro'] = "A imagem deve ter no máximo 3MB.";
        header("Location: dashboard.php");
        exit;
    }

    $pastaUpload = dirname(__DIR__) . '/assets/uploads/';
    if (!is_dir($pastaUpload)) {
        mkdir($pastaUpload, 0755, true);
    }

    $novoNomeArquivo = 'proj_' . $usuarioId . '_' . uniqid('', true) . '.' . $extensao;

    if (move_uploaded_file($arquivoTmp, $pastaUpload .$novoNomeArquivo)) {
        // Remove imagem anterior se estiver substituindo na edição
        if (!empty($imagemFinal) && file_exists($pastaUpload .$imagemFinal)) {
            @unlink($pastaUpload .$imagemFinal);
        }
        $imagemFinal =$novoNomeArquivo;
    }
}

if ($projetoId > 0) {
    // Atualizar projeto existente
    $projeto = new Projeto($usuarioId,
        $titulo,$descricao,
        $imagemFinal,$linkProjeto ?: null,
        $tecnologias ?: null,
        null,
        $projetoId
    );

    $daoAtualizar = new Atualizar();
    if ($daoAtualizar->atualizarProjeto($projeto)) {$_SESSION['flash_sucesso'] = "Projeto atualizado com sucesso!";
    } else {
        $_SESSION['flash_erro'] = "Não foi possível atualizar o projeto.";
    }
} else {
    // Cadastrar novo projeto
    $projeto = new Projeto($usuarioId,
        $titulo,$descricao,
        $imagemFinal,$linkProjeto ?: null,
        $tecnologias ?: null
    );

    $daoCadastrar = new Cadastrar();
    if ($daoCadastrar->cadastrarProjeto($projeto)) {$_SESSION['flash_sucesso'] = "Projeto publicado no seu portfólio!";
    } else {
        $_SESSION['flash_erro'] = "Erro ao salvar o projeto.";
    }
}

header("Location: dashboard.php");
exit;