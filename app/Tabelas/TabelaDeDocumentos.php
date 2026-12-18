<?php

namespace App\Tabelas;

use App\Enums\StatusDocumento;
use App\Enums\TipoDocumento;
use App\Http\Requests\Documentacao\FiltroDocumentoRequest;
use App\Models\CategoriaDocumento;
use App\Models\Documento;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Documentos da Central de Documentação. A aba (área) é um parâmetro fixo da tela (contexto).
 */
class TabelaDeDocumentos extends Tabela
{
    private ?string $area = null;

    public function chave(): string
    {
        return 'documentos';
    }

    public function autorizar(): bool
    {
        return $this->usuario->can('viewAny', Documento::class);
    }

    public static function tomDoStatus(StatusDocumento $status): string
    {
        return match ($status) {
            StatusDocumento::Rascunho, StatusDocumento::Arquivado => 'neutro',
            StatusDocumento::EmRevisao => 'azul',
            StatusDocumento::AguardandoAprovacao => 'ambar',
            StatusDocumento::Publicado => 'verde',
            StatusDocumento::Rejeitado => 'vermelho',
        };
    }

    private function areaDaRequisicao(Request $request): ?string
    {
        $area = $request->query('area');
        $validas = [...array_keys(config('taskflow.documentacao.areas')), ...array_keys(FiltroDocumentoRequest::AREAS_PESSOAIS)];

        return is_string($area) && in_array($area, $validas, true) ? $area : null;
    }

    protected function contexto(Request $request): array
    {
        return array_filter(['area' => $this->areaDaRequisicao($request)]);
    }

    protected function consulta(Request $request): Builder
    {
        $usuario = $this->usuario;
        $this->area = $this->areaDaRequisicao($request);

        $consulta = Documento::query()
            ->visiveisPara($usuario)
            ->with(['categoria:id,nome', 'responsavel:id,nome', 'empresa:id,nome', 'tags:id,nome'])
            ->withExists(['favoritadoPor as favorito' => fn (Builder $q) => $q->where('usuarios.id', $usuario->id)]);

        match ($this->area) {
            'favoritos' => $consulta->whereHas('favoritadoPor', fn (Builder $q) => $q->where('usuarios.id', $usuario->id)),
            'meus' => $consulta->where(fn (Builder $q) => $q->where('autor_id', $usuario->id)->orWhere('responsavel_id', $usuario->id)),
            'arquivados' => $consulta->where('documentos.status', StatusDocumento::Arquivado->value),
            null => null,
            default => $consulta->daArea($this->area),
        };

        return $consulta;
    }

    /**
     * Arquivados ficam fora das listas, exceto na própria aba ou quando filtrados de propósito.
     */
    protected function ajustarConsulta(Builder $consulta, array $estado): void
    {
        if ($this->area !== 'arquivados' && ! in_array(StatusDocumento::Arquivado->value, $estado['filtros']['status'] ?? [], true)) {
            $consulta->where('documentos.status', '!=', StatusDocumento::Arquivado->value);
        }
    }

