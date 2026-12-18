<?php

namespace App\Tabelas;

use App\Models\CategoriaDocumento;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class TabelaDeCategorias extends Tabela
{
    public function chave(): string
    {
        return 'categorias';
    }

    public function autorizar(): bool
    {
        return $this->usuario->can('viewAny', CategoriaDocumento::class);
    }

    protected function consulta(Request $request): Builder
    {
        return CategoriaDocumento::query()->withCount('documentos');
    }

    protected function definirColunas(): array
    {
        return [
            Coluna::make('nome', 'Nome')->celula('titulo')->ordenavel()->filtravel()->principal()->fixa()->largura(240)
                ->valor(fn (CategoriaDocumento $c) => Celula::titulo($c->nome)),
            Coluna::make('descricao', 'Descrição')->filtravel()->largura(360)->valor(fn (CategoriaDocumento $c) => $c->descricao ?? '—'),
            Coluna::make('ativo', 'Situação')->tipo('booleano')->ordenavel()->filtravel(naBarra: true)->icone('circulo')->largura(120),
            Coluna::make('documentos_count', 'Documentos')->tipo('numero')->celula('link')->ordenavel()->aDireita()->largura(130)
                ->valor(fn (CategoriaDocumento $c) => Celula::link($c->documentos_count, route('documentacao.documentos.index', ['categoria_id' => [$c->id]]))),
        ];
    }

    protected function buscar(Builder $consulta, string $termo): void
    {
        $consulta->where('nome', 'like', '%'.addcslashes($termo, '\\%_').'%');
    }

    protected function ordenacaoPadrao(): array
    {
        return ['coluna' => 'nome', 'direcao' => 'asc'];
    }

    protected function textos(): array
    {
        return ['busca' => 'Buscar categoria pelo nome', 'vazio' => 'Nenhuma categoria encontrada.', 'singular' => 'categoria', 'plural' => 'categorias'];
    }

    protected function acoes(Model $categoria): array
    {
        return array_filter([
            $this->usuario->can('update', $categoria) ? Acao::modal('editar', 'Editar', route('documentacao.categorias.edit', $categoria), 'editar') : null,
            $this->usuario->can('delete', $categoria) ? Acao::excluir(route('documentacao.categorias.destroy', $categoria), "Excluir a categoria \"{$categoria->nome}\"?") : null,
        ]);
    }

    protected function abrir(Model $categoria): ?array
    {
        return $this->usuario->can('update', $categoria) ? Acao::modal('editar', 'Editar', route('documentacao.categorias.edit', $categoria), 'editar') : null;
    }

    protected function acoesEmMassa(): array
    {
        return [
            ...parent::acoesEmMassa(),
            Acao::emMassa('excluir', 'Excluir', 'excluir', 'lixeira', confirmacao: 'Excluir as categorias selecionadas?', perigo: true),
        ];
    }
}
