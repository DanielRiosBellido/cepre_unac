<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\ArchivoPrivadoService;
use App\Libraries\AsignacionSeccionService;
use App\Libraries\BarcodeService;
use App\Libraries\ColaCorreoService;
use App\Libraries\CredencialService;
use CodeIgniter\Database\BaseConnection;
use Config\Database;

class EstudianteController extends BaseController
{
    public function vistaImportar()
    {
        $db = Database::connect();

        // Ciclos, grupos y sedes activos para asignación automática por orden de llegada
        $data['ciclos'] = $db->table('ciclos')
            ->where('activo', 1)
            ->orderBy("FIELD(tipo, 'Regular', 'Reforzamiento', 'Intensivo')", '', false)
            ->orderBy('id_ciclo', 'ASC')
            ->get()->getResultArray();

        $data['grupos'] = $db->table('grupos_ciclo g')
            ->select('g.*')
            ->join('ciclos ci', 'ci.id_ciclo = g.id_ciclo')
            ->where(['ci.activo' => 1, 'g.activo' => 1])
            ->orderBy('g.id_ciclo', 'ASC')
            ->orderBy('g.id_grupo', 'ASC')
            ->get()->getResultArray();

        $data['sedes'] = $db->table('sedes')
            ->where('activo', 1)
            ->orderBy('id_sede', 'ASC')
            ->get()->getResultArray();

        // Secciones activas para selección manual secundaria
        $data['aulas'] = $db->table('aulas')
            ->select('
                aulas.id_aula,
                aulas.id_ciclo,
                aulas.id_grupo,
                aulas.id_bloque,
                aulas.nombre,
                aulas.turno,
                aulas.modalidad,
                aulas.capacidad,
                ciclos.nombre AS ciclo_nombre,
                COALESCE(grupos_ciclo.nombre, "Sin grupo") AS grupo_nombre,
                aulas_fisicas.codigo AS codigo_fisico,
                (SELECT COUNT(*) FROM matriculas m WHERE m.id_aula = aulas.id_aula) AS matriculados
            ')
            ->join('ciclos', 'ciclos.id_ciclo = aulas.id_ciclo')
            ->join('grupos_ciclo', 'grupos_ciclo.id_grupo = aulas.id_grupo', 'left')
            ->join('aulas_fisicas', 'aulas_fisicas.id_aula_fisica = aulas.id_aula_fisica', 'left')
            ->where('ciclos.activo', 1)
            ->orderBy('ciclos.id_ciclo', 'ASC')
            ->orderBy('grupos_ciclo.id_grupo', 'ASC')
            ->orderBy('aulas.nombre', 'ASC')
            ->get()->getResultArray();

        // Carreras referenciales con su bloque académico
        $data['carreras'] = $db->table('carreras_referenciales')
            ->orderBy('id_bloque', 'ASC')
            ->orderBy('id_carrera', 'ASC')
            ->get()->getResultArray();

        $filtroCiclo = (int) ($this->request->getGet('ciclo') ?? 0);
        $filtroAula  = (int) ($this->request->getGet('aula') ?? 0);
        $filtroQ     = trim((string) ($this->request->getGet('q') ?? ''));

        // Estudiantes matriculados en ciclos activos (filtrables para tabla y lote de carnés)
        $data['estudiantes']  = $this->consultarEstudiantesActivos($db, $filtroCiclo, $filtroAula, $filtroQ);
        $data['filtro_ciclo'] = $filtroCiclo;
        $data['filtro_aula']  = $filtroAula;
        $data['filtro_q']     = $filtroQ;

        $csvPendiente = session()->get('csv_credenciales_estudiantes');
        $data['tiene_csv_credenciales'] = is_array($csvPendiente) && count($csvPendiente) > 0;
        $data['total_csv_credenciales'] = $data['tiene_csv_credenciales'] ? count($csvPendiente) : 0;
        $data['credencial_unica']       = session()->getFlashdata('credencial_unica');

        return view('admin/importar_estudiantes', $data);
    }

    public function crearIndividual()
    {
        $modo = (string) ($this->request->getPost('modo_asignacion') ?: 'auto');
        if (!in_array($modo, ['auto', 'manual'], true)) {
            $modo = 'auto';
        }

        $reglas = [
            'dni'                       => 'required|numeric|exact_length[8]',
            'nombres'                   => 'required|min_length[2]|max_length[100]',
            'apellidos'                 => 'required|min_length[2]|max_length[100]',
            'email'                     => 'permit_empty|valid_email|max_length[100]',
            'id_carrera_objetivo'       => 'permit_empty|is_natural_no_zero',
            'id_carrera_segunda_opcion' => 'permit_empty|is_natural_no_zero',
        ];

        if ($modo === 'manual') {
            $reglas['id_aula'] = 'required|is_natural_no_zero';
        } else {
            $reglas['id_ciclo']  = 'required|is_natural_no_zero';
            $reglas['id_grupo']  = 'permit_empty';
            $reglas['id_sede']   = 'required|is_natural_no_zero';
            $reglas['modalidad'] = 'required|in_list[Presencial,Virtual]';
            $reglas['turno']     = 'required|in_list[Mañana,Tarde]';
        }

        if (!$this->validate($reglas)) {
            return redirect()->back()->withInput()->with('error', 'Verifica los datos ingresados (DNI de 8 dígitos y destino de matrícula válidos).');
        }

        $dni              = trim((string) $this->request->getPost('dni'));
        $nombresUpper     = mb_strtoupper(trim((string) $this->request->getPost('nombres')), 'UTF-8');
        $apellidosUpper   = mb_strtoupper(trim((string) $this->request->getPost('apellidos')), 'UTF-8');
        $emailInput       = trim((string) $this->request->getPost('email')) ?: null;
        $idCarrera        = $this->request->getPost('id_carrera_objetivo') ? (int) $this->request->getPost('id_carrera_objetivo') : null;
        $idCarreraSegunda = $this->request->getPost('id_carrera_segunda_opcion') ? (int) $this->request->getPost('id_carrera_segunda_opcion') : null;

        $db                = Database::connect();
        $service           = new AsignacionSeccionService();
        $credencialService = new CredencialService();
        $colaCorreo        = new ColaCorreoService();

        // Validar coherencia de 2da opción con el bloque de la 1ra opción
        if ($idCarrera !== null && $idCarreraSegunda !== null) {
            $c1 = $db->table('carreras_referenciales')->where('id_carrera', $idCarrera)->get()->getRowArray();
            $c2 = $db->table('carreras_referenciales')->where('id_carrera', $idCarreraSegunda)->get()->getRowArray();
            if ($c1 && $c2 && (int) $c1['id_bloque'] !== (int) $c2['id_bloque']) {
                return redirect()->back()->withInput()->with('error', 'La segunda opción de carrera debe pertenecer al mismo bloque que la primera opción.');
            }
        }

        $reutilizado    = false;
        $seccionCreada  = false;
        $grupoResuelto  = '';
        $nombreSeccion  = '';
        $codigoUsuario  = '';
        $claveTemporal  = null;
        $correoEncolado = false;
        $nombreFinal    = trim($nombresUpper . ' ' . $apellidosUpper);
        $correoFinal    = $emailInput;

        $db->transBegin();
        try {
            // 1. Verificar cuenta existente por DNI
            $usuarioExistente = $db->table('usuarios')->where('dni', $dni)->get()->getRowArray();
            if ($usuarioExistente && (int) $usuarioExistente['id_rol'] !== 3) {
                $db->transRollback();
                return redirect()->back()->withInput()->with('error', "El DNI {$dni} pertenece a una cuenta de administrador o docente.");
            }

            // 2. Resolver ciclo, grupo y sección de destino primero (para derivar el código de estudiante si es nuevo)
            if ($modo === 'auto') {
                $idCicloDestino = (int) $this->request->getPost('id_ciclo');
                $rawGrupo       = trim((string) $this->request->getPost('id_grupo'));
                $idGrupoReq     = (ctype_digit($rawGrupo) && (int) $rawGrupo > 0) ? (int) $rawGrupo : null;
                $idSede         = (int) $this->request->getPost('id_sede');
                $modalidad      = (string) $this->request->getPost('modalidad');
                $turno          = (string) $this->request->getPost('turno');

                if ($usuarioExistente && $service->estaMatriculadoEnCiclo((int) $usuarioExistente['id_usuario'], $idCicloDestino, $db)) {
                    $db->transRollback();
                    return redirect()->back()->withInput()->with('error', "El estudiante con DNI {$dni} ya está matriculado en este ciclo.");
                }

                $asignada        = $service->obtenerOCrearSeccion($idCicloDestino, $idGrupoReq, $idSede, $modalidad, $turno, 60, $db);
                $idAula          = $asignada['id_aula'];
                $idGrupoResuelto = (int) $asignada['id_grupo'];
                $nombreSeccion   = $asignada['nombre'];
                $grupoResuelto   = $asignada['grupo_nombre'] ?? '';
                $seccionCreada   = $asignada['creada'];
            } else {
                $idAula = (int) $this->request->getPost('id_aula');
                $aula   = $db->query('SELECT * FROM aulas WHERE id_aula = ? FOR UPDATE', [$idAula])->getRowArray();
                if (!$aula) {
                    $db->transRollback();
                    return redirect()->back()->withInput()->with('error', 'La sección seleccionada no existe.');
                }

                $idCicloDestino  = (int) $aula['id_ciclo'];
                $idGrupoResuelto = !empty($aula['id_grupo']) ? (int) $aula['id_grupo'] : null;

                if ($usuarioExistente && $service->estaMatriculadoEnCiclo((int) $usuarioExistente['id_usuario'], $idCicloDestino, $db)) {
                    $db->transRollback();
                    return redirect()->back()->withInput()->with('error', "El estudiante con DNI {$dni} ya está matriculado en este ciclo.");
                }

                $matActuales = (int) ($db->query('SELECT COUNT(*) AS c FROM matriculas WHERE id_aula = ? FOR UPDATE', [$idAula])->getRowArray()['c'] ?? 0);
                if ($matActuales >= (int) $aula['capacidad']) {
                    $db->transRollback();
                    return redirect()->back()->withInput()->with('error', "La sección '{$aula['nombre']}' alcanzó su aforo máximo ({$aula['capacidad']} alumnos).");
                }
                $nombreSeccion = (string) $aula['nombre'];
            }

            $cicloRow    = $db->table('ciclos')->select('nombre')->where('id_ciclo', $idCicloDestino)->get()->getRowArray();
            $cicloNombre = (string) ($cicloRow['nombre'] ?? 'Ciclo CEPRE-UNAC');

            // 3. Reutilizar cuenta existente o crear cuenta nueva con código permanente + clave aleatoria
            if ($usuarioExistente) {
                $idEstudiante  = (int) $usuarioExistente['id_usuario'];
                $codigoUsuario = (string) $usuarioExistente['codigo_usuario'];
                $nombreFinal   = trim((string) $usuarioExistente['nombres'] . ' ' . (string) $usuarioExistente['apellidos']);
                $correoFinal   = !empty($usuarioExistente['email']) ? (string) $usuarioExistente['email'] : $emailInput;
                $reutilizado   = true;

                // Si no tenía código por alguna razón histórica, asignarlo
                if ($codigoUsuario === '') {
                    $codigoUsuario = $credencialService->generarCodigoEstudiante($idCicloDestino, $idGrupoResuelto, $db);
                    $db->table('usuarios')->where('id_usuario', $idEstudiante)->update(['codigo_usuario' => $codigoUsuario]);
                }
            } else {
                $codigoUsuario = $credencialService->generarCodigoEstudiante($idCicloDestino, $idGrupoResuelto, $db);
                $claveTemporal = $credencialService->generarClaveTemporal();

                $db->table('usuarios')->insert([
                    'dni'                   => $dni,
                    'codigo_usuario'        => $codigoUsuario,
                    'password_hash'         => password_hash($claveTemporal, PASSWORD_DEFAULT),
                    'debe_cambiar_password' => 1,
                    'nombres'               => $nombresUpper,
                    'apellidos'             => $apellidosUpper,
                    'email'                 => $emailInput,
                    'id_rol'                => 3,
                    'estado'                => 1,
                ]);
                $idEstudiante = (int) $db->insertID();
            }

            // 4. Registrar nueva matrícula sin sobrescribir matrículas pasadas
            $db->table('matriculas')->insert([
                'id_estudiante'             => $idEstudiante,
                'id_aula'                   => $idAula,
                'id_carrera_objetivo'       => $idCarrera,
                'id_carrera_segunda_opcion' => $idCarreraSegunda,
            ]);

            // 5. Encolar correo de bienvenida o rematrícula
            if ($reutilizado) {
                $idCorreo = $colaCorreo->encolarRematricula($correoFinal, $nombreFinal, $codigoUsuario, $cicloNombre, $nombreSeccion, $db);
            } else {
                $idCorreo = $colaCorreo->encolarBienvenidaEstudiante($correoFinal, $nombreFinal, $codigoUsuario, (string) $claveTemporal, $cicloNombre, $nombreSeccion, $db);
            }
            $correoEncolado = ($idCorreo !== null);

            $db->transCommit();
        } catch (\Throwable $e) {
            if ($db->transDepth > 0) {
                $db->transRollback();
            }
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        $extraAuto = $seccionCreada ? ' (nueva sección abierta automáticamente)' : '';
        $extraGrp  = $grupoResuelto !== '' ? " · {$grupoResuelto}" : '';

        if (!$reutilizado && $claveTemporal !== null) {
            session()->setFlashdata('credencial_unica', [
                'titulo'          => 'Credenciales generadas (Estudiante nuevo)',
                'codigo_usuario'  => $codigoUsuario,
                'nombre'          => $nombreFinal,
                'correo'          => $correoFinal ?: 'Sin correo registrado',
                'clave_temporal'  => $claveTemporal,
                'correo_encolado' => $correoEncolado,
            ]);
            session()->set('csv_credenciales_estudiantes', [[
                'codigo_usuario' => $codigoUsuario,
                'nombre'         => $nombreFinal,
                'correo'         => $correoFinal ?? '',
                'clave_temporal' => $claveTemporal,
            ]]);
        }

        $extraCta = $reutilizado
            ? "Cuenta existente reutilizada ({$codigoUsuario}, conserva su contraseña actual)."
            : "Código permanente asignado: {$codigoUsuario}.";

        return redirect()->to('/admin/estudiantes/importar')
                         ->with('mensaje', "Estudiante matriculado en '{$nombreSeccion}'{$extraGrp}{$extraAuto}. {$extraCta}");
    }

    public function descargarPlantilla()
    {
        $nombreArchivo = 'plantilla_estudiantes_cepre_unac.csv';

        $lineas = [
            ['DNI', 'NOMBRES', 'APELLIDOS', 'EMAIL', 'ID_CARRERA_OBJETIVO'],
            ['72345678', 'JUAN CARLOS', 'PEREZ GOMEZ', 'juan.perez@correo.com', '1'],
            ['74561239', 'MARIA FERNANDA', 'QUISPE LOPEZ', 'maria.quispe@correo.com', '4'],
        ];

        $contenidoCsv = "\xEF\xBB\xBF";
        foreach ($lineas as $fila) {
            $contenidoCsv .= implode(';', $fila) . "\r\n";
        }

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $nombreArchivo . '"')
            ->setBody($contenidoCsv);
    }

    public function procesarCsv()
    {
        $modo = (string) ($this->request->getPost('modo_asignacion') ?: 'auto');
        if (!in_array($modo, ['auto', 'manual'], true)) {
            $modo = 'auto';
        }

        $reglas = [
            'archivo_csv' => 'uploaded[archivo_csv]|ext_in[archivo_csv,csv]|max_size[archivo_csv,2048]',
        ];

        if ($modo === 'manual') {
            $reglas['id_aula'] = 'required|is_natural_no_zero';
        } else {
            $reglas['id_ciclo']  = 'required|is_natural_no_zero';
            $reglas['id_grupo']  = 'permit_empty';
            $reglas['id_sede']   = 'required|is_natural_no_zero';
            $reglas['modalidad'] = 'required|in_list[Presencial,Virtual]';
            $reglas['turno']     = 'required|in_list[Mañana,Tarde]';
        }

        if (!$this->validate($reglas)) {
            return redirect()->back()->with('error', 'Selecciona el destino de matrícula y un archivo .CSV válido (máx. 2MB).');
        }

        $archivo = $this->request->getFile('archivo_csv');
        if (!$archivo || !$archivo->isValid()) {
            return redirect()->back()->with('error', 'Error al leer el archivo subido.');
        }

        $db                = Database::connect();
        $service           = new AsignacionSeccionService();
        $credencialService = new CredencialService();
        $colaCorreo        = new ColaCorreoService();

        $idCicloAuto  = (int) $this->request->getPost('id_ciclo');
        $rawGrupoAuto = trim((string) $this->request->getPost('id_grupo'));
        $idGrupoAuto  = (ctype_digit($rawGrupoAuto) && (int) $rawGrupoAuto > 0) ? (int) $rawGrupoAuto : null;
        $idSedeAuto   = (int) $this->request->getPost('id_sede');
        $modAuto      = (string) $this->request->getPost('modalidad');
        $turnoAuto    = (string) $this->request->getPost('turno');

        $aulaManual           = null;
        $capacidadManual      = 0;
        $matriculadosManuales = 0;

        if ($modo === 'manual') {
            $idAulaManual = (int) $this->request->getPost('id_aula');
            $aulaManual   = $db->table('aulas')->where('id_aula', $idAulaManual)->get()->getRowArray();
            if (!$aulaManual) {
                return redirect()->back()->with('error', 'La sección seleccionada no existe.');
            }
            $capacidadManual      = (int) $aulaManual['capacidad'];
            $matriculadosManuales = $db->table('matriculas')->where('id_aula', $idAulaManual)->countAllResults();
        }

        $idCicloDestino = ($modo === 'auto') ? $idCicloAuto : (int) $aulaManual['id_ciclo'];
        $cicloRow       = $db->table('ciclos')->select('nombre')->where('id_ciclo', $idCicloDestino)->get()->getRowArray();
        $cicloNombre    = (string) ($cicloRow['nombre'] ?? 'Ciclo CEPRE-UNAC');

        $handle                = fopen($archivo->getTempName(), 'r');
        $filaNumero            = 0;
        $importados            = 0;
        $reutilizados          = 0;
        $seccionesAbiertas     = 0;
        $omitidos              = 0;
        $credencialesGeneradas = [];

        $db->transBegin();
        try {
            while (($datos = fgetcsv($handle, 1000, ';')) !== false) {
                $filaNumero++;
                if ($filaNumero === 1) {
                    continue;
                }

                $dniCrudo  = preg_replace('/^\xEF\xBB\xBF/', '', trim($datos[0] ?? ''));
                $dni       = $dniCrudo !== '' ? str_pad($dniCrudo, 8, '0', STR_PAD_LEFT) : '';
                $nombres   = trim($datos[1] ?? '');
                $apellidos = trim($datos[2] ?? '');
                $email     = trim($datos[3] ?? '');
                $idCarrera = !empty($datos[4]) ? (int) trim($datos[4]) : null;

                if (!preg_match('/^\d{8}$/', $dni) || empty($nombres) || empty($apellidos)) {
                    $omitidos++;
                    continue;
                }

                $usuarioExistente = $db->table('usuarios')->where('dni', $dni)->get()->getRowArray();
                if ($usuarioExistente) {
                    if ((int) $usuarioExistente['id_rol'] !== 3) {
                        $omitidos++;
                        continue;
                    }
                    if ($service->estaMatriculadoEnCiclo((int) $usuarioExistente['id_usuario'], $idCicloDestino, $db)) {
                        $omitidos++;
                        continue;
                    }
                }

                if ($modo === 'auto') {
                    $asignada        = $service->obtenerOCrearSeccion($idCicloAuto, $idGrupoAuto, $idSedeAuto, $modAuto, $turnoAuto, 60, $db);
                    $idAula          = $asignada['id_aula'];
                    $idGrupoResuelto = (int) $asignada['id_grupo'];
                    $nombreSeccion   = $asignada['nombre'];
                    if ($asignada['creada']) {
                        $seccionesAbiertas++;
                    }
                } else {
                    if (($matriculadosManuales + $importados) >= $capacidadManual) {
                        $omitidos++;
                        continue;
                    }
                    $idAula          = (int) $aulaManual['id_aula'];
                    $idGrupoResuelto = !empty($aulaManual['id_grupo']) ? (int) $aulaManual['id_grupo'] : null;
                    $nombreSeccion   = (string) $aulaManual['nombre'];
                }

                if ($usuarioExistente) {
                    $idEstudiante  = (int) $usuarioExistente['id_usuario'];
                    $codigoUsuario = (string) $usuarioExistente['codigo_usuario'];
                    $nombreEst     = trim((string) $usuarioExistente['nombres'] . ' ' . (string) $usuarioExistente['apellidos']);
                    $correoEst     = !empty($usuarioExistente['email']) ? (string) $usuarioExistente['email'] : ($email ?: null);
                    $reutilizados++;

                    $colaCorreo->encolarRematricula($correoEst, $nombreEst, $codigoUsuario, $cicloNombre, $nombreSeccion, $db);
                } else {
                    $nombresUpper   = mb_strtoupper($nombres, 'UTF-8');
                    $apellidosUpper = mb_strtoupper($apellidos, 'UTF-8');
                    $codigoUsuario  = $credencialService->generarCodigoEstudiante($idCicloDestino, $idGrupoResuelto, $db);
                    $claveTemporal  = $credencialService->generarClaveTemporal();
                    $correoEst      = $email ?: null;
                    $nombreEst      = trim($nombresUpper . ' ' . $apellidosUpper);

                    $db->table('usuarios')->insert([
                        'dni'                   => $dni,
                        'codigo_usuario'        => $codigoUsuario,
                        'password_hash'         => password_hash($claveTemporal, PASSWORD_DEFAULT),
                        'debe_cambiar_password' => 1,
                        'nombres'               => $nombresUpper,
                        'apellidos'             => $apellidosUpper,
                        'email'                 => $correoEst,
                        'id_rol'                => 3,
                        'estado'                => 1,
                    ]);
                    $idEstudiante = (int) $db->insertID();

                    $colaCorreo->encolarBienvenidaEstudiante($correoEst, $nombreEst, $codigoUsuario, $claveTemporal, $cicloNombre, $nombreSeccion, $db);

                    $credencialesGeneradas[] = [
                        'codigo_usuario' => $codigoUsuario,
                        'nombre'         => $nombreEst,
                        'correo'         => $correoEst ?? '',
                        'clave_temporal' => $claveTemporal,
                    ];
                }

                $db->table('matriculas')->insert([
                    'id_estudiante'       => $idEstudiante,
                    'id_aula'             => $idAula,
                    'id_carrera_objetivo' => $idCarrera,
                ]);
                $importados++;
            }

            fclose($handle);
            $db->transCommit();
        } catch (\Throwable $e) {
            if (is_resource($handle)) {
                fclose($handle);
            }
            if ($db->transDepth > 0) {
                $db->transRollback();
            }
            return redirect()->back()->with('error', 'Importación detenida: ' . $e->getMessage());
        }

        if (!empty($credencialesGeneradas)) {
            session()->set('csv_credenciales_estudiantes', $credencialesGeneradas);
            if (count($credencialesGeneradas) === 1) {
                $c = $credencialesGeneradas[0];
                session()->setFlashdata('credencial_unica', [
                    'titulo'          => 'Credencial generada en importación CSV',
                    'codigo_usuario'  => $c['codigo_usuario'],
                    'nombre'          => $c['nombre'],
                    'correo'          => $c['correo'] !== '' ? $c['correo'] : 'Sin correo registrado',
                    'clave_temporal'  => $c['clave_temporal'],
                    'correo_encolado' => $c['correo'] !== '',
                ]);
            }
        }

        $detalles = [];
        if ($seccionesAbiertas > 0) {
            $detalles[] = "{$seccionesAbiertas} sección(es) nueva(s) abierta(s)";
        }
        if ($reutilizados > 0) {
            $detalles[] = "{$reutilizados} cuenta(s) existente(s) reutilizada(s)";
        }
        if (!empty($credencialesGeneradas)) {
            $detalles[] = count($credencialesGeneradas) . ' cuenta(s) nueva(s) con clave temporal lista para descarga única';
        }
        $extra = !empty($detalles) ? ' · ' . implode(', ', $detalles) : '';

        return redirect()->to('/admin/estudiantes/importar')->with(
            'mensaje',
            "Proceso completado: {$importados} estudiantes matriculados ({$omitidos} omitidos){$extra}."
        );
    }

    /**
     * Descarga única en CSV (codigo_usuario;nombre;correo;clave_temporal) y borra de sesión.
     */
    public function descargarCredenciales()
    {
        $lista = session()->get('csv_credenciales_estudiantes');
        session()->remove('csv_credenciales_estudiantes');

        if (!is_array($lista) || empty($lista)) {
            return redirect()->to('/admin/estudiantes/importar')
                ->with('error', 'No hay credenciales pendientes de descarga (el archivo de claves solo puede descargarse una vez).');
        }

        $csv = "\xEF\xBB\xBFcodigo_usuario;nombre;correo;clave_temporal\r\n";
        foreach ($lista as $fila) {
            $csv .= implode(';', [
                str_replace(';', '', (string) ($fila['codigo_usuario'] ?? '')),
                str_replace(';', '', (string) ($fila['nombre'] ?? '')),
                str_replace(';', '', (string) ($fila['correo'] ?? '')),
                str_replace(';', '', (string) ($fila['clave_temporal'] ?? '')),
            ]) . "\r\n";
        }

        $nombreArchivo = 'credenciales_estudiantes_' . date('Ymd_His') . '.csv';

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $nombreArchivo . '"')
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate')
            ->setBody($csv);
    }

