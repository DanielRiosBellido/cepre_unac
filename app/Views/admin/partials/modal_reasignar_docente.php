<?php
/**
 * Modal compartido CSRF: Reasignación / Suplencia Docente.
 * Reutilizado en Personas -> Plana Docente y en Secciones -> Horarios.
 *
 * Variables esperadas:
 * - $ciclos_activos    (array)
 * - $docentes_todos    (array)
 * - $docentes_activos  (array)
 * - $cursos_catalogo   (array)
 * - $aulas_activas     (array)
 * - $redirect_to       (string, ej. 'admin/docentes' o 'admin/aulas?tab=horarios&aula=1')
 */
$ciclosModal   = $ciclos_activos ?? [];
$docTodosModal = $docentes_todos ?? [];
$docActModal   = $docentes_activos ?? [];
$cursosModal   = $cursos_catalogo ?? [];
$aulasModal    = $aulas_activas ?? [];
$redirectModal = $redirect_to ?? 'admin/docentes';
?>
<div class="modal fade" id="modalReasignarDocente" tabindex="-1" aria-labelledby="modalReasignarDocenteLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form action="<?= base_url('admin/docentes/reasignar') ?>" method="post" class="modal-content" id="formReasignarDocente">
            <?= csrf_field() ?>
            <input type="hidden" name="redirect_to" value="<?= esc($redirectModal, 'attr') ?>">

            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="modalReasignarDocenteLabel">
                    <i class="bi bi-arrow-left-right text-primary me-2"></i>Reasignar / Suplencia Docente
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body">
                <div class="apple-callout small mb-3 d-flex align-items-start gap-2">
                    <i class="bi bi-shield-check text-primary flex-shrink-0 mt-1"></i>
                    <span>
                        Transfiere todos los bloques de un docente o un curso/sección específico a otro docente activo.
                        Se valida automáticamente que no existan cruces reales de día/hora en el ciclo y <strong>se conservan intactas las asistencias y materiales previos</strong>.
                    </span>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="reasigCiclo" class="form-label small fw-semibold">Ciclo Académico *</label>
                        <select name="id_ciclo" id="reasigCiclo" class="form-select form-select-sm" required>
                            <?php foreach ($ciclosModal as $ci): ?>
                                <option value="<?= (int) $ci['id_ciclo'] ?>">
                                    <?= esc($ci['nombre']) ?> (<?= esc($ci['tipo']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="reasigTipo" class="form-label small fw-semibold">Tipo de contingencia *</label>
                        <select name="tipo" id="reasigTipo" class="form-select form-select-sm" required>
                            <option value="suplencia">Suplencia (temporal)</option>
                            <option value="reasignacion" selected>Reasignación (permanente)</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="reasigOrigen" class="form-label small fw-semibold">Docente saliente *</label>
                        <select name="id_docente_origen" id="reasigOrigen" class="form-select form-select-sm" required>
                            <option value="">-- Seleccionar docente saliente --</option>
                            <?php foreach ($docTodosModal as $d):
                                $op = $d['estado_operativo'] ?? ((int) ($d['estado'] ?? 1) === 1 ? 'activo' : 'inactivo');
                                $tagOp = $op === 'licencia' ? ' [Licencia]' : ($op === 'inactivo' ? ' [Inactivo]' : '');
                            ?>
                                <option value="<?= (int) $d['id_usuario'] ?>">
                                    <?= esc($d['apellidos'] . ', ' . $d['nombres']) ?> (<?= esc($d['codigo_usuario'] ?: $d['dni']) ?>)<?= $tagOp ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="reasigDestino" class="form-label small fw-semibold">Docente reemplazo (Activo) *</label>
                        <select name="id_docente_destino" id="reasigDestino" class="form-select form-select-sm" required>
                            <option value="">-- Seleccionar docente reemplazo --</option>
                            <?php foreach ($docActModal as $d): ?>
                                <option value="<?= (int) $d['id_usuario'] ?>">
                                    <?= esc($d['apellidos'] . ', ' . $d['nombres']) ?> (<?= esc($d['codigo_usuario'] ?: $d['dni']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="reasigAula" class="form-label small fw-semibold">Sección (opcional)</label>
                        <select name="id_aula" id="reasigAula" class="form-select form-select-sm">
                            <option value="">Todas las secciones del ciclo</option>
                            <?php foreach ($aulasModal as $au):
                                $esV = (($au['modalidad'] ?? '') === 'Virtual');
                                $lbl = formatear_salon($au['nombre'] ?? '', $au['codigo_fisico'] ?? null, $esV);
                            ?>
                                <option value="<?= (int) $au['id_aula'] ?>" data-ciclo="<?= (int) $au['id_ciclo'] ?>">
                                    <?= esc($lbl) ?> · <?= esc($au['grupo_nombre'] ?? 'Sin grupo') ?> (<?= esc($au['turno'] ?? '') ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="reasigCurso" class="form-label small fw-semibold">Curso (opcional)</label>
                        <select name="id_curso" id="reasigCurso" class="form-select form-select-sm">
                            <option value="">Todos los cursos del docente</option>
                            <?php foreach ($cursosModal as $cur): ?>
                                <option value="<?= (int) $cur['id_curso'] ?>"><?= esc($cur['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Previsualización en vivo de bloques y cruces -->
                    <div class="col-12">
                        <div id="reasigPreviewBox" class="p-3 rounded border surface-2 small text-muted">
                            <i class="bi bi-clock-history me-1"></i>
                            Selecciona docente saliente y reemplazo para prevalidar cruces de horario en tiempo real.
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label for="reasigEstadoSaliente" class="form-label small fw-semibold">Estado del docente saliente</label>
                        <select name="estado_saliente" id="reasigEstadoSaliente" class="form-select form-select-sm">
                            <option value="mantener">Mantener estado actual</option>
                            <option value="licencia">Marcar en Licencia (temporal)</option>
                            <option value="inactivo">Marcar Inactivo (baja / cierra sesión)</option>
                        </select>
                    </div>

                    <div class="col-6 col-md-3">
                        <label for="reasigFechaInicio" class="form-label small fw-semibold">Desde (opcional)</label>
                        <input type="date" name="fecha_inicio" id="reasigFechaInicio" class="form-control form-control-sm tnum">
                    </div>

                    <div class="col-6 col-md-3">
                        <label for="reasigFechaFin" class="form-label small fw-semibold">Hasta (opcional)</label>
                        <input type="date" name="fecha_fin" id="reasigFechaFin" class="form-control form-control-sm tnum">
                    </div>

                    <div class="col-12">
                        <label for="reasigMotivo" class="form-label small fw-semibold">Motivo de la suplencia / reasignación *</label>
                        <input type="text" name="motivo" id="reasigMotivo" maxlength="255" class="form-control form-control-sm"
                               placeholder="Ej. Descanso médico por 7 días, licencia personal o reajuste de carga" required>
                        <div class="d-flex flex-wrap gap-1 mt-2">
                            <button type="button" class="btn btn-light btn-sm py-0 px-2 small js-motivo-chip" data-motivo="Descanso médico">Descanso médico</button>
                            <button type="button" class="btn btn-light btn-sm py-0 px-2 small js-motivo-chip" data-motivo="Licencia personal">Licencia personal</button>
                            <button type="button" class="btn btn-light btn-sm py-0 px-2 small js-motivo-chip" data-motivo="Baja operativa del ciclo">Baja operativa</button>
                            <button type="button" class="btn btn-light btn-sm py-0 px-2 small js-motivo-chip" data-motivo="Reajuste de horarios">Reajuste de horarios</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary btn-sm fw-semibold btn-mobile-touch" id="btnConfirmarReasignacion">
                    <i class="bi bi-check2-circle me-1"></i>Confirmar transferencia
                </button>
            </div>
        </form>
    </div>
</div>

<script>
(function() {
    const modalEl   = document.getElementById('modalReasignarDocente');
    if (!modalEl) return;

    const selCiclo   = document.getElementById('reasigCiclo');
    const selOrigen  = document.getElementById('reasigOrigen');
    const selDestino = document.getElementById('reasigDestino');
    const selAula    = document.getElementById('reasigAula');
    const selCurso   = document.getElementById('reasigCurso');
    const selTipo    = document.getElementById('reasigTipo');
    const selEstado  = document.getElementById('reasigEstadoSaliente');
    const inpMotivo  = document.getElementById('reasigMotivo');
    const previewBox = document.getElementById('reasigPreviewBox');
    const urlValidar = '<?= base_url('admin/docentes/validar-reasignacion') ?>';

    let timerVal = null;

    function filtrarAulasPorCiclo() {
        const cicloVal = selCiclo.value;
        Array.from(selAula.options).forEach(opt => {
            if (!opt.value) { opt.hidden = false; return; }
            const match = !cicloVal || opt.dataset.ciclo === cicloVal;
            opt.hidden = !match;
            if (!match && opt.selected) {
                selAula.value = '';
            }
        });
    }

    function escapeHtml(str) {
        return String(str || '').replace(/[&<>"']/g, s => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        })[s]);
    }

    function ejecutarPrevalidacion() {
        const idCiclo  = selCiclo.value;
        const idOrigen = selOrigen.value;
        const idDest   = selDestino.value;

        if (!idCiclo || !idOrigen || !idDest) {
            previewBox.className = 'p-3 rounded border surface-2 small text-muted';
            previewBox.innerHTML = '<i class="bi bi-clock-history me-1"></i>Selecciona docente saliente y reemplazo para prevalidar cruces de horario en tiempo real.';
            return;
        }
        if (idOrigen === idDest) {
            previewBox.className = 'p-3 rounded border bg-danger-subtle text-danger-emphasis small';
            previewBox.innerHTML = '<i class="bi bi-exclamation-octagon-fill me-1"></i>El docente reemplazo debe ser distinto al docente saliente.';
            return;
        }

        previewBox.className = 'p-3 rounded border surface-2 small text-muted';
        previewBox.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status"></span>Validando disponibilidad y cruces de horario...';

        const qs = new URLSearchParams({
            id_ciclo: idCiclo,
            id_docente_origen: idOrigen,
            id_docente_destino: idDest,
            id_aula: selAula.value || '',
            id_curso: selCurso.value || ''
        });

        fetch(urlValidar + '?' + qs.toString(), {
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        })
        .then(r => r.json())
        .then(data => {
            if (data.ok) {
                previewBox.className = 'p-3 rounded border bg-success-subtle text-success-emphasis small';
                previewBox.innerHTML =
                    '<div class="fw-semibold"><i class="bi bi-check-circle-fill me-1"></i>Sin cruces de horario en este ciclo.</div>' +
                    '<div class="mt-1 tnum">Se transferirán <strong>' + Number(data.total_asignaciones || 0) + ' asignación(es)</strong> y <strong>' + Number(data.total_bloques || 0) + ' bloque(s) de 90 min</strong> preservando asistencias y materiales previos.</div>';
            } else {
                let html = '<div class="fw-semibold"><i class="bi bi-exclamation-triangle-fill me-1"></i>' + escapeHtml(data.error || 'No se puede transferir.') + '</div>';
                if (Array.isArray(data.conflictos) && data.conflictos.length > 0) {
                    html += '<ul class="mb-0 mt-2 ps-3 tnum">';
                    data.conflictos.slice(0, 6).forEach(c => {
                        html += '<li>' + escapeHtml(c.texto) + '</li>';
                    });
                    if (data.conflictos.length > 6) {
                        html += '<li>... y ' + (data.conflictos.length - 6) + ' conflicto(s) más.</li>';
                    }
                    html += '</ul>';
                }
                previewBox.className = 'p-3 rounded border bg-danger-subtle text-danger-emphasis small';
                previewBox.innerHTML = html;
            }
        })
        .catch(() => {
            previewBox.className = 'p-3 rounded border surface-2 small text-muted';
            previewBox.innerHTML = '<i class="bi bi-info-circle me-1"></i>La validación final de cruces se ejecutará en el servidor al confirmar.';
        });
    }

    function programarValidacion() {
        clearTimeout(timerVal);
        timerVal = setTimeout(ejecutarPrevalidacion, 180);
    }

    selCiclo.addEventListener('change', () => { filtrarAulasPorCiclo(); programarValidacion(); });
    [selOrigen, selDestino, selAula, selCurso].forEach(el => el.addEventListener('change', programarValidacion));

    modalEl.querySelectorAll('.js-motivo-chip').forEach(btn => {
        btn.addEventListener('click', () => {
            inpMotivo.value = btn.dataset.motivo || '';
            inpMotivo.focus();
        });
    });

    // Abrir desde cualquier botón con data-* en Plana Docente o Secciones -> Horarios
    document.querySelectorAll('.js-open-reasignar-docente').forEach(btn => {
        btn.addEventListener('click', () => {
            if (btn.dataset.ciclo) selCiclo.value = btn.dataset.ciclo;
            filtrarAulasPorCiclo();
            selOrigen.value = btn.dataset.origen || '';
            selDestino.value = '';
            selAula.value = btn.dataset.aula || '';
            selCurso.value = btn.dataset.curso || '';
            if (btn.dataset.tipo) selTipo.value = btn.dataset.tipo;
            if (btn.dataset.estadoSaliente) selEstado.value = btn.dataset.estadoSaliente;
            ejecutarPrevalidacion();
        });
    });

    filtrarAulasPorCiclo();
    window.abrirModalReasignarDocente = function(opts) {
        opts = opts || {};
        if (opts.ciclo) selCiclo.value = String(opts.ciclo);
        filtrarAulasPorCiclo();
        if (opts.origen) selOrigen.value = String(opts.origen);
        if (opts.aula) selAula.value = String(opts.aula);
        if (opts.curso) selCurso.value = String(opts.curso);
        ejecutarPrevalidacion();
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    };
})();
</script>
