<?php
namespace gerador_portfolio\Projeto\Model;

class Usuario
{
    private ?int $id;
    private string $nome;
    private ?string $slugPortfolio;
    private string $email;
    private string $senha;
    private ?string $telefone;
    private ?string $endereco;
    private ?string $tituloProfissional;
    private ?string $biografia;
    private ?string $fotoPerfil;
    private int $planoId;
    private int $templateId;
    private string $corPersonalizada;
    private ?string $layoutJson;
    private ?string $identidadeVisualJson;
    private string $statusPublicacao;
    private ?string $dataCadastro;

    public function __construct(
        string $nome = '',
        string $email = '',
        string $senha = '',
        ?string $telefone = null,
        ?string $endereco = null,
        ?string $tituloProfissional = null,
        ?string $biografia = null,
        ?string $fotoPerfil = null,
        int $planoId = 1,
        int $templateId = 1,
        string $corPersonalizada = '#00b8c8',
        ?string $slugPortfolio = null,
        ?string $layoutJson = null,
        ?string $identidadeVisualJson = null,
        string $statusPublicacao = 'rascunho',
        ?string $dataCadastro = null,
        ?int $id = null
    ) {
        $this->id = $id;
        $this->nome = $nome;
        $this->slugPortfolio = $slugPortfolio;
        $this->email = $email;
        $this->senha = $senha;
        $this->telefone = $telefone;
        $this->endereco = $endereco;
        $this->tituloProfissional = $tituloProfissional;
        $this->biografia = $biografia;
        $this->fotoPerfil = $fotoPerfil;
        $this->planoId = $planoId;
        $this->templateId = $templateId;
        $this->corPersonalizada = $corPersonalizada;
        $this->layoutJson = $layoutJson;
        $this->identidadeVisualJson = $identidadeVisualJson;
        $this->statusPublicacao = $statusPublicacao;
        $this->dataCadastro = $dataCadastro;
    }

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }

    public function getNome(): string { return $this->nome; }
    public function setNome(string $nome): void { $this->nome = $nome; }

    public function getSlugPortfolio(): ?string { return $this->slugPortfolio; }
    public function setSlugPortfolio(?string $slugPortfolio): void { $this->slugPortfolio = $slugPortfolio; }

    public function getEmail(): string { return $this->email; }
    public function setEmail(string $email): void { $this->email = $email; }

    public function getSenha(): string { return $this->senha; }
    public function setSenha(string $senha): void { $this->senha = $senha; }

    public function getTelefone(): ?string { return $this->telefone; }
    public function setTelefone(?string $telefone): void { $this->telefone = $telefone; }

    public function getEndereco(): ?string { return $this->endereco; }
    public function setEndereco(?string $endereco): void { $this->endereco = $endereco; }

    public function getTituloProfissional(): ?string { return $this->tituloProfissional; }
    public function setTituloProfissional(?string $tituloProfissional): void { $this->tituloProfissional = $tituloProfissional; }

    public function getBiografia(): ?string { return $this->biografia; }
    public function setBiografia(?string $biografia): void { $this->biografia = $biografia; }

    public function getFotoPerfil(): ?string { return $this->fotoPerfil; }
    public function setFotoPerfil(?string $fotoPerfil): void { $this->fotoPerfil = $fotoPerfil; }

    public function getPlanoId(): int { return $this->planoId; }
    public function setPlanoId(int $planoId): void { $this->planoId = $planoId; }

    public function getTemplateId(): int { return $this->templateId; }
    public function setTemplateId(int $templateId): void { $this->templateId = $templateId; }

    public function getCorPersonalizada(): string { return $this->corPersonalizada; }
    public function setCorPersonalizada(string $corPersonalizada): void { $this->corPersonalizada = $corPersonalizada; }

    public function getLayoutJson(): ?string { return $this->layoutJson; }
    public function setLayoutJson(?string $layoutJson): void { $this->layoutJson = $layoutJson; }

    public function getIdentidadeVisualJson(): ?string { return $this->identidadeVisualJson; }
    public function setIdentidadeVisualJson(?string $identidadeVisualJson): void { $this->identidadeVisualJson = $identidadeVisualJson; }

    public function getStatusPublicacao(): string { return $this->statusPublicacao; }
    public function setStatusPublicacao(string $statusPublicacao): void { $this->statusPublicacao = $statusPublicacao; }

    public function getDataCadastro(): ?string { return $this->dataCadastro; }
    public function setDataCadastro(?string $dataCadastro): void { $this->dataCadastro = $dataCadastro; }
}