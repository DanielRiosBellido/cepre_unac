<?php

namespace App\Controllers\Estudiante;

use App\Controllers\BaseController;
use App\Libraries\EstudianteCicloService;
use App\Libraries\SumativoMeritoService;
use Config\Database;

class SimuladorController extends BaseController
{
    public function index()
    {
        $db           = Database::connect();
        $idEstudiante = (int) session()->get('id_usuario');
        $cicloService = new EstudianteCicloService();

        // 1. Resolver matrícula seleccionada (soporta ciclos activos y finalizados en solo lectura)
        $ctx       = $cicloService->resolverContexto($idEstudiante, $db);
        $matricula = $ctx['matricula'];

        if (!$matricula) {
            return redirect()->to('/estudiante/dashboard');
        }

        $idBloqueMeta = (int) ($matricula['id_bloque'] ?? 1);

        // 2. Bloques académicos y las 19 carreras con cortes reales CEPRE y GENERAL
        $bloques = $db->table('bloques_academicos')
            ->orderBy('id_bloque', 'ASC')
            ->get()->getResultArray();

        $carreras = $db->table('carreras_referenciales c')
            ->select('c.*, b.nombre AS bloque_nombre')
            ->join('bloques_academicos b', 'b.id_bloque = c.id_bloque')
            ->orderBy('c.id_bloque', 'ASC')
            ->orderBy('c.nombre', 'ASC')
            ->get()->getResultArray();

        // 3. Notas reales ya publicadas en notas_sumativas (E1..E4), calculadas dinámicamente por bloque
        $service            = new SumativoMeritoService();
        $notasReales        = [1 => null, 2 => null, 3 => null, 4 => null];
        $notasPorBloque     = [
            1 => [1 => null, 2 => null, 3 => null, 4 => null],
            2 => [1 => null, 2 => null, 3 => null, 4 => null],
            3 => [1 => null, 2 => null, 3 => null, 4 => null],
        ];

        $evals = $db->table('evaluaciones_sumativas es')
            ->select('
                es.numero_examen,
                es.id_grupo,
                ns.puntaje_total,
                ns.asistio,
                ns.mat_buenas,
                ns.mat_malas,
                ns.cie_buenas,
                ns.cie_malas,
                ns.let_buenas,
                ns.let_malas,
                ns.apt_buenas,
                ns.apt_malas
            ')
            ->join('notas_sumativas ns', "ns.id_sumativo = es.id_sumativo AND ns.id_estudiante = {$idEstudiante}", 'inner')
            ->where(['es.id_ciclo' => (int) $matricula['id_ciclo'], 'es.publicado' => 1])
            ->groupStart()
                ->where('es.id_grupo IS NULL', null, false)
                ->orWhere('es.id_grupo', (int) ($matricula['id_grupo'] ?? 0))
            ->groupEnd()
            ->orderBy('es.numero_examen', 'ASC')
            ->orderBy('es.id_grupo', 'DESC')
            ->get()->getResultArray();

        foreach ($evals as $ev) {
            $num = (int) $ev['numero_examen'];
            if (array_key_exists($num, $notasReales) && $notasReales[$num] === null) {
                $calc = $service->calcularPuntajesBloques($ev);
                $notasReales[$num] = $calc['por_bloque'][$idBloqueMeta] ?? $calc['por_bloque'][1];
                foreach ([1, 2, 3] as $bId) {
                    $notasPorBloque[$bId][$num] = $calc['por_bloque'][$bId];
                }
            }
        }

        return view('estudiante/simulador', [
            'matricula'               => $matricula,
            'matriculas'              => $ctx['matriculas'],
            'solo_lectura'            => $ctx['solo_lectura'],
            'bloques'                 => $bloques,
            'carreras'                => $carreras,
            'notas_reales'            => $notasReales,
            'notas_reales_por_bloque' => $notasPorBloque,
        ]);
    }
}
