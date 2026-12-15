<?php

namespace App\Http\Controllers;

use App\Http\Requests\FiltroDemandaRequest;
use App\Models\Demanda;
use App\Services\IndicadoresDoDashboardService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(FiltroDemandaRequest $request, IndicadoresDoDashboardService $indicadores): View
    {
        $filtros = $request->filtros();
        $indicadoresPorStatus = $indicadores->totaisPorStatus($filtros);
        $consultaDeAtrasadas = Demanda::query()->filtrar($filtros)->atrasadas();

        return view('dashboard', [
            'filtros' => $filtros,
            'totalDeDemandas' => array_sum($indicadoresPorStatus),
            'indicadoresPorStatus' => $indicadoresPorStatus,
            'periodoRecente' => $indicadores->indicadoresDoPeriodoRecente($filtros),
            'evolucaoMensal' => $indicadores->evolucaoMensal($filtros),
            'modulosMaisSolicitados' => $indicadores->modulosMaisSolicitados($filtros),
            'quemMaisSolicita' => $indicadores->quemMaisSolicita($filtros),
            'totalDeAtrasadas' => (clone $consultaDeAtrasadas)->count(),
            'demandasAtrasadas' => $consultaDeAtrasadas
                ->with(['empresa:id,nome', 'responsavel:id,nome'])
                ->orderBy('prazo')
                ->limit(config('taskflow.limite_atrasadas_dashboard'))
                ->get(),
        ]);
    }
}
