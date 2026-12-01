<?php

namespace gerador_portfolio\Projeto\DAO;

use mysqli_sql_exception;
use gerador_portfolio\Projeto\Model\Usuario;
use gerador_portfolio\Projeto\Model\Pagamento;
use gerador_portfolio\Projeto\Model\Projeto;

class Cadastrar
{
    public function cadastrarUsuario(Usuario $u): int
    {
        try {
            $conn = Conexao::conectar();
            $sql  = "INSERT INTO usuarios (nome, email, senha, telefone, perfil, status, google_id, apple_id, plano_id) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);

            $nome     = $u->getNome();
            $email    = $u->getEmail();
            $senha    = $u->getSenha();
            $telefone = $u->getTelefone();
            $perfil   = $u->getPerfil();
            $status   = $u->getStatus();
            $googleId = $u->getGoogleId();
            $appleId  = $u->getAppleId();
            $planoId  = $u->getPlanoId();

            $stmt->bind_param(
                "ssssssssi",
                $nome,
                $email,
                $senha,
                $telefone,
                $perfil,
                $status,
                $googleId,
                $appleId,
                $planoId
            );
            $stmt->execute();

            $novoId = (int) $conn->insert_id;
            $stmt->close();
            $conn->close();

            return $novoId;
        } catch (mysqli_sql_exception $erro) {
            return 0;
        }
    }

    public function registrarPagamento(Pagamento $pag): bool
    {
        try {
            $conn = Conexao::conectar();
            $sql  = "INSERT INTO pagamentos (usuario_id, plano_id, metodo, valor, status) VALUES (?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);

            $usuarioId = $pag->getUsuarioId();
            $planoId   = $pag->getPlanoId();
            $metodo    = $pag->getMetodo();
            $valor     = $pag->getValor();
            $status    = $pag->getStatus();

            $stmt->bind_param("iisds", $usuarioId, $planoId, $metodo, $valor, $status);
            $ok = $stmt->execute();

            $stmt->close();
            $conn->close();
            return $ok;
        } catch (mysqli_sql_exception $erro) {
            return false;
        }
    }

    public function cadastrarProjeto(Projeto $p): bool
    {
        try {
            $conn = Conexao::conectar();
            $sql  = "INSERT INTO projetos (usuario_id, titulo, descricao, imagem, link_projeto, tecnologias) 
                     VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);

            $usuarioId   = $p->getUsuarioId();
            $titulo      = $p->getTitulo();
            $descricao   = $p->getDescricao();
            $imagem      = $p->getImagem();
            $link        = $p->getLinkProjeto();
            $tecnologias = $p->getTecnologias();

            $stmt->bind_param("isssss", $usuarioId, $titulo, $descricao, $imagem, $link, $tecnologias);
            $ok = $stmt->execute();

            $stmt->close();
            $conn->close();
            return $ok;
        } catch (mysqli_sql_exception $erro) {
            return false;
        }
    }
}