<?php

namespace gerador_portfolio\Projeto\DAO;

use mysqli_sql_exception;

class Excluir
{
    public function excluirUsuario(int $usuarioId): bool
    {
        try {
            $conn = Conexao::conectar();

            // 1. Busca imagens físicas do usuário e seus projetos para limpar do servidor
            $stmtFoto = $conn->prepare("SELECT foto_perfil FROM usuarios WHERE id = ?");
            $stmtFoto->bind_param("i", $usuarioId);
            $stmtFoto->execute();
            $userRow = $stmtFoto->get_result()->fetch_assoc();
            $stmtFoto->close();

            if (!empty($userRow['foto_perfil'])) {
                $caminhoFoto = dirname(__DIR__) . '/assets/uploads/' . $userRow['foto_perfil'];
                if (file_exists($caminhoFoto)) {
                    @unlink($caminhoFoto);
                }
            }

            $stmtProj = $conn->prepare("SELECT imagem FROM projetos WHERE usuario_id = ?");
            $stmtProj->bind_param("i", $usuarioId);
            $stmtProj->execute();
            $resProj = $stmtProj->get_result();
            while ($projRow = $resProj->fetch_assoc()) {
                if (!empty($projRow['imagem'])) {
                    $caminhoImg = dirname(__DIR__) . '/assets/uploads/' . $projRow['imagem'];
                    if (file_exists($caminhoImg)) {
                        @unlink($caminhoImg);
                    }
                }
            }
            $stmtProj->close();

            // 2. Exclui o usuário (ON DELETE CASCADE remove projetos e pagamentos do banco)
            $stmtDel = $conn->prepare("DELETE FROM usuarios WHERE id = ?");
            $stmtDel->bind_param("i", $usuarioId);
            $ok = $stmtDel->execute();

            $stmtDel->close();
            $conn->close();
            return $ok;
        } catch (mysqli_sql_exception $erro) {
            return false;
        }
    }

    public function excluirProjeto(int $projetoId, int $usuarioId): bool
    {
        try {
            $conn = Conexao::conectar();

            $stmtSel = $conn->prepare("SELECT imagem FROM projetos WHERE id = ? AND usuario_id = ?");
            $stmtSel->bind_param("ii", $projetoId, $usuarioId);
            $stmtSel->execute();
            $dados = $stmtSel->get_result()->fetch_assoc();
            $stmtSel->close();

            if (!$dados) {
                $conn->close();
                return false;
            }

            if (!empty($dados['imagem'])) {
                $caminho = dirname(__DIR__) . '/assets/uploads/' . $dados['imagem'];
                if (file_exists($caminho)) {
                    @unlink($caminho);
                }
            }

            $stmtDel = $conn->prepare("DELETE FROM projetos WHERE id = ? AND usuario_id = ?");
            $stmtDel->bind_param("ii", $projetoId, $usuarioId);
            $ok = $stmtDel->execute();

            $stmtDel->close();
            $conn->close();
            return $ok;
        } catch (mysqli_sql_exception $erro) {
            return false;
        }
    }
}