    protected function definirColunas(): array
    {
        return [
            Coluna::make('titulo', 'Título')->celula('titulo')->campo('documentos.titulo')
                ->ordenavel(fn (Builder $q, string $d) => $q->orderBy('documentos.titulo', $d))->filtravel()->principal()->fixa()->largura(340)
                ->valor(fn (Documento $doc) => Celula::titulo($doc->titulo, $doc->resumo, route('documentacao.documentos.show', $doc), $doc->favorito ? 'estrela' : null)),
            Coluna::make('tipo', 'Tipo')->tipo('lista')->campo('documentos.tipo')
                ->ordenavel(fn (Builder $q, string $d) => $q->orderBy('documentos.tipo', $d))->filtravel(TipoDocumento::opcoes())->largura(200)
                ->valor(fn (Documento $doc) => $doc->tipo->rotulo()),
            Coluna::make('categoria', 'Categoria')->tipo('lista')->campo('documentos.categoria_id')
                ->ordenavel(fn (Builder $q, string $d) => $q->orderBy(CategoriaDocumento::select('nome')->whereColumn('categorias_documentos.id', 'documentos.categoria_id'), $d))
                ->filtravel(CategoriaDocumento::query()->orderBy('nome')->pluck('nome', 'id')->all(), naBarra: true)->icone('etiqueta')->largura(170)
                ->valor(fn (Documento $doc) => $doc->categoria?->nome ?? '—'),
            Coluna::make('status', 'Status')->tipo('lista')->celula('selo')->campo('documentos.status')
                ->ordenavel(fn (Builder $q, string $d) => $q->orderBy('documentos.status', $d))
                ->filtravel(StatusDocumento::opcoes(), naBarra: true)->icone('circulo')->largura(170)
                ->valor(fn (Documento $doc) => Celula::selo($doc->status->rotulo(), self::tomDoStatus($doc->status))),
            Coluna::make('responsavel', 'Responsável')->tipo('lista')->celula('avatar')->campo('documentos.responsavel_id')
                ->ordenavel(fn (Builder $q, string $d) => $q->orderBy(Usuario::select('nome')->whereColumn('usuarios.id', 'documentos.responsavel_id'), $d))
                ->filtravel(Usuario::query()->orderBy('nome')->pluck('nome', 'id')->all(), naBarra: true)->icone('usuario')->largura(180)
                ->valor(fn (Documento $doc) => Celula::avatar($doc->responsavel?->nome) ?? 'Sem responsável'),
            Coluna::make('empresa', 'Empresa')->tipo('lista')->campo('documentos.empresa_id')
                ->filtravel($this->usuario->empresasAcessiveis()->orderBy('empresas.nome')->pluck('empresas.nome', 'empresas.id')->all())
                ->oculta()->largura(170)
                ->valor(fn (Documento $doc) => $doc->empresa?->nome ?? '—'),
            Coluna::make('tags', 'Tags')->celula('etiquetas')
                ->filtravel(filtrarCom: fn (Builder $q, string $tag) => $q->whereHas('tags', fn (Builder $t) => $t->where('nome', 'like', '%'.addcslashes($tag, '\\%_').'%')))
                ->largura(200)
                ->valor(fn (Documento $doc) => $doc->tags->pluck('nome')->all()),
            Coluna::make('atualizado_em', 'Atualizado')->tipo('data')->campo('documentos.atualizado_em')
                ->ordenavel(fn (Builder $q, string $d) => $q->orderBy('documentos.atualizado_em', $d))->filtravel()->aDireita()->largura(150)
                ->valor(fn (Documento $doc) => Celula::data($doc->atualizado_em, comHora: true)),
            Coluna::make('proxima_revisao_em', 'Próxima revisão')->tipo('data')->campo('documentos.proxima_revisao_em')
                ->ordenavel(fn (Builder $q, string $d) => $q->orderBy('documentos.proxima_revisao_em', $d))->filtravel()->aDireita()->largura(170)
                ->valor(fn (Documento $doc) => Celula::data(
                    $doc->proxima_revisao_em,
                    tom: $doc->revisaoVencida() ? 'vermelho' : ($doc->revisaoProxima() ? 'ambar' : null),
                    observacao: $doc->revisaoVencida() ? 'vencida' : null,
                )),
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

    /** As ações de cada linha consultam permissões por documento: páginas de até 100. */
    protected function porPaginaMaximo(): int
    {
        return 100;
    }

    protected function textos(): array
    {
        return ['busca' => 'Buscar em títulos, conteúdo, tags, categoria…', 'vazio' => 'Nenhum documento encontrado.', 'singular' => 'documento', 'plural' => 'documentos'];
    }

    protected function filtrosDeParametrosAntigos(Request $request): array
    {
        return array_filter([
            'categoria' => $request->query('categoria_id'),
            'tipo' => $request->query('tipo'),
            'status' => $request->query('status'),
            'responsavel' => $request->query('responsavel_id'),
            'empresa' => $request->query('empresa_id'),
            'tags' => $request->query('tag'),
            'atualizado_em' => array_filter(['de' => $request->query('data_inicial'), 'ate' => $request->query('data_final')]) ?: null,
        ], fn ($valor) => filled($valor));
    }

    protected function acoes(Model $documento): array
    {
        return array_filter([
            Acao::link('abrir', 'Abrir', route('documentacao.documentos.show', $documento)),
            $this->usuario->can('update', $documento) ? Acao::link('editar', 'Editar conteúdo', route('documentacao.documentos.edit', $documento), 'editar') : null,
            $this->usuario->can('restaurar', $documento)
                ? Acao::remota('restaurar', 'Restaurar', route('documentacao.documentos.restaurar', $documento), 'PATCH', 'reabrir') : null,
        ]);
    }

    protected function abrir(Model $documento): ?array
    {
        return Acao::link('abrir', 'Abrir', route('documentacao.documentos.show', $documento));
    }
}
