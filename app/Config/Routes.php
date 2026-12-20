<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// Rutas Públicas (Autenticación, cambio de contraseña y recuperación)
$routes->get('/', 'AuthController::index');
$routes->get('login', 'AuthController::index');
$routes->post('auth/autenticar', 'AuthController::autenticar');
$routes->get('logout', 'AuthController::salir');
$routes->get('cambiar-password', 'AuthController::vistaCambiarPassword');
$routes->post('cambiar-password', 'AuthController::procesarCambiarPassword', ['filter' => 'csrf']);
$routes->get('olvide-password', 'AuthController::vistaOlvidePassword');
$routes->post('olvide-password', 'AuthController::procesarOlvidePassword', ['filter' => 'csrf']);
$routes->get('restablecer-password/(:segment)', 'AuthController::vistaRestablecerPassword/$1');
$routes->post('restablecer-password/(:segment)', 'AuthController::procesarRestablecerPassword/$1', ['filter' => 'csrf']);

// Preinscripción Pública, Constancia Imprimible y Consulta/Reporte de Pago (sin login)
$routes->get('inscripcion', 'PreinscripcionController::index');
$routes->post('inscripcion', 'PreinscripcionController::registrar', ['filter' => 'csrf']);
$routes->get('inscripcion/estado', 'PreinscripcionController::vistaEstado');
$routes->post('inscripcion/estado', 'PreinscripcionController::consultarEstado', ['filter' => 'csrf']);
$routes->post('inscripcion/reportar-pago', 'PreinscripcionController::reportarPago', ['filter' => 'csrf']);
$routes->get('inscripcion/constancia/(:segment)', 'PreinscripcionController::constancia/$1');
$routes->get('inscripcion/constancia-foto/(:segment)', 'PreinscripcionController::constanciaFoto/$1');

