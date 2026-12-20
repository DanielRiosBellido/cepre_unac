<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use Config\Database;

class OfertaController extends BaseController
{
    public function index()
    {
        $db  = Database::connect();
        $tab = trim((string) ($this->request->getGet('tab') ?? 'ofertas'));
        if (!in_array($tab, ['ofertas', 'sedes', 'carreras'], true)) {
            $tab = 'ofertas';
        }

        $filtroCiclo = (int) ($this->request->getGet('ciclo') ?? 0);

        $ciclos = $db->table('ciclos')
            ->orderBy('activo', 'DESC')
            ->orderBy('id_ciclo', 'ASC')
            ->get()->getResultArray();

        $grupos = $db->table('grupos_ciclo g')
            ->select('g.*, c.nombre AS ciclo_nombre')
            ->join('ciclos c', 'c.id_ciclo = g.id_ciclo')
            ->orderBy('g.id_ciclo', 'ASC')
            ->orderBy('g.semana_actual', 'ASC')
            ->orderBy('g.id_grupo', 'ASC')
            ->get()->getResultArray();

        $sedes = $db->table('sedes')
            ->orderBy('activo', 'DESC')
            ->orderBy('id_sede', 'ASC')
            ->get()->getResultArray();

        $ofertasBuilder = $db->table('oferta_matricula om')
            ->select('
                om.*,
                c.nombre AS ciclo_nombre,
                c.tipo AS ciclo_tipo,
                c.activo AS ciclo_activo,
                g.nombre AS grupo_nombre,
                g.semana_actual,
                g.activo AS grupo_activo,
                g.matricula_abierta,
                s.nombre AS sede_nombre,
                s.activo AS sede_activo
            ')
            ->join('ciclos c', 'c.id_ciclo = om.id_ciclo')
            ->join('grupos_ciclo g', 'g.id_grupo = om.id_grupo')
            ->join('sedes s', 's.id_sede = om.id_sede');

        if ($filtroCiclo > 0) {
            $ofertasBuilder->where('om.id_ciclo', $filtroCiclo);
        }

        $ofertas = $ofertasBuilder
            ->orderBy('c.activo', 'DESC')
            ->orderBy('om.id_ciclo', 'ASC')
            ->orderBy('g.semana_actual', 'ASC')
            ->orderBy('om.id_sede', 'ASC')
            ->orderBy('om.modalidad', 'ASC')
            ->orderBy('om.turno', 'ASC')
            ->get()->getResultArray();

        $carrerasRaw = $db->table('carreras_referenciales cr')
            ->select('cr.id_carrera, cr.id_bloque, cr.nombre, cr.activo_cepre, cr.puntaje_minimo_historico, cr.puntaje_referencial, b.codigo AS bloque_codigo, b.nombre AS bloque_nombre')
            ->join('bloques_academicos b', 'b.id_bloque = cr.id_bloque')
            ->orderBy('cr.id_bloque', 'ASC')
            ->orderBy('cr.nombre', 'ASC')
            ->get()->getResultArray();

        $carrerasPorBloque = [];
        $totalCarrerasActivas = 0;
        foreach ($carrerasRaw as $car) {
            $idB = (int) $car['id_bloque'];
            if (!isset($carrerasPorBloque[$idB])) {
                $carrerasPorBloque[$idB] = [
                    'id_bloque'     => $idB,
                    'bloque_codigo' => (string) $car['bloque_codigo'],
                    'bloque_nombre' => (string) $car['bloque_nombre'],
                    'activas'       => 0,
                    'carreras'      => [],
                ];
            }
            if ((int) $car['activo_cepre'] === 1) {
                $carrerasPorBloque[$idB]['activas']++;
                $totalCarrerasActivas++;
            }
            $carrerasPorBloque[$idB]['carreras'][] = $car;
        }

        return view('admin/oferta_catalogos', [
            'tab'                    => $tab,
            'filtro_ciclo'           => $filtroCiclo,
            'ciclos'                 => $ciclos,
            'grupos'                 => $grupos,
            'sedes'                  => $sedes,
            'ofertas'                => $ofertas,
            'carreras_por_bloque'    => array_values($carrerasPorBloque),
            'total_carreras'         => count($carrerasRaw),
            'total_carreras_activas' => $totalCarrerasActivas,
        ]);
    }

    public function guardarOferta()
    {
        $idOferta     = (int) ($this->request->getPost('id_oferta') ?? 0);
        $idCiclo      = (int) ($this->request->getPost('id_ciclo') ?? 0);
        $idGrupo      = (int) ($this->request->getPost('id_grupo') ?? 0);
        $idSede       = (int) ($this->request->getPost('id_sede') ?? 0);
        $modalidad    = trim((string) ($this->request->getPost('modalidad') ?? ''));
        $turno        = trim((string) ($this->request->getPost('turno') ?? ''));
        $horarioTexto = trim((string) ($this->request->getPost('horario_texto') ?? ''));
        $cuota1Raw    = str_replace(',', '.', trim((string) ($this->request->getPost('cuota_1') ?? '')));
        $cuota2Raw    = str_replace(',', '.', trim((string) ($this->request->getPost('cuota_2') ?? '0')));
        $fechaVenc1   = trim((string) ($this->request->getPost('fecha_venc_1') ?? '')) ?: null;
        $fechaVenc2   = trim((string) ($this->request->getPost('fecha_venc_2') ?? '')) ?: null;
        $activo       = $this->request->getPost('activo') ? 1 : 0;

        if ($idCiclo <= 0 || $idGrupo <= 0 || $idSede <= 0) {
            return redirect()->to('/admin/oferta?tab=ofertas')->with('error', 'Selecciona ciclo, grupo y sede válidos.');
        }
        if (!in_array($modalidad, ['Presencial', 'Virtual'], true) || !in_array($turno, ['Mañana', 'Tarde'], true)) {
            return redirect()->to('/admin/oferta?tab=ofertas')->with('error', 'Modalidad o turno no válidos.');
        }
        if ($horarioTexto === '' || mb_strlen($horarioTexto, 'UTF-8') > 60) {
            return redirect()->to('/admin/oferta?tab=ofertas')->with('error', 'Ingresa un horario válido (ej. 08:00 a 14:20, máx. 60 caracteres).');
        }
        if (!is_numeric($cuota1Raw) || (float) $cuota1Raw <= 0) {
            return redirect()->to('/admin/oferta?tab=ofertas')->with('error', 'El monto de la 1.° cuota debe ser mayor a 0.');
        }
        if ($cuota2Raw === '') {
            $cuota2Raw = '0';
        }
        if (!is_numeric($cuota2Raw) || (float) $cuota2Raw < 0) {
            return redirect()->to('/admin/oferta?tab=ofertas')->with('error', 'El monto de la 2.° cuota debe ser 0 (pago único) o mayor.');
        }

        $cuota1 = round((float) $cuota1Raw, 2);
        $cuota2 = round((float) $cuota2Raw, 2);

        if ($fechaVenc1 !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaVenc1)) {
            return redirect()->to('/admin/oferta?tab=ofertas')->with('error', 'La fecha de vencimiento de la 1.° cuota no tiene formato válido.');
        }
        if ($fechaVenc2 !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaVenc2)) {
            return redirect()->to('/admin/oferta?tab=ofertas')->with('error', 'La fecha de vencimiento de la 2.° cuota no tiene formato válido.');
        }
        if ($cuota2 <= 0.0) {
            $cuota2     = 0.00;
            $fechaVenc2 = null;
        }

