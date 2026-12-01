<?php
session_start();

require_once dirname(__DIR__) . '/Model/Usuario.php';
require_once dirname(__DIR__) . '/DAO/Conexao.php';
require_once dirname(__DIR__) . '/DAO/Consultar.php';
require_once dirname(__DIR__) . '/DAO/Cadastrar.php';
require_once dirname(__DIR__) . '/DAO/Atualizar.php';

use gerador_portfolio\Projeto\Model\Usuario;
use gerador_portfolio\Projeto\DAO\Consultar;
use gerador_portfolio\Projeto\DAO\Cadastrar;
use gerador_portfolio\Projeto\DAO\Atualizar;

$provider = $_GET['provider'] ?? '';
if (!in_array($provider, ['google', 'apple'], true)) {
    header("Location: login.php");
    exit;
}

/**
 * Em produção, substitua o bloco abaixo pela troca do `code` OAuth2 pelo `id_token`
 * junto aos endpoints oficiais:
 * - Google: https://oauth2.googleapis.com/token + https://www.googleapis.com/oauth2/v3/userinfo
 * - Apple:  https://appleid.apple.com/auth/token (JWT RS256)
 */
$oauthEmail = $_POST['email'] ?? ($provider === 'google' ? 'usuario.google@gmail.com' : 'usuario.apple@icloud.com');
$oauthNome  = $_POST['nome']  ?? ($provider === 'google' ? 'Usuário Google' : 'Usuário Apple');
$oauthSubId = $_POST['sub']   ?? ($provider === 'google' ? 'google_uid_123456' : 'apple_uid_789012');

$daoConsultar = new Consultar();
$daoCadastrar = new Cadastrar();
$daoAtualizar = new Atualizar();

$usuario = $daoConsultar->consultarUsuarioPorEmail($oauthEmail);

if ($usuario !== null) {
    // Usuário já existe: vincula o ID social caso ainda não esteja vinculado
    if ($provider === 'google' && empty($usuario->getGoogleId())) {
        $daoAtualizar->vincularIdSocial($usuario->getId(), 'google', $oauthSubId);
    } elseif ($provider === 'apple' && empty($usuario->getAppleId())) {
        $daoAtualizar->vincularIdSocial($usuario->getId(), 'apple', $oauthSubId);
    }

    $_SESSION['usuario_id']     = $usuario->getId();
    $_SESSION['usuario_nome']   = $usuario->getNome();
    $_SESSION['usuario_perfil'] = $usuario->getPerfil();

    header("Location: " . ($usuario->getPerfil() === 'admin' ? '../admin/dashboard.php' : 'dashboard.php'));
    exit;
} else {
    // Primeiro acesso via rede social: cria conta automaticamente e manda escolher o plano
    $novoUsuario = new Usuario(
        $oauthNome,
        $oauthEmail,
        null, // Sem senha local inicialmente
        null,
        null,
        null,
        null,
        null,
        'cliente',
        'ativo',
        $provider === 'google' ? $oauthSubId : null,
        $provider === 'apple' ? $oauthSubId : null,
        1
    );

    $novoId = $daoCadastrar->cadastrarUsuario($novoUsuario);
    if ($novoId > 0) {
        $_SESSION['usuario_id']     = $novoId;
        $_SESSION['usuario_nome']   = $oauthNome;
        $_SESSION['usuario_perfil'] = 'cliente';

        header("Location: planos.php");
        exit;
    }
}

header("Location: login.php");
exit;