<?php

namespace App\Tabelas;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Definição de uma coluna da tabela de dados. Uma única definição serve para:
 * - o servidor: ordenação, filtro por tipo e valor de cada célula;
 * - o navegador: título, tipo de célula, largura, visibilidade, fixação e filtro (via toArray()).
 *
 * Tipos (definem o filtro): texto, numero, data, lista, booleano.
 * Células (definem a exibição): texto, titulo, mono, numero, data, selo, avatar, link, situacao, etiquetas.
 */
class Coluna
{
    public const TIPOS = ['texto', 'numero', 'data', 'lista', 'booleano'];

    private string $tipo = 'texto';

    private ?string $celula = null;

    private ?string $campo = null;

    private bool $ordenavel = false;

    private bool $filtravel = false;

    private bool $filtroNaBarra = false;

    /** @var array<string, string> valor => rótulo (filtro de lista) */
    private array $opcoes = [];

    private int $largura = 160;

    private bool $visivel = true;

    private bool $ocultavel = true;

    private bool $fixa = false;

    private bool $principal = false;

    private string $alinhamento = 'esquerda';

    private ?string $icone = null;

    private ?Closure $valor = null;

    private ?Closure $ordenarCom = null;

    private ?Closure $filtrarCom = null;

    public function __construct(public readonly string $id, public readonly string $rotulo) {}

    public static function make(string $id, string $rotulo): self
    {
        return new self($id, $rotulo);
    }

    public function tipo(string $tipo): self
    {
        $this->tipo = in_array($tipo, self::TIPOS, true) ? $tipo : 'texto';

        return $this;
    }

    public function celula(string $celula): self
    {
        $this->celula = $celula;

        return $this;
    }

    /** Coluna do banco usada na ordenação e no filtro padrão (padrão: o id da coluna). */
    public function campo(string $campo): self
    {
        $this->campo = $campo;

        return $this;
    }

    public function ordenavel(?Closure $ordenarCom = null): self
    {
        $this->ordenavel = true;
        $this->ordenarCom = $ordenarCom;

        return $this;
    }

    /**
     * @param  array<string|int, string>  $opcoes
     */
    public function filtravel(array $opcoes = [], ?Closure $filtrarCom = null, bool $naBarra = false): self
    {
        $this->filtravel = true;
        $this->opcoes = array_combine(array_map('strval', array_keys($opcoes)), array_values($opcoes));
        $this->filtrarCom = $filtrarCom;
        $this->filtroNaBarra = $naBarra;

        return $this;
    }

    public function largura(int $pixels): self
    {
        $this->largura = $pixels;

        return $this;
    }

    public function oculta(): self
    {
        $this->visivel = false;

        return $this;
    }

    /** Coluna que não pode ser escondida (ex.: o título). */
    public function sempreVisivel(): self
    {
        $this->ocultavel = false;

        return $this;
    }

    public function fixa(): self
    {
        $this->fixa = true;

        return $this;
    }

    /** Coluna usada como título do cartão no celular. */
    public function principal(): self
    {
        $this->principal = true;
        $this->ocultavel = false;

        return $this;
    }

    public function aDireita(): self
    {
        $this->alinhamento = 'direita';

        return $this;
    }

    public function icone(string $icone): self
    {
        $this->icone = $icone;

        return $this;
    }

    /** Valor da célula: escalar ou array no formato da célula (ex.: ['texto' => ..., 'tom' => ...]). */
    public function valor(Closure $valor): self
    {
        $this->valor = $valor;

        return $this;
    }

    public function ehOrdenavel(): bool
    {
        return $this->ordenavel;
    }

    public function ehFiltravel(): bool
    {
        return $this->filtravel;
    }

    public function tipoDoFiltro(): string
    {
        return $this->tipo;
    }

    /** @return array<string, string> */
    public function opcoes(): array
    {
        return $this->opcoes;
    }

    public function valorPara(Model $registro): mixed
    {
        return $this->valor ? ($this->valor)($registro) : data_get($registro, $this->id);
    }

    public function ordenar(Builder $consulta, string $direcao): void
    {
        $this->ordenarCom
            ? ($this->ordenarCom)($consulta, $direcao)
            : $consulta->orderBy($this->campo ?? $this->id, $direcao);
    }

    /**
     * Aplica o filtro já validado (ver Tabela::normalizarFiltro).
     */
    public function filtrar(Builder $consulta, mixed $valor): void
    {
        if ($this->filtrarCom) {
            ($this->filtrarCom)($consulta, $valor);

            return;
        }

        $campo = $this->campo ?? $this->id;

        match ($this->tipo) {
            'lista' => $consulta->whereIn($campo, $valor),
            'texto' => $consulta->where($campo, 'like', '%'.addcslashes($valor, '\\%_').'%'),
            'booleano' => $consulta->where($campo, $valor),
            'numero' => $consulta
                ->when(isset($valor['min']), fn (Builder $q) => $q->where($campo, '>=', $valor['min']))
                ->when(isset($valor['max']), fn (Builder $q) => $q->where($campo, '<=', $valor['max'])),
            'data' => $consulta
                ->when(isset($valor['de']), fn (Builder $q) => $q->whereDate($campo, '>=', $valor['de']))
                ->when(isset($valor['ate']), fn (Builder $q) => $q->whereDate($campo, '<=', $valor['ate'])),
        };
    }

    /**
     * Definição enviada ao navegador.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'rotulo' => $this->rotulo,
            'tipo' => $this->tipo,
            'celula' => $this->celula ?? match ($this->tipo) {
                'numero' => 'numero',
                'data' => 'data',
                'booleano' => 'situacao',
                default => 'texto',
            },
            'ordenavel' => $this->ordenavel,
            'filtravel' => $this->filtravel,
            'filtroNaBarra' => $this->filtroNaBarra,
            'opcoes' => array_map(fn ($valor, $rotulo) => ['valor' => (string) $valor, 'rotulo' => $rotulo], array_keys($this->opcoes), $this->opcoes),
            'largura' => $this->largura,
            'visivel' => $this->visivel,
            'ocultavel' => $this->ocultavel,
            'fixa' => $this->fixa,
            'principal' => $this->principal,
            'alinhamento' => $this->alinhamento,
            'icone' => $this->icone,
        ];
    }
}