        $db = Database::connect();

        // Validar coherencia ciclo-grupo y existencia de sede
        $grupoValido = $db->table('grupos_ciclo')
            ->where(['id_grupo' => $idGrupo, 'id_ciclo' => $idCiclo])
            ->countAllResults();
        if ($grupoValido === 0) {
            return redirect()->to('/admin/oferta?tab=ofertas')->with('error', 'El grupo seleccionado no pertenece al ciclo elegido.');
        }

        $sedeValida = $db->table('sedes')->where('id_sede', $idSede)->countAllResults();
        if ($sedeValida === 0) {
            return redirect()->to('/admin/oferta?tab=ofertas')->with('error', 'La sede seleccionada no existe.');
        }

        // Evitar duplicar combinación única (id_ciclo, id_grupo, id_sede, modalidad, turno)
        $dupBuilder = $db->table('oferta_matricula')->where([
            'id_ciclo'  => $idCiclo,
            'id_grupo'  => $idGrupo,
            'id_sede'   => $idSede,
            'modalidad' => $modalidad,
            'turno'     => $turno,
        ]);
        if ($idOferta > 0) {
            $dupBuilder->where('id_oferta !=', $idOferta);
        }
        if ($dupBuilder->countAllResults() > 0) {
            return redirect()->to('/admin/oferta?tab=ofertas')
                ->with('error', 'Ya existe una oferta registrada para esa combinación de Ciclo, Grupo, Sede, Modalidad y Turno.');
        }

