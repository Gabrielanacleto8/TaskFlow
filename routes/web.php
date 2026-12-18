<?php

use App\Http\Controllers\AutenticacaoController;
use App\Http\Controllers\CredencialController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DemandaController;
use App\Http\Controllers\Documentacao\AcaoDocumentoController;
use App\Http\Controllers\Documentacao\AnexoDocumentoController;
use App\Http\Controllers\Documentacao\AprovacaoController;
use App\Http\Controllers\Documentacao\CategoriaDocumentoController;
use App\Http\Controllers\Documentacao\DocumentoController;
use App\Http\Controllers\Documentacao\EtapaProcessoController;
use App\Http\Controllers\Documentacao\FluxogramaController;
use App\Http\Controllers\Documentacao\ModeloDocumentoController;
use App\Http\Controllers\Documentacao\PesquisaController;
use App\Http\Controllers\Documentacao\ProcessoController;
use App\Http\Controllers\Documentacao\VersaoDocumentoController;
use App\Http\Controllers\Documentacao\VinculoDemandaController;
use App\Http\Controllers\Documentacao\VisaoGeralController;
use App\Http\Controllers\DoisFatoresController;
use App\Http\Controllers\EmpresaController;
use App\Http\Controllers\ImagemDemandaController;
use App\Http\Controllers\TabelaController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AutenticacaoController::class, 'exibirFormulario'])->name('login');
    // Limite grosso por IP contra inundação; os limites por conta ficam no LimitadorDeLogin.
    Route::post('/login', [AutenticacaoController::class, 'entrar'])
        ->middleware('throttle:20,1')
        ->name('login.entrar');

    // Segunda etapa do login de quem usa autenticação em dois fatores.
    Route::get('/login/dois-fatores', [DoisFatoresController::class, 'desafio'])->name('login.dois-fatores');
    Route::post('/login/dois-fatores', [DoisFatoresController::class, 'confirmarDesafio'])
        ->middleware('throttle:10,1')
        ->name('login.dois-fatores.confirmar');
});