    /**
     * Genera nueva clave temporal aleatoria, marca debe_cambiar_password=1, encola correo y muestra una sola vez.
     */
    public function restablecerClave(int $idUsuario)
    {
        $db      = Database::connect();
        $usuario = $db->table('usuarios')->where(['id_usuario' => $idUsuario, 'id_rol' => 3])->get()->getRowArray();

        if (!$usuario) {
            return redirect()->to('/admin/estudiantes/importar')->with('error', 'Estudiante no encontrado.');
        }

        $credencialService = new CredencialService();
        $colaCorreo        = new ColaCorreoService();
        $claveTemporal     = $credencialService->generarClaveTemporal();
        $nombreCompleto    = trim((string) $usuario['nombres'] . ' ' . (string) $usuario['apellidos']);
        $codigoUsuario     = (string) ($usuario['codigo_usuario'] ?? '');

        $db->table('usuarios')->where('id_usuario', $idUsuario)->update([
            'password_hash'         => password_hash($claveTemporal, PASSWORD_DEFAULT),
            'debe_cambiar_password' => 1,
            'session_token'         => null,
        ]);

        $idCorreo = $colaCorreo->encolarClaveRestablecida(
            $usuario['email'] ? (string) $usuario['email'] : null,
            $nombreCompleto,
            $codigoUsuario,
            $claveTemporal,
            $db
        );

        session()->setFlashdata('credencial_unica', [
            'titulo'          => 'Clave temporal restablecida',
            'codigo_usuario'  => $codigoUsuario,
            'nombre'          => $nombreCompleto,
            'correo'          => !empty($usuario['email']) ? (string) $usuario['email'] : 'Sin correo registrado',
            'clave_temporal'  => $claveTemporal,
            'correo_encolado' => ($idCorreo !== null),
        ]);

        return redirect()->to('/admin/estudiantes/importar')
            ->with('mensaje', "Se generó una nueva clave temporal para {$codigoUsuario}. Deberá cambiarla al iniciar sesión.");
    }

