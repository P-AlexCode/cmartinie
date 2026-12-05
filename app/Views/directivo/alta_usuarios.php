<?php
declare(strict_types=1);

use App\Core\Security;

$cicloActualNombre = $configColegio['ciclo_nombre'] ?? 'Enero - Junio 2026';

$alumnosLookup = [];
foreach ($alumnos as $al) {
    $alumnosLookup[] = [
        'id'    => (int)$al['id'],
        'label' => $al['matricula'] . ' - ' . trim($al['nombre'] . ' ' . $al['apellidos']),
    ];
}
?>
<div class="content-pad">
    <div class="page-header">
        <div>
            <h3>Registro y Administración de Usuarios</h3>
            <p>Inscribe nuevos estudiantes, docentes o tutores familiares, y administra los registros del plantel.</p>
        </div>
    </div>

    <?php if (!empty($flashExito)): ?>
        <div class="flash-banner success" role="status">
            <span><?= Security::e($flashExito) ?></span>
        </div>
    <?php endif; ?>

    <?php if (!empty($flashError)): ?>
        <div class="flash-banner error" role="alert">
            <span><?= Security::e($flashError) ?></span>
        </div>
    <?php endif; ?>

    <div class="role-tabs primary-tabs">
        <button type="button" class="role-tab-btn <?= $tipoActivo === 'alumno' ? 'active' : '' ?>" id="tabBtnAlumno" onclick="switchRoleTab('alumno')">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"></path><path d="M6 12v5c3 3 9 3 12 0v-5"></path></svg>
            Alta de Alumno
        </button>
        <button type="button" class="role-tab-btn <?= $tipoActivo === 'tutor' ? 'active' : '' ?>" id="tabBtnTutor" onclick="switchRoleTab('tutor')">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
            Alta de Padre/Tutor
        </button>
        <button type="button" class="role-tab-btn <?= $tipoActivo === 'docente' ? 'active' : '' ?>" id="tabBtnDocente" onclick="switchRoleTab('docente')">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect><line x1="8" y1="21" x2="16" y2="21"></line><line x1="12" y1="17" x2="12" y2="21"></line></svg>
            Alta de Docente
        </button>
    </div>

    <div class="form-card <?= $tipoActivo === 'alumno' ? 'active' : '' ?>" id="cardFormAlumno">
        <div class="form-card-header">
            <h4>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="8.5" cy="7" r="4"></circle><line x1="20" y1="8" x2="20" y2="14"></line><line x1="23" y1="11" x2="17" y2="11"></line></svg>
                Ficha de Registro Estudiantil
            </h4>
            <span class="role-pill alumno">Perfil Gamificado Nivel 1 (0 XP)</span>
        </div>

        <div class="form-card-body">
            <div class="segment-control">
                <button type="button" class="segment-btn active" id="btn-ind-alumno" onclick="toggleMassiveMode('alumno', 'ind')">Registro Individual</button>
                <button type="button" class="segment-btn" id="btn-mas-alumno" onclick="toggleMassiveMode('alumno', 'mas')">Importación Masiva (Excel / CSV)</button>
            </div>

            <form id="form-individual-alumno" action="/directivo/usuarios/crear" method="POST" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                <input type="hidden" name="tipo_usuario" value="alumno">

                <div class="section-divider-title">1. Identificación y Acceso del Estudiante</div>
                <div class="form-grid-4">
                    <div class="form-group">
                        <label for="alNombre">Nombre(s) <span class="req-star">*</span></label>
                        <input type="text" class="form-input" name="nombre" id="alNombre" placeholder="Ej. Madaí" required>
                    </div>
                    <div class="form-group">
                        <label for="alApellidos">Apellidos <span class="req-star">*</span></label>
                        <input type="text" class="form-input" name="apellidos" id="alApellidos" placeholder="Ej. Bello Regino" required>
                    </div>
                    <div class="form-group">
                        <label for="alMatricula">Matrícula Estudiantil <span class="req-star">*</span></label>
                        <div class="input-with-btn">
                            <input type="text" class="form-input" name="matricula" id="alMatricula" placeholder="Ej. 22750121" required>
                            <button type="button" class="btn-gen" onclick="generarIdentificador('alMatricula', '2026')">Generar</button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="alCurp">CURP del Estudiante <span class="req-star">*</span></label>
                        <input type="text" class="form-input" name="curp" id="alCurp" maxlength="18" minlength="18" placeholder="18 caracteres" style="text-transform: uppercase;" required>
                    </div>
                </div>

                <div class="section-divider-title">2. Carrera y Ubicación Académica</div>
                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="alCarrera">Carrera / Especialidad <span class="req-star">*</span></label>
                        <select class="form-input" name="carrera_id" id="alCarrera" required>
                            <?php foreach ($carreras as $c): ?>
                                <option value="<?= (int)$c['id'] ?>"><?= Security::e($c['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Ciclo Escolar Institucional</label>
                        <input type="text" class="form-input" value="<?= Security::e($cicloActualNombre) ?>" disabled style="font-weight: 600; color: var(--accent);">
                    </div>
                </div>

                <div class="form-grid-3">
                    <div class="form-group">
                        <label for="alSemestre">Semestre (Auto-asigna Grado) <span class="req-star">*</span></label>
                        <select class="form-input" name="semestre" id="alSemestre" onchange="sincronizarGradoYGrupoAlumno()" required>
                            <option value="1">1° Semestre</option>
                            <option value="2">2° Semestre</option>
                            <option value="3">3° Semestre</option>
                            <option value="4" selected>4° Semestre</option>
                            <option value="5">5° Semestre</option>
                            <option value="6">6° Semestre</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="alGrado">Grado Escolar (Auto) <span class="req-star">*</span></label>
                        <input type="text" class="form-input" id="alGrado" value="2° Grado" disabled style="font-weight: 600; color: var(--accent);">
                    </div>
                    <div class="form-group">
                        <label for="alGrupo">Grupo (3 dígitos manual) <span class="req-star">*</span></label>
                        <input type="text" class="form-input" name="grupo_codigo" id="alGrupo" maxlength="3" minlength="3" inputmode="numeric" placeholder="Ej. 401, 402" oninput="this.value = this.value.replace(/[^0-9]/g, '')" required>
                        <span class="input-hint">Escribe los 3 dígitos (ej. 401).</span>
                    </div>
                </div>

                <div class="section-divider-title">3. Credenciales y Vinculación</div>
                <div class="form-grid-3">
                    <div class="form-group">
                        <label for="alCorreo">Correo electrónico <span class="req-star">*</span></label>
                        <input type="email" class="form-input" name="correo" id="alCorreo" placeholder="alumno@gmail.com" required>
                    </div>
                    <div class="form-group">
                        <label for="alPass">Contraseña Temporal <span class="req-star">*</span></label>
                        <input type="text" class="form-input" name="password" id="alPass" value="Martinie2026*" required>
                    </div>
                    <div class="form-group">
                        <label for="alTutorSeleccionado">Vincular a Padre/Tutor Existente (Opcional)</label>
                        <input type="text" class="form-input" name="tutor_ref" id="alTutorSeleccionado" list="listaTutores" placeholder="Buscar por nombre o folio...">
                        <datalist id="listaTutores">
                            <?php foreach ($tutores as $t): ?>
                                <option value="<?= Security::e($t['folio_familiar'] . ' - ' . trim($t['nombre'] . ' ' . $t['apellidos'])) ?>"></option>
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 12px; margin-top: 24px;">
                    <button type="reset" class="btn-secondary">Limpiar campos</button>
                    <button type="submit" class="btn-primary">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                        Dar de Alta Alumno
                    </button>
                </div>
            </form>

            <div id="form-masivo-alumno" style="display: none;">
                <form action="/directivo/usuarios/importar" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                    <input type="hidden" name="tipo_importacion" value="alumno">
                    <div class="mass-upload-container">
                        <div class="upload-instructions">
                            <h5>Cómo importar tu lista de alumnos</h5>
                            <p>Sube el padrón de estudiantes en formato CSV (UTF-8 desde Excel). Descarga la plantilla base para respetar el orden exacto de columnas.</p>
                            <a href="/directivo/usuarios/plantilla?tipo=alumno" class="btn-export excel">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="8" y1="13" x2="16" y2="13"></line><line x1="8" y1="17" x2="16" y2="17"></line></svg>
                                Descargar Plantilla_Alumnos.csv
                            </a>
                        </div>
                        <div>
                            <label class="drop-zone">
                                <input type="file" name="archivo_csv" id="fileInputAlumnos" accept=".csv" style="display: none;" onchange="mostrarNombreArchivo(this, 'labelFileAlumnos')" required>
                                <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="var(--excel-green)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom:10px;"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="12" y1="18" x2="12" y2="12"></line><line x1="9" y1="15" x2="15" y2="15"></line></svg>
                                <h5 style="margin-bottom:5px;" id="labelFileAlumnos">Haz clic para seleccionar tu archivo CSV</h5>
                                <p style="color:var(--text-muted); font-size:13px;">Formato aceptado: .csv (máx. 2 MB)</p>
                            </label>
                            <div style="display: flex; justify-content: flex-end; margin-top: 14px;">
                                <button type="submit" class="btn-primary">Importar Alumnos</button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="form-card <?= $tipoActivo === 'tutor' ? 'active' : '' ?>" id="cardFormTutor">
        <div class="form-card-header">
            <h4>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                Ficha de Registro para Tutor / Padre
            </h4>
            <span class="role-pill tutor">Acceso de Monitoreo</span>
        </div>

        <div class="form-card-body">
            <div class="segment-control">
                <button type="button" class="segment-btn active" id="btn-ind-tutor" onclick="toggleMassiveMode('tutor', 'ind')">Registro Individual</button>
                <button type="button" class="segment-btn" id="btn-mas-tutor" onclick="toggleMassiveMode('tutor', 'mas')">Importación Masiva (Excel / CSV)</button>
            </div>

            <form id="form-individual-tutor" action="/directivo/usuarios/crear" method="POST" autocomplete="off" onsubmit="return validarFormTutorAlta()">
                <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                <input type="hidden" name="tipo_usuario" value="tutor">

                <div class="section-divider-title">1. Identificación Familiar y Contacto</div>
                <div class="form-grid-4">
                    <div class="form-group">
                        <label for="tutNombre">Nombre Completo del Tutor <span class="req-star">*</span></label>
                        <input type="text" class="form-input" name="nombre_completo" id="tutNombre" placeholder="Ej. Sr. Roberto Bello" required>
                    </div>
                    <div class="form-group">
                        <label for="tutParentesco">Parentesco <span class="req-star">*</span></label>
                        <select class="form-input" name="parentesco" id="tutParentesco" required>
                            <option value="Padre/Tutor">Padre / Tutor</option>
                            <option value="Madre">Madre</option>
                            <option value="Padre">Padre</option>
                            <option value="Abuelo(a)">Abuelo(a)</option>
                            <option value="Hermano(a)">Hermano(a)</option>
                            <option value="Tutor Legal">Tutor Legal</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="tutTelefono">Teléfono Celular <span class="req-star">*</span></label>
                        <input type="text" class="form-input" name="telefono" id="tutTelefono" placeholder="Ej. 633 123 4567" required>
                    </div>
                    <div class="form-group">
                        <label for="tutFolio">Folio Familiar (Login Tutor) <span class="req-star">*</span></label>
                        <div class="input-with-btn">
                            <input type="text" class="form-input" name="folio_familiar" id="tutFolio" placeholder="Ej. FAM-8492" required>
                            <button type="button" class="btn-gen" onclick="generarIdentificador('tutFolio', 'FAM-')">Generar</button>
                        </div>
                    </div>
                </div>

                <div class="section-divider-title">2. Credenciales y Vinculación Estudiantil (Soporta 1 o varios hijos)</div>
                <div class="form-grid-3">
                    <div class="form-group">
                        <label for="tutCorreo">Correo electrónico <span class="req-star">*</span></label>
                        <input type="email" class="form-input" name="correo" id="tutCorreo" placeholder="tutor@gmail.com" required>
                    </div>
                    <div class="form-group">
                        <label for="tutPass">Contraseña Temporal <span class="req-star">*</span></label>
                        <input type="text" class="form-input" name="password" id="tutPass" value="Tutor2026*" required>
                    </div>
                    <div class="form-group">
                        <label for="tutVinculoAlumno">Vincular a Estudiante(s) <span class="req-star">*</span></label>
                        <div class="input-with-btn">
                            <input type="text" class="form-input" id="tutVinculoAlumno" list="listaAlumnos" placeholder="Buscar por nombre o matrícula..." onchange="agregarHijoChip('alta')">
                            <button type="button" class="btn-gen" onclick="agregarHijoChip('alta')">+ Agregar</button>
                        </div>
                        <datalist id="listaAlumnos">
                            <?php foreach ($alumnosLookup as $al): ?>
                                <option value="<?= Security::e($al['label']) ?>"></option>
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                </div>

                <div class="form-group" style="margin-top: -6px; margin-bottom: 10px;">
                    <label style="font-size: 12px; color: var(--text-muted);">Hijos / Estudiantes vinculados a esta cuenta familiar:</label>
                    <div class="linked-students-box" id="altaTutorHijosBox">
                        <span class="empty-chips-hint">Selecciona uno o varios estudiantes en el buscador para vincularlos a este tutor.</span>
                    </div>
                    <div id="altaTutorHijosHidden"></div>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 12px; margin-top: 24px;">
                    <button type="button" class="btn-secondary" onclick="limpiarFormTutor()">Limpiar campos</button>
                    <button type="submit" class="btn-primary">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                        Dar de Alta Tutor
                    </button>
                </div>
            </form>

            <div id="form-masivo-tutor" style="display: none;">
                <form action="/directivo/usuarios/importar" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                    <input type="hidden" name="tipo_importacion" value="tutor">
                    <div class="mass-upload-container">
                        <div class="upload-instructions">
                            <h5>Importación Masiva de Tutores</h5>
                            <p>Sube la lista de padres de familia en CSV. Para vincular varios hijos en una misma fila, separa sus matrículas con una barra vertical (ej. <code>22750121|2024088</code>).</p>
                            <a href="/directivo/usuarios/plantilla?tipo=tutor" class="btn-export excel">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="8" y1="13" x2="16" y2="13"></line><line x1="8" y1="17" x2="16" y2="17"></line></svg>
                                Descargar Plantilla_Tutores.csv
                            </a>
                        </div>
                        <div>
                            <label class="drop-zone">
                                <input type="file" name="archivo_csv" id="fileInputTutores" accept=".csv" style="display: none;" onchange="mostrarNombreArchivo(this, 'labelFileTutores')" required>
                                <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="var(--excel-green)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom:10px;"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                                <h5 style="margin-bottom:5px;" id="labelFileTutores">Haz clic para seleccionar tu archivo CSV</h5>
                                <p style="color:var(--text-muted); font-size:13px;">Formato aceptado: .csv (máx. 2 MB)</p>
                            </label>
                            <div style="display: flex; justify-content: flex-end; margin-top: 14px;">
                                <button type="submit" class="btn-primary">Importar Tutores</button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="form-card <?= $tipoActivo === 'docente' ? 'active' : '' ?>" id="cardFormDocente">
        <div class="form-card-header">
            <h4>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect><line x1="8" y1="21" x2="16" y2="21"></line><line x1="12" y1="17" x2="12" y2="21"></line></svg>
                Ficha de Registro Docente
            </h4>
            <span class="role-pill docente">Personal Académico</span>
        </div>

        <div class="form-card-body">
            <form action="/directivo/usuarios/crear" method="POST" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                <input type="hidden" name="tipo_usuario" value="docente">

                <div class="section-divider-title">1. Datos Profesionales e Identificador de Empleado</div>
                <div class="form-grid-4">
                    <div class="form-group">
                        <label for="docTitulo">Título Académico <span class="req-star">*</span></label>
                        <select class="form-input" name="titulo_academico" id="docTitulo" required>
                            <option value="Dra.">Dra.</option>
                            <option value="Dr.">Dr.</option>
                            <option value="Mtra.">Mtra.</option>
                            <option value="Mtro.">Mtro.</option>
                            <option value="Ing.">Ing.</option>
                            <option value="Lic.">Lic.</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="docNombre">Nombre(s) <span class="req-star">*</span></label>
                        <input type="text" class="form-input" name="nombre" id="docNombre" placeholder="Ej. Elizabeth" required>
                    </div>
                    <div class="form-group">
                        <label for="docApellidos">Apellidos <span class="req-star">*</span></label>
                        <input type="text" class="form-input" name="apellidos" id="docApellidos" placeholder="Ej. Santillán" required>
                    </div>
                    <div class="form-group">
                        <label for="docClave">Clave de Empleado <span class="req-star">*</span></label>
                        <div class="input-with-btn">
                            <input type="text" class="form-input" name="clave_empleado" id="docClave" placeholder="Ej. EMP-202601" required>
                            <button type="button" class="btn-gen" onclick="generarIdentificador('docClave', 'EMP-')">Generar</button>
                        </div>
                    </div>
                </div>

                <div class="section-divider-title">2. Credenciales de Acceso</div>
                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="docCorreo">Correo electrónico <span class="req-star">*</span></label>
                        <input type="email" class="form-input" name="correo" id="docCorreo" placeholder="docente@gmail.com" required>
                    </div>
                    <div class="form-group">
                        <label for="docPass">Contraseña Temporal <span class="req-star">*</span></label>
                        <input type="text" class="form-input" name="password" id="docPass" value="Docente2026*" required>
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 12px; margin-top: 24px;">
                    <button type="reset" class="btn-secondary">Limpiar campos</button>
                    <button type="submit" class="btn-primary">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                        Dar de Alta Docente
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="table-card" id="usuarios-registrados">
        <div class="table-toolbar">
            <h4 id="tituloTablaUsuarios">Alumnos Registrados</h4>
        </div>

        <div class="filter-panel">
            <div class="search-wrapper">
                <svg class="search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                <input type="text" class="form-input search-input" id="searchUserTable" placeholder="Buscar por matrícula, nombre o grupo...">
            </div>

            <select class="form-input" id="filterCareerTable" style="width: auto; min-width: 170px;">
                <option value="todos">Todas las carreras</option>
                <?php foreach ($carreras as $c): ?>
                    <option value="<?= Security::e($c['nombre']) ?>"><?= Security::e($c['nombre']) ?></option>
                <?php endforeach; ?>
            </select>

            <select class="form-input" id="filterSemesterTable" style="width: auto; min-width: 170px;">
                <option value="todos">Todos los semestres</option>
                <option value="1">1° Semestre</option>
                <option value="2">2° Semestre</option>
                <option value="3">3° Semestre</option>
                <option value="4">4° Semestre</option>
                <option value="5">5° Semestre</option>
                <option value="6">6° Semestre</option>
            </select>

            <div class="export-group">
                <a href="/directivo/usuarios/exportar?tipo=<?= Security::e($tipoActivo) ?>" id="btnExportExcel" class="btn-export excel" title="Descargar reporte en Excel">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="8" y1="13" x2="16" y2="13"></line><line x1="8" y1="17" x2="16" y2="17"></line></svg>
                    Excel
                </a>
                <a href="/directivo/usuarios/exportar-pdf?tipo=<?= Security::e($tipoActivo) ?>" id="btnExportPdf" class="btn-export pdf" target="_blank" title="Descargar reporte en PDF">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="8" y1="13" x2="16" y2="13"></line><line x1="8" y1="17" x2="16" y2="17"></line></svg>
                    PDF
                </a>
            </div>
        </div>

        <form action="/directivo/usuarios/baja-masiva" method="POST" id="bulkBajaForm" onsubmit="return confirmarBajaMasiva()">
            <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
            <input type="hidden" name="tipo_actual" id="bulkTipoActual" value="<?= Security::e($tipoActivo) ?>">
            <div id="bulkHiddenInputs"></div>

            <div class="bulk-actions-bar" id="bulkActionsBar">
                <p>Has seleccionado <span id="selectedCountText">0</span> usuario(s)</p>
                <button type="submit" class="btn-bulk-danger">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
                    Dar de baja seleccionados
                </button>
            </div>
        </form>

        <div style="overflow-x: auto;">
            <table class="users-table view-<?= Security::e($tipoActivo) ?>" id="tablaUsuarios">
                <thead>
                    <tr>
                        <th class="checkbox-cell"><input type="checkbox" id="selectAllCheckbox" onchange="toggleSelectAll(this)"></th>
                        <th id="th-id">Matrícula</th>
                        <th>Nombre Completo</th>
                        <th>Correo Electrónico</th>
                        <th class="col-career">Carrera</th>
                        <th class="col-group">Semestre y Grupo</th>
                        <th class="col-link" id="th-link">Tutor Vinculado</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($alumnos as $al): ?>
                        <?php $activo = (int)$al['activo'] === 1; ?>
                        <tr class="<?= $activo ? '' : 'row-baja' ?>"
                            data-uid="<?= (int)$al['id'] ?>"
                            data-role="alumno"
                            data-career="<?= Security::e($al['carrera_nombre']) ?>"
                            data-career-id="<?= (int)$al['carrera_id'] ?>"
                            data-semester="<?= (int)$al['semestre'] ?>"
                            data-grado="<?= (int)$al['grado'] ?>° Grado"
                            data-grupo="<?= Security::e($al['grupo_codigo']) ?>"
                            data-id="<?= Security::e($al['matricula']) ?>"
                            data-correo="<?= Security::e($al['correo']) ?>"
                            data-curp="<?= Security::e($al['curp']) ?>"
                            data-tutor-ref="<?= Security::e($al['tutor_principal_label']) ?>">
                            <td class="checkbox-cell"><input type="checkbox" class="row-checkbox" value="<?= (int)$al['id'] ?>" onchange="actualizarEstadoBulkBar()"></td>
                            <td class="col-id" style="font-weight: 700;"><?= Security::e($al['matricula']) ?></td>
                            <td class="col-name" style="font-weight: 600;"><?= Security::e(trim($al['nombre'] . ' ' . $al['apellidos'])) ?></td>
                            <td class="col-correo"><?= Security::e($al['correo']) ?></td>
                            <td class="col-career"><span class="career-pill"><?= Security::e($al['carrera_nombre']) ?></span></td>
                            <td class="col-group"><span class="group-pill"><?= (int)$al['semestre'] ?>° Sem - Gpo <?= Security::e($al['grupo_codigo']) ?></span></td>
                            <td class="col-link"><?= Security::e($al['tutor_principal_nombre']) ?></td>
                            <td class="col-status">
                                <span class="status-pill <?= $activo ? 'activo' : 'baja' ?>"><?= $activo ? 'Activo' : 'Baja' ?></span>
                            </td>
                            <td>
                                <div class="table-actions">
                                    <button type="button" class="btn-table-action view" onclick="abrirModalDetallesUsuario(this)" title="Ver Detalles">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                    </button>
                                    <button type="button" class="btn-table-action edit" onclick="abrirModalEditar(this, 'alumno')" title="Editar">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                    </button>
                                    <form action="/directivo/usuarios/estado" method="POST" style="margin: 0;">
                                        <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                                        <input type="hidden" name="usuario_id" value="<?= (int)$al['id'] ?>">
                                        <input type="hidden" name="tipo_actual" value="alumno">
                                        <button type="submit" class="btn-table-action <?= $activo ? 'baja' : 'reactivar' ?>" title="<?= $activo ? 'Dar de Baja' : 'Reactivar' ?>">
                                            <?php if ($activo): ?>
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
                                            <?php else: ?>
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                            <?php endif; ?>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <?php foreach ($docentes as $doc): ?>
                        <?php
                        $activo = (int)$doc['activo'] === 1;
                        $nombreDoc = trim($doc['titulo_academico'] . ' ' . $doc['nombre'] . ' ' . $doc['apellidos']);
                        ?>
                        <tr class="<?= $activo ? '' : 'row-baja' ?>"
                            data-uid="<?= (int)$doc['id'] ?>"
                            data-role="docente"
                            data-career="todos"
                            data-semester="todos"
                            data-id="<?= Security::e($doc['clave_empleado']) ?>"
                            data-correo="<?= Security::e($doc['correo']) ?>">
                            <td class="checkbox-cell"><input type="checkbox" class="row-checkbox" value="<?= (int)$doc['id'] ?>" onchange="actualizarEstadoBulkBar()"></td>
                            <td class="col-id" style="font-weight: 700;"><?= Security::e($doc['clave_empleado']) ?></td>
                            <td class="col-name" style="font-weight: 600;"><?= Security::e($nombreDoc) ?></td>
                            <td class="col-correo"><?= Security::e($doc['correo']) ?></td>
                            <td class="col-career"></td>
                            <td class="col-group"></td>
                            <td class="col-link"></td>
                            <td class="col-status">
                                <span class="status-pill <?= $activo ? 'activo' : 'baja' ?>"><?= $activo ? 'Activo' : 'Baja' ?></span>
                            </td>
                            <td>
                                <div class="table-actions">
                                    <button type="button" class="btn-table-action view" onclick="abrirModalDetallesUsuario(this)" title="Ver Detalles">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                    </button>
                                    <button type="button" class="btn-table-action edit" onclick="abrirModalEditar(this, 'docente')" title="Editar">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                    </button>
                                    <form action="/directivo/usuarios/estado" method="POST" style="margin: 0;">
                                        <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                                        <input type="hidden" name="usuario_id" value="<?= (int)$doc['id'] ?>">
                                        <input type="hidden" name="tipo_actual" value="docente">
                                        <button type="submit" class="btn-table-action <?= $activo ? 'baja' : 'reactivar' ?>" title="<?= $activo ? 'Dar de Baja' : 'Reactivar' ?>">
                                            <?php if ($activo): ?>
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
                                            <?php else: ?>
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                            <?php endif; ?>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <?php foreach ($tutores as $tut): ?>
                        <?php
                        $activo     = (int)$tut['activo'] === 1;
                        $hijosJson  = json_encode($tut['hijos'], JSON_UNESCAPED_UNICODE);
                        $parentesco = $tut['parentesco'] ?? 'Padre/Tutor';
                        ?>
                        <tr class="<?= $activo ? '' : 'row-baja' ?>"
                            data-uid="<?= (int)$tut['id'] ?>"
                            data-role="tutor"
                            data-career="todos"
                            data-semester="todos"
                            data-id="<?= Security::e($tut['folio_familiar']) ?>"
                            data-correo="<?= Security::e($tut['correo']) ?>"
                            data-telefono="<?= Security::e($tut['telefono']) ?>"
                            data-parentesco="<?= Security::e($parentesco) ?>"
                            data-hijos-json="<?= Security::e($hijosJson ?: '[]') ?>">
                            <td class="checkbox-cell"><input type="checkbox" class="row-checkbox" value="<?= (int)$tut['id'] ?>" onchange="actualizarEstadoBulkBar()"></td>
                            <td class="col-id" style="font-weight: 700;"><?= Security::e($tut['folio_familiar']) ?></td>
                            <td class="col-name" style="font-weight: 600;"><?= Security::e(trim($tut['nombre'] . ' ' . $tut['apellidos'])) ?></td>
                            <td class="col-correo"><?= Security::e($tut['correo']) ?></td>
                            <td class="col-career"></td>
                            <td class="col-group"></td>
                            <td class="col-link">
                                <?php if (empty($tut['hijos'])): ?>
                                    <span style="color: var(--text-muted);">Sin vincular</span>
                                <?php else: ?>
                                    <?php foreach ($tut['hijos'] as $h): ?>
                                        <span class="child-table-pill"><?= Security::e($h['label']) ?></span>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </td>
                            <td class="col-status">
                                <span class="status-pill <?= $activo ? 'activo' : 'baja' ?>"><?= $activo ? 'Activo' : 'Baja' ?></span>
                            </td>
                            <td>
                                <div class="table-actions">
                                    <button type="button" class="btn-table-action view" onclick="abrirModalDetallesUsuario(this)" title="Ver Detalles">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                    </button>
                                    <button type="button" class="btn-table-action edit" onclick="abrirModalEditar(this, 'tutor')" title="Editar">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                    </button>
                                    <form action="/directivo/usuarios/estado" method="POST" style="margin: 0;">
                                        <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                                        <input type="hidden" name="usuario_id" value="<?= (int)$tut['id'] ?>">
                                        <input type="hidden" name="tipo_actual" value="tutor">
                                        <button type="submit" class="btn-table-action <?= $activo ? 'baja' : 'reactivar' ?>" title="<?= $activo ? 'Dar de Baja' : 'Reactivar' ?>">
                                            <?php if ($activo): ?>
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
                                            <?php else: ?>
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                            <?php endif; ?>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal-overlay" id="viewUserModal">
    <div class="modal-card" style="max-width: 460px;">
        <div class="modal-header">
            <div>
                <h4 id="viewUserName" style="color: var(--blue);">Nombre</h4>
                <p style="font-size: 12px; color: var(--text-muted); margin-top: 4px;" id="viewUserRole">Rol</p>
            </div>
            <button type="button" class="icon-btn" onclick="cerrarModalDetallesUsuario()">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            </button>
        </div>
        <div class="modal-body">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; background: rgba(71, 85, 105, 0.04); padding: 15px; border-radius: 12px; border: 1px solid var(--border);">
                <div>
                    <span style="font-size: 11px; color: var(--text-muted); text-transform: uppercase; font-weight: 700;">Identificador</span>
                    <p id="viewUserId" style="font-size: 13.5px; font-weight: 600; color: var(--text-dark); margin-top: 2px;"></p>
                </div>
                <div>
                    <span style="font-size: 11px; color: var(--text-muted); text-transform: uppercase; font-weight: 700;">Correo Electrónico</span>
                    <p id="viewUserEmail" style="font-size: 13.5px; font-weight: 600; color: var(--text-dark); margin-top: 2px; word-break: break-all;"></p>
                </div>

                <div id="viewStudentFields" style="grid-column: span 2; display: none; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div>
                        <span style="font-size: 11px; color: var(--text-muted); text-transform: uppercase; font-weight: 700;">Carrera / Especialidad</span>
                        <p id="viewUserCareer" style="font-size: 13.5px; font-weight: 600; color: var(--text-dark); margin-top: 2px;"></p>
                    </div>
                    <div>
                        <span style="font-size: 11px; color: var(--text-muted); text-transform: uppercase; font-weight: 700;">Grado y Grupo</span>
                        <p id="viewUserLocation" style="font-size: 13.5px; font-weight: 600; color: var(--text-dark); margin-top: 2px;"></p>
                    </div>
                    <div style="grid-column: span 2;">
                        <span style="font-size: 11px; color: var(--text-muted); text-transform: uppercase; font-weight: 700;">CURP Oficial</span>
                        <p id="viewUserCurp" style="font-size: 13.5px; font-weight: 600; color: var(--text-dark); margin-top: 2px;"></p>
                    </div>
                </div>

                <div id="viewTutorPhoneField" style="grid-column: span 2; display: none; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div>
                        <span style="font-size: 11px; color: var(--text-muted); text-transform: uppercase; font-weight: 700;">Teléfono Celular</span>
                        <p id="viewUserPhone" style="font-size: 13.5px; font-weight: 600; color: var(--text-dark); margin-top: 2px;"></p>
                    </div>
                    <div>
                        <span style="font-size: 11px; color: var(--text-muted); text-transform: uppercase; font-weight: 700;">Parentesco</span>
                        <p id="viewUserParentesco" style="font-size: 13.5px; font-weight: 600; color: var(--text-dark); margin-top: 2px;"></p>
                    </div>
                </div>

                <div style="grid-column: span 2;" id="viewLinkContainer">
                    <span style="font-size: 11px; color: var(--text-muted); text-transform: uppercase; font-weight: 700;" id="viewLinkLabel">Vínculo Familiar</span>
                    <div id="viewUserLink" style="font-size: 13.5px; font-weight: 600; color: var(--text-dark); margin-top: 4px;"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal-overlay" id="editUserModal">
    <form class="modal-card" action="/directivo/usuarios/editar" method="POST" onsubmit="return validarFormEditarModal()">
        <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
        <input type="hidden" name="usuario_id" id="editUsuarioIdDb">
        <input type="hidden" name="rol_tipo" id="editRolTipoDb">

        <div class="modal-header">
            <h4>Editar Información del Usuario</h4>
            <button type="button" class="icon-btn" onclick="cerrarModalEditar()">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            </button>
        </div>
        <div class="modal-body">
            <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 12px;">
                <div class="form-group">
                    <label>Identificador</label>
                    <input type="text" class="form-input" id="editUserId" disabled style="font-weight: 700;">
                </div>
                <div class="form-group">
                    <label>Nombre Completo</label>
                    <input type="text" class="form-input" name="nombre_completo" id="editUserName" required>
                </div>
            </div>

            <div class="form-group" id="editCarreraContainer">
                <label>Carrera / Especialidad</label>
                <select class="form-input" name="carrera_id" id="editUserCarrera">
                    <?php foreach ($carreras as $c): ?>
                        <option value="<?= (int)$c['id'] ?>"><?= Security::e($c['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div id="editAlumnoFields" style="display: none;">
                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin-bottom: 12px;">
                    <div class="form-group">
                        <label>Semestre</label>
                        <select class="form-input" name="semestre" id="editUserSemestre" onchange="sincronizarGradoEditarModal()">
                            <option value="1">1° Semestre</option>
                            <option value="2">2° Semestre</option>
                            <option value="3">3° Semestre</option>
                            <option value="4">4° Semestre</option>
                            <option value="5">5° Semestre</option>
                            <option value="6">6° Semestre</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Grado (Auto)</label>
                        <input type="text" class="form-input" id="editUserGrado" disabled style="font-weight: 600;">
                    </div>
                    <div class="form-group">
                        <label>Grupo (3 dígitos)</label>
                        <input type="text" class="form-input" name="grupo_codigo" id="editUserGrupo" maxlength="3" inputmode="numeric" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                    </div>
                </div>
                <div class="form-group" style="margin-bottom: 12px;">
                    <label>CURP Oficial</label>
                    <input type="text" class="form-input" name="curp" id="editUserCurp" maxlength="18" style="text-transform: uppercase;">
                </div>
            </div>

            <div class="form-grid-2" style="margin-bottom: 0;">
                <div class="form-group" id="editTutorAlumnoRow">
                    <label>Tutor Vinculado</label>
                    <input type="text" class="form-input" name="tutor_ref" id="editUserTutorRef" list="listaTutores" placeholder="Buscar folio o nombre...">
                </div>
                <div class="form-group" id="editTutorTelRow" style="display: none;">
                    <label>Teléfono Celular</label>
                    <input type="text" class="form-input" name="telefono" id="editUserTelefono">
                </div>
                <div class="form-group">
                    <label>Correo electrónico</label>
                    <input type="email" class="form-input" name="correo" id="editUserCorreo" required>
                </div>
            </div>

            <div class="form-group" id="editTutorParentescoRow" style="display: none;">
                <label for="editUserParentesco">Parentesco</label>
                <select class="form-input" name="parentesco" id="editUserParentesco">
                    <option value="Padre/Tutor">Padre / Tutor</option>
                    <option value="Madre">Madre</option>
                    <option value="Padre">Padre</option>
                    <option value="Abuelo(a)">Abuelo(a)</option>
                    <option value="Hermano(a)">Hermano(a)</option>
                    <option value="Tutor Legal">Tutor Legal</option>
                </select>
            </div>

            <div id="editTutorHijosSection" style="display: none; flex-direction: column; gap: 8px; margin-top: 4px;">
                <div class="form-group">
                    <label>Estudiante(s) Vinculado(s) al Tutor</label>
                    <div class="input-with-btn">
                        <input type="text" class="form-input" id="editTutorVinculoInput" list="listaAlumnos" placeholder="Buscar otro hijo/estudiante para agregar..." onchange="agregarHijoChip('modal')">
                        <button type="button" class="btn-gen" onclick="agregarHijoChip('modal')">+ Agregar</button>
                    </div>
                </div>
                <div class="linked-students-box" id="modalTutorHijosBox"></div>
                <div id="modalTutorHijosHidden"></div>
            </div>

            <div class="form-group" style="margin-top: 8px; padding-top: 14px; border-top: 1px dashed var(--border);">
                <label for="editUserPassword">Restablecer Contraseña Temporal (Opcional)</label>
                <div class="input-with-btn">
                    <input type="text" class="form-input" name="nueva_password" id="editUserPassword" minlength="6" placeholder="Dejar vacío para conservar la contraseña actual">
                    <button type="button" class="btn-gen" onclick="generarPasswordTemporalEdit()">Generar</button>
                </div>
                <span class="input-hint">Si escribes o generas una contraseña, reemplazará la anterior y cerrará sesiones recordadas del usuario.</span>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-secondary" onclick="cerrarModalEditar()">Cancelar</button>
            <button type="submit" class="btn-primary">Guardar Cambios</button>
        </div>
    </form>
</div>

<script>
    const ALUMNOS_CATALOGO = <?= json_encode($alumnosLookup, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    let currentRoleFilter = <?= json_encode($tipoActivo) ?>;
    let hijosTutorAlta = [];
    let hijosTutorModal = [];

    function buscarAlumnoEnCatalogo(texto) {
        const limpio = texto.trim().toLowerCase();
        if (!limpio) return null;
        return ALUMNOS_CATALOGO.find((a) => a.label.toLowerCase() === limpio || a.label.toLowerCase().startsWith(limpio + ' -')) || null;
    }

    function agregarHijoChip(modo) {
        const inputId = modo === 'alta' ? 'tutVinculoAlumno' : 'editTutorVinculoInput';
        const input = document.getElementById(inputId);
        const encontrado = buscarAlumnoEnCatalogo(input.value);

        if (!encontrado) {
            if (input.value.trim() !== '') {
                alert('Selecciona un estudiante existente de la lista desplegable.');
            }
            return;
        }

        const lista = modo === 'alta' ? hijosTutorAlta : hijosTutorModal;
        if (!lista.some((item) => item.id === encontrado.id)) {
            lista.push(encontrado);
            renderizarHijosChips(modo);
        }
        input.value = '';
    }

    function eliminarHijoChip(modo, idx) {
        const lista = modo === 'alta' ? hijosTutorAlta : hijosTutorModal;
        lista.splice(idx, 1);
        renderizarHijosChips(modo);
    }

    function renderizarHijosChips(modo) {
        const boxId    = modo === 'alta' ? 'altaTutorHijosBox' : 'modalTutorHijosBox';
        const hiddenId = modo === 'alta' ? 'altaTutorHijosHidden' : 'modalTutorHijosHidden';
        const box      = document.getElementById(boxId);
        const hidden   = document.getElementById(hiddenId);
        const lista    = modo === 'alta' ? hijosTutorAlta : hijosTutorModal;

        box.innerHTML = '';
        hidden.innerHTML = '';

        if (lista.length === 0) {
            box.innerHTML = '<span class="empty-chips-hint">Selecciona uno o varios estudiantes en el buscador para vincularlos a este tutor.</span>';
            return;
        }

        lista.forEach((est, i) => {
            const chip = document.createElement('span');
            chip.className = 'student-chip';
            chip.textContent = est.label + ' ';

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.title = 'Quitar estudiante';
            btn.textContent = '×';
            btn.addEventListener('click', () => eliminarHijoChip(modo, i));
            chip.appendChild(btn);
            box.appendChild(chip);

            const inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = 'hijos_ids[]';
            inp.value = String(est.id);
            hidden.appendChild(inp);
        });
    }

    function validarFormTutorAlta() {
        const pendiente = document.getElementById('tutVinculoAlumno').value.trim();
        if (pendiente) {
            agregarHijoChip('alta');
        }
        if (hijosTutorAlta.length === 0) {
            alert('Vincula al menos un estudiante existente para registrar al tutor.');
            return false;
        }
        return true;
    }

    function validarFormEditarModal() {
        const rol = document.getElementById('editRolTipoDb').value;
        if (rol === 'tutor') {
            const pendiente = document.getElementById('editTutorVinculoInput').value.trim();
            if (pendiente) {
                agregarHijoChip('modal');
            }
            if (hijosTutorModal.length === 0) {
                alert('El tutor debe tener al menos un estudiante vinculado.');
                return false;
            }
        }
        return true;
    }

    function limpiarFormTutor() {
        document.getElementById('form-individual-tutor').reset();
        hijosTutorAlta = [];
        renderizarHijosChips('alta');
    }

    function switchRoleTab(role) {
        currentRoleFilter = role;

        const titulos = {
            alumno: 'Alumnos Registrados',
            docente: 'Docentes Registrados',
            tutor: 'Tutores Registrados',
        };
        document.getElementById('tituloTablaUsuarios').textContent = titulos[role] || 'Usuarios Registrados';
        document.getElementById('bulkTipoActual').value = role;
        document.getElementById('btnExportExcel').href = '/directivo/usuarios/exportar?tipo=' + encodeURIComponent(role);
        document.getElementById('btnExportPdf').href = '/directivo/usuarios/exportar-pdf?tipo=' + encodeURIComponent(role);

        ['alumno', 'tutor', 'docente'].forEach((r) => {
            const cap = r.charAt(0).toUpperCase() + r.slice(1);
            document.getElementById('tabBtn' + cap).classList.toggle('active', r === role);
            document.getElementById('cardForm' + cap).classList.toggle('active', r === role);
        });

        const table = document.getElementById('tablaUsuarios');
        table.classList.remove('view-alumno', 'view-docente', 'view-tutor');
        table.classList.add('view-' + role);

        const thId      = document.getElementById('th-id');
        const thLink    = document.getElementById('th-link');
        const filterCar = document.getElementById('filterCareerTable');
        const filterSem = document.getElementById('filterSemesterTable');

        if (role === 'docente') {
            thId.textContent = 'Clave de Empleado';
            filterCar.style.display = 'none';
            filterSem.style.display = 'none';
        } else if (role === 'tutor') {
            thId.textContent = 'Folio Familiar';
            thLink.textContent = 'Alumno(s) Vinculado(s)';
            filterCar.style.display = 'none';
            filterSem.style.display = 'none';
        } else {
            thId.textContent = 'Matrícula';
            thLink.textContent = 'Tutor Vinculado';
            filterCar.style.display = '';
            filterSem.style.display = '';
        }

        const url = new URL(window.location.href);
        url.searchParams.set('tipo', role);
        window.history.replaceState({}, '', url.toString());

        filtrarTablaUsuarios();
    }

    function obtenerGradoPorSemestre(sem) {
        const n = parseInt(sem, 10) || 1;
        if (n <= 2) return '1° Grado';
        if (n <= 4) return '2° Grado';
        return '3° Grado';
    }

    function sincronizarGradoYGrupoAlumno() {
        const sem = document.getElementById('alSemestre').value;
        document.getElementById('alGrado').value = obtenerGradoPorSemestre(sem);
        document.getElementById('alGrupo').placeholder = `Ej. ${sem}01, ${sem}02`;
    }

    function sincronizarGradoEditarModal() {
        const sem = document.getElementById('editUserSemestre').value;
        document.getElementById('editUserGrado').value = obtenerGradoPorSemestre(sem);
    }

    function generarIdentificador(inputId, prefix) {
        document.getElementById(inputId).value = prefix + Math.floor(1000 + Math.random() * 9000);
    }

    function toggleMassiveMode(role, mode) {
        document.getElementById('form-individual-' + role).style.display = mode === 'mas' ? 'none' : 'block';
        document.getElementById('form-masivo-' + role).style.display = mode === 'mas' ? 'block' : 'none';
        document.getElementById('btn-ind-' + role).classList.toggle('active', mode !== 'mas');
        document.getElementById('btn-mas-' + role).classList.toggle('active', mode === 'mas');
    }

    function mostrarNombreArchivo(input, labelId) {
        if (input.files && input.files.length > 0) {
            document.getElementById(labelId).textContent = 'Archivo seleccionado: ' + input.files[0].name;
        }
    }

    function abrirModalDetallesUsuario(btn) {
        const tr   = btn.closest('tr');
        const role = tr.getAttribute('data-role');

        document.getElementById('viewUserName').textContent  = tr.querySelector('.col-name').innerText;
        document.getElementById('viewUserRole').textContent  = role === 'tutor' ? 'Tutor Familiar' : (role === 'docente' ? 'Docente Académico' : 'Alumno Regular');
        document.getElementById('viewUserId').textContent    = tr.getAttribute('data-id');
        document.getElementById('viewUserEmail').textContent = tr.getAttribute('data-correo');

        const studentFields   = document.getElementById('viewStudentFields');
        const tutorPhoneField = document.getElementById('viewTutorPhoneField');
        const linkContainer   = document.getElementById('viewLinkContainer');

        if (role === 'alumno') {
            studentFields.style.display = 'grid';
            tutorPhoneField.style.display = 'none';
            document.getElementById('viewUserCareer').textContent   = tr.getAttribute('data-career');
            document.getElementById('viewUserLocation').textContent = `${tr.getAttribute('data-grado')} | ${tr.getAttribute('data-semester')}° Semestre | Grupo ${tr.getAttribute('data-grupo')}`;
            document.getElementById('viewUserCurp').textContent     = tr.getAttribute('data-curp') || 'No registrada';
            linkContainer.style.display = 'block';
            document.getElementById('viewLinkLabel').textContent = 'Tutor Vinculado';
            document.getElementById('viewUserLink').textContent  = tr.querySelector('.col-link').innerText;
        } else if (role === 'tutor') {
            studentFields.style.display = 'none';
            tutorPhoneField.style.display = 'grid';
            document.getElementById('viewUserPhone').textContent      = tr.getAttribute('data-telefono') || 'No registrado';
            document.getElementById('viewUserParentesco').textContent = tr.getAttribute('data-parentesco') || 'Padre/Tutor';
            linkContainer.style.display = 'block';
            document.getElementById('viewLinkLabel').textContent = 'Alumno(s) Vinculado(s)';
            document.getElementById('viewUserLink').innerHTML    = tr.querySelector('.col-link').innerHTML;
        } else {
            studentFields.style.display = 'none';
            tutorPhoneField.style.display = 'none';
            linkContainer.style.display = 'none';
        }

        document.getElementById('viewUserModal').classList.add('active');
    }

    function cerrarModalDetallesUsuario() {
        document.getElementById('viewUserModal').classList.remove('active');
    }

    function abrirModalEditar(btn, role) {
        const tr = btn.closest('tr');

        document.getElementById('editUsuarioIdDb').value  = tr.getAttribute('data-uid');
        document.getElementById('editRolTipoDb').value    = role;
        document.getElementById('editUserId').value       = tr.getAttribute('data-id');
        document.getElementById('editUserName').value     = tr.querySelector('.col-name').innerText.trim();
        document.getElementById('editUserCorreo').value   = tr.getAttribute('data-correo');
        document.getElementById('editUserPassword').value = '';

        const carreraContainer   = document.getElementById('editCarreraContainer');
        const alumnoFields       = document.getElementById('editAlumnoFields');
        const tutorAlumnoRow     = document.getElementById('editTutorAlumnoRow');
        const tutorTelRow        = document.getElementById('editTutorTelRow');
        const tutorParentescoRow = document.getElementById('editTutorParentescoRow');
        const tutorHijosSection  = document.getElementById('editTutorHijosSection');

        if (role === 'alumno') {
            carreraContainer.style.display   = 'flex';
            alumnoFields.style.display       = 'block';
            tutorAlumnoRow.style.display     = 'flex';
            tutorTelRow.style.display        = 'none';
            tutorParentescoRow.style.display = 'none';
            tutorHijosSection.style.display  = 'none';

            document.getElementById('editUserCarrera').value  = tr.getAttribute('data-career-id');
            document.getElementById('editUserSemestre').value = tr.getAttribute('data-semester');
            document.getElementById('editUserGrado').value    = tr.getAttribute('data-grado');
            document.getElementById('editUserGrupo').value    = tr.getAttribute('data-grupo');
            document.getElementById('editUserCurp').value     = tr.getAttribute('data-curp') || '';
            document.getElementById('editUserTutorRef').value = tr.getAttribute('data-tutor-ref') || '';
        } else if (role === 'tutor') {
            carreraContainer.style.display   = 'none';
            alumnoFields.style.display       = 'none';
            tutorAlumnoRow.style.display     = 'none';
            tutorTelRow.style.display        = 'flex';
            tutorParentescoRow.style.display = 'flex';
            tutorHijosSection.style.display  = 'flex';

            document.getElementById('editUserTelefono').value   = tr.getAttribute('data-telefono') || '';
            document.getElementById('editUserParentesco').value = tr.getAttribute('data-parentesco') || 'Padre/Tutor';
            try {
                hijosTutorModal = JSON.parse(tr.getAttribute('data-hijos-json') || '[]');
            } catch {
                hijosTutorModal = [];
            }
            renderizarHijosChips('modal');
        } else {
            carreraContainer.style.display   = 'none';
            alumnoFields.style.display       = 'none';
            tutorAlumnoRow.style.display     = 'none';
            tutorTelRow.style.display        = 'none';
            tutorParentescoRow.style.display = 'none';
            tutorHijosSection.style.display  = 'none';
        }

        document.getElementById('editUserModal').classList.add('active');
    }

    function generarPasswordTemporalEdit() {
        const num = Math.floor(1000 + Math.random() * 9000);
        document.getElementById('editUserPassword').value = 'Martinie' + num + '*';
    }

    function cerrarModalEditar() {
        document.getElementById('editUserModal').classList.remove('active');
    }

    function toggleSelectAll(source) {
        const visibleBoxes = document.querySelectorAll('#tablaUsuarios tbody tr:not([style*="display: none"]) .row-checkbox');
        visibleBoxes.forEach((cb) => { cb.checked = source.checked; });
        actualizarEstadoBulkBar();
    }

    function actualizarEstadoBulkBar() {
        const selectedBoxes = document.querySelectorAll('#tablaUsuarios tbody .row-checkbox:checked');
        const bulkBar = document.getElementById('bulkActionsBar');
        const hiddenContainer = document.getElementById('bulkHiddenInputs');

        document.getElementById('selectedCountText').textContent = selectedBoxes.length;
        bulkBar.style.display = selectedBoxes.length > 0 ? 'flex' : 'none';

        hiddenContainer.innerHTML = '';
        selectedBoxes.forEach((cb) => {
            const inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = 'usuario_ids[]';
            inp.value = cb.value;
            hiddenContainer.appendChild(inp);
        });

        if (selectedBoxes.length === 0) {
            document.getElementById('selectAllCheckbox').checked = false;
        }
    }

    function confirmarBajaMasiva() {
        const count = document.querySelectorAll('#tablaUsuarios tbody .row-checkbox:checked').length;
        if (count === 0) return false;
        return confirm(`Se aplicará baja lógica a ${count} usuario(s). ¿Deseas continuar?`);
    }

    const searchInput    = document.getElementById('searchUserTable');
    const careerFilter   = document.getElementById('filterCareerTable');
    const semesterFilter = document.getElementById('filterSemesterTable');

    function filtrarTablaUsuarios() {
        const query    = searchInput.value.toLowerCase().trim();
        const career   = careerFilter.value;
        const semester = semesterFilter.value;
        const rows     = document.querySelectorAll('#tablaUsuarios tbody tr');

        rows.forEach((row) => {
            const textName  = row.querySelector('.col-name').textContent.toLowerCase();
            const dataId    = (row.getAttribute('data-id') || '').toLowerCase();
            const linkText  = row.querySelector('.col-link') ? row.querySelector('.col-link').textContent.toLowerCase() : '';
            const rowRole   = row.getAttribute('data-role') || '';
            const rowCareer = row.getAttribute('data-career') || 'todos';
            const rowSem    = row.getAttribute('data-semester') || 'todos';
            const rowGroup  = (row.getAttribute('data-grupo') || '').toLowerCase();

            const matchesRole   = rowRole === currentRoleFilter;
            const matchesSearch = textName.includes(query) || dataId.includes(query) || rowGroup.includes(query) || linkText.includes(query);
            const matchesCareer = currentRoleFilter !== 'alumno' || career === 'todos' || rowCareer === career;
            const matchesSem    = currentRoleFilter !== 'alumno' || semester === 'todos' || rowSem === semester;

            row.style.display = (matchesRole && matchesSearch && matchesCareer && matchesSem) ? '' : 'none';
            if (row.style.display === 'none') {
                const cb = row.querySelector('.row-checkbox');
                if (cb) cb.checked = false;
            }
        });

        document.getElementById('selectAllCheckbox').checked = false;
        actualizarEstadoBulkBar();
    }

    searchInput.addEventListener('input', filtrarTablaUsuarios);
    careerFilter.addEventListener('change', filtrarTablaUsuarios);
    semesterFilter.addEventListener('change', filtrarTablaUsuarios);

    document.addEventListener('DOMContentLoaded', () => {
        switchRoleTab(currentRoleFilter);
        sincronizarGradoYGrupoAlumno();
    });
</script>