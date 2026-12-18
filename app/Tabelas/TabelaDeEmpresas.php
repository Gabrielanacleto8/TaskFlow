<?php

namespace App\Tabelas;

use App\Models\Empresa;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class TabelaDeEmpresas extends Tabela
{
    public function chave(): string
    {
        return 'empresas';
    }

    public function autorizar(): bool
    {
        return $this->usuario->can('viewAny', Empresa::class);
    }

    protected function consulta(Request $request): Builder
    {
        return Empresa::query()->withCount('demandas');
    }

    protected function definirColunas(): array
    {
        return [
            Coluna::make('id', '#')->tipo('numero')->celula('mono')->ordenavel()->largura(72)->valor(fn (Empresa $e) => '#'.$e->id),
            Coluna::make('nome', 'Nome')->celula('titulo')->ordenavel()->filtravel()->principal()->fixa()->largura(280)
                ->valor(fn (Empresa $e) => Celula::titulo($e->nome)),
            Coluna::make('ativo', 'Situação')->tipo('booleano')->ordenavel()->filtravel(naBarra: true)->icone('circulo')->largura(120)
                ->valor(fn (Empresa $e) => $e->ativo),
            Coluna::make('demandas_count', 'Demandas')->tipo('numero')->celula('link')->ordenavel()->filtravel(
                filtrarCom: fn (Builder $q, array $intervalo) => $q
                    ->when(isset($intervalo['min']), fn ($q) => $q->has('demandas', '>=', (int) $intervalo['min']))
                    ->when(isset($intervalo['max']), fn ($q) => $q->has('demandas', '<=', (int) $intervalo['max'])),
            )->aDireita()->largura(120)
                ->valor(fn (Empresa $e) => Celula::link($e->demandas_count, route('demandas.index', ['empresa_id' => $e->id]))),
            Coluna::make('criado_em', 'Criada em')->tipo('data')->ordenavel()->filtravel()->aDireita()->largura(130)
                ->valor(fn (Empresa $e) => Celula::data($e->criado_em)),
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
        return ['busca' => 'Buscar empresa pelo nome', 'vazio' => 'Nenhuma empresa encontrada.', 'singular' => 'empresa', 'plural' => 'empresas'];
    }

    protected function acoes(Model $empresa): array
    {
        return array_filter([
            $this->usuario->can('update', $empresa) ? Acao::modal('editar', 'Editar', route('empresas.edit', $empresa), 'editar') : null,
            $this->usuario->can('delete', $empresa) ? Acao::excluir(route('empresas.destroy', $empresa), "Excluir a empresa \"{$empresa->nome}\"?") : null,
        ]);
    }

    protected function abrir(Model $empresa): ?array
    {
        return $this->usuario->can('update', $empresa) ? Acao::modal('editar', 'Editar', route('empresas.edit', $empresa), 'editar') : null;
    }

    protected function acoesEmMassa(): array
    {
        return [
            ...parent::acoesEmMassa(),
            Acao::emMassa('excluir', 'Excluir', 'excluir', 'lixeira', confirmacao: 'Excluir as empresas selecionadas? Empresas com demandas ou credenciais não são excluídas.', perigo: true),
        ];
    }
}
