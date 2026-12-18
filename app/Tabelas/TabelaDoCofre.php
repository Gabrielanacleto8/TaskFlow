<?php

namespace App\Tabelas;

use App\Enums\TipoCredencial;
use App\Models\Credencial;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Cofre de senhas. Nenhum segredo entra nas linhas: só se o campo está preenchido.
 * Copiar usa a rota "revelar" (com registro), como nas demais telas do cofre.
 */
class TabelaDoCofre extends Tabela
{
    public function chave(): string
    {
        return 'cofre';
    }

    public function autorizar(): bool
    {
        return $this->usuario->can('viewAny', Credencial::class);
    }

    protected function consulta(Request $request): Builder
    {
        return Credencial::query()->visiveisPara($this->usuario)->with('empresa:id,nome');
    }

    protected function definirColunas(): array
    {
        $visibilidade = ['privadas' => 'Só as minhas privadas']
            + $this->usuario->empresasAcessiveis()->orderBy('empresas.nome')->pluck('empresas.nome', 'empresas.id')->all();

        return [
            Coluna::make('titulo', 'Credencial')->celula('titulo')->ordenavel()->filtravel()->principal()->fixa()->largura(300)
                ->valor(fn (Credencial $c) => Celula::titulo($c->titulo, icone: $c->tipo->icone())),
            Coluna::make('tipo', 'Tipo')->tipo('lista')->ordenavel()->filtravel(TipoCredencial::opcoes(), naBarra: true)->icone('etiqueta')->largura(200)
                ->valor(fn (Credencial $c) => $c->tipo->rotulo()),
            Coluna::make('endereco', 'Endereço')->ordenavel()->filtravel()->largura(240)->valor(fn (Credencial $c) => $c->endereco ?: '—'),
            Coluna::make('visibilidade', 'Quem pode ver')->tipo('lista')->celula('selo')
                ->filtravel($visibilidade, function (Builder $q, array $valores) {
                    $empresas = array_map('intval', array_filter($valores, 'ctype_digit'));
                    $q->where(fn (Builder $c) => $c
                        ->when(in_array('privadas', $valores, true), fn ($c) => $c->orWhereNull('empresa_id'))
                        ->when($empresas !== [], fn ($c) => $c->orWhereIn('empresa_id', $empresas)));
                }, naBarra: true)
                ->icone('cadeado')->largura(200)
                ->valor(fn (Credencial $c) => $c->ehPrivada() ? Celula::selo('Só eu', 'neutro', 'cadeado') : Celula::selo($c->empresa->nome, 'azul', 'empresa')),
            Coluna::make('usuario', 'Usuário')->celula('mono')->largura(120)
                ->valor(fn (Credencial $c) => $c->camposPreenchidos()['usuario'] ? '••••••••' : '—'),
            Coluna::make('senha_alterada_em', 'Senha alterada')->tipo('data')->ordenavel()->filtravel()->aDireita()->largura(150)
                ->valor(fn (Credencial $c) => Celula::data($c->senha_alterada_em)),
        ];
    }

    protected function buscar(Builder $consulta, string $termo): void
    {
        $padrao = '%'.addcslashes($termo, '\\%_').'%';
        $consulta->where(fn (Builder $q) => $q->where('titulo', 'like', $padrao)->orWhere('endereco', 'like', $padrao));
    }

    protected function ordenacaoPadrao(): array
    {
        return ['coluna' => 'titulo', 'direcao' => 'asc'];
    }

    protected function textos(): array
    {
        return ['busca' => 'Buscar por título ou endereço', 'vazio' => 'Nenhuma credencial encontrada.', 'singular' => 'credencial', 'plural' => 'credenciais'];
    }

    protected function filtrosDeParametrosAntigos(Request $request): array
    {
        return array_filter([
            'tipo' => $request->query('tipo'),
            'visibilidade' => $request->query('empresa'),
        ], fn ($valor) => filled($valor));
    }

    protected function acoes(Model $credencial): array
    {
        $preenchidos = $credencial->camposPreenchidos();
        $urlRevelar = route('cofre.revelar', $credencial);

        return array_filter([
            Acao::modal('ver', 'Ver detalhes', route('cofre.show', $credencial)),
            $preenchidos['usuario'] ? Acao::copiarSegredo('copiar-usuario', 'Copiar usuário', $urlRevelar, 'usuario', 'usuario') : null,
            $preenchidos['senha'] ? Acao::copiarSegredo('copiar-senha', 'Copiar senha', $urlRevelar, 'senha') : null,
            $this->usuario->can('update', $credencial) ? Acao::modal('editar', 'Editar', route('cofre.edit', $credencial), 'editar') : null,
            $this->usuario->can('delete', $credencial)
                ? Acao::excluir(route('cofre.destroy', $credencial), "Excluir a credencial \"{$credencial->titulo}\"? Os segredos serão apagados e não poderão ser recuperados.")
                : null,
        ]);
    }

    protected function abrir(Model $credencial): ?array
    {
        return Acao::modal('ver', 'Ver detalhes', route('cofre.show', $credencial));
    }

    /** Sem exportação: nem os metadados do cofre saem em arquivo. */
    protected function acoesEmMassa(): array
    {
        return [
            Acao::emMassa('excluir', 'Excluir', 'excluir', 'lixeira', confirmacao: 'Excluir as credenciais selecionadas? Os segredos serão apagados e não poderão ser recuperados.', perigo: true),
        ];
    }
}
