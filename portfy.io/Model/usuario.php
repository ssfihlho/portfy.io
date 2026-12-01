<?php

namespace gerador_portfolio\Projeto\Model;

class Usuario
{
    private ?int $id;
    private string $nome;
    private string $email;
    private ?string $senha;
    private ?string $telefone;
    private ?string $endereco;
    private ?string $tituloProfissional;
    private ?string $biografia;
    private ?string $fotoPerfil;
    private string $perfil;
    private string $status;
    private ?string $googleId;
    private ?string $appleId;
    private ?string $tokenRecuperacao;
    private ?string $tokenExpiracao;
    private int $planoId;
    private int $templateId;
    private string $corPersonalizada;
    private ?string $dataCadastro;

    public function __construct(
        string $nome = '',
        string $email = '',
        ?string $senha = null,
        ?string $telefone = null,
        ?string $endereco = null,
        ?string $tituloProfissional = null,
        ?string $biografia = null,
        ?string $fotoPerfil = null,
        string $perfil = 'cliente',
        string $status = 'ativo',
        ?string $googleId = null,
        ?string $appleId = null,
        int $planoId = 1,
        int $templateId = 1,
        string $corPersonalizada = '#00b8c8',
        ?string $dataCadastro = null,
        ?int $id = null
    ) {
        $this->id = $id;
        $this->nome = $nome;
        $this->email = $email;
        $this->senha = $senha;
        $this->telefone = $telefone;
        $this->endereco = $endereco;
        $this->tituloProfissional = $tituloProfissional;
        $this->biografia = $biografia;
        $this->fotoPerfil = $fotoPerfil;
        $this->perfil = $perfil;
        $this->status = $status;
        $this->googleId = $googleId;
        $this->appleId = $appleId;
        $this->tokenRecuperacao = null;
        $this->tokenExpiracao = null;
        $this->planoId = $planoId;
        $this->templateId = $templateId;
        $this->corPersonalizada = $corPersonalizada;
        $this->dataCadastro = $dataCadastro;
    }

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }

    public function getNome(): string { return $this->nome; }
    public function setNome(string $nome): void { $this->nome = $nome; }

    public function getEmail(): string { return $this->email; }
    public function setEmail(string $email): void { $this->email = $email; }

    public function getSenha(): ?string { return $this->senha; }
    public function setSenha(?string $senha): void { $this->senha = $senha; }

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

    public function getPerfil(): string { return $this->perfil; }
    public function setPerfil(string $perfil): void { $this->perfil = $perfil; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): void { $this->status = $status; }

    public function getGoogleId(): ?string { return $this->googleId; }
    public function setGoogleId(?string $googleId): void { $this->googleId = $googleId; }

    public function getAppleId(): ?string { return $this->appleId; }
    public function setAppleId(?string $appleId): void { $this->appleId = $appleId; }

    public function getTokenRecuperacao(): ?string { return $this->tokenRecuperacao; }
    public function setTokenRecuperacao(?string $tokenRecuperacao): void { $this->tokenRecuperacao = $tokenRecuperacao; }

    public function getTokenExpiracao(): ?string { return $this->tokenExpiracao; }
    public function setTokenExpiracao(?string $tokenExpiracao): void { $this->tokenExpiracao = $tokenExpiracao; }

    public function getPlanoId(): int { return $this->planoId; }
    public function setPlanoId(int $planoId): void { $this->planoId = $planoId; }

    public function getTemplateId(): int { return $this->templateId; }
    public function setTemplateId(int $templateId): void { $this->templateId = $templateId; }

    public function getCorPersonalizada(): string { return $this->corPersonalizada; }
    public function setCorPersonalizada(string $corPersonalizada): void { $this->corPersonalizada = $corPersonalizada; }

    public function getDataCadastro(): ?string { return $this->dataCadastro; }
    public function setDataCadastro(?string $dataCadastro): void { $this->dataCadastro = $dataCadastro; }
}