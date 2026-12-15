<?php

namespace App\Models;

use App\Enums\PermissaoDocumentacao;
use App\Enums\StatusDocumento;
use App\Enums\TipoDocumento;
use App\Enums\VisibilidadeDocumento;
use Database\Factories\DocumentoFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Documento da Central de Documentação.
 *
 * Guarda o conteúdo em edição (rascunho). A versão publicada, quando existe, é uma
 * fotografia imutável em versoes_documentos: leitores veem sempre a versão publicada.
 */
class Documento extends Model
{
    /** @use HasFactory<DocumentoFactory> */
    use HasFactory;

    public const CREATED_AT = 'criado_em';

    public const UPDATED_AT = 'atualizado_em';

    protected $table = 'documentos';

    /**
     * Status, conteúdo e datas do fluxo são alterados apenas pelos Services.
     */
    protected $fillable = [
        'titulo', 'resumo', 'tipo', 'categoria_id', 'empresa_id', 'responsavel_id', 'visibilidade',
        'sistema', 'projeto', 'modulo', 'frequencia_revisao_em_dias', 'proxima_revisao_em',
    ];

    protected function casts(): array
    {
        return [
            'conteudo' => 'array',
            'tipo' => TipoDocumento::class,
            'status' => StatusDocumento::class,
            'status_antes_do_arquivamento' => StatusDocumento::class,
            'visibilidade' => VisibilidadeDocumento::class,
            'ultima_revisao_em' => 'date',
            'proxima_revisao_em' => 'date',
            'publicado_em' => 'datetime',
            'arquivado_em' => 'datetime',
            'revisao_do_rascunho' => 'integer',
        ];
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(CategoriaDocumento::class, 'categoria_id');
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'autor_id');
    }

    public function responsavel(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'responsavel_id');
    }

    public function versaoPublicada(): BelongsTo
    {
        return $this->belongsTo(VersaoDocumento::class, 'versao_publicada_id');
    }

    public function versoes(): HasMany
    {
        return $this->hasMany(VersaoDocumento::class)->orderByDesc('numero');
    }

    public function anexos(): HasMany
    {
        return $this->hasMany(AnexoDocumento::class)->orderBy('criado_em')->orderBy('id');
    }

    public function historico(): HasMany
    {
        return $this->hasMany(HistoricoDocumento::class)->orderByDesc('registrado_em')->orderByDesc('id');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(TagDocumento::class, 'documentos_tags', 'documento_id', 'tag_id')->orderBy('nome');
    }

    /** Usuários com quem o documento foi compartilhado (visibilidade "usuarios"). */
    public function usuariosCompartilhados(): BelongsToMany
    {
        return $this->belongsToMany(Usuario::class, 'documentos_usuarios', 'documento_id', 'usuario_id');
    }

    public function favoritadoPor(): BelongsToMany
    {
        return $this->belongsToMany(Usuario::class, 'favoritos_documentos', 'documento_id', 'usuario_id');
    }

    public function demandas(): BelongsToMany
    {
        return $this->belongsToMany(Demanda::class, 'documentos_demandas', 'documento_id', 'demanda_id')
            ->withPivot(['usuario_id', 'criado_em']);
    }

    public function processos(): BelongsToMany
    {
        return $this->belongsToMany(Processo::class, 'processos_documentos', 'documento_id', 'processo_id');
    }

    public function fluxogramas(): HasMany
    {
        return $this->hasMany(Fluxograma::class);
    }

    public function foiPublicado(): bool
    {
        return $this->versao_publicada_id !== null;
    }

    public function estaArquivado(): bool
    {
        return $this->status === StatusDocumento::Arquivado;
    }

    /**
     * O rascunho tem alterações que ainda não estão na versão publicada.
     */
    public function temAlteracoesNaoPublicadas(): bool
    {
        return $this->foiPublicado() && $this->status !== StatusDocumento::Publicado && ! $this->estaArquivado();
    }

    public function revisaoVencida(): bool
    {
        return $this->proxima_revisao_em !== null && $this->proxima_revisao_em->isBefore(today()) && ! $this->estaArquivado();
    }

    public function revisaoProxima(): bool
    {
        $antecedencia = (int) config('taskflow.documentacao.revisao.dias_de_antecedencia_do_alerta');

        return $this->proxima_revisao_em !== null
            && ! $this->revisaoVencida()
            && $this->proxima_revisao_em->lte(today()->addDays($antecedencia))
            && ! $this->estaArquivado();
    }

    /**
     * Quem pode ver o rascunho (e não só a versão publicada): autor, responsável,
     * quem edita ou aprova documentos e administradores.
     */
    public function rascunhoVisivelPara(Usuario $usuario): bool
    {
        return $usuario->administrador
            || $this->autor_id === $usuario->id
            || $this->responsavel_id === $usuario->id
            || $usuario->temPermissao(PermissaoDocumentacao::EditarDocumentos)
            || $usuario->temPermissao(PermissaoDocumentacao::AprovarDocumentos);
    }

    /**
     * Documentos que o usuário pode ver, conforme a visibilidade de cada um.
     * Quem não edita nem aprova enxerga apenas documentos que já têm versão publicada
     * (exceto os próprios e os sob sua responsabilidade).
     */
    public function scopeVisiveisPara(Builder $consulta, Usuario $usuario): void
    {
        if ($usuario->administrador) {
            return;
        }

        if (! $usuario->temPermissao(PermissaoDocumentacao::VisualizarDocumentos)) {
            $consulta->where(fn (Builder $q) => $q->where('documentos.autor_id', $usuario->id)->orWhere('documentos.responsavel_id', $usuario->id));

            return;
        }

        $veRascunhos = $usuario->temPermissao(PermissaoDocumentacao::EditarDocumentos)
            || $usuario->temPermissao(PermissaoDocumentacao::AprovarDocumentos);

        $consulta->where(function (Builder $q) use ($usuario, $veRascunhos) {
            $q->where('documentos.autor_id', $usuario->id)
                ->orWhere('documentos.responsavel_id', $usuario->id)
                ->orWhere(function (Builder $q) use ($usuario, $veRascunhos) {
                    if (! $veRascunhos) {
                        $q->whereNotNull('documentos.versao_publicada_id');
                    }

                    $q->where(function (Builder $q) use ($usuario) {
                        $q->where('documentos.visibilidade', VisibilidadeDocumento::Todos->value)
                            ->orWhere(fn (Builder $q) => $q->where('documentos.visibilidade', VisibilidadeDocumento::Usuarios->value)
                                ->whereExists(fn ($sub) => $sub->selectRaw('1')->from('documentos_usuarios')
                                    ->whereColumn('documentos_usuarios.documento_id', 'documentos.id')
                                    ->where('documentos_usuarios.usuario_id', $usuario->id)))
                            ->orWhere(function (Builder $q) use ($usuario) {
                                $q->where('documentos.visibilidade', VisibilidadeDocumento::Empresa->value);

                                if (! $usuario->acessaTodasAsEmpresas()) {
                                    $q->whereIn('documentos.empresa_id', fn ($sub) => $sub->select('empresa_id')
                                        ->from('empresa_usuario')->where('usuario_id', $usuario->id));
                                }
                            });
                    });
                });
        });
    }

    /**
     * Documentos de uma área do menu (técnica, manuais, base de conhecimento).
     */
    public function scopeDaArea(Builder $consulta, string $area): void
    {
        $consulta->whereIn('documentos.tipo', config("taskflow.documentacao.areas.{$area}.tipos", []));
    }

    /**
     * Filtros da listagem e da visão geral (já validados).
     *
     * @param  array<string, mixed>  $filtros
     */
    public function scopeFiltrar(Builder $consulta, array $filtros): void
    {
        $consulta
            ->when($filtros['empresa_id'] ?? null, fn (Builder $q, $ids) => $q->whereIn('documentos.empresa_id', (array) $ids))
            ->when($filtros['categoria_id'] ?? null, fn (Builder $q, $ids) => $q->whereIn('documentos.categoria_id', (array) $ids))
            ->when($filtros['tipo'] ?? null, fn (Builder $q, $tipos) => $q->whereIn('documentos.tipo', (array) $tipos))
            ->when($filtros['responsavel_id'] ?? null, fn (Builder $q, $ids) => $q->whereIn('documentos.responsavel_id', (array) $ids))
            ->when($filtros['status'] ?? null, fn (Builder $q, $status) => $q->whereIn('documentos.status', (array) $status))
            ->when($filtros['sistema'] ?? null, fn (Builder $q, $sistemas) => $q->whereIn('documentos.sistema', (array) $sistemas))
            ->when($filtros['data_inicial'] ?? null, fn (Builder $q, $data) => $q->whereDate('documentos.atualizado_em', '>=', $data))
            ->when($filtros['data_final'] ?? null, fn (Builder $q, $data) => $q->whereDate('documentos.atualizado_em', '<=', $data))
            ->when($filtros['tag'] ?? null, fn (Builder $q, $tag) => $q->whereHas('tags', fn (Builder $q) => $q->where('nome', $tag)))
            ->when($filtros['busca'] ?? null, fn (Builder $q, $termo) => $q->pesquisar($termo));
    }

    /**
     * Pesquisa por título, resumo, conteúdo, tags, categoria, empresa, responsável e sistema.
     */
    public function scopePesquisar(Builder $consulta, string $termo): void
    {
        $termoEscapado = '%'.addcslashes(trim($termo), '\\%_').'%';

        $consulta->where(function (Builder $q) use ($termoEscapado) {
            $q->where('documentos.titulo', 'like', $termoEscapado)
                ->orWhere('documentos.resumo', 'like', $termoEscapado)
                ->orWhere('documentos.conteudo_texto', 'like', $termoEscapado)
                ->orWhere('documentos.sistema', 'like', $termoEscapado)
                ->orWhere('documentos.modulo', 'like', $termoEscapado)
                ->orWhereHas('tags', fn (Builder $q) => $q->where('nome', 'like', $termoEscapado))
                ->orWhereHas('categoria', fn (Builder $q) => $q->where('nome', 'like', $termoEscapado))
                ->orWhereHas('empresa', fn (Builder $q) => $q->where('nome', 'like', $termoEscapado))
                ->orWhereHas('responsavel', fn (Builder $q) => $q->where('nome', 'like', $termoEscapado));
        });
    }
}
