<?php

namespace App\Tabelas;

use App\Models\Usuario;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class TabelaDeUsuarios extends Tabela
{
    public function chave(): string
    {
        return 'usuarios';
    }

    public function autorizar(): bool
    {
        return $this->usuario->can('viewAny', Usuario::class);
    }

    protected function consulta(Request $request): Builder
    {
        return Usuario::query()->withCount(['demandasSobResponsabilidade', 'empresas']);
    }

    protected function definirColunas(): array
    {
        return [
            Coluna::make('nome', 'Nome')->celula('avatar')->ordenavel()->filtravel()->principal()->fixa()->largura(260)
                ->valor(fn (Usuario $u) => Celula::avatar($u->nome)),
            Coluna::make('email', 'E-mail')->ordenavel()->filtravel()->largura(260),
            Coluna::make('perfil', 'Perfil')->tipo('lista')->celula('selo')->ordenavel(fn (Builder $q, string $direcao) => $q->orderBy('administrador', $direcao))
                ->filtravel(['administrador' => 'Administrador', 'usuario' => 'Usuário'],
                    fn (Builder $q, array $valores) => count($valores) === 1 ? $q->where('administrador', $valores[0] === 'administrador') : null,
                    naBarra: true)
                ->icone('usuario')->largura(150)
                ->valor(fn (Usuario $u) => $u->administrador ? Celula::selo('Administrador', 'violeta', 'cadeado') : Celula::selo('Usuário')),
            Coluna::make('empresas', 'Empresas')->ordenavel(fn (Builder $q, string $direcao) => $q->orderBy('acessa_todas_as_empresas', $direcao)->orderBy('empresas_count', $direcao))
                ->largura(140)
                ->valor(fn (Usuario $u) => $u->acessaTodasAsEmpresas() ? 'Todas' : $u->empresas_count.' '.($u->empresas_count === 1 ? 'empresa' : 'empresas')),
            Coluna::make('ativo', 'Situação')->tipo('booleano')->ordenavel()->filtravel(naBarra: true)->icone('circulo')->largura(120),
            Coluna::make('demandas_sob_responsabilidade_count', 'Demandas')->tipo('numero')->celula('link')->ordenavel()->aDireita()->largura(120)
                ->valor(fn (Usuario $u) => Celula::link($u->demandas_sob_responsabilidade_count, route('demandas.index', ['responsavel_id' => $u->id]))),
            Coluna::make('criado_em', 'Criado em')->tipo('data')->ordenavel()->filtravel()->aDireita()->oculta()->largura(130)
                ->valor(fn (Usuario $u) => Celula::data($u->criado_em)),
        ];
    }

    protected function buscar(Builder $consulta, string $termo): void
    {
        $padrao = '%'.addcslashes($termo, '\\%_').'%';
        $consulta->where(fn (Builder $q) => $q->where('nome', 'like', $padrao)->orWhere('email', 'like', $padrao));
    }

    protected function ordenacaoPadrao(): array
    {
        return ['coluna' => 'nome', 'direcao' => 'asc'];
    }

    protected function textos(): array
    {
        return ['busca' => 'Buscar por nome ou e-mail', 'vazio' => 'Nenhum usuário encontrado.', 'singular' => 'usuário', 'plural' => 'usuários'];
    }

    protected function acoes(Model $usuario): array
    {
        return array_filter([
            $this->usuario->can('update', $usuario) ? Acao::modal('editar', 'Editar', route('usuarios.edit', $usuario), 'editar') : null,
            $this->usuario->can('delete', $usuario) ? Acao::excluir(route('usuarios.destroy', $usuario), "Excluir o usuário \"{$usuario->nome}\"?") : null,
        ]);
    }

    protected function abrir(Model $usuario): ?array
    {
        return $this->usuario->can('update', $usuario) ? Acao::modal('editar', 'Editar', route('usuarios.edit', $usuario), 'editar') : null;
    }

    protected function acoesEmMassa(): array
    {
        return [
            ...parent::acoesEmMassa(),
            Acao::emMassa('excluir', 'Excluir', 'excluir', 'lixeira', confirmacao: 'Excluir os usuários selecionados? Quem tem demandas, movimentações ou credenciais não é excluído (inative-os).', perigo: true),
        ];
    }
}