    public function cambiarEstado(int $idUsuario)
    {
        $db      = Database::connect();
        $usuario = $db->table('usuarios')->where(['id_usuario' => $idUsuario, 'id_rol' => 3])->get()->getRowArray();

        if (!$usuario) {
            return redirect()->to('/admin/estudiantes/importar')->with('error', 'Estudiante no encontrado.');
        }

        $nuevoEstado = ((int) $usuario['estado'] === 1) ? 0 : 1;
        $datosUpdate = ['estado' => $nuevoEstado];
        if ($nuevoEstado === 0) {
            $datosUpdate['session_token'] = null;
        }

        $db->table('usuarios')->where('id_usuario', $idUsuario)->update($datosUpdate);

        $msg = $nuevoEstado === 1 ? 'Estudiante activado.' : 'Estudiante desactivado.';
        return redirect()->to('/admin/estudiantes/importar')->with('mensaje', $msg);
    }

    // =========================================================================
    // EDICIÓN COMPLETA DEL PERFIL, ARCHIVOS PRIVADOS Y CARNÉS CR80 (PASO 6)
    // =========================================================================

    public function vistaEditar(int $idUsuario)
    {
        $db  = Database::connect();
        $est = $db->table('usuarios u')
            ->select('u.*, CONCAT(uv.nombres, " ", uv.apellidos) AS verificador_nombre')
            ->join('usuarios uv', 'uv.id_usuario = u.foto_verificada_por', 'left')
            ->where(['u.id_usuario' => $idUsuario, 'u.id_rol' => 3])
            ->get()->getRowArray();

        if (!$est) {
            return redirect()->to('/admin/estudiantes/importar')->with('error', 'Estudiante no encontrado.');
        }

        $matricula = $this->obtenerMatriculaPrincipal($idUsuario, $db);
        $tab       = trim((string) ($this->request->getGet('tab') ?? 'personales'));
        if (!in_array($tab, ['personales', 'foto', 'academico', 'discapacidad'], true)) {
            $tab = 'personales';
        }

        return view('admin/editar_estudiante', [
            'est'       => $est,
            'matricula' => $matricula,
            'tab'       => $tab,
        ]);
    }

