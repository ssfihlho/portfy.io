<?php
session_start();

require_once dirname(__DIR__) . '/Model/Usuario.php';
require_once dirname(__DIR__) . '/DAO/Conexao.php';
require_once dirname(__DIR__) . '/DAO/Cadastrar.php';
require_once dirname(__DIR__) . '/DAO/Consultar.php';
require_once dirname(__DIR__) . '/DAO/Atualizar.php';
require_once dirname(__DIR__) . '/DAO/Excluir.php';

use gerador_portfolio\Projeto\Model\Usuario;
use gerador_portfolio\Projeto\DAO\Cadastrar;
use gerador_portfolio\Projeto\DAO\Consultar;
use gerador_portfolio\Projeto\DAO\Atualizar;
use gerador_portfolio\Projeto\DAO\Excluir;

// Proteção estrita: apenas administradores
if (!isset($_SESSION['usuario_id']) || ($_SESSION['usuario_perfil'] ?? '') !== 'admin') {
    header("Location: ../telas/login.php");
    exit;
}

$acao = $_POST['acao'] ?? $_GET['acao'] ?? '';

if ($acao === 'cadastrar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome     = trim($_POST['nome'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $telefone = trim($_POST['telefone'] ?? '');
    $senha    = $_POST['senha'] ?? '';
    $perfil   = in_array($_POST['perfil'] ?? '', ['cliente', 'admin'], true) ? $_POST['perfil'] : 'cliente';
    $planoId  = (int) ($_POST['plano_id'] ?? 1);

    $daoConsultar = new Consultar();
    if (empty($nome) || empty($email) || strlen($senha) < 6) {
        $_SESSION['admin_msg'] = ['tipo' => 'danger', 'texto' => 'Preencha nome, e-mail válido e senha (mínimo 6 caracteres).'];
    } elseif ($daoConsultar->consultarUsuarioPorEmail($email) !== null) {
        $_SESSION['admin_msg'] = ['tipo' => 'danger', 'texto' => 'Este e-mail já está cadastrado no sistema.'];
    } else {
        $novoUsuario = new Usuario(
            $nome,
            $email,
            password_hash($senha, PASSWORD_DEFAULT),
            $telefone,
            null,
            null,
            null,
            null,
            $perfil,
            'ativo',
            null,
            null,
            $planoId
        );

        $daoCadastrar = new Cadastrar();
        if ($daoCadastrar->cadastrarUsuario($novoUsuario) > 0) {
            $_SESSION['admin_msg'] = ['tipo' => 'success', 'texto' => 'Usuário cadastrado com sucesso!'];
        } else {
            $_SESSION['admin_msg'] = ['tipo' => 'danger', 'texto' => 'Erro ao cadastrar usuário.'];
        }
    }
} elseif ($acao === 'editar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id       = (int) ($_POST['id'] ?? 0);
    $nome     = trim($_POST['nome'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $telefone = trim($_POST['telefone'] ?? '');
    $perfil   = in_array($_POST['perfil'] ?? '', ['cliente', 'admin'], true) ? $_POST['perfil'] : 'cliente';
    $status   = in_array($_POST['status'] ?? '', ['ativo', 'inativo'], true) ? $_POST['status'] : 'ativo';
    $planoId  = (int) ($_POST['plano_id'] ?? 1);

    $daoConsultar = new Consultar();
    $existente = $daoConsultar->consultarUsuarioPorEmail($email);

    if ($existente !== null && $existente->getId() !== $id) {
        $_SESSION['admin_msg'] = ['tipo' => 'danger', 'texto' => 'Já existe outro usuário utilizando este e-mail.'];
    } else {
        $usuarioEditado = new Usuario(
            $nome,
            $email,
            null,
            $telefone,
            null,
            null,
            null,
            null,
            $perfil,
            $status,
            null,
            null,
            $planoId,
            1,
            '#00b8c8',
            null,
            $id
        );

        $daoAtualizar = new Atualizar();
        if ($daoAtualizar->atualizarUsuarioAdmin($usuarioEditado)) {
            $_SESSION['admin_msg'] = ['tipo' => 'success', 'texto' => 'Dados do usuário atualizados com sucesso!'];
        } else {
            $_SESSION['admin_msg'] = ['tipo' => 'danger', 'texto' => 'Erro ao atualizar o usuário.'];
        }
    }
} elseif ($acao === 'excluir') {
    $id = (int) ($_GET['id'] ?? 0);

    if ($id === (int) $_SESSION['usuario_id']) {
        $_SESSION['admin_msg'] = ['tipo' => 'warning', 'texto' => 'Você não pode excluir sua própria conta de administrador logada.'];
    } elseif ($id > 0) {
        $daoExcluir = new Excluir();
        if ($daoExcluir->excluirUsuario($id)) {
            $_SESSION['admin_msg'] = ['tipo' => 'success', 'texto' => 'Usuário e seus projetos foram excluídos permanentemente.'];
        } else {
            $_SESSION['admin_msg'] = ['tipo' => 'danger', 'texto' => 'Erro ao excluir usuário.'];
        }
    }
}

header("Location: dashboard.php");
exit;