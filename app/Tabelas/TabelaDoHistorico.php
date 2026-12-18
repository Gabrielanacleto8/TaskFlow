<?php

namespace App\Tabelas;

use App\Enums\PrioridadeDemanda;
use App\Enums\TipoDemanda;
use App\Models\Demanda;
use App\Models\Empresa;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Histórico: demandas concluídas. O acesso por empresa vem do escopo global de Demanda.
 */
class TabelaDoHistorico extends Tabela
{
    public function chave(): string
    {
        return 'historico';
    }

    public function autorizar(): bool
    {
        return $this->usuario->can('viewAny', Demanda::class);
    }

    protected function consulta(Request $request): Builder
    {
        return Demanda::query()->concluidas()->with(['empresa:id,nome', 'responsavel:id,nome']);
    }

    public static function tomDaPrioridade(PrioridadeDemanda $prioridade): string
    {
        return match ($prioridade) {
            PrioridadeDemanda::Baixa => 'neutro',
            PrioridadeDemanda::Media => 'azul',
            PrioridadeDemanda::Alta => 'ambar',
            PrioridadeDemanda::Urgente => 'vermelho',
        };
    }

    protected function definirColunas(): array
    {
        $modulos = Demanda::query()->concluidas()->whereNotNull('modulo')->distinct()->orderBy('modulo')->limit(500)->pluck('modulo');

        return [
            Coluna::make('id', '#')->tipo('numero')->celula('mono')->ordenavel()->largura(80)->valor(fn (Demanda $d) => '#'.$d->id),
            Coluna::make('titulo', 'Demanda')->celula('titulo')->ordenavel()->principal()->fixa()->largura(320)
                ->valor(fn (Demanda $d) => Celula::titulo($d->titulo)),
            Coluna::make('tipo', 'Tipo')->tipo('lista')->celula('selo')->ordenavel()->filtravel(TipoDemanda::opcoes())->largura(170)
                ->valor(fn (Demanda $d) => Celula::selo($d->tipo->rotulo(), 'neutro', $d->tipo->icone())),
            Coluna::make('modulo', 'Módulo')->tipo('lista')->ordenavel()->filtravel($modulos->mapWithKeys(fn ($m) => [$m => $m])->all())->largura(150),
            Coluna::make('solicitante', 'Solicitante')->ordenavel()->filtravel()->largura(160),
            Coluna::make('empresa', 'Empresa')->tipo('lista')->campo('empresa_id')
                ->ordenavel(fn (Builder $q, string $direcao) => $q->orderBy(Empresa::select('nome')->whereColumn('empresas.id', 'demandas.empresa_id'), $direcao))
                ->filtravel($this->usuario->empresasAcessiveis()->orderBy('empresas.nome')->pluck('empresas.nome', 'empresas.id')->all(), naBarra: true)
                ->icone('empresa')->largura(180)
                ->valor(fn (Demanda $d) => $d->empresa->nome),
            Coluna::make('responsavel', 'Responsável')->tipo('lista')->celula('avatar')->campo('responsavel_id')
                ->ordenavel(fn (Builder $q, string $direcao) => $q->orderBy(Usuario::select('nome')->whereColumn('usuarios.id', 'demandas.responsavel_id'), $direcao))
                ->filtravel(Usuario::query()->orderBy('nome')->pluck('nome', 'id')->all(), naBarra: true)
                ->icone('usuario')->largura(180)
                ->valor(fn (Demanda $d) => Celula::avatar($d->responsavel->nome)),
            Coluna::make('prioridade', 'Prioridade')->tipo('lista')->celula('selo')
                ->ordenavel(fn (Builder $q, string $direcao) => $q->ordenarPorPrioridade($direcao))
                ->filtravel(PrioridadeDemanda::opcoes())->largura(130)
                ->valor(fn (Demanda $d) => Celula::selo($d->prioridade->rotulo(), self::tomDaPrioridade($d->prioridade))),
            Coluna::make('criado_em', 'Criada em')->tipo('data')->ordenavel()->filtravel()->aDireita()->largura(130)
                ->valor(fn (Demanda $d) => Celula::data($d->criado_em)),
            Coluna::make('concluida_em', 'Concluída em')->tipo('data')->ordenavel()->filtravel(naBarra: true)->icone('calendario')->aDireita()->largura(170)
                ->valor(function (Demanda $d) {
                    // Entregue depois do prazo: sinal com texto, nunca só cor.
                    $atrasada = $d->prazo && $d->concluida_em?->copy()->startOfDay()->gt($d->prazo);

                    return Celula::data($d->concluida_em, tom: $atrasada ? 'vermelho' : null, observacao: $atrasada ? 'após o prazo' : null);
                }),
        ];
    }

    protected function buscar(Builder $consulta, string $termo): void
    {
        $consulta->filtrar(['busca' => $termo]);
    }

    protected function ordenacaoPadrao(): array
    {
        return ['coluna' => 'concluida_em', 'direcao' => 'desc'];
    }

    protected function textos(): array
    {
        return ['busca' => 'Buscar por título, descrição ou solicitante', 'vazio' => 'Nenhuma demanda concluída encontrada.', 'singular' => 'demanda', 'plural' => 'demandas'];
    }

    protected function filtrosDeParametrosAntigos(Request $request): array
    {
        return array_filter([
            'empresa' => $request->query('empresa_id'),
            'responsavel' => $request->query('responsavel_id'),
            'tipo' => $request->query('tipo'),
            'modulo' => $request->query('modulo'),
            'prioridade' => $request->query('prioridade'),
            'criado_em' => array_filter(['de' => $request->query('data_inicial'), 'ate' => $request->query('data_final')]) ?: null,
            'concluida_em' => array_filter(['de' => $request->query('concluida_de'), 'ate' => $request->query('concluida_ate')]) ?: null,
        ], fn ($valor) => $valor !== null && $valor !== '' && $valor !== []);
    }

    protected function acoes(Model $demanda): array
    {
        return array_filter([
            Acao::modal('ver', 'Ver detalhes', route('demandas.show', $demanda)),
            $this->usuario->can('delete', $demanda)
                ? Acao::excluir(route('demandas.destroy', $demanda), "Excluir a demanda \"{$demanda->titulo}\"? O histórico de movimentações também será removido.")
                : null,
        ]);
    }

    protected function abrir(Model $demanda): ?array
    {
        return Acao::modal('ver', 'Ver detalhes', route('demandas.show', $demanda));
    }

    protected function acoesEmMassa(): array
    {
        return [
            ...parent::acoesEmMassa(),
            Acao::emMassa('excluir', 'Excluir', 'excluir', 'lixeira', confirmacao: 'Excluir as demandas selecionadas? O histórico de movimentações também será removido.', perigo: true),
        ];
    }
}