// ============================================================================
// INTERFAZ ADMINISTRADOR
// ============================================================================
$routes->group('admin', ['filter' => 'role:admin'], static function ($routes) {
    $routes->get('dashboard', 'Admin\DashboardController::index');
    $routes->get('busqueda-rapida', 'Admin\DashboardController::busquedaRapida');
    
    // Gestión de Ciclos Académicos (Regular, Repaso, Virtual) y Grupos
    $routes->get('ciclos', 'Admin\CicloController::index');
    $routes->post('ciclos/guardar', 'Admin\CicloController::guardar');
    $routes->get('ciclos/estado/(:num)', 'Admin\CicloController::cambiarEstado/$1');
    $routes->post('ciclos/grupo/guardar', 'Admin\CicloController::guardarGrupo');
    $routes->post('ciclos/grupo/semana/(:num)', 'Admin\CicloController::actualizarSemanaGrupo/$1');
    $routes->post('ciclos/grupo/matricula/(:num)', 'Admin\CicloController::toggleMatriculaGrupo/$1');
    $routes->post('ciclos/grupo/ventana/(:num)', 'Admin\CicloController::actualizarVentanaGrupo/$1', ['filter' => 'csrf']);

    // Catálogos de Sedes, Ofertas de Matrícula y Carreras CEPRE
    $routes->get('oferta', 'Admin\OfertaController::index');
    $routes->post('oferta/guardar', 'Admin\OfertaController::guardarOferta', ['filter' => 'csrf']);
    $routes->post('oferta/estado/(:num)', 'Admin\OfertaController::toggleOferta/$1', ['filter' => 'csrf']);
    $routes->post('oferta/sede/guardar', 'Admin\OfertaController::guardarSede', ['filter' => 'csrf']);
    $routes->post('oferta/sede/estado/(:num)', 'Admin\OfertaController::toggleSede/$1', ['filter' => 'csrf']);
    $routes->post('oferta/carrera/estado/(:num)', 'Admin\OfertaController::toggleCarreraCepre/$1', ['filter' => 'csrf']);

    // Gestión de Aulas Físicas, Secciones y Horarios (90 min)
    $routes->get('aulas', 'Admin\AulaController::index');
    $routes->post('aulas/crear', 'Admin\AulaController::crear');
    $routes->post('aulas/actualizar/(:num)', 'Admin\AulaController::actualizar/$1');
    $routes->post('aulas/reasignar-salon/(:num)', 'Admin\AulaController::reasignarSalon/$1');
    $routes->post('aulas/asignar-docente', 'Admin\AulaController::asignarDocente');
    $routes->post('aulas/guardar-horario', 'Admin\AulaController::guardarHorario');
    $routes->get('aulas/autogenerar-horario/(:num)', 'Admin\AulaController::autogenerarHorario/$1');
    $routes->get('aulas/descargar-plantilla-horarios', 'Admin\AulaController::descargarPlantillaHorarios');
    $routes->post('aulas/procesar-csv-horarios', 'Admin\AulaController::procesarCsvHorarios');
    $routes->get('aulas/eliminar-horario/(:num)', 'Admin\AulaController::eliminarHorario/$1');
    $routes->get('aulas/qr-imprimible/(:num)', 'Admin\AulaController::qrImprimible/$1');
    
    // Gestión de Estudiantes (Manual uno por uno + Carga Masiva CSV + Edición + Carnés + Credenciales)
    $routes->get('estudiantes/importar', 'Admin\EstudianteController::vistaImportar');
    $routes->post('estudiantes/crear-individual', 'Admin\EstudianteController::crearIndividual');
    $routes->get('estudiantes/descargar-plantilla', 'Admin\EstudianteController::descargarPlantilla');
    $routes->post('estudiantes/procesar-csv', 'Admin\EstudianteController::procesarCsv');
    $routes->post('estudiantes/estado/(:num)', 'Admin\EstudianteController::cambiarEstado/$1');
    $routes->post('estudiantes/restablecer-clave/(:num)', 'Admin\EstudianteController::restablecerClave/$1', ['filter' => 'csrf']);
    $routes->get('estudiantes/descargar-credenciales', 'Admin\EstudianteController::descargarCredenciales');
    $routes->get('estudiantes/editar/(:num)', 'Admin\EstudianteController::vistaEditar/$1');
    $routes->post('estudiantes/actualizar/(:num)', 'Admin\EstudianteController::actualizarPerfil/$1', ['filter' => 'csrf']);
    $routes->post('estudiantes/foto-verificada/(:num)', 'Admin\EstudianteController::toggleFotoVerificada/$1', ['filter' => 'csrf']);
    $routes->post('estudiantes/eliminar-foto/(:num)', 'Admin\EstudianteController::eliminarFoto/$1', ['filter' => 'csrf']);
    $routes->post('estudiantes/eliminar-conadis/(:num)', 'Admin\EstudianteController::eliminarConadis/$1', ['filter' => 'csrf']);
    $routes->get('estudiantes/archivo/(:num)/(:segment)', 'Admin\EstudianteController::verArchivo/$1/$2');
    $routes->get('estudiantes/carnet/(:num)', 'Admin\EstudianteController::verCarnet/$1');
    $routes->get('estudiantes/carnets', 'Admin\EstudianteController::verCarnetsLote');

    // Bandeja de Preinscripciones Públicas, Vouchers/Documentos Privados y Aprobación
    $routes->get('preinscripciones', 'Admin\PreinscripcionController::index');
    $routes->get('preinscripciones/voucher/(:num)', 'Admin\PreinscripcionController::verVoucher/$1');
    $routes->get('preinscripciones/archivo/(:num)/(:segment)', 'Admin\PreinscripcionController::verArchivo/$1/$2');
    $routes->get('preinscripciones/exportar-csv', 'Admin\PreinscripcionController::exportarCsv');
    $routes->post('preinscripciones/aprobar/(:num)', 'Admin\PreinscripcionController::aprobar/$1', ['filter' => 'csrf']);
    $routes->post('preinscripciones/aprobar-lote', 'Admin\PreinscripcionController::aprobarLote', ['filter' => 'csrf']);
    $routes->post('preinscripciones/validar-cuota/(:num)', 'Admin\PreinscripcionController::validarCuota/$1', ['filter' => 'csrf']);
    $routes->post('preinscripciones/observar/(:num)', 'Admin\PreinscripcionController::observar/$1', ['filter' => 'csrf']);
    $routes->post('preinscripciones/rechazar/(:num)', 'Admin\PreinscripcionController::rechazar/$1', ['filter' => 'csrf']);
    $routes->get('preinscripciones/descargar-credenciales', 'Admin\PreinscripcionController::descargarCredenciales');

    // Gestión de Docentes (Manual uno por uno + Carga Masiva CSV + Credenciales + Contingencia)
    $routes->get('docentes', 'Admin\DocenteController::index');
    $routes->post('docentes/crear-individual', 'Admin\DocenteController::crearIndividual');
    $routes->get('docentes/descargar-plantilla', 'Admin\DocenteController::descargarPlantilla');
    $routes->post('docentes/procesar-csv', 'Admin\DocenteController::procesarCsv');
    $routes->post('docentes/estado/(:num)', 'Admin\DocenteController::cambiarEstado/$1');
    $routes->post('docentes/estado-operativo/(:num)', 'Admin\DocenteController::cambiarEstadoOperativo/$1', ['filter' => 'csrf']);
    $routes->post('docentes/reasignar', 'Admin\DocenteController::reasignar', ['filter' => 'csrf']);
    $routes->get('docentes/validar-reasignacion', 'Admin\DocenteController::validarReasignacion');
    $routes->post('docentes/restablecer-clave/(:num)', 'Admin\DocenteController::restablecerClave/$1', ['filter' => 'csrf']);
    $routes->get('docentes/descargar-credenciales', 'Admin\DocenteController::descargarCredenciales');

    // Cola persistente de correos (Monitor y reintentos)
    $routes->get('correos', 'Admin\CorreoController::index');
    $routes->post('correos/reintentar/(:num)', 'Admin\CorreoController::reintentar/$1', ['filter' => 'csrf']);
    $routes->post('correos/procesar-lote', 'Admin\CorreoController::procesarLote', ['filter' => 'csrf']);
    
    // Repositorio histórico, comunicados y exámenes sumativos
    $routes->get('repositorio', 'Admin\RepositorioController::index');
    $routes->post('repositorio/subir', 'Admin\RepositorioController::subir');
    $routes->get('comunicados', 'Admin\ComunicadoController::index');
    $routes->post('comunicados/crear', 'Admin\ComunicadoController::crear');
    $routes->post('comunicados/estado/(:num)', 'Admin\ComunicadoController::cambiarEstado/$1');

    // Exámenes Sumativos Mensuales y Cuadro de Mérito
    $routes->get('sumativos', 'Admin\SumativoController::index');
    $routes->post('sumativos/crear', 'Admin\SumativoController::crear');
    $routes->get('sumativos/plantilla-csv', 'Admin\SumativoController::plantillaCsv');
    $routes->post('sumativos/importar-csv', 'Admin\SumativoController::importarCsv');
    $routes->post('sumativos/publicar/(:num)', 'Admin\SumativoController::publicar/$1');
    $routes->get('sumativos/merito/(:num)', 'Admin\SumativoController::merito/$1');
    $routes->post('sumativos/guardar-cortes/(:num)', 'Admin\SumativoController::guardarCortes/$1');

    // Moderación lógica de foro (soft delete)
    $routes->post('foro/duda/eliminar', 'Admin\ForoController::eliminarDuda');
    $routes->post('foro/respuesta/eliminar', 'Admin\ForoController::eliminarRespuesta');
});

