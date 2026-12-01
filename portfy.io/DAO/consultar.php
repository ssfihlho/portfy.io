<?php

namespace gerador_portfolio\Projeto\DAO;

use mysqli_sql_exception;
use gerador_portfolio\Projeto\Model\Usuario;
use gerador_portfolio\Projeto\Model\Plano;
use gerador_portfolio\Projeto\Model\Template;
use gerador_portfolio\Projeto\Model\Projeto;

class Consultar
{
    public function consultarUsuarioPorEmail(string $email): ?Usuario
    {
        try {
            $conn = Conexao::conectar();
            $sql  = "SELECT * FROM usuarios WHERE email = ? LIMIT 1";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $email);
            $stmt->execute();

            $dados = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            $conn->close();

            return $dados ? $this->hidratarUsuario($dados) : null;
        } catch (mysqli_sql_exception $erro) {
            return null;
        }
    }

    public function consultarUsuarioPorId(int $id): ?Usuario
    {
        try {
            $conn = Conexao::conectar();
            $sql  = "SELECT * FROM usuarios WHERE id = ? LIMIT 1";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $id);
            $stmt->execute();

            $dados = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            $conn->close();

            return $dados ? $this->hidratarUsuario($dados) : null;
        } catch (mysqli_sql_exception $erro) {
            return null;
        }
    }

    public function consultarUsuarioPorToken(string $token): ?Usuario
    {
        try {
            $conn = Conexao::conectar();
            $sql  = "SELECT * FROM usuarios WHERE token_recuperacao = ? AND token_expiracao > NOW() LIMIT 1";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $token);
            $stmt->execute();

            $dados = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            $conn->close();

            return $dados ? $this->hidratarUsuario($dados) : null;
        } catch (mysqli_sql_exception $erro) {
            return null;
        }
    }

    /**
     * Lista usuários com filtros para o Painel Administrativo (inclui nome do plano e contagem de projetos)
     */
    public function listarUsuariosAdmin(string $busca = '', string $filtroPlano = '', string $filtroStatus = ''): array
    {
        try {
            $conn = Conexao::conectar();
            $sql  = "SELECT u.*, p.nome AS plano_nome, 
                            (SELECT COUNT(*) FROM projetos pr WHERE pr.usuario_id = u.id) AS total_projetos
                     FROM usuarios u
                     INNER JOIN planos p ON u.plano_id = p.id
                     WHERE 1=1";

            $tipos  = "";
            $params = [];

            if (!empty($busca)) {
                $sql .= " AND (u.nome LIKE ? OR u.email LIKE ?)";
                $termo = "%{$busca}%";
                $tipos .= "ss";
                $params[] = $termo;
                $params[] = $termo;
            }

            if (!empty($filtroPlano)) {
                $sql .= " AND u.plano_id = ?";
                $tipos .= "i";
                $params[] = (int) $filtroPlano;
            }

            if (!empty($filtroStatus)) {
                $sql .= " AND u.status = ?";
                $tipos .= "s";
                $params[] = $filtroStatus;
            }

            $sql .= " ORDER BY u.data_cadastro DESC";
            $stmt = $conn->prepare($sql);

            if (!empty($params)) {
                $stmt->bind_param($tipos, ...$params);
            }

            $stmt->execute();
            $lista = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

            $stmt->close();
            $conn->close();

            return $lista;
        } catch (mysqli_sql_exception $erro) {
            return [];
        }
    }

    /**
     * Retorna métricas gerais para os cards do Dashboard Admin
     */
    public function obterMetricasAdmin(): array
    {
        try {
            $conn = Conexao::conectar();

            $totalUsuarios = (int) $conn->query("SELECT COUNT(*) AS total FROM usuarios WHERE perfil = 'cliente'")->fetch_assoc()['total'];
            $totalPro      = (int) $conn->query("SELECT COUNT(*) AS total FROM usuarios WHERE perfil = 'cliente' AND plano_id = 2")->fetch_assoc()['total'];
            $totalAvancado = (int) $conn->query("SELECT COUNT(*) AS total FROM usuarios WHERE perfil = 'cliente' AND plano_id = 3")->fetch_assoc()['total'];
            $receitaTotal  = (float) ($conn->query("SELECT COALESCE(SUM(valor), 0) AS soma FROM pagamentos WHERE status = 'aprovado'")->fetch_assoc()['soma'] ?? 0);

            $conn->close();

            return [
                'total_usuarios' => $totalUsuarios,
                'total_pro'      => $totalPro,
                'total_avancado' => $totalAvancado,
                'receita_total'  => $receitaTotal
            ];
        } catch (mysqli_sql_exception $erro) {
            return ['total_usuarios' => 0, 'total_pro' => 0, 'total_avancado' => 0, 'receita_total' => 0.0];
        }
    }

    public function consultarPlanoPorId(int $id): ?Plano
    {
        try {
            $conn = Conexao::conectar();
            $sql  = "SELECT * FROM planos WHERE id = ? LIMIT 1";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $id);
            $stmt->execute();

            $dados = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            $conn->close();

            if (!$dados) {
                return null;
            }

            return new Plano(
                $dados['nome'],
                (float) $dados['preco'],
                (int) $dados['limite_projetos'],
                (bool) $dados['acesso_templates_pro'],
                $dados['descricao'] ?? null,
                (int) $dados['id']
            );
        } catch (mysqli_sql_exception $erro) {
            return null;
        }
    }

    public function listarTodosPlanos(): array
    {
        try {
            $conn = Conexao::conectar();
            $res  = $conn->query("SELECT * FROM planos ORDER BY id ASC");
            $planos = [];
            while ($dados = $res->fetch_assoc()) {
                $planos[] = new Plano(
                    $dados['nome'],
                    (float) $dados['preco'],
                    (int) $dados['limite_projetos'],
                    (bool) $dados['acesso_templates_pro'],
                    $dados['descricao'] ?? null,
                    (int) $dados['id']
                );
            }
            $conn->close();
            return $planos;
        } catch (mysqli_sql_exception $erro) {
            return [];
        }
    }

    public function listarTodosTemplates(): array
    {
        try {
            $conn = Conexao::conectar();
            $res  = $conn->query("SELECT * FROM templates ORDER BY id ASC");
            $templates = [];
            while ($dados = $res->fetch_assoc()) {
                $templates[] = new Template(
                    $dados['nome'],
                    $dados['arquivo_css'],
                    $dados['preview_img'] ?? null,
                    (int) $dados['plano_minimo_id'],
                    (int) $dados['id']
                );
            }
            $conn->close();
            return $templates;
        } catch (mysqli_sql_exception $erro) {
            return [];
        }
    }

    public function listarProjetosPorUsuario(int $usuarioId): array
    {
        try {
            $conn = Conexao::conectar();
            $sql  = "SELECT * FROM projetos WHERE usuario_id = ? ORDER BY data_criacao DESC";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $usuarioId);
            $stmt->execute();

            $res = $stmt->get_result();
            $projetos = [];
            while ($dados = $res->fetch_assoc()) {
                $projetos[] = new Projeto(
                    (int) $dados['usuario_id'],
                    $dados['titulo'],
                    $dados['descricao'],
                    $dados['imagem'] ?? null,
                    $dados['link_projeto'] ?? null,
                    $dados['tecnologias'] ?? null,
                    $dados['data_criacao'] ?? null,
                    (int) $dados['id']
                );
            }

            $stmt->close();
            $conn->close();
            return $projetos;
        } catch (mysqli_sql_exception $erro) {
            return [];
        }
    }

    public function contarProjetosPorUsuario(int $usuarioId): int
    {
        try {
            $conn = Conexao::conectar();
            $sql  = "SELECT COUNT(*) AS total FROM projetos WHERE usuario_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $usuarioId);
            $stmt->execute();

            $total = (int) $stmt->get_result()->fetch_assoc()['total'];
            $stmt->close();
            $conn->close();
            return $total;
        } catch (mysqli_sql_exception $erro) {
            return 0;
        }
    }

    private function hidratarUsuario(array $dados): Usuario
    {
        $usuario = new Usuario(
            $dados['nome'],
            $dados['email'],
            $dados['senha'] ?? null,
            $dados['telefone'] ?? null,
            $dados['endereco'] ?? null,
            $dados['titulo_profissional'] ?? null,
            $dados['biografia'] ?? null,
            $dados['foto_perfil'] ?? null,
            $dados['perfil'] ?? 'cliente',
            $dados['status'] ?? 'ativo',
            $dados['google_id'] ?? null,
            $dados['apple_id'] ?? null,
            (int) ($dados['plano_id'] ?? 1),
            (int) ($dados['template_id'] ?? 1),
            $dados['cor_personalizada'] ?? '#00b8c8',
            $dados['data_cadastro'] ?? null,
            (int) $dados['id']
        );
        $usuario->setTokenRecuperacao($dados['token_recuperacao'] ?? null);
        $usuario->setTokenExpiracao($dados['token_expiracao'] ?? null);

        return $usuario;
    }
}