    public function actualizarPerfil(int $idUsuario)
    {
        $db  = Database::connect();
        $est = $db->table('usuarios')->where(['id_usuario' => $idUsuario, 'id_rol' => 3])->get()->getRowArray();
        if (!$est) {
            return redirect()->to('/admin/estudiantes/importar')->with('error', 'Estudiante no encontrado.');
        }

        $seccion = trim((string) ($this->request->getPost('seccion') ?? 'personales'));
        if (!in_array($seccion, ['personales', 'foto', 'academico', 'discapacidad'], true)) {
            $seccion = 'personales';
        }

        $urlVolver = '/admin/estudiantes/editar/' . $idUsuario . '?tab=' . $seccion;
        $archSvc   = new ArchivoPrivadoService();

        if ($seccion === 'personales') {
            $tipoDoc      = strtoupper(trim((string) $this->request->getPost('tipo_documento')));
            $dni          = strtoupper(preg_replace('/\s+/', '', trim((string) $this->request->getPost('dni'))) ?? '');
            $nombres      = mb_strtoupper(trim((string) $this->request->getPost('nombres')), 'UTF-8');
            $apellidos    = mb_strtoupper(trim((string) $this->request->getPost('apellidos')), 'UTF-8');
            $sexo         = strtoupper(trim((string) $this->request->getPost('sexo'))) ?: null;
            $fechaNac     = trim((string) $this->request->getPost('fecha_nacimiento')) ?: null;
            $nacionalidad = trim((string) $this->request->getPost('nacionalidad')) ?: 'Peruana';
            $lugarNac     = trim((string) $this->request->getPost('lugar_nacimiento')) ?: null;
            $email        = strtolower(trim((string) $this->request->getPost('email'))) ?: null;
            $telefono     = trim((string) $this->request->getPost('telefono')) ?: null;
            $domicilio    = trim((string) $this->request->getPost('domicilio')) ?: null;

            $docValido = match ($tipoDoc) {
                'DNI'       => (bool) preg_match('/^\d{8}$/', $dni),
                'CE'        => (bool) preg_match('/^[A-Z0-9]{9,12}$/', $dni),
                'PASAPORTE' => (bool) preg_match('/^[A-Z0-9]{6,12}$/', $dni),
                default     => false,
            };
            if (!$docValido) {
                return redirect()->to($urlVolver)->withInput()
                    ->with('error', 'Formato de documento inválido (DNI: 8 dígitos, CE: 9–12 alfanuméricos, Pasaporte: 6–12 alfanuméricos).');
            }
            if ($nombres === '' || $apellidos === '' || mb_strlen($nombres, 'UTF-8') > 100 || mb_strlen($apellidos, 'UTF-8') > 100) {
                return redirect()->to($urlVolver)->withInput()->with('error', 'Nombres y apellidos son obligatorios (máx. 100 caracteres).');
            }
            if ($sexo !== null && !in_array($sexo, ['M', 'F'], true)) {
                return redirect()->to($urlVolver)->withInput()->with('error', 'Valor de sexo no válido.');
            }
            if ($fechaNac !== null && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaNac) || $fechaNac > date('Y-m-d'))) {
                return redirect()->to($urlVolver)->withInput()->with('error', 'Fecha de nacimiento inválida.');
            }
            if ($email !== null && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email, 'UTF-8') > 190)) {
                return redirect()->to($urlVolver)->withInput()->with('error', 'El correo electrónico no tiene un formato válido.');
            }

            // Unicidad de documento en usuarios
            $dupDni = $db->table('usuarios')
                ->where('dni', $dni)
                ->where('id_usuario !=', $idUsuario)
                ->countAllResults();
            if ($dupDni > 0) {
                return redirect()->to($urlVolver)->withInput()->with('error', "El número de documento {$dni} ya pertenece a otro usuario.");
            }

            // Unicidad de correo en usuarios (editable directo sin OTP por Admin)
            if ($email !== null) {
                $dupEmail = $db->query(
                    'SELECT COUNT(*) AS c FROM usuarios WHERE LOWER(email) = ? AND id_usuario <> ?',
                    [$email, $idUsuario]
                )->getRowArray();
                if ((int) ($dupEmail['c'] ?? 0) > 0) {
                    return redirect()->to($urlVolver)->withInput()->with('error', 'Ese correo electrónico ya está registrado en otra cuenta.');
                }
            }

            $db->table('usuarios')->where('id_usuario', $idUsuario)->update([
                'tipo_documento'   => $tipoDoc,
                'dni'              => $dni,
                'nombres'          => $nombres,
                'apellidos'        => $apellidos,
                'sexo'             => $sexo,
                'fecha_nacimiento' => $fechaNac,
                'nacionalidad'     => mb_substr($nacionalidad, 0, 60, 'UTF-8'),
                'lugar_nacimiento' => $lugarNac !== null ? mb_substr($lugarNac, 0, 120, 'UTF-8') : null,
                'email'            => $email,
                'telefono'         => $telefono !== null ? mb_substr($telefono, 0, 30, 'UTF-8') : null,
                'domicilio'        => $domicilio !== null ? mb_substr($domicilio, 0, 255, 'UTF-8') : null,
            ]);

            return redirect()->to($urlVolver)->with('mensaje', 'Datos personales del estudiante actualizados correctamente.');
        }

        if ($seccion === 'foto') {
            $resFoto = $archSvc->guardarFoto($this->request->getFile('foto'), true);
            if (!$resFoto['ok']) {
                return redirect()->to($urlVolver)->with('error', $resFoto['error']);
            }

            $fotoAnterior = !empty($est['foto_path']) ? (string) $est['foto_path'] : null;
            $db->table('usuarios')->where('id_usuario', $idUsuario)->update([
                'foto_path' => $resFoto['ruta'],
            ]);

            if ($fotoAnterior !== null && $fotoAnterior !== $resFoto['ruta']) {
                $archSvc->eliminarSiNoReferenciado($fotoAnterior, $db);
            }

            return redirect()->to($urlVolver)->with('mensaje', 'Foto carné actualizada correctamente.');
        }

        if ($seccion === 'academico') {
            $colegio   = trim((string) $this->request->getPost('colegio_procedencia')) ?: null;
            $tipoCol   = trim((string) $this->request->getPost('tipo_colegio')) ?: null;
            $anioRaw   = trim((string) $this->request->getPost('anio_egreso'));
            $anio      = ($anioRaw !== '' && ctype_digit($anioRaw)) ? (int) $anioRaw : null;
            $veces     = trim((string) $this->request->getPost('veces_preparacion')) ?: null;
            $apodDni   = strtoupper(preg_replace('/\s+/', '', trim((string) $this->request->getPost('apoderado_dni'))) ?? '') ?: null;
            $apodApe   = mb_strtoupper(trim((string) $this->request->getPost('apoderado_apellidos')), 'UTF-8') ?: null;
            $apodNom   = mb_strtoupper(trim((string) $this->request->getPost('apoderado_nombres')), 'UTF-8') ?: null;
            $apodTel   = trim((string) $this->request->getPost('apoderado_telefono')) ?: null;
            $apodCor   = strtolower(trim((string) $this->request->getPost('apoderado_correo'))) ?: null;

            if ($tipoCol !== null && !in_array($tipoCol, ['Nacional', 'Particular'], true)) {
                return redirect()->to($urlVolver)->withInput()->with('error', 'Tipo de colegio no válido.');
            }
            if ($anio !== null && ($anio < 1970 || $anio > ((int) date('Y') + 1))) {
                return redirect()->to($urlVolver)->withInput()->with('error', 'Año de egreso fuera de rango.');
            }
            if ($apodCor !== null && !filter_var($apodCor, FILTER_VALIDATE_EMAIL)) {
                return redirect()->to($urlVolver)->withInput()->with('error', 'Correo del apoderado no válido.');
            }

            $db->table('usuarios')->where('id_usuario', $idUsuario)->update([
                'colegio_procedencia' => $colegio !== null ? mb_substr($colegio, 0, 160, 'UTF-8') : null,
                'tipo_colegio'        => $tipoCol,
                'anio_egreso'         => $anio,
                'veces_preparacion'   => $veces !== null ? mb_substr($veces, 0, 40, 'UTF-8') : null,
                'apoderado_dni'       => $apodDni !== null ? mb_substr($apodDni, 0, 15, 'UTF-8') : null,
                'apoderado_apellidos' => $apodApe !== null ? mb_substr($apodApe, 0, 120, 'UTF-8') : null,
                'apoderado_nombres'   => $apodNom !== null ? mb_substr($apodNom, 0, 120, 'UTF-8') : null,
                'apoderado_telefono'  => $apodTel !== null ? mb_substr($apodTel, 0, 30, 'UTF-8') : null,
                'apoderado_correo'    => $apodCor !== null ? mb_substr($apodCor, 0, 190, 'UTF-8') : null,
            ]);

            return redirect()->to($urlVolver)->with('mensaje', 'Datos académicos y de apoderado actualizados.');
        }

        // Sección discapacidad / CONADIS
        $tieneDisc = $this->request->getPost('tiene_discapacidad') ? 1 : 0;
        $numCon    = strtoupper(trim((string) $this->request->getPost('carnet_conadis_numero'))) ?: null;
        $resCon    = $archSvc->guardarConadis($this->request->getFile('conadis_archivo'), false);
        if (!$resCon['ok']) {
            return redirect()->to($urlVolver)->with('error', $resCon['error']);
        }

        $conadisAnterior = !empty($est['conadis_path']) ? (string) $est['conadis_path'] : null;
        $updateDisc = [
            'tiene_discapacidad'    => $tieneDisc,
            'carnet_conadis_numero' => $tieneDisc === 1 && $numCon !== null ? mb_substr($numCon, 0, 40, 'UTF-8') : null,
        ];
        if ($resCon['presente']) {
            $updateDisc['conadis_path'] = $resCon['ruta'];
        }

        $db->table('usuarios')->where('id_usuario', $idUsuario)->update($updateDisc);

        if ($resCon['presente'] && $conadisAnterior !== null && $conadisAnterior !== $resCon['ruta']) {
            $archSvc->eliminarSiNoReferenciado($conadisAnterior, $db);
        }

        return redirect()->to($urlVolver)->with('mensaje', 'Información de discapacidad y CONADIS actualizada.');
    }

    public function toggleFotoVerificada(int $idUsuario)
    {
        $db  = Database::connect();
        $est = $db->table('usuarios')->where(['id_usuario' => $idUsuario, 'id_rol' => 3])->get()->getRowArray();
        if (!$est) {
            return redirect()->to('/admin/estudiantes/importar')->with('error', 'Estudiante no encontrado.');
        }

        $urlVolver = '/admin/estudiantes/editar/' . $idUsuario . '?tab=foto';
        $nuevo     = ((int) ($est['foto_verificada'] ?? 0) === 1) ? 0 : 1;

        if ($nuevo === 1 && empty($est['foto_path'])) {
            return redirect()->to($urlVolver)->with('error', 'No se puede verificar la foto porque el estudiante aún no tiene una foto registrada.');
        }

        $db->table('usuarios')->where('id_usuario', $idUsuario)->update([
            'foto_verificada'     => $nuevo,
            'foto_verificada_por' => $nuevo === 1 ? (int) session()->get('id_usuario') : null,
            'foto_verificada_en'  => $nuevo === 1 ? date('Y-m-d H:i:s') : null,
        ]);

        $msg = $nuevo === 1
            ? 'Foto marcada como verificada (bloqueada para cambios por el estudiante).'
            : 'Verificación de foto retirada (el estudiante podrá actualizar su foto).';

        return redirect()->to($urlVolver)->with('mensaje', $msg);
    }

    public function eliminarFoto(int $idUsuario)
    {
        $db  = Database::connect();
        $est = $db->table('usuarios')->where(['id_usuario' => $idUsuario, 'id_rol' => 3])->get()->getRowArray();
        if (!$est) {
            return redirect()->to('/admin/estudiantes/importar')->with('error', 'Estudiante no encontrado.');
        }

        $fotoAnterior = !empty($est['foto_path']) ? (string) $est['foto_path'] : null;
        $db->table('usuarios')->where('id_usuario', $idUsuario)->update([
            'foto_path'           => null,
            'foto_verificada'     => 0,
            'foto_verificada_por' => null,
            'foto_verificada_en'  => null,
        ]);

        if ($fotoAnterior !== null) {
            (new ArchivoPrivadoService())->eliminarSiNoReferenciado($fotoAnterior, $db);
        }

        return redirect()->to('/admin/estudiantes/editar/' . $idUsuario . '?tab=foto')
            ->with('mensaje', 'Foto eliminada del perfil del estudiante.');
    }

    public function eliminarConadis(int $idUsuario)
    {
        $db  = Database::connect();
        $est = $db->table('usuarios')->where(['id_usuario' => $idUsuario, 'id_rol' => 3])->get()->getRowArray();
        if (!$est) {
            return redirect()->to('/admin/estudiantes/importar')->with('error', 'Estudiante no encontrado.');
        }

        $docAnterior = !empty($est['conadis_path']) ? (string) $est['conadis_path'] : null;
        $db->table('usuarios')->where('id_usuario', $idUsuario)->update([
            'conadis_path' => null,
        ]);

        if ($docAnterior !== null) {
            (new ArchivoPrivadoService())->eliminarSiNoReferenciado($docAnterior, $db);
        }

        return redirect()->to('/admin/estudiantes/editar/' . $idUsuario . '?tab=discapacidad')
            ->with('mensaje', 'Documento CONADIS eliminado del perfil.');
    }

    public function verArchivo(int $idUsuario, string $tipo)
    {
        $tipo = strtolower(trim($tipo));
        if (!in_array($tipo, ['foto', 'conadis'], true)) {
            return $this->response->setStatusCode(404)->setBody('Tipo de archivo inválido.');
        }

        $db  = Database::connect();
        $est = $db->table('usuarios')
            ->select('codigo_usuario, foto_path, conadis_path')
            ->where(['id_usuario' => $idUsuario, 'id_rol' => 3])
            ->get()->getRowArray();

        if (!$est) {
            return $this->response->setStatusCode(404)->setBody('Estudiante no encontrado.');
        }

        $ruta      = ($tipo === 'foto') ? ($est['foto_path'] ?? null) : ($est['conadis_path'] ?? null);
        $descargar = (bool) $this->request->getGet('descargar');
        $baseNom   = ((string) ($est['codigo_usuario'] ?: 'est_' . $idUsuario)) . '_' . $tipo;

        return (new ArchivoPrivadoService())->servirArchivo(
            $ruta !== null ? (string) $ruta : null,
            $this->response,
            $baseNom,
            $descargar,
            $tipo === 'foto'
        );
    }

    public function verCarnet(int $idUsuario)
    {
        $db  = Database::connect();
        $est = $db->table('usuarios')->where(['id_usuario' => $idUsuario, 'id_rol' => 3])->get()->getRowArray();
        if (!$est) {
            return redirect()->to('/admin/estudiantes/importar')->with('error', 'Estudiante no encontrado.');
        }

        $mat     = $this->obtenerMatriculaPrincipal($idUsuario, $db);
        $barcode = new BarcodeService();
        $tarjeta = $this->armarDatosCarnet($est, $mat, $barcode, true);

        return view('admin/carnets', [
            'modo_lote'     => false,
            'carnets'       => [$tarjeta],
            'titulo_pagina' => 'Carné ' . ($tarjeta['codigo_usuario'] ?: $est['dni']),
            'url_volver'    => base_url('admin/estudiantes/editar/' . $idUsuario . '?tab=foto'),
        ]);
    }

    public function verCarnetsLote()
    {
        $db          = Database::connect();
        $filtroCiclo = (int) ($this->request->getGet('ciclo') ?? 0);
        $filtroAula  = (int) ($this->request->getGet('aula') ?? 0);
        $filtroQ     = trim((string) ($this->request->getGet('q') ?? ''));

        $filas   = $this->consultarEstudiantesActivos($db, $filtroCiclo, $filtroAula, $filtroQ);
        $barcode = new BarcodeService();
        $carnets = [];

        foreach ($filas as $f) {
            $carnets[] = $this->armarDatosCarnet($f, $f, $barcode, true);
        }

        return view('admin/carnets', [
            'modo_lote'     => true,
            'carnets'       => $carnets,
            'titulo_pagina' => 'Impresión de Carnés en Lote (' . count($carnets) . ')',
            'url_volver'    => base_url('admin/estudiantes/importar'),
        ]);
    }

    /**
     * @return list<array<string,mixed>>
     */
    private function consultarEstudiantesActivos(BaseConnection $db, int $idCiclo, int $idAula, string $q): array
    {
        $builder = $db->table('matriculas m')
            ->select('
                u.*,
                a.id_ciclo, a.id_aula, a.nombre AS aula_nombre, a.turno, a.modalidad,
                af.codigo AS codigo_fisico,
                ci.nombre AS ciclo_nombre, ci.activo AS ciclo_activo,
                COALESCE(g.nombre, "Sin grupo") AS grupo_nombre,
                COALESCE(s.nombre, "Sede Central Bellavista") AS sede_nombre,
                c.nombre AS carrera_nombre,
                c2.nombre AS segunda_carrera_nombre
            ')
            ->join('usuarios u', 'u.id_usuario = m.id_estudiante')
            ->join('aulas a', 'a.id_aula = m.id_aula')
            ->join('ciclos ci', 'ci.id_ciclo = a.id_ciclo')
            ->join('grupos_ciclo g', 'g.id_grupo = a.id_grupo', 'left')
            ->join('sedes s', 's.id_sede = a.id_sede', 'left')
            ->join('aulas_fisicas af', 'af.id_aula_fisica = a.id_aula_fisica', 'left')
            ->join('carreras_referenciales c', 'c.id_carrera = m.id_carrera_objetivo', 'left')
            ->join('carreras_referenciales c2', 'c2.id_carrera = m.id_carrera_segunda_opcion', 'left')
            ->where(['u.id_rol' => 3, 'ci.activo' => 1]);

        if ($idCiclo > 0) {
            $builder->where('a.id_ciclo', $idCiclo);
        }
        if ($idAula > 0) {
            $builder->where('a.id_aula', $idAula);
        }
        if ($q !== '') {
            $builder->groupStart()
                ->like('u.codigo_usuario', $q)
                ->orLike('u.dni', $q)
                ->orLike('u.nombres', $q)
                ->orLike('u.apellidos', $q)
                ->orLike('a.nombre', $q)
            ->groupEnd();
        }

        return $builder->orderBy('u.apellidos', 'ASC')->orderBy('u.nombres', 'ASC')->get()->getResultArray();
    }

    private function obtenerMatriculaPrincipal(int $idEstudiante, BaseConnection $db): ?array
    {
        return $db->table('matriculas m')
            ->select('
                m.*,
                a.id_ciclo, a.nombre AS aula_nombre, a.turno, a.modalidad,
                af.codigo AS codigo_fisico,
                ci.nombre AS ciclo_nombre, ci.activo AS ciclo_activo,
                COALESCE(g.nombre, "Sin grupo") AS grupo_nombre,
                COALESCE(s.nombre, "Sede Central Bellavista") AS sede_nombre,
                c.nombre AS carrera_nombre
            ')
            ->join('aulas a', 'a.id_aula = m.id_aula')
            ->join('ciclos ci', 'ci.id_ciclo = a.id_ciclo')
            ->join('grupos_ciclo g', 'g.id_grupo = a.id_grupo', 'left')
            ->join('sedes s', 's.id_sede = a.id_sede', 'left')
            ->join('aulas_fisicas af', 'af.id_aula_fisica = a.id_aula_fisica', 'left')
            ->join('carreras_referenciales c', 'c.id_carrera = m.id_carrera_objetivo', 'left')
            ->where('m.id_estudiante', $idEstudiante)
            ->orderBy('ci.activo', 'DESC')
            ->orderBy('ci.fecha_inicio', 'DESC')
            ->orderBy('m.id_matricula', 'DESC')
            ->limit(1)
            ->get()->getRowArray() ?: null;
    }

    /**
     * @return array<string,mixed>
     */
    private function armarDatosCarnet(array $est, ?array $mat, BarcodeService $barcode, bool $esAdmin): array
    {
        $idUsuario     = (int) $est['id_usuario'];
        $codigoUsuario = (string) ($est['codigo_usuario'] ?: $est['dni']);
        $modalidad     = (string) ($mat['modalidad'] ?? '');
        $salon         = $mat
            ? formatear_salon($mat['aula_nombre'] ?? '', $mat['codigo_fisico'] ?? null, $modalidad === 'Virtual')
            : 'Sin sección';

        $apoderadoNombre = trim((string) ($est['apoderado_apellidos'] ?? '') . ' ' . (string) ($est['apoderado_nombres'] ?? ''));

        return [
            'id_usuario'         => $idUsuario,
            'codigo_usuario'     => $codigoUsuario,
            'tipo_documento'     => (string) ($est['tipo_documento'] ?: 'DNI'),
            'dni'                => (string) $est['dni'],
            'apellidos'          => (string) $est['apellidos'],
            'nombres'            => (string) $est['nombres'],
            'foto_url'           => !empty($est['foto_path'])
                ? ($esAdmin ? base_url("admin/estudiantes/archivo/{$idUsuario}/foto") : base_url('estudiante/archivo/foto'))
                : '',
            'foto_verificada'    => ((int) ($est['foto_verificada'] ?? 0) === 1),
            'tiene_matricula'    => ($mat !== null),
            'ciclo_activo'       => ($mat !== null && (int) ($mat['ciclo_activo'] ?? 0) === 1),
            'ciclo_nombre'       => (string) ($mat['ciclo_nombre'] ?? 'Sin matrícula activa'),
            'sede_nombre'        => (string) ($mat['sede_nombre'] ?? 'Sede Central Bellavista'),
            'grupo_nombre'       => (string) ($mat['grupo_nombre'] ?? '—'),
            'salon_label'        => $salon,
            'turno'              => (string) ($mat['turno'] ?? '—'),
            'modalidad'          => $modalidad ?: '—',
            'apoderado_nombre'   => $apoderadoNombre,
            'apoderado_telefono' => (string) ($est['apoderado_telefono'] ?? ''),
            'fecha_emision'      => date('d/m/Y'),
            'barcode_svg'        => $barcode->generarSvgCode128B($codigoUsuario, 36, 2, false),
        ];
    }
}
