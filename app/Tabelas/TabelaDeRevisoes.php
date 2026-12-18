<?php

namespace App\Tabelas;

use App\Enums\StatusDocumento;
use App\Models\Documento;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Revisões periódicas. A aba (situação) é um parâmetro fixo da tela (contexto).
 */
class TabelaDeRevisoes extends Tabela
{
    public const SITUACOES = ['vencida', 'proxima', 'sem_responsavel'];

    public function chave(): string
    {
        return 'revisoes';
    }

    public function autorizar(): bool
    {
        return $this->usuario->can('viewAny', Documento::class);
    }

    public static function situacao(Request $request): string
    {
        $situacao = $request->query('situacao');

        return is_string($situacao) && in_array($situacao, self::SITUACOES, true) ? $situacao : 'vencida';
    }

    protected function contexto(Request $request): array
    {
        return ['situacao' => self::situacao($request)];
    }

    protected function consulta(Request $request): Builder
    {
        $hoje = today();
        $antecedencia = (int) config('taskflow.documentacao.revisao.dias_de_antecedencia_do_alerta');

        return Documento::query()
            ->visiveisPara($this->usuario)
            ->where('documentos.status', '!=', StatusDocumento::Arquivado->value)
            ->with(['responsavel:id,nome', 'categoria:id,nome'])
            ->when(self::situacao($request) === 'vencida', fn (Builder $q) => $q->whereDate('proxima_revisao_em', '<', $hoje))
            ->when(self::situacao($request) === 'proxima', fn (Builder $q) => $q->whereDate('proxima_revisao_em', '>=', $hoje)
                ->whereDate('proxima_revisao_em', '<=', $hoje->copy()->addDays($antecedencia)))
            ->when(self::situacao($request) === 'sem_responsavel', fn (Builder $q) => $q->whereNotNull('versao_publicada_id')->whereNull('responsavel_id'));
    }

    protected function definirColunas(): array
    {
        return [
            Coluna::make('titulo', 'Documento')->celula('titulo')->campo('documentos.titulo')
                ->ordenavel(fn (Builder $q, string $d) => $q->orderBy('documentos.titulo', $d))->filtravel()->principal()->fixa()->largura(340)
                ->valor(fn (Documento $doc) => Celula::titulo($doc->titulo, url: route('documentacao.documentos.show', $doc))),
            Coluna::make('categoria', 'Categoria')->largura(170)->valor(fn (Documento $doc) => $doc->categoria?->nome ?? '—'),
            Coluna::make('responsavel', 'Responsável')->tipo('lista')->celula('avatar')->campo('documentos.responsavel_id')
                ->ordenavel(fn (Builder $q, string $d) => $q->orderBy(Usuario::select('nome')->whereColumn('usuarios.id', 'documentos.responsavel_id'), $d))
                ->filtravel(Usuario::query()->orderBy('nome')->pluck('nome', 'id')->all(), naBarra: true)->icone('usuario')->largura(180)
                ->valor(fn (Documento $doc) => Celula::avatar($doc->responsavel?->nome) ?? 'Sem responsável'),
            Coluna::make('ultima_revisao_em', 'Última revisão')->tipo('data')->ordenavel()->filtravel()->aDireita()->largura(150)
                ->valor(fn (Documento $doc) => Celula::data($doc->ultima_revisao_em)),
            Coluna::make('proxima_revisao_em', 'Próxima revisão')->tipo('data')->ordenavel()->filtravel()->aDireita()->largura(170)
                ->valor(fn (Documento $doc) => Celula::data($doc->proxima_revisao_em, tom: $doc->revisaoVencida() ? 'vermelho' : null, observacao: $doc->revisaoVencida() ? 'vencida' : null)),
        ];
    }

    protected function ordenacaoPadrao(): array
    {
        return ['coluna' => 'proxima_revisao_em', 'direcao' => 'asc'];
    }

    protected function porPaginaMaximo(): int
    {
        return 100;
    }

    protected function textos(): array
    {
        return ['busca' => 'Buscar documento', 'vazio' => 'Nenhum documento nesta situação.', 'singular' => 'documento', 'plural' => 'documentos'];
    }

    protected function buscar(Builder $consulta, string $termo): void
    {
        $consulta->where('documentos.titulo', 'like', '%'.addcslashes($termo, '\\%_').'%');
    }

    protected function acoes(Model $documento): array
    {
        return array_filter([
            Acao::link('abrir', 'Abrir', route('documentacao.documentos.show', $documento)),
            $this->usuario->can('registrarRevisaoPeriodica', $documento)
                ? Acao::remota('revisao', 'Registrar revisão', route('documentacao.documentos.revisao-periodica', $documento), 'PATCH', 'concluir',
                    "Confirmar que \"{$documento->titulo}\" foi conferido e continua válido?")
                : null,
        ]);
    }

    protected function abrir(Model $documento): ?array
    {
        return Acao::link('abrir', 'Abrir', route('documentacao.documentos.show', $documento));
    }
}
