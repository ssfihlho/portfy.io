<?php
session_start();

require_once dirname(__DIR__) . '/DAO/Conexao.php';
require_once dirname(__DIR__) . '/DAO/Excluir.php';

use gerador_portfolio\Projeto\DAO\Excluir;

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

$projetoId = (int) ($_GET['id'] ?? 0);
$usuarioId = (int)$_SESSION['usuario_id'];

if ($projetoId > 0) {$daoExcluir = new Excluir();
    if ($daoExcluir->excluirProjeto($projetoId, $usuarioId)) {$_SESSION['flash_sucesso'] = "Projeto excluído com sucesso.";
    } else {
        $_SESSION['flash_erro'] = "Não foi possível excluir o projeto.";
    }
}

header("Location: dashboard.php");
exit;