// "auth.session" encerra a sessão quando a senha do usuário muda (inclusive "manter conectado").
Route::middleware(['auth', 'auth.session', 'usuario.ativo', 'dois.fatores', 'throttle:autenticado'])->group(function () {
    Route::post('/logout', [AutenticacaoController::class, 'sair'])->name('logout');

    // Segurança da conta: autenticação em dois fatores.
    Route::get('/conta/seguranca', [DoisFatoresController::class, 'seguranca'])->name('conta.seguranca');
    Route::post('/conta/dois-fatores', [DoisFatoresController::class, 'ativar'])->middleware('throttle:10,1')->name('conta.dois-fatores.ativar');
    Route::post('/conta/dois-fatores/codigos', [DoisFatoresController::class, 'regenerarCodigos'])->middleware('throttle:10,1')->name('conta.dois-fatores.codigos');
    Route::delete('/conta/dois-fatores', [DoisFatoresController::class, 'desativar'])->middleware('throttle:10,1')->name('conta.dois-fatores.desativar');

    Route::get('/', DashboardController::class)->name('dashboard');

    // Acompanhamento: um único módulo com duas visualizações das demandas (quadro e tabela).
    Route::get('/acompanhamento', [DemandaController::class, 'acompanhamento'])->name('acompanhamento');
    Route::get('/acompanhamento/quadro', [DemandaController::class, 'kanban'])->name('demandas.kanban');
    Route::get('/acompanhamento/tabela', [DemandaController::class, 'index'])->name('demandas.index');

    // Histórico: demandas concluídas, separadas do acompanhamento do dia a dia.
    Route::get('/historico', [DemandaController::class, 'historico'])->name('demandas.historico');

    Route::patch('/demandas/finalizar-em-lote', [DemandaController::class, 'finalizarEmLote'])->name('demandas.finalizar-em-lote');
    Route::patch('/demandas/{demanda}/status', [DemandaController::class, 'alterarStatus'])->name('demandas.alterar-status');
    Route::patch('/demandas/{demanda}/concluir', [DemandaController::class, 'concluir'])->name('demandas.concluir');
    Route::patch('/demandas/{demanda}/reabrir', [DemandaController::class, 'reabrir'])->name('demandas.reabrir');
    Route::resource('demandas', DemandaController::class)->except('index');

    Route::get('/demandas/{demanda}/imagens/{imagem}', [ImagemDemandaController::class, 'show'])->name('demandas.imagens.show');
    Route::delete('/demandas/{demanda}/imagens/{imagem}', [ImagemDemandaController::class, 'destroy'])->name('demandas.imagens.destroy');

    // Tabelas de dados: linhas paginadas (JSON) e visões salvas de cada usuário.
    Route::prefix('tabelas/{tabela}')->name('tabelas.')->middleware('cache.headers:no_store;private')->group(function () {
        Route::get('/dados', [TabelaController::class, 'dados'])->middleware('throttle:120,1')->name('dados');
        Route::post('/visoes', [TabelaController::class, 'salvarVisao'])->middleware('throttle:30,1')->name('visoes.store');
        Route::put('/visoes/{visao}', [TabelaController::class, 'atualizarVisao'])->middleware('throttle:30,1')->name('visoes.update');
        Route::delete('/visoes/{visao}', [TabelaController::class, 'excluirVisao'])->middleware('throttle:30,1')->name('visoes.destroy');
    });

    // Cofre de senhas: nenhuma resposta pode ficar em cache (navegador, proxy ou histórico).
    Route::prefix('cofre')->name('cofre.')->middleware('cache.headers:no_store;private')->group(function () {
        Route::get('/registros', [CredencialController::class, 'registros'])->name('registros');
        Route::post('/{credencial}/revelar', [CredencialController::class, 'revelar'])
            ->middleware('throttle:60,1')
            ->name('revelar');
    });
    Route::resource('cofre', CredencialController::class)
        ->parameters(['cofre' => 'credencial'])
        ->middleware('cache.headers:no_store;private');

    Route::resource('empresas', EmpresaController::class)->except('show');
    Route::resource('usuarios', UsuarioController::class)->except('show');

    // Central de Documentação (TaskFlow Docs). Toda rota verifica as permissões no controller (policies).
    Route::prefix('documentacao')->name('documentacao.')->group(function () {
        Route::get('/', VisaoGeralController::class)->name('visao-geral');
        Route::get('/pesquisa', PesquisaController::class)->name('pesquisa');
        Route::get('/pesquisa/documentos', [PesquisaController::class, 'documentos'])->name('pesquisa.documentos');
        Route::get('/aprovacoes', [AprovacaoController::class, 'index'])->name('aprovacoes');
        Route::get('/revisoes', [AprovacaoController::class, 'revisoes'])->name('revisoes');

        // Documentos: propriedades, editor (rascunho), fluxo e ações.
        Route::get('/documentos/{documento}/propriedades', [DocumentoController::class, 'propriedades'])->name('documentos.propriedades');
        Route::put('/documentos/{documento}/rascunho', [AcaoDocumentoController::class, 'salvarRascunho'])->name('documentos.rascunho')->middleware('throttle:120,1');
        Route::post('/documentos/{documento}/duplicar', [AcaoDocumentoController::class, 'duplicar'])->name('documentos.duplicar');
        Route::patch('/documentos/{documento}/arquivar', [AcaoDocumentoController::class, 'arquivar'])->name('documentos.arquivar');
        Route::patch('/documentos/{documento}/restaurar', [AcaoDocumentoController::class, 'restaurar'])->name('documentos.restaurar');
        Route::patch('/documentos/{documento}/favorito', [AcaoDocumentoController::class, 'favoritar'])->name('documentos.favorito');
        Route::patch('/documentos/{documento}/decisao', [AcaoDocumentoController::class, 'decidir'])->name('documentos.decisao');
        Route::patch('/documentos/{documento}/revisao-periodica', [AcaoDocumentoController::class, 'registrarRevisaoPeriodica'])->name('documentos.revisao-periodica');
        Route::resource('documentos', DocumentoController::class);

        // Anexos (disco privado).
        Route::post('/documentos/{documento}/anexos', [AnexoDocumentoController::class, 'store'])->name('anexos.store')->middleware('throttle:30,1');
        Route::get('/documentos/{documento}/anexos/{anexo}', [AnexoDocumentoController::class, 'show'])->name('anexos.show');
        Route::delete('/documentos/{documento}/anexos/{anexo}', [AnexoDocumentoController::class, 'destroy'])->name('anexos.destroy');

        // Versões.
        Route::get('/documentos/{documento}/versoes', [VersaoDocumentoController::class, 'index'])->name('versoes.index');
        Route::get('/documentos/{documento}/versoes/comparar', [VersaoDocumentoController::class, 'comparar'])->name('versoes.comparar');
        Route::get('/documentos/{documento}/versoes/{versao}', [VersaoDocumentoController::class, 'show'])->name('versoes.show');
        Route::post('/documentos/{documento}/versoes/{versao}/restaurar', [VersaoDocumentoController::class, 'restaurar'])->name('versoes.restaurar');

        // Vínculos com demandas.
        Route::post('/documentos/{documento}/demandas', [VinculoDemandaController::class, 'vincularNoDocumento'])->name('vinculos.documento.store');
        Route::delete('/documentos/{documento}/demandas/{demanda}', [VinculoDemandaController::class, 'desvincularDemandaDoDocumento'])->name('vinculos.documento.destroy');
        Route::post('/demandas/{demanda}/vinculos', [VinculoDemandaController::class, 'vincularNaDemanda'])->name('vinculos.demanda.store');
        Route::delete('/demandas/{demanda}/documentos/{documento}', [VinculoDemandaController::class, 'desvincularDocumentoDaDemanda'])->name('vinculos.demanda.documento.destroy');
        Route::delete('/demandas/{demanda}/processos/{processo}', [VinculoDemandaController::class, 'desvincularProcessoDaDemanda'])->name('vinculos.demanda.processo.destroy');

        // Processos e etapas.
        Route::patch('/processos/{processo}/etapas/ordem', [EtapaProcessoController::class, 'reordenar'])->name('processos.etapas.reordenar');
        Route::resource('processos', ProcessoController::class);
        Route::resource('processos.etapas', EtapaProcessoController::class)->except(['index', 'show'])->scoped();

        // Fluxogramas.
        Route::put('/fluxogramas/{fluxograma}/diagrama', [FluxogramaController::class, 'salvarDiagrama'])->name('fluxogramas.diagrama');
        Route::resource('fluxogramas', FluxogramaController::class);

        Route::resource('modelos', ModeloDocumentoController::class)->except('show')->parameters(['modelos' => 'modelo']);
        Route::resource('categorias', CategoriaDocumentoController::class)->except('show')->parameters(['categorias' => 'categoria']);
    });
});
