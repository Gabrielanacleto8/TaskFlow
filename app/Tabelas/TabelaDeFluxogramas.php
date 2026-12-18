<?php

namespace App\Tabelas;

use App\Models\Fluxograma;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class TabelaDeFluxogramas extends Tabela
{
    public function chave(): string
    {
        return 'fluxogramas';
    }

    public function autorizar(): bool
    {
        return $this->usuario->can('viewAny', Fluxograma::class);
    }

    protected function consulta(Request $request): Builder
    {
        return Fluxograma::query()->visiveisPara($this->usuario)->with(['processo:id,nome', 'documento:id,titulo', 'usuario:id,nome']);
    }

    protected function definirColunas(): array
    {
        return [
            Coluna::make('nome', 'Nome')->celula('titulo')->ordenavel(fn (Builder $q, string $d) => $q->orderBy('fluxogramas.nome', $d))
                ->filtravel()->campo('fluxogramas.nome')->principal()->fixa()->largura(300)
                ->valor(fn (Fluxograma $f) => Celula::titulo($f->nome, $f->descricao, route('documentacao.fluxogramas.show', $f))),
            Coluna::make('processo', 'Processo')->largura(220)->valor(fn (Fluxograma $f) => $f->processo?->nome ?? '—'),
            Coluna::make('documento', 'Documento')->largura(220)->valor(fn (Fluxograma $f) => $f->documento?->titulo ?? '—'),
            Coluna::make('usuario', 'Criado por')->tipo('lista')->celula('avatar')->campo('fluxogramas.usuario_id')
                ->filtravel(Usuario::query()->orderBy('nome')->pluck('nome', 'id')->all(), naBarra: true)->icone('usuario')->largura(180)
                ->valor(fn (Fluxograma $f) => Celula::avatar($f->usuario?->nome)),
            Coluna::make('atualizado_em', 'Atualizado')->tipo('data')->campo('fluxogramas.atualizado_em')
                ->ordenavel(fn (Builder $q, string $d) => $q->orderBy('fluxogramas.atualizado_em', $d))->filtravel()->aDireita()->largura(150)
                ->valor(fn (Fluxograma $f) => Celula::data($f->atualizado_em, comHora: true)),
        ];
    }

    protected function buscar(Builder $consulta, string $termo): void
    {
        $consulta->pesquisar($termo);
    }

    protected function ordenacaoPadrao(): array
    {
        return ['coluna' => 'atualizado_em', 'direcao' => 'desc'];
    }

    protected function textos(): array
    {
        return ['busca' => 'Buscar fluxograma', 'vazio' => 'Nenhum fluxograma encontrado.', 'singular' => 'fluxograma', 'plural' => 'fluxogramas'];
    }

    protected function acoes(Model $fluxograma): array
    {
        return [Acao::link('abrir', 'Abrir', route('documentacao.fluxogramas.show', $fluxograma))];
    }

    protected function abrir(Model $fluxograma): ?array
    {
        return Acao::link('abrir', 'Abrir', route('documentacao.fluxogramas.show', $fluxograma));
    }
}
