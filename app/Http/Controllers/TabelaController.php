<?php

namespace App\Http\Controllers;

use App\Models\VisaoDeTabela;
use App\Tabelas\RegistroDeTabelas;
use App\Tabelas\Tabela;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Endpoint das tabelas de dados (linhas paginadas) e das visões salvas de cada usuário.
 */
class TabelaController extends Controller
{
    private const LIMITE_DE_VISOES_POR_TABELA = 30;

    public function dados(Request $request, string $tabela): JsonResponse
    {
        return response()->json($this->tabela($request, $tabela)->dados($request));
    }

    public function salvarVisao(Request $request, string $tabela): JsonResponse
    {
        $instancia = $this->tabela($request, $tabela);
        $dados = $this->validarVisao($request, $instancia);

        $quantidade = VisaoDeTabela::query()->where('usuario_id', $request->user()->id)->where('tabela', $tabela)->count();
        if ($quantidade >= self::LIMITE_DE_VISOES_POR_TABELA) {
            throw ValidationException::withMessages(['nome' => 'Limite de '.self::LIMITE_DE_VISOES_POR_TABELA.' visões por tabela atingido. Exclua alguma antes.']);
        }

        $visao = new VisaoDeTabela(['tabela' => $tabela, ...$dados]);
        $visao->usuario_id = $request->user()->id;
        $visao->save();
        $this->manterUmaPadrao($visao);

        return response()->json(['message' => 'Visão salva.', 'visao' => $visao->paraTela()]);
    }

    public function atualizarVisao(Request $request, string $tabela, VisaoDeTabela $visao): JsonResponse
    {
        $instancia = $this->tabela($request, $tabela);
        $this->garantirDono($request, $tabela, $visao);

        $visao->update($this->validarVisao($request, $instancia, $visao));
        $this->manterUmaPadrao($visao);

        return response()->json(['message' => 'Visão atualizada.', 'visao' => $visao->paraTela()]);
    }

    public function excluirVisao(Request $request, string $tabela, VisaoDeTabela $visao): JsonResponse
    {
        $this->tabela($request, $tabela);
        $this->garantirDono($request, $tabela, $visao);

        $visao->delete();

        return response()->json(['message' => 'Visão excluída.']);
    }

    private function tabela(Request $request, string $chave): Tabela
    {
        $tabela = RegistroDeTabelas::criar($chave, $request->user());
        abort_if($tabela === null, 404);
        abort_unless($tabela->autorizar(), 403);

        return $tabela;
    }

    /**
     * Uma visão é só de quem a criou; outra pessoa recebe 404 (nem a existência é revelada).
     */
    private function garantirDono(Request $request, string $tabela, VisaoDeTabela $visao): void
    {
        abort_unless($visao->usuario_id === $request->user()->id && $visao->tabela === $tabela, 404);
    }

    /**
     * @return array<string, mixed>
     */
    private function validarVisao(Request $request, Tabela $tabela, ?VisaoDeTabela $visao = null): array
    {
        $parcial = $visao !== null;
        $dados = $request->validate([
            'nome' => [$parcial ? 'sometimes' : 'required', 'string', 'max:80',
                Rule::unique('visoes_de_tabela', 'nome')
                    ->where('usuario_id', $request->user()->id)
                    ->where('tabela', $tabela->chave())
                    ->ignore($visao)],
            // Estado vazio é válido: significa "tudo no padrão".
            'estado' => [$parcial ? 'sometimes' : 'present', 'array'],
            'estado.colunas' => ['sometimes', 'array', 'max:60'],
            'padrao' => ['sometimes', 'boolean'],
        ]);

        if (isset($dados['nome'])) {
            $dados['nome'] = trim($dados['nome']);
        }

        // O estado é lido inteiro da requisição (validated() descartaria as chaves aninhadas sem regra,
        // como filtros e ordenação) e passa pela normalização da própria tabela.
        if (! $parcial || $request->has('estado')) {
            $dados['estado'] = $this->normalizarEstadoDaVisao($tabela, (array) $request->input('estado', []));
        }

        return $dados;
    }

    /**
     * Guarda só o que a tabela conhece: colunas existentes, larguras dentro de limites e filtros válidos.
     *
     * @param  array<string, mixed>  $estado
     * @return array<string, mixed>
     */
    private function normalizarEstadoDaVisao(Tabela $tabela, array $estado): array
    {
        $idsConhecidos = array_map(fn ($coluna) => $coluna->id, $tabela->colunas());
        $colunas = [];

        foreach ((array) ($estado['colunas'] ?? []) as $coluna) {
            $id = is_array($coluna) ? ($coluna['id'] ?? null) : null;
            if (! is_string($id) || ! in_array($id, $idsConhecidos, true) || isset($colunas[$id])) {
                continue;
            }

            $colunas[$id] = [
                'id' => $id,
                'visivel' => (bool) ($coluna['visivel'] ?? true),
                'largura' => max(60, min(800, (int) ($coluna['largura'] ?? 160))),
                'fixa' => (bool) ($coluna['fixa'] ?? false),
            ];
        }

        $consulta = $tabela->normalizarEstado($estado);
        unset($consulta['pagina']);

        return ['colunas' => array_values($colunas), ...$consulta];
    }

    private function manterUmaPadrao(VisaoDeTabela $visao): void
    {
        if ($visao->padrao) {
            VisaoDeTabela::query()
                ->where('usuario_id', $visao->usuario_id)
                ->where('tabela', $visao->tabela)
                ->whereKeyNot($visao->id)
                ->update(['padrao' => false]);
        }
    }
}
