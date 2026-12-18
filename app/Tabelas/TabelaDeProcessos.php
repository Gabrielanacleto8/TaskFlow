<?php

namespace App\Tabelas;

use App\Enums\StatusProcesso;
use App\Models\Empresa;
use App\Models\Processo;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class TabelaDeProcessos extends Tabela
{
    public function chave(): string
    {
        return 'processos';
    }

    public function autorizar(): bool
    {
        return $this->usuario->can('viewAny', Processo::class);
    }

    protected function consulta(Request $request): Builder
    {
        return Processo::query()->visiveisPara($this->usuario)->with(['empresa:id,nome', 'responsavel:id,nome'])->withCount('etapas');
    }

    public static function tomDoStatus(StatusProcesso $status): string
    {
        return match ($status) {
            StatusProcesso::EmElaboracao => 'ambar',
            StatusProcesso::Ativo => 'verde',
            StatusProcesso::Descontinuado => 'neutro',
        };
    }

    protected function definirColunas(): array
    {
        return [
            Coluna::make('nome', 'Processo')->celula('titulo')->campo('processos.nome')
                ->ordenavel(fn (Builder $q, string $d) => $q->orderBy('processos.nome', $d))->filtravel()->principal()->fixa()->largura(280)
                ->valor(fn (Processo $p) => Celula::titulo($p->nome, url: route('documentacao.processos.show', $p))),
            Coluna::make('empresa', 'Empresa')->tipo('lista')->campo('processos.empresa_id')
                ->ordenavel(fn (Builder $q, string $d) => $q->orderBy(Empresa::select('nome')->whereColumn('empresas.id', 'processos.empresa_id'), $d))
                ->filtravel($this->usuario->empresasAcessiveis()->orderBy('empresas.nome')->pluck('empresas.nome', 'empresas.id')->all(), naBarra: true)
                ->icone('empresa')->largura(180)
                ->valor(fn (Processo $p) => $p->empresa?->nome ?? 'Todas'),
            Coluna::make('departamento', 'Departamento')->campo('processos.departamento')
                ->ordenavel(fn (Builder $q, string $d) => $q->orderBy('processos.departamento', $d))->filtravel()->largura(160)
                ->valor(fn (Processo $p) => $p->departamento ?? '—'),
            Coluna::make('responsavel', 'Responsável')->tipo('lista')->celula('avatar')->campo('processos.responsavel_id')
                ->ordenavel(fn (Builder $q, string $d) => $q->orderBy(Usuario::select('nome')->whereColumn('usuarios.id', 'processos.responsavel_id'), $d))
                ->filtravel(Usuario::query()->orderBy('nome')->pluck('nome', 'id')->all())->largura(180)
                ->valor(fn (Processo $p) => Celula::avatar($p->responsavel->nome)),
            Coluna::make('etapas_count', 'Etapas')->tipo('numero')->celula('numero')->ordenavel()->aDireita()->largura(100),
            Coluna::make('status', 'Status')->tipo('lista')->celula('selo')->campo('processos.status')
                ->ordenavel(fn (Builder $q, string $d) => $q->orderBy('processos.status', $d))
                ->filtravel(StatusProcesso::opcoes(), naBarra: true)->icone('circulo')->largura(150)
                ->valor(fn (Processo $p) => Celula::selo($p->status->rotulo(), self::tomDoStatus($p->status))),
            Coluna::make('atualizado_em', 'Atualizado')->tipo('data')->campo('processos.atualizado_em')
                ->ordenavel(fn (Builder $q, string $d) => $q->orderBy('processos.atualizado_em', $d))->filtravel()->aDireita()->largura(130)
                ->valor(fn (Processo $p) => Celula::data($p->atualizado_em)),
        ];
    }

    protected function buscar(Builder $consulta, string $termo): void
    {
        $consulta->pesquisar($termo);
    }

    protected function ordenacaoPadrao(): array
    {
        return ['coluna' => 'nome', 'direcao' => 'asc'];
    }

    protected function textos(): array
    {
        return ['busca' => 'Nome, objetivo, departamento, etapa', 'vazio' => 'Nenhum processo encontrado.', 'singular' => 'processo', 'plural' => 'processos'];
    }

    protected function filtrosDeParametrosAntigos(Request $request): array
    {
        return array_filter([
            'status' => $request->query('status'),
            'empresa' => $request->query('empresa_id'),
        ], fn ($valor) => filled($valor));
    }

    protected function acoes(Model $processo): array
    {
        return [Acao::link('abrir', 'Abrir', route('documentacao.processos.show', $processo))];
    }

    protected function abrir(Model $processo): ?array
    {
        return Acao::link('abrir', 'Abrir', route('documentacao.processos.show', $processo));
    }
}