        $payload = [
            'id_ciclo'      => $idCiclo,
            'id_grupo'      => $idGrupo,
            'id_sede'       => $idSede,
            'modalidad'     => $modalidad,
            'turno'         => $turno,
            'horario_texto' => $horarioTexto,
            'cuota_1'       => $cuota1,
            'fecha_venc_1'  => $fechaVenc1,
            'cuota_2'       => $cuota2,
            'fecha_venc_2'  => $fechaVenc2,
            'activo'        => $activo,
        ];

        if ($idOferta > 0) {
            $existe = $db->table('oferta_matricula')->where('id_oferta', $idOferta)->countAllResults();
            if ($existe === 0) {
                return redirect()->to('/admin/oferta?tab=ofertas')->with('error', 'Oferta no encontrada.');
            }
            $db->table('oferta_matricula')->where('id_oferta', $idOferta)->update($payload);
            return redirect()->to('/admin/oferta?tab=ofertas')->with('mensaje', 'Oferta de matrícula actualizada correctamente.');
        }

        $db->table('oferta_matricula')->insert($payload);
        return redirect()->to('/admin/oferta?tab=ofertas')->with('mensaje', 'Nueva oferta de matrícula creada correctamente.');
    }

    public function toggleOferta(int $idOferta)
    {
        $db  = Database::connect();
        $row = $db->table('oferta_matricula')->where('id_oferta', $idOferta)->get()->getRowArray();
        if (!$row) {
            return redirect()->to('/admin/oferta?tab=ofertas')->with('error', 'Oferta no encontrada.');
        }

        $nuevoEstado = ((int) $row['activo'] === 1) ? 0 : 1;
        $db->table('oferta_matricula')->where('id_oferta', $idOferta)->update(['activo' => $nuevoEstado]);

        $txt = $nuevoEstado === 1 ? 'activada' : 'desactivada';
        return redirect()->to('/admin/oferta?tab=ofertas')->with('mensaje', "Oferta de matrícula {$txt} correctamente.");
    }

    public function guardarSede()
    {
        $idSede    = (int) ($this->request->getPost('id_sede') ?? 0);
        $nombre    = trim((string) ($this->request->getPost('nombre') ?? ''));
        $direccion = trim((string) ($this->request->getPost('direccion') ?? '')) ?: null;
        $tarifaRaw = str_replace(',', '.', trim((string) ($this->request->getPost('tarifa_regular') ?? '1200')));
        $radio     = (int) ($this->request->getPost('radio_metros') ?? 300);
        $latRaw    = trim((string) ($this->request->getPost('latitud') ?? ''));
        $lngRaw    = trim((string) ($this->request->getPost('longitud') ?? ''));
        $activo    = $this->request->getPost('activo') ? 1 : 0;

        if ($nombre === '' || mb_strlen($nombre, 'UTF-8') > 100) {
            return redirect()->to('/admin/oferta?tab=sedes')->with('error', 'El nombre de la sede es obligatorio (máx. 100 caracteres).');
        }
        if ($direccion !== null && mb_strlen($direccion, 'UTF-8') > 200) {
            return redirect()->to('/admin/oferta?tab=sedes')->with('error', 'La dirección no debe superar 200 caracteres.');
        }
        if (!is_numeric($tarifaRaw) || (float) $tarifaRaw < 0) {
            return redirect()->to('/admin/oferta?tab=sedes')->with('error', 'Ingresa una tarifa referencial válida.');
        }
        $radio = max(50, min(5000, $radio));

        $lat = ($latRaw !== '' && is_numeric($latRaw)) ? round((float) $latRaw, 7) : null;
        $lng = ($lngRaw !== '' && is_numeric($lngRaw)) ? round((float) $lngRaw, 7) : null;

        $db = Database::connect();

        // Verificar nombre único
        $dup = $db->table('sedes')->where('nombre', $nombre);
        if ($idSede > 0) {
            $dup->where('id_sede !=', $idSede);
        }
        if ($dup->countAllResults() > 0) {
            return redirect()->to('/admin/oferta?tab=sedes')->with('error', 'Ya existe una sede con ese nombre.');
        }

        $payload = [
            'nombre'         => $nombre,
            'direccion'      => $direccion,
            'latitud'        => $lat,
            'longitud'       => $lng,
            'radio_metros'   => $radio,
            'tarifa_regular' => round((float) $tarifaRaw, 2),
            'activo'         => $activo,
        ];

        if ($idSede > 0) {
            $existe = $db->table('sedes')->where('id_sede', $idSede)->countAllResults();
            if ($existe === 0) {
                return redirect()->to('/admin/oferta?tab=sedes')->with('error', 'Sede no encontrada.');
            }
            $db->table('sedes')->where('id_sede', $idSede)->update($payload);
            return redirect()->to('/admin/oferta?tab=sedes')->with('mensaje', "Sede '{$nombre}' actualizada correctamente.");
        }

        $db->table('sedes')->insert($payload);
        return redirect()->to('/admin/oferta?tab=sedes')->with('mensaje', "Sede '{$nombre}' registrada correctamente.");
    }

    public function toggleSede(int $idSede)
    {
        $db  = Database::connect();
        $row = $db->table('sedes')->where('id_sede', $idSede)->get()->getRowArray();
        if (!$row) {
            return redirect()->to('/admin/oferta?tab=sedes')->with('error', 'Sede no encontrada.');
        }

        $nuevoEstado = ((int) $row['activo'] === 1) ? 0 : 1;
        $db->table('sedes')->where('id_sede', $idSede)->update(['activo' => $nuevoEstado]);

        $txt = $nuevoEstado === 1 ? 'activada' : 'desactivada';
        return redirect()->to('/admin/oferta?tab=sedes')->with('mensaje', "Sede '{$row['nombre']}' {$txt} correctamente.");
    }

    public function toggleCarreraCepre(int $idCarrera)
    {
        $db  = Database::connect();
        $row = $db->table('carreras_referenciales')->where('id_carrera', $idCarrera)->get()->getRowArray();
        if (!$row) {
            return redirect()->to('/admin/oferta?tab=carreras')->with('error', 'Carrera no encontrada.');
        }

        $nuevoEstado = ((int) $row['activo_cepre'] === 1) ? 0 : 1;
        $db->table('carreras_referenciales')
            ->where('id_carrera', $idCarrera)
            ->update(['activo_cepre' => $nuevoEstado]);

        $txt = $nuevoEstado === 1
            ? "habilitada para el formulario público de inscripción CEPRE"
            : "ocultada del formulario público de inscripción CEPRE (se conservan todos los registros históricos y el Simulador)";

        return redirect()->to('/admin/oferta?tab=carreras')
            ->with('mensaje', "Escuela '{$row['nombre']}' {$txt}.");
    }
}
