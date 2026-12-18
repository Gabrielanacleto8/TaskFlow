<?php

namespace App\Tabelas;

use App\Enums\AcaoCofre;
use App\Models\Credencial;
use App\Models\RegistroCofre;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Registro geral de acessos do cofre (administradores). As credenciais privadas ficam de fora.
 */
class TabelaDeRegistrosDoCofre extends Tabela
{
    public function chave(): string
    {
        return 'registros-do-cofre';
    }

    public function autorizar(): bool
    {
        return $this->usuario->can('verRegistroGeral', Credencial::class);
    }

    protected function consulta(Request $request): Builder
    {
        return RegistroCofre::query()->where('credencial_privada', false)->with('usuario:id,nome');
    }

    protected function definirColunas(): array
    {
        $acoes = [];
        foreach (AcaoCofre::cases() as $acao) {
            $acoes[$acao->value] = $acao->rotulo();
        }

        return [
            Coluna::make('registrado_em', 'Quando')->tipo('data')->ordenavel()->filtravel(naBarra: true)->icone('calendario')->largura(170)
                ->valor(fn (RegistroCofre $r) => Celula::data($r->registrado_em, comHora: true)),
            Coluna::make('usuario', 'Quem')->tipo('lista')->celula('avatar')->campo('usuario_id')
                ->filtravel(Usuario::query()->orderBy('nome')->pluck('nome', 'id')->all(), naBarra: true)->icone('usuario')->largura(200)
                ->valor(fn (RegistroCofre $r) => Celula::avatar($r->usuario?->nome) ?? 'Usuário removido'),
            Coluna::make('acao', 'Ação')->tipo('lista')->celula('selo')->ordenavel()->filtravel($acoes, naBarra: true)->icone('olho')->largura(170)
                ->valor(fn (RegistroCofre $r) => Celula::selo($r->descricao(), $r->acao === AcaoCofre::Excluiu ? 'vermelho' : 'neutro', $r->acao->icone())),
            Coluna::make('titulo_da_credencial', 'Credencial')->celula('titulo')->ordenavel()->filtravel()->principal()->largura(280)
                ->valor(fn (RegistroCofre $r) => Celula::titulo($r->titulo_da_credencial, $r->credencial_id ? null : 'excluída')),
            Coluna::make('ip', 'IP')->celula('mono')->filtravel()->aDireita()->largura(150)->valor(fn (RegistroCofre $r) => $r->ip ?? '—'),
        ];
    }

    protected function buscar(Builder $consulta, string $termo): void
    {
        $consulta->where('titulo_da_credencial', 'like', '%'.addcslashes($termo, '\\%_').'%');
    }

    protected function ordenacaoPadrao(): array
    {
        return ['coluna' => 'registrado_em', 'direcao' => 'desc'];
    }

    protected function textos(): array
    {
        return ['busca' => 'Buscar pela credencial', 'vazio' => 'Nenhum acesso registrado.', 'singular' => 'registro', 'plural' => 'registros'];
    }

    protected function abrir(Model $registro): ?array
    {
        return $registro->credencial_id ? Acao::modal('ver', 'Ver credencial', route('cofre.show', $registro->credencial_id)) : null;
    }

    protected function acoes(Model $registro): array
    {
        return array_filter([$this->abrir($registro)]);
    }
}
