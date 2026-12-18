<?php

namespace App\Models;

use App\Casts\SegredoDoCofre;
use App\Enums\PermissaoDocumentacao as Permissao;
use App\Enums\TipoCredencial;
use Database\Factories\CredencialFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Credencial do Cofre de senhas. Sem empresa, é privada: só o dono a vê (nem administradores).
 * Com empresa, quem tem permissão de acessar o cofre e acesso à empresa a vê.
 *
 * Usuário, senha e anotações nunca vão para listagens, JSON ou formulários: só saem
 * pela ação "revelar" do controller, que registra cada acesso.
 */
class Credencial extends Model
{
    /** @use HasFactory<CredencialFactory> */
    use HasFactory;

    public const CREATED_AT = 'criado_em';

    public const UPDATED_AT = 'atualizado_em';

    protected $table = 'credenciais';

    protected $fillable = ['titulo', 'tipo', 'endereco', 'usuario', 'senha', 'anotacoes', 'empresa_id'];

    protected $hidden = ['usuario', 'senha', 'anotacoes'];

    protected function casts(): array
    {
        return [
            'tipo' => TipoCredencial::class,
            'usuario' => SegredoDoCofre::class,
            'senha' => SegredoDoCofre::class,
            'anotacoes' => SegredoDoCofre::class,
            'senha_alterada_em' => 'datetime',
        ];
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function dono(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'dono_id');
    }

    public function atualizadoPor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'atualizado_por_id');
    }

    public function registros(): HasMany
    {
        return $this->hasMany(RegistroCofre::class);
    }

    public function ehPrivada(): bool
    {
        return $this->empresa_id === null;
    }

    /**
     * Quais campos secretos têm valor, sem decifrá-los (para exibir "••••" ou "—").
     *
     * @return array<string, bool>
     */
    public function camposPreenchidos(): array
    {
        return [
            'usuario' => $this->getRawOriginal('usuario') !== null,
            'senha' => $this->getRawOriginal('senha') !== null,
            'anotacoes' => $this->getRawOriginal('anotacoes') !== null,
        ];
    }

    /**
     * Endereço clicável apenas quando é http(s): impede links "javascript:" e similares.
     */
    public function linkDoEndereco(): ?string
    {
        $endereco = (string) $this->endereco;

        return preg_match('#^https?://#i', $endereco) === 1 ? $endereco : null;
    }

    /**
     * Credenciais que o usuário pode ver. A mesma regra vale para listagens e para a policy.
     */
    public function scopeVisiveisPara(Builder $consulta, Usuario $usuario): void
    {
        if (! $usuario->temPermissao(Permissao::AcessarCofre)) {
            $consulta->whereRaw('1 = 0');

            return;
        }

        $consulta->where(function (Builder $condicao) use ($usuario) {
            $condicao->where(fn (Builder $privadas) => $privadas->whereNull('empresa_id')->where('dono_id', $usuario->id));

            if ($usuario->acessaTodasAsEmpresas()) {
                $condicao->orWhereNotNull('empresa_id');
            } else {
                $condicao->orWhereIn('empresa_id', $usuario->empresas()->select('empresas.id'));
            }
        });
    }
}
