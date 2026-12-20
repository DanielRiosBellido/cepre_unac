<?php
/**
 * Paleta de comandos y búsqueda rápida del Portal Administrador (Ctrl+K / botón lupa).
 * - Salto en 1 clic a módulos frecuentes sin submenús profundos.
 * - Búsqueda en vivo de estudiantes (código, DNI, apellidos) y docentes vía JSON protegido (role:admin).
 *
 * Variables heredadas de admin/partials/navbar.php:
 * - $urlMerito
 * - $prePendientesBadge
 */
$urlMeritoPal   = $urlMerito ?? base_url('admin/sumativos');
$preBadgePal    = (int) ($prePendientesBadge ?? 0);

$atajosModulos = [
    ['titulo' => 'Preinscripciones',            'sub' => 'Bandeja de validación de pagos y matrícula', 'url' => base_url('admin/preinscripciones'),            'icon' => 'bi-inbox',             'tags' => 'preinscripciones vouchers pagos bandeja matricula publica', 'badge' => $preBadgePal > 0 ? $preBadgePal . ' pend.' : ''],
    ['titulo' => 'Secciones y Aulas',           'sub' => 'Secciones abiertas, aforo y salones físicos', 'url' => base_url('admin/aulas?tab=secciones'),       'icon' => 'bi-diagram-3',         'tags' => 'secciones aulas salones aforo abrir'],
    ['titulo' => 'Horarios y Plana de Sección', 'sub' => 'Módulos de 90 min y asignación por curso',    'url' => base_url('admin/aulas?tab=horarios'),        'icon' => 'bi-calendar-week',     'tags' => 'horarios bloques plana docente cursos csv'],
    ['titulo' => 'Mapa / Aforo en vivo',        'sub' => 'Ocupación física por piso, sede y turno',     'url' => base_url('admin/aulas?tab=mapa'),            'icon' => 'bi-building',          'tags' => 'mapa aforo pisos salones bellavista'],
    ['titulo' => 'Plana Docente',               'sub' => 'Catálogo docente, estados operativos y claves','url' => base_url('admin/docentes'),                   'icon' => 'bi-person-badge',      'tags' => 'docentes profesores plana catalogo'],
    ['titulo' => 'Reasignar docente / Suplencia','sub' => 'Transferir bloques sin cruces ni pérdida de asistencia', 'url' => base_url('admin/docentes?abrir_reasignar=1'), 'icon' => 'bi-arrow-left-right', 'tags' => 'reasignar suplencia contingencia licencia enfermedad docente'],
    ['titulo' => 'Estudiantes y Matrículas',    'sub' => 'Alta individual, CSV, edición y carnés',      'url' => base_url('admin/estudiantes/importar'),       'icon' => 'bi-mortarboard',       'tags' => 'estudiantes alumnos matricular csv carnets'],
    ['titulo' => 'Exámenes Sumativos',          'sub' => 'Registro de sumativos e importación de notas','url' => base_url('admin/sumativos'),                  'icon' => 'bi-clipboard2-data',   'tags' => 'sumativos examenes notas importar csv'],
    ['titulo' => 'Cuadro de Mérito',            'sub' => 'Ranking de ingreso directo por carrera',      'url' => $urlMeritoPal,                                'icon' => 'bi-trophy',            'tags' => 'merito ranking cuadro ingreso directo cortes'],
    ['titulo' => 'Cola de Correos',             'sub' => 'Monitor SMTP, reintentos y despacho manual',  'url' => base_url('admin/correos'),                    'icon' => 'bi-envelope-paper',    'tags' => 'correos smtp cola email reintentar'],
    ['titulo' => 'Sedes y Oferta',              'sub' => 'Catálogo de ofertas, tarifas, sedes y carreras','url' => base_url('admin/oferta'),                   'icon' => 'bi-sliders',           'tags' => 'sedes oferta tarifas cuotas carreras inscripcion'],
    ['titulo' => 'Ciclos y Grupos',             'sub' => 'Semanas actuales y ventanas de matrícula',    'url' => base_url('admin/ciclos'),                     'icon' => 'bi-calendar2-week',    'tags' => 'ciclos grupos semana matricula abierta'],
    ['titulo' => 'Comunicados',                 'sub' => 'Avisos globales del aula virtual',            'url' => base_url('admin/comunicados'),                'icon' => 'bi-megaphone',         'tags' => 'comunicados avisos alertas'],
    ['titulo' => 'Repositorio',                 'sub' => 'Exámenes pasados UNAC descargables',          'url' => base_url('admin/repositorio'),                'icon' => 'bi-archive',           'tags' => 'repositorio examenes pasados pdf'],
];
?>
<div class="modal fade cmd-palette-modal d-print-none" id="modalPaletaAdmin" tabindex="-1" aria-labelledby="cmdPaletteLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content overflow-hidden">
            <div class="cmd-palette-header d-flex align-items-center gap-2 px-3 py-2 border-bottom">
                <i class="bi bi-search text-primary fs-5 flex-shrink-0" aria-hidden="true"></i>
                <label for="cmdPaletteInput" class="visually-hidden" id="cmdPaletteLabel">Buscar módulo o estudiante</label>
                <input type="text"
                       id="cmdPaletteInput"
                       class="form-control border-0 shadow-none bg-transparent px-1 py-2"
                       placeholder="Ir a un módulo o buscar estudiante por código, DNI o apellidos..."
                       autocomplete="off"
                       spellcheck="false">
                <kbd class="d-none d-sm-inline-block flex-shrink-0 cmd-kbd">ESC</kbd>
                <button type="button" class="btn-close flex-shrink-0" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body p-2 cmd-palette-body" id="cmdPaletteResults" role="listbox" aria-label="Resultados rápidos">
                <!-- Resultados en vivo: Estudiantes -->
                <div id="cmdSectionEstudiantes" class="d-none mb-2">
                    <div class="cmd-section-label px-2 py-1">Estudiantes encontrados</div>
                    <div id="cmdListEstudiantes" class="d-flex flex-column gap-1"></div>
                </div>

                <!-- Resultados en vivo: Docentes -->
                <div id="cmdSectionDocentes" class="d-none mb-2">
                    <div class="cmd-section-label px-2 py-1">Docentes (contingencia rápida)</div>
                    <div id="cmdListDocentes" class="d-flex flex-column gap-1"></div>
                </div>

                <!-- Módulos frecuentes -->
                <div id="cmdSectionModulos">
                    <div class="cmd-section-label px-2 py-1">Accesos rápidos a módulos</div>
                    <div id="cmdListModulos" class="d-flex flex-column gap-1">
                        <?php foreach ($atajosModulos as $mod): ?>
                            <a href="<?= esc($mod['url']) ?>"
                               class="cmd-item text-decoration-none"
                               data-search="<?= esc(mb_strtolower($mod['titulo'] . ' ' . $mod['sub'] . ' ' . $mod['tags'], 'UTF-8'), 'attr') ?>"
                               role="option">
                                <span class="cmd-item-icon"><i class="bi <?= esc($mod['icon']) ?>"></i></span>
                                <span class="min-w-0 flex-grow-1">
                                    <span class="d-block fw-semibold text-dark text-truncate"><?= esc($mod['titulo']) ?></span>
                                    <span class="d-block text-muted text-truncate" style="font-size: 0.76rem;"><?= esc($mod['sub']) ?></span>
                                </span>
                                <?php if (!empty($mod['badge'])): ?>
                                    <span class="badge bg-primary flex-shrink-0 tnum"><?= esc($mod['badge']) ?></span>
                                <?php endif; ?>
                                <i class="bi bi-arrow-return-left text-muted flex-shrink-0 small d-none d-sm-inline"></i>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div id="cmdEmptyState" class="text-center text-muted small py-4 d-none">
                    <i class="bi bi-search d-block fs-4 mb-1"></i>
                    Sin coincidencias para tu búsqueda. Prueba con otro código, DNI, apellido o nombre de módulo.
                </div>
            </div>

            <div class="modal-footer py-2 px-3 d-flex justify-content-between align-items-center small text-muted">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span><kbd class="cmd-kbd">↑</kbd> <kbd class="cmd-kbd">↓</kbd> navegar</span>
                    <span><kbd class="cmd-kbd">Enter</kbd> abrir</span>
                    <span class="d-none d-sm-inline"><kbd class="cmd-kbd">Ctrl</kbd>+<kbd class="cmd-kbd">K</kbd> atajo global</span>
                </div>
                <span id="cmdSearchStatus" class="tnum"></span>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    if (window.__cepreAdminPaletteInit) return;
    window.__cepreAdminPaletteInit = true;

    const modalEl      = document.getElementById('modalPaletaAdmin');
    const inputEl      = document.getElementById('cmdPaletteInput');
    const secEst       = document.getElementById('cmdSectionEstudiantes');
    const listEst      = document.getElementById('cmdListEstudiantes');
    const secDoc       = document.getElementById('cmdSectionDocentes');
    const listDoc      = document.getElementById('cmdListDocentes');
    const secMod       = document.getElementById('cmdSectionModulos');
    const listMod      = document.getElementById('cmdListModulos');
    const emptyEl      = document.getElementById('cmdEmptyState');
    const statusEl     = document.getElementById('cmdSearchStatus');
    const urlBusqueda  = '<?= base_url('admin/busqueda-rapida') ?>';

    if (!modalEl || !inputEl) return;

    let debounceTimer = null;
    let activeIdx     = -1;
    let lastQuery     = '';

    function escHtml(v) {
        return String(v || '').replace(/[&<>"']/g, s => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        })[s]);
    }

    function abrirPaleta() {
        const inst = bootstrap.Modal.getOrCreateInstance(modalEl);
        inst.show();
    }

    window.abrirPaletaAdmin = abrirPaleta;

    document.addEventListener('click', (e) => {
        const trigger = e.target.closest('.js-open-cmd-palette');
        if (trigger) {
            e.preventDefault();
            abrirPaleta();
        }
    });

    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            abrirPaleta();
        }
    });

    modalEl.addEventListener('shown.bs.modal', () => {
        inputEl.focus();
        inputEl.select();
        actualizarSeleccion(-1);
    });

    function getVisibleItems() {
        return Array.from(modalEl.querySelectorAll('.cmd-item:not(.d-none)'));
    }

    function actualizarSeleccion(nuevoIdx) {
        const items = getVisibleItems();
        items.forEach(it => it.classList.remove('is-selected'));
        if (items.length === 0) {
            activeIdx = -1;
            return;
        }
        if (nuevoIdx < 0) nuevoIdx = 0;
        if (nuevoIdx >= items.length) nuevoIdx = items.length - 1;
        activeIdx = nuevoIdx;
        items[activeIdx].classList.add('is-selected');
        items[activeIdx].scrollIntoView({ block: 'nearest' });
    }

    function actualizarEmpty() {
        const modVis = listMod.querySelectorAll('.cmd-item:not(.d-none)').length;
        const estVis = !secEst.classList.contains('d-none') ? listEst.children.length : 0;
        const docVis = !secDoc.classList.contains('d-none') ? listDoc.children.length : 0;
        secMod.classList.toggle('d-none', modVis === 0);
        emptyEl.classList.toggle('d-none', (modVis + estVis + docVis) > 0);
    }

    function filtrarModulos(q) {
        const norm = q.toLowerCase();
        listMod.querySelectorAll('.cmd-item').forEach(el => {
            const hay = (el.dataset.search || '').includes(norm);
            el.classList.toggle('d-none', Boolean(norm) && !hay);
        });
    }

    function buscarEnVivo(q) {
        if (q.length < 2) {
            secEst.classList.add('d-none');
            secDoc.classList.add('d-none');
            listEst.innerHTML = '';
            listDoc.innerHTML = '';
            statusEl.textContent = '';
            actualizarEmpty();
            return;
        }

        statusEl.textContent = 'Buscando...';
        fetch(urlBusqueda + '?q=' + encodeURIComponent(q), {
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        })
        .then(r => {
            if (!r.ok) throw new Error('HTTP ' + r.status);
            return r.json();
        })
        .then(data => {
            if (inputEl.value.trim() !== q) return;
            const ests = Array.isArray(data.estudiantes) ? data.estudiantes : [];
            const docs = Array.isArray(data.docentes) ? data.docentes : [];

            if (ests.length > 0) {
                listEst.innerHTML = ests.map(est => `
                    <div class="cmd-item cmd-item-row" role="option">
                        <a href="${escHtml(est.url_editar)}" class="d-flex align-items-center gap-2 min-w-0 flex-grow-1 text-decoration-none text-dark cmd-primary-link">
                            <span class="cmd-item-icon is-student"><i class="bi bi-mortarboard-fill"></i></span>
                            <span class="min-w-0 flex-grow-1">
                                <span class="d-block fw-semibold text-truncate">${escHtml(est.nombre_completo)}</span>
                                <span class="d-block text-muted text-truncate tnum" style="font-size: 0.75rem;">
                                    ${escHtml(est.codigo_usuario)} · DNI ${escHtml(est.dni)} · ${escHtml(est.aula_nombre)}
                                </span>
                            </span>
                        </a>
                        <div class="d-flex align-items-center gap-1 flex-shrink-0">
                            <a href="${escHtml(est.url_carnet)}" class="btn btn-sm btn-light border py-1 px-2" title="Ver carné CR80">
                                <i class="bi bi-credit-card-2-front"></i>
                            </a>
                            <a href="${escHtml(est.url_editar)}" class="btn btn-sm btn-outline-primary py-1 px-2">Editar</a>
                        </div>
                    </div>
                `).join('');
                secEst.classList.remove('d-none');
            } else {
                listEst.innerHTML = '';
                secEst.classList.add('d-none');
            }

            if (docs.length > 0) {
                listDoc.innerHTML = docs.map(doc => `
                    <a href="${escHtml(doc.url_reasignar)}" class="cmd-item text-decoration-none" role="option">
                        <span class="cmd-item-icon is-teacher"><i class="bi bi-person-badge-fill"></i></span>
                        <span class="min-w-0 flex-grow-1">
                            <span class="d-block fw-semibold text-dark text-truncate">${escHtml(doc.nombre_completo)}</span>
                            <span class="d-block text-muted text-truncate tnum" style="font-size: 0.75rem;">
                                ${escHtml(doc.codigo_usuario)} · DNI ${escHtml(doc.dni)} · Estado: ${escHtml(doc.estado_operativo)}
                            </span>
                        </span>
                        <span class="badge bg-warning text-dark flex-shrink-0">Reasignar</span>
                    </a>
                `).join('');
                secDoc.classList.remove('d-none');
            } else {
                listDoc.innerHTML = '';
                secDoc.classList.add('d-none');
            }

            const total = ests.length + docs.length;
            statusEl.textContent = total > 0 ? total + ' persona(s)' : '';
            actualizarEmpty();
            actualizarSeleccion(0);
        })
        .catch(() => {
            statusEl.textContent = '';
            actualizarEmpty();
        });
    }

    inputEl.addEventListener('input', () => {
        const q = inputEl.value.trim();
        filtrarModulos(q);
        actualizarEmpty();
        if (q === lastQuery) return;
        lastQuery = q;
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => buscarEnVivo(q), 180);
    });

    inputEl.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            actualizarSeleccion(activeIdx + 1);
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            actualizarSeleccion(activeIdx - 1);
        } else if (e.key === 'Enter') {
            const items = getVisibleItems();
            if (activeIdx >= 0 && items[activeIdx]) {
                e.preventDefault();
                const target = items[activeIdx].matches('a')
                    ? items[activeIdx]
                    : items[activeIdx].querySelector('a.cmd-primary-link, a');
                if (target) target.click();
            }
        }
    });
})();
</script>
