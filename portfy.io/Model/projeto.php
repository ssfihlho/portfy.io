<?php

namespace gerador_portfolio\Projeto\Model;

class Projeto
{
    private ?int $id;
    private int $usuarioId;
    private string $titulo;
    private string $descricao;
    private ?string $imagem;
    private ?string $linkProjeto;
    private ?string $tecnologias;
    private ?string $dataCriacao;

    public function __construct(
        int $usuarioId = 0,
        string $titulo = '',
        string $descricao = '',
        ?string $imagem = null,
        ?string $linkProjeto = null,
        ?string $tecnologias = null,
        ?string $dataCriacao = null,
        ?int $id = null
    ) {
        $this->id = $id;
        $this->usuarioId = $usuarioId;
        $this->titulo = $titulo;
        $this->descricao = $descricao;
        $this->imagem = $imagem;
        $this->linkProjeto = $linkProjeto;
        $this->tecnologias = $tecnologias;
        $this->dataCriacao = $dataCriacao;
    }

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }

    public function getUsuarioId(): int { return $this->usuarioId; }
    public function setUsuarioId(int $usuarioId): void { $this->usuarioId = $usuarioId; }

    public function getTitulo(): string { return $this->titulo; }
    public function setTitulo(string $titulo): void { $this->titulo = $titulo; }

    public function getDescricao(): string { return $this->descricao; }
    public function setDescricao(string $descricao): void { $this->descricao = $descricao; }

    public function getImagem(): ?string { return $this->imagem; }
    public function setImagem(?string $imagem): void { $this->imagem = $imagem; }

    public function getLinkProjeto(): ?string { return $this->linkProjeto; }
    public function setLinkProjeto(?string $linkProjeto): void { $this->linkProjeto = $linkProjeto; }

    public function getTecnologias(): ?string { return $this->tecnologias; }
    public function setTecnologias(?string $tecnologias): void { $this->tecnologias = $tecnologias; }

    public function getDataCriacao(): ?string { return $this->dataCriacao; }
    public function setDataCriacao(?string $dataCriacao): void { $this->dataCriacao = $dataCriacao; }
}