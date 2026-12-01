<?php

namespace gerador_portfolio\Projeto\Model;

class Plano
{
    private ?int $id;
    private string $nome;
    private float $preco;
    private int $limiteProjetos;
    private bool $acessoTemplatesPro;
    private ?string $descricao;

    public function __construct(
        string $nome = '',
        float $preco = 0.00,
        int $limiteProjetos = 3,
        bool $acessoTemplatesPro = false,
        ?string $descricao = null,
        ?int $id = null
    ) {
        $this->id = $id;
        $this->nome = $nome;
        $this->preco = $preco;
        $this->limiteProjetos = $limiteProjetos;
        $this->acessoTemplatesPro = $acessoTemplatesPro;
        $this->descricao = $descricao;
    }

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }

    public function getNome(): string { return $this->nome; }
    public function setNome(string $nome): void { $this->nome = $nome; }

    public function getPreco(): float { return $this->preco; }
    public function setPreco(float $preco): void { $this->preco = $preco; }

    public function getLimiteProjetos(): int { return $this->limiteProjetos; }
    public function setLimiteProjetos(int $limiteProjetos): void { $this->limiteProjetos = $limiteProjetos; }

    public function isAcessoTemplatesPro(): bool { return $this->acessoTemplatesPro; }
    public function setAcessoTemplatesPro(bool $acessoTemplatesPro): void { $this->acessoTemplatesPro = $acessoTemplatesPro; }

    public function getDescricao(): ?string { return $this->descricao; }
    public function setDescricao(?string $descricao): void { $this->descricao = $descricao; }
}