// ============================================================================
// INTERFAZ DOCENTE
// ============================================================================
$routes->group('docente', ['filter' => 'role:docente'], static function ($routes) {
    $routes->get('dashboard', 'Docente\DashboardController::index');
    
    // Gestión semanal del curso asignado (pestañas separadas: Contenido maestro, Foro por grupo, Asistencias)
    $routes->get('curso/(:num)', 'Docente\CursoController::ver/$1');
    $routes->get('curso/(:num)/foro', 'Docente\CursoController::foro/$1');
    $routes->get('curso/(:num)/asistencias', 'Docente\CursoController::asistencias/$1');
    $routes->post('curso/guardar-semana', 'Docente\CursoController::guardarSemana');
    $routes->post('curso/toggle-publicado', 'Docente\CursoController::togglePublicado');
    $routes->post('curso/eliminar-archivo/(:num)', 'Docente\CursoController::eliminarArchivo/$1');
    
    // Asistencia rápida con PIN / QR y lista en vivo
    $routes->post('asistencia/generar-pin', 'Docente\AsistenciaController::generarPin');
    $routes->get('asistencia/en-vivo/(:num)', 'Docente\AsistenciaController::enVivo/$1');
    $routes->post('asistencia/marcar-manual', 'Docente\AsistenciaController::marcarManual');
    
    // Exámenes y Foro de dudas
    $routes->post('examen/crear', 'Docente\ExamenController::crear');
    $routes->post('foro/responder', 'Docente\ForoController::responder');
    $routes->post('foro/duda/estado', 'Docente\ForoController::cambiarEstadoDuda');
    $routes->post('foro/duda/eliminar', 'Docente\ForoController::eliminarDuda');
    $routes->post('foro/respuesta/editar', 'Docente\ForoController::editarRespuesta');
    $routes->post('foro/respuesta/eliminar', 'Docente\ForoController::eliminarRespuesta');
});

// ============================================================================
// INTERFAZ ESTUDIANTE (POSTULANTE)
// ============================================================================
$routes->group('estudiante', ['filter' => 'role:estudiante'], static function ($routes) {
    // Vista principal con los 14 cursos filtrables por área y cambio de ciclo histórico
    $routes->get('dashboard', 'Estudiante\DashboardController::index');
    $routes->get('cambiar-ciclo/(:num)', 'Estudiante\DashboardController::cambiarCiclo/$1');
    
    // Vista por semanas (1 a 16), descarga segura de PDF y foro
    $routes->get('curso/(:num)', 'Estudiante\CursoController::ver/$1');
    $routes->get('material/descargar/(:num)', 'Estudiante\MaterialController::descargar/$1');
    $routes->get('material/descargar-archivo/(:num)', 'Estudiante\MaterialController::descargarArchivo/$1');
    $routes->post('foro/publicar', 'Estudiante\ForoController::publicarDuda');
    $routes->post('foro/responder', 'Estudiante\ForoController::responderDuda');
    $routes->post('foro/duda/editar', 'Estudiante\ForoController::editarDuda');
    $routes->post('foro/duda/eliminar', 'Estudiante\ForoController::eliminarDuda');
    $routes->post('foro/respuesta/editar', 'Estudiante\ForoController::editarRespuesta');
    $routes->post('foro/respuesta/eliminar', 'Estudiante\ForoController::eliminarRespuesta');
    
    // Marcado de asistencia (GET/POST PIN y QR Impreso + GPS por Aula)
    $routes->match(['get', 'post'], 'asistencia/marcar', 'Estudiante\AsistenciaController::marcar');
    $routes->get('asistencia/qr/(:alphanum)', 'Estudiante\AsistenciaController::vistaQr/$1');
    $routes->post('asistencia/registrar-qr', 'Estudiante\AsistenciaController::registrarQr');
    
    // Evaluaciones, Historial de Notas y Simulador de Ingreso
    $routes->get('examen/rendir/(:num)', 'Estudiante\ExamenController::rendir/$1');
    $routes->post('examen/enviar', 'Estudiante\ExamenController::enviar');
    $routes->get('mis-notas', 'Estudiante\NotasController::index');
    $routes->get('simulador', 'Estudiante\SimuladorController::index');
    
    // Repositorio de exámenes pasados UNAC
    $routes->get('repositorio', 'Estudiante\RepositorioController::index');
    $routes->get('repositorio/descargar/(:num)', 'Estudiante\RepositorioController::descargar/$1');

    // Perfil del Estudiante, Cambio de Correo OTP, Archivos Privados y Carné CR80
    $routes->get('perfil', 'Estudiante\PerfilController::index');
    $routes->post('perfil', 'Estudiante\PerfilController::actualizar', ['filter' => 'csrf']);
    $routes->post('perfil/solicitar-correo', 'Estudiante\PerfilController::solicitarCambioCorreo', ['filter' => 'csrf']);
    $routes->post('perfil/confirmar-correo', 'Estudiante\PerfilController::confirmarCambioCorreo', ['filter' => 'csrf']);
    $routes->post('perfil/cancelar-correo', 'Estudiante\PerfilController::cancelarCambioCorreo', ['filter' => 'csrf']);
    $routes->get('archivo/(:segment)', 'Estudiante\PerfilController::verArchivo/$1');
    $routes->get('carnet', 'Estudiante\PerfilController::verCarnet');
});