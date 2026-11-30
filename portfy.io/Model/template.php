<?php
namespace gerador_portfolio\Projeto\Model;


class Template
{
    private ?int $id;
    private string $nome;
    private string $arquivoCss;
    private ?string $previewImg;
    private int $planoMinimoId;

    public function __construct(
        string $nome = '',
        string $arquivoCss = 'tema-minimal.css',
        ?string $previewImg = null,
        int $planoMinimoId = 1,
        ?int $id = null
    ) {
        $this->id = $id;
        $this->nome = $nome;
        $this->arquivoCss = $arquivoCss;
        $this->previewImg = $previewImg;
        $this->planoMinimoId = $planoMinimoId;
    }

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }

    public function getNome(): string { return $this->nome; }
    public function setNome(string $nome): void { $this->nome = $nome; }

    public function getArquivoCss(): string { return $this->arquivoCss; }
    public function setArquivoCss(string $arquivoCss): void { $this->arquivoCss = $arquivoCss; }

    public function getPreviewImg(): ?string { return $this->previewImg; }
    public function setPreviewImg(?string $previewImg): void { $this->previewImg = $previewImg; }

    public function getPlanoMinimoId(): int { return $this->planoMinimoId; }
    public function setPlanoMinimoId(int $planoMinimoId): void { $this->planoMinimoId = $planoMinimoId; }
}