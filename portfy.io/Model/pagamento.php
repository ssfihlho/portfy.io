<?php

namespace gerador_portfolio\Projeto\Model;

class Pagamento
{
    private ?int $id;
    private int $usuarioId;
    private int $planoId;
    private string $metodo;
    private float $valor;
    private string $status;
    private ?string $dataPagamento;

    public function __construct(
        int $usuarioId = 0,
        int $planoId = 0,
        string $metodo = 'cartao',
        float $valor = 0.00,
        string $status = 'aprovado',
        ?string $dataPagamento = null,
        ?int $id = null
    ) {
        $this->id = $id;
        $this->usuarioId = $usuarioId;
        $this->planoId = $planoId;
        $this->metodo = $metodo;
        $this->valor = $valor;
        $this->status = $status;
        $this->dataPagamento = $dataPagamento;
    }

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }

    public function getUsuarioId(): int { return $this->usuarioId; }
    public function setUsuarioId(int $usuarioId): void { $this->usuarioId = $usuarioId; }

    public function getPlanoId(): int { return $this->planoId; }
    public function setPlanoId(int $planoId): void { $this->planoId = $planoId; }

    public function getMetodo(): string { return $this->metodo; }
    public function setMetodo(string $metodo): void { $this->metodo = $metodo; }

    public function getValor(): float { return $this->valor; }
    public function setValor(float $valor): void { $this->valor = $valor; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): void { $this->status = $status; }

    public function getDataPagamento(): ?string { return $this->dataPagamento; }
    public function setDataPagamento(?string $dataPagamento): void { $this->dataPagamento = $dataPagamento; }
}