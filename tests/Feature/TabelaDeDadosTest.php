<?php

namespace Tests\Feature;

use App\Enums\PermissaoDocumentacao as Permissao;
use App\Models\Credencial;
use App\Models\Demanda;
use App\Models\Empresa;
use App\Models\Usuario;
use App\Models\VisaoDeTabela;
use App\Tabelas\RegistroDeTabelas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class TabelaDeDadosTest extends TestCase
{
    use RefreshDatabase;

    private const TELAS = [
        'empresas' => 'empresas.index',
        'usuarios' => 'usuarios.index',
        'historico' => 'demandas.historico',
        'categorias' => 'documentacao.categorias.index',
        'fluxogramas' => 'documentacao.fluxogramas.index',
        'processos' => 'documentacao.processos.index',
        'documentos' => 'documentacao.documentos.index',
        'revisoes' => 'documentacao.revisoes',
        'cofre' => 'cofre.index',
        'registros-do-cofre' => 'cofre.registros',
    ];

    /**
     * @return array<string, mixed>
     */
    private function definicao(TestResponse $resposta): array
    {
        preg_match('#<script type="application/json" data-definicao-da-grade>(.*?)</script>#s', $resposta->getContent(), $partes);
        $this->assertNotEmpty($partes, 'A tela deveria trazer a definição da tabela.');

        return json_decode($partes[1], true, flags: JSON_THROW_ON_ERROR);
    }

    private function dados(string $tabela, array $parametros = []): TestResponse
    {
        return $this->getJson(route('tabelas.dados', ['tabela' => $tabela, ...$parametros]));
    }

    /** @return array<int, string> */
    private function nomes(string $tabela, array $parametros = [], string $coluna = 'nome'): array
    {
        return collect($this->dados($tabela, $parametros)->assertOk()->json('linhas'))
            ->map(fn ($linha) => is_array($linha['celulas'][$coluna]) ? ($linha['celulas'][$coluna]['texto'] ?? $linha['celulas'][$coluna]['nome']) : $linha['celulas'][$coluna])
            ->all();
    }

    public function test_todas_as_telas_usam_a_tabela_de_dados_e_o_endpoint_responde(): void
    {
        $this->assertSame(array_keys(RegistroDeTabelas::TABELAS), array_keys(self::TELAS));
        $this->autenticarComoAdministrador();

        foreach (self::TELAS as $tabela => $rota) {
            $definicao = $this->definicao($this->get(route($rota))->assertOk());
            $this->assertSame($tabela, $definicao['chave']);
            $this->assertNotEmpty($definicao['colunas']);
            $this->assertArrayHasKey('linhas', $definicao['dados']);

            $this->dados($tabela)->assertOk()->assertJsonStructure(['linhas', 'total', 'pagina', 'ultimaPagina', 'porPagina'])
                ->assertHeader('Cache-Control', 'no-store, private');
        }
    }

    public function test_tabela_desconhecida_e_sem_permissao(): void
    {
        $this->autenticarComoUsuario();

        $this->dados('nao-existe')->assertNotFound();
        $this->dados('empresas')->assertForbidden();
        $this->dados('usuarios')->assertForbidden();
        $this->dados('cofre')->assertForbidden();
        $this->dados('registros-do-cofre')->assertForbidden();
        $this->postJson(route('tabelas.visoes.store', ['tabela' => 'empresas']), ['nome' => 'x', 'estado' => []])->assertForbidden();
    }

    public function test_filtros_por_tipo_busca_e_ordenacao(): void
    {
        $this->autenticarComoAdministrador();
        Empresa::factory()->create(['nome' => 'Alfa', 'ativo' => true, 'criado_em' => '2026-01-10']);
        Empresa::factory()->create(['nome' => 'Beta', 'ativo' => false, 'criado_em' => '2026-06-10']);
        $gama = Empresa::factory()->create(['nome' => 'Gama', 'ativo' => true, 'criado_em' => '2026-06-20']);
        Demanda::factory()->count(2)->create(['empresa_id' => $gama->id]);

        $this->assertSame(['Alfa', 'Beta', 'Gama'], $this->nomes('empresas'));
        $this->assertSame(['Gama', 'Beta', 'Alfa'], $this->nomes('empresas', ['ordenar' => 'nome', 'direcao' => 'desc']));
        $this->assertSame(['Beta'], $this->nomes('empresas', ['busca' => 'bet']));
        $this->assertSame(['Beta'], $this->nomes('empresas', ['f' => ['nome' => 'et']]));
        $this->assertSame(['Beta'], $this->nomes('empresas', ['f' => ['ativo' => '0']]));
        $this->assertSame(['Beta', 'Gama'], $this->nomes('empresas', ['f' => ['criado_em' => ['de' => '2026-06-01']]]));
        $this->assertSame(['Gama'], $this->nomes('empresas', ['f' => ['demandas_count' => ['min' => 1]]]));

        // Entradas inválidas são ignoradas: coluna desconhecida, data inválida, ordenação por coluna não ordenável.
        $this->assertSame(['Alfa', 'Beta', 'Gama'], $this->nomes('empresas', [
            'f' => ['senha' => 'x', 'criado_em' => ['de' => '2026-13-45']],
            'ordenar' => 'id; DROP TABLE empresas',
        ]));
    }

    public function test_filtro_de_lista_aceita_so_opcoes_conhecidas(): void
    {
        $this->autenticarComoUsuario();
        Demanda::factory()->concluida()->create(['titulo' => 'Melhoria entregue', 'tipo' => 'melhoria']);
        Demanda::factory()->concluida()->create(['titulo' => 'Correção entregue', 'tipo' => 'correcao']);

        $this->assertSame(['Melhoria entregue'], $this->nomes('historico', ['f' => ['tipo' => ['melhoria']]], 'titulo'));
        $this->assertCount(2, $this->nomes('historico', ['f' => ['tipo' => ['inexistente']]], 'titulo'));
    }

    public function test_paginacao_e_limite_por_pagina(): void
    {
        $this->autenticarComoAdministrador();
        Empresa::factory()->count(30)->create();

        $this->dados('empresas')->assertJson(['total' => 30, 'porPagina' => 25, 'ultimaPagina' => 2]);
        $this->dados('empresas', ['pagina' => 2])->assertJsonCount(5, 'linhas');
        $this->dados('empresas', ['por_pagina' => 50])->assertJsonCount(30, 'linhas');
        $this->dados('empresas', ['por_pagina' => 7])->assertJson(['porPagina' => 25]);
        // Documentos limitam a 100 por página.
        $this->dados('documentos', ['por_pagina' => 500])->assertJson(['porPagina' => 25]);
    }

    public function test_linhas_respeitam_o_acesso_e_as_permissoes(): void
    {
        [$empresaA, $empresaB] = Empresa::factory()->count(2)->create();
        Demanda::factory()->concluida()->create(['titulo' => 'Da A', 'empresa_id' => $empresaA->id]);
        Demanda::factory()->concluida()->create(['titulo' => 'Da B', 'empresa_id' => $empresaB->id]);

        $this->actingAs(Usuario::factory()->comAcessoSomenteA([$empresaA])->create());
        $resposta = $this->dados('historico')->assertOk();
        $this->assertSame(['Da A'], collect($resposta->json('linhas'))->pluck('celulas.titulo.texto')->all());
        // Usuário comum não exclui demandas: a ação nem aparece.
        $this->assertNotContains('excluir', collect($resposta->json('linhas.0.acoes'))->pluck('id')->all());

        $this->autenticarComoAdministrador();
        $this->assertContains('excluir', collect($this->dados('historico')->json('linhas.0.acoes'))->pluck('id')->all());
    }

    public function test_tabela_do_cofre_nao_traz_segredos_nem_privadas_alheias(): void
    {
        $dono = Usuario::factory()->create();
        $dono->definirPermissoesDoCofre([Permissao::AcessarCofre->value]);
        Credencial::factory()->de($dono)->create(['titulo' => 'Privada do dono', 'usuario' => 'login-secreto', 'senha' => 'senha-secreta']);

        $this->actingAs($dono);
        $resposta = $this->dados('cofre')->assertOk();
        $this->assertStringNotContainsString('login-secreto', $resposta->getContent());
        $this->assertStringNotContainsString('senha-secreta', $resposta->getContent());
        $this->assertSame('Privada do dono', $resposta->json('linhas.0.celulas.titulo.texto'));

        $this->autenticarComoAdministrador();
        $this->assertSame([], $this->dados('cofre')->json('linhas'));
    }

    public function test_parametros_antigos_da_url_viram_filtros(): void
    {
        $this->autenticarComoUsuario();
        $empresa = Empresa::factory()->create();
        Demanda::factory()->concluida()->create(['titulo' => 'Filtrada', 'empresa_id' => $empresa->id]);
        Demanda::factory()->concluida()->create(['titulo' => 'Outra']);

        $definicao = $this->definicao($this->get(route('demandas.historico', ['empresa_id' => [$empresa->id]])));
        $this->assertSame([(string) $empresa->id], $definicao['estado']['filtros']['empresa']);
        $this->assertSame(['Filtrada'], collect($definicao['dados']['linhas'])->pluck('celulas.titulo.texto')->all());
    }

    public function test_json_da_tela_nao_permite_fechar_a_tag_script(): void
    {
        $this->autenticarComoAdministrador();
        Empresa::factory()->create(['nome' => '</script><script>alert(1)</script>']);

        $html = $this->get(route('empresas.index'))->assertOk()->getContent();
        $this->assertStringNotContainsString('<script>alert(1)', $html);
        $this->assertSame('</script><script>alert(1)</script>', $this->definicao($this->get(route('empresas.index')))['dados']['linhas'][0]['celulas']['nome']['texto']);
    }

    public function test_visoes_salvas_por_usuario(): void
    {
        $usuario = $this->autenticarComoAdministrador();
        Empresa::factory()->create(['nome' => 'Ativa']);
        Empresa::factory()->create(['nome' => 'Inativa', 'ativo' => false]);

        $resposta = $this->postJson(route('tabelas.visoes.store', ['tabela' => 'empresas']), [
            'nome' => ' Só inativas ',
            'padrao' => true,
            'estado' => [
                'colunas' => [
                    ['id' => 'nome', 'visivel' => true, 'largura' => 5000, 'fixa' => true],
                    ['id' => 'coluna_inventada', 'visivel' => true],
                    ['id' => 'criado_em', 'visivel' => false, 'largura' => 10],
                ],
                'filtros' => ['ativo' => '0', 'inexistente' => 'x'],
                'ordenar' => 'nome',
                'direcao' => 'desc',
                'porPagina' => 50,
            ],
        ])->assertOk();

        $visao = VisaoDeTabela::sole();
        $this->assertSame('Só inativas', $visao->nome);
        // (o MySQL guarda o JSON com as chaves reordenadas: compara sem depender da ordem das chaves)
        $this->assertEquals([
            ['id' => 'nome', 'visivel' => true, 'largura' => 800, 'fixa' => true],
            ['id' => 'criado_em', 'visivel' => false, 'largura' => 60, 'fixa' => false],
        ], $visao->estado['colunas']);
        $this->assertSame(['ativo' => false], $visao->estado['filtros']);
        $this->assertSame($visao->id, $resposta->json('visao.id'));

        // A visão padrão é aplicada ao abrir a tela sem parâmetros na URL.
        $definicao = $this->definicao($this->get(route('empresas.index')));
        $this->assertSame($visao->id, $definicao['visaoAtiva']);
        $this->assertSame(['Inativa'], collect($definicao['dados']['linhas'])->pluck('celulas.nome.texto')->all());
        // Com parâmetros na URL, eles valem (e nenhuma visão fica ativa).
        $this->assertNull($this->definicao($this->get(route('empresas.index', ['busca' => 'Ativa'])))['visaoAtiva']);

        // Nome repetido é recusado.
        $this->postJson(route('tabelas.visoes.store', ['tabela' => 'empresas']), ['nome' => 'Só inativas', 'estado' => []])
            ->assertJsonValidationErrors('nome');

        // Só a dona altera ou exclui (para os demais, a visão "não existe").
        $outro = Usuario::factory()->administrador()->create();
        $this->actingAs($outro);
        $this->putJson(route('tabelas.visoes.update', ['tabela' => 'empresas', 'visao' => $visao->id]), ['nome' => 'Minha'])->assertNotFound();
        $this->deleteJson(route('tabelas.visoes.destroy', ['tabela' => 'empresas', 'visao' => $visao->id]))->assertNotFound();
        $this->assertSame([], $this->definicao($this->get(route('empresas.index')))['visoes']);

        // Visão de outra tabela não é alterada por esta rota.
        $this->actingAs($usuario);
        $this->putJson(route('tabelas.visoes.update', ['tabela' => 'usuarios', 'visao' => $visao->id]), ['nome' => 'x'])->assertNotFound();

        $this->putJson(route('tabelas.visoes.update', ['tabela' => 'empresas', 'visao' => $visao->id]), ['nome' => 'Renomeada', 'padrao' => false])->assertOk();
        $this->assertSame('Renomeada', $visao->fresh()->nome);
        $this->assertFalse($visao->fresh()->padrao);

        $this->deleteJson(route('tabelas.visoes.destroy', ['tabela' => 'empresas', 'visao' => $visao->id]))->assertOk();
        $this->assertModelMissing($visao);
    }

    public function test_so_uma_visao_padrao_por_tabela(): void
    {
        $this->autenticarComoAdministrador();
        $url = route('tabelas.visoes.store', ['tabela' => 'empresas']);

        $this->postJson($url, ['nome' => 'Primeira', 'padrao' => true, 'estado' => []])->assertOk();
        $this->postJson($url, ['nome' => 'Segunda', 'padrao' => true, 'estado' => []])->assertOk();

        $this->assertSame(['Segunda'], VisaoDeTabela::where('padrao', true)->pluck('nome')->all());
    }
}
