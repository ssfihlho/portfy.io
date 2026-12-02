<?php

namespace gerador_portfolio\Projeto\DAO;

use mysqli_sql_exception;
use gerador_portfolio\Projeto\Model\Usuario;
use gerador_portfolio\Projeto\Model\Projeto;

class Atualizar
{


    public function atualizarContaUsuario(
    int $usuarioId,
    string $nome,
    string $email,
    ?string $telefone,
    ?string $endereco,
    ?string $novaSenhaHash = null
                                    ): bool {
    try {
        $conn = Conexao::conectar();

        if ($novaSenhaHash !== null) {
            $sql  = "UPDATE usuarios SET nome = ?, email = ?, telefone = ?, endereco = ?, senha = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssssi", $nome, $email, $telefone, $endereco, $novaSenhaHash, $usuarioId);
        } else {
            $sql  = "UPDATE usuarios SET nome = ?, email = ?, telefone = ?, endereco = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssssi", $nome, $email, $telefone, $endereco, $usuarioId);
        }

        $ok = $stmt->execute();
        $stmt->close();
        $conn->close();

        return $ok;
    } catch (\mysqli_sql_exception $erro) {
        return false;
    }
}



    public function atualizarPlano(int $usuarioId, int $planoId): bool
    {
        try {
            $conn = Conexao::conectar();
            $sql  = "UPDATE usuarios SET plano_id = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ii", $planoId, $usuarioId);
            $ok = $stmt->execute();

            $stmt->close();
            $conn->close();
            return $ok;
        } catch (mysqli_sql_exception $erro) {
            return false;
        }
    }

    public function atualizarUsuarioAdmin(Usuario $u): bool
    {
        try {
            $conn = Conexao::conectar();
            $sql  = "UPDATE usuarios SET nome = ?, email = ?, telefone = ?, perfil = ?, status = ?, plano_id = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);

            $nome     = $u->getNome();
            $email    = $u->getEmail();
            $telefone = $u->getTelefone();
            $perfil   = $u->getPerfil();
            $status   = $u->getStatus();
            $planoId  = $u->getPlanoId();
            $id       = $u->getId();

            $stmt->bind_param("sssssii", $nome, $email, $telefone, $perfil, $status, $planoId, $id);
            $ok = $stmt->execute();

            $stmt->close();
            $conn->close();
            return $ok;
        } catch (mysqli_sql_exception $erro) {
            return false;
        }
    }

    public function atualizarPersonalizacao(int $usuarioId, int $templateId, string $cor): bool
    {
        try {
            $conn = Conexao::conectar();
            $sql  = "UPDATE usuarios SET template_id = ?, cor_personalizada = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("isi", $templateId, $cor, $usuarioId);
            $ok = $stmt->execute();

            $stmt->close();
            $conn->close();
            return $ok;
        } catch (mysqli_sql_exception $erro) {
            return false;
        }
    }

    public function atualizarPerfilCliente(Usuario $u): bool
    {
        try {
            $conn = Conexao::conectar();
            $sql  = "UPDATE usuarios 
                     SET nome = ?, telefone = ?, endereco = ?, titulo_profissional = ?, biografia = ?, foto_perfil = ? 
                     WHERE id = ?";
            $stmt = $conn->prepare($sql);

            $nome     = $u->getNome();
            $telefone = $u->getTelefone();
            $endereco = $u->getEndereco();
            $titulo   = $u->getTituloProfissional();
            $bio      = $u->getBiografia();
            $foto     = $u->getFotoPerfil();
            $id       = $u->getId();

            $stmt->bind_param("ssssssi", $nome, $telefone, $endereco, $titulo, $bio, $foto, $id);
            $ok = $stmt->execute();

            $stmt->close();
            $conn->close();
            return $ok;
        } catch (mysqli_sql_exception $erro) {
            return false;
        }
    }

    public function atualizarProjeto(Projeto $p): bool
    {
        try {
            $conn = Conexao::conectar();
            $sql  = "UPDATE projetos 
                     SET titulo = ?, descricao = ?, imagem = ?, link_projeto = ?, tecnologias = ? 
                     WHERE id = ? AND usuario_id = ?";
            $stmt = $conn->prepare($sql);

            $titulo      = $p->getTitulo();
            $descricao   = $p->getDescricao();
            $imagem      = $p->getImagem();
            $link        = $p->getLinkProjeto();
            $tecnologias = $p->getTecnologias();
            $id          = $p->getId();
            $usuarioId   = $p->getUsuarioId();

            $stmt->bind_param("sssssii", $titulo, $descricao, $imagem, $link, $tecnologias, $id, $usuarioId);
            $ok = $stmt->execute();

            $stmt->close();
            $conn->close();
            return $ok;
        } catch (mysqli_sql_exception $erro) {
            return false;
        }
    }

    public function vincularIdSocial(int $usuarioId, string $provedor, string $socialId): bool
    {
        $coluna = $provedor === 'google' ? 'google_id' : 'apple_id';
        try {
            $conn = Conexao::conectar();
            $sql  = "UPDATE usuarios SET {$coluna} = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("si", $socialId, $usuarioId);
            $ok = $stmt->execute();

            $stmt->close();
            $conn->close();
            return $ok;
        } catch (mysqli_sql_exception $erro) {
            return false;
        }
    }

    public function salvarTokenRecuperacao(string $email, string $token, string $expiracao): bool
    {
        try {
            $conn = Conexao::conectar();
            $sql  = "UPDATE usuarios SET token_recuperacao = ?, token_expiracao = ? WHERE email = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sss", $token, $expiracao, $email);
            $ok = $stmt->execute();

            $stmt->close();
            $conn->close();
            return $ok;
        } catch (mysqli_sql_exception $erro) {
            return false;
        }
    }

    public function redefinirSenhaPorToken(int $usuarioId, string $novaSenhaHash): bool
    {
        try {
            $conn = Conexao::conectar();
            $sql  = "UPDATE usuarios SET senha = ?, token_recuperacao = NULL, token_expiracao = NULL WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("si", $novaSenhaHash, $usuarioId);
            $ok = $stmt->execute();

            $stmt->close();
            $conn->close();
            return $ok;
        } catch (mysqli_sql_exception $erro) {
            return false;
        }
    }
}