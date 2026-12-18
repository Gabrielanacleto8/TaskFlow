<?php

namespace App\Models;

use App\Enums\PermissaoDocumentacao;
use Database\Factories\UsuarioFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Usuario extends Authenticatable
{
    /** @use HasFactory<UsuarioFactory> */
    use HasFactory;

    public const CREATED_AT = 'criado_em';

    public const UPDATED_AT = 'atualizado_em';

    protected $table = 'usuarios';

    protected $authPasswordName = 'senha';

    protected $fillable = ['nome', 'email', 'senha', 'ativo', 'administrador', 'acessa_todas_as_empresas'];

    /** Valores iniciais (evita atributos ausentes em instâncias recém-criadas). */
    protected $attributes = [
        'dois_fatores_segredo' => null,
        'dois_fatores_codigos_recuperacao' => null,
        'dois_fatores_confirmado_em' => null,
        'dois_fatores_ultimo_passo' => null,
    ];

    protected $hidden = ['senha', 'remember_token', 'dois_fatores_segredo', 'dois_fatores_codigos_recuperacao', 'dois_fatores_ultimo_passo'];

    protected function casts(): array
    {
        return [
            'senha' => 'hashed',
            'ativo' => 'boolean',
            'administrador' => 'boolean',
            'acessa_todas_as_empresas' => 'boolean',
            'dois_fatores_segredo' => 'encrypted',
            'dois_fatores_codigos_recuperacao' => 'encrypted:array',
            'dois_fatores_confirmado_em' => 'datetime',
            'dois_fatores_ultimo_passo' => 'integer',
        ];
    }

    /**
     * A autenticação em dois fatores só vale depois de confirmada com um código do aplicativo.
     */
    public function temDoisFatoresAtivo(): bool
    {
        return $this->dois_fatores_segredo !== null && $this->dois_fatores_confirmado_em !== null;
    }

    /**
     * Administradores precisam de dois fatores quando a configuração exige (padrão em produção).
     */
    public function precisaConfigurarDoisFatores(): bool
    {
        return $this->administrador
            && (bool) config('taskflow.seguranca.dois_fatores_obrigatorio_para_administradores')
            && ! $this->temDoisFatoresAtivo();
    }

    /**
     * Empresas vinculadas ao usuário (usadas quando ele não acessa todas).
     */
    public function empresas(): BelongsToMany
    {
        return $this->belongsToMany(Empresa::class, 'empresa_usuario');
    }

    /**
     * Administradores e usuários marcados com "acesso a todas" veem todas as empresas, inclusive as futuras.
     */
    public function acessaTodasAsEmpresas(): bool
    {
        return $this->administrador || $this->acessa_todas_as_empresas;
    }

    /**
     * Consulta das empresas que o usuário pode acessar.
     *
     * @return Builder<Empresa>|BelongsToMany
     */
    public function empresasAcessiveis(): Builder|BelongsToMany
    {
        return $this->acessaTodasAsEmpresas() ? Empresa::query() : $this->empresas();
    }

    public function permissoes(): HasMany
    {
        return $this->hasMany(PermissaoUsuario::class, 'usuario_id');
    }

    /**
     * Permissões da Central de Documentação. Administradores têm todas.
     * A lista é carregada uma vez por instância (evita uma consulta por verificação).
     *
     * @return array<int, string>
     */
    public function permissoesDeDocumentacao(): array
    {
        if ($this->administrador) {
            return array_map(fn (PermissaoDocumentacao $permissao) => $permissao->value, PermissaoDocumentacao::cases());
        }

        if (! $this->relationLoaded('permissoes')) {
            $this->load('permissoes');
        }

        return $this->permissoes->map(fn (PermissaoUsuario $registro) => $registro->permissao->value)->all();
    }

    public function temPermissao(PermissaoDocumentacao $permissao): bool
    {
        return $this->administrador || in_array($permissao->value, $this->permissoesDeDocumentacao(), true);
    }

    /**
     * Substitui as permissões de documentação do usuário.
     *
     * @param  array<int, string>  $permissoes
     */
    public function definirPermissoes(array $permissoes): void
    {
        $this->permissoes()->delete();
        $this->permissoes()->createMany(array_map(fn (string $permissao) => ['permissao' => $permissao], array_unique($permissoes)));
        $this->unsetRelation('permissoes');
    }

    public function podeAcessarEmpresa(int|string|null $empresaId): bool
    {
        if ($empresaId === null || $empresaId === '') {
            return false;
        }

        return $this->empresasAcessiveis()->whereKey($empresaId)->exists();
    }

    public function demandasSobResponsabilidade(): HasMany
    {
        return $this->hasMany(Demanda::class, 'responsavel_id');
    }

    public function movimentacoesRealizadas(): HasMany
    {
        return $this->hasMany(HistoricoMovimentacao::class, 'usuario_id');
    }

    public function scopeAtivos(Builder $consulta): void
    {
        $consulta->where('ativo', true);
    }

    public function possuiVinculos(): bool
    {
        return $this->demandasSobResponsabilidade()->exists()
            || $this->movimentacoesRealizadas()->exists()
            || $this->credenciais()->exists();
    }

    /**
     * Credenciais do cofre criadas pelo usuário (inclusive as privadas).
     */
    public function credenciais(): HasMany
    {
        return $this->hasMany(Credencial::class, 'dono_id');
    }

    /**
     * Troca as permissões do Cofre de senhas, mantendo as da documentação.
     * Gerenciar inclui acessar.
     *
     * @param  array<int, string>  $permissoes
     */
    public function definirPermissoesDoCofre(array $permissoes): void
    {
        if (in_array(PermissaoDocumentacao::GerenciarCofre->value, $permissoes, true)) {
            $permissoes[] = PermissaoDocumentacao::AcessarCofre->value;
        }

        $doCofre = array_map(fn (PermissaoDocumentacao $permissao) => $permissao->value, PermissaoDocumentacao::doCofre());

        $this->permissoes()->whereIn('permissao', $doCofre)->delete();
        $this->permissoes()->createMany(array_map(
            fn (string $permissao) => ['permissao' => $permissao],
            array_values(array_intersect($doCofre, $permissoes)),
        ));
        $this->unsetRelation('permissoes');
    }
}
