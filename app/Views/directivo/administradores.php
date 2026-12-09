<?php
declare(strict_types=1);

use App\Core\Security;
?>
<div class="content-pad" style="max-width: 1320px;">
    <div class="page-header">
        <div>
            <h3>Cuentas de Dirección y Coordinación Académica</h3>
            <p>
                Administra las cuentas con acceso al panel institucional.
                <?php if ($actorEsSuper): ?>
                    Tu sesión cuenta con privilegios de <strong>Super Administrador</strong> (cuenta protegida contra baja o eliminación).
                <?php else: ?>
                    Como Directivo puedes gestionar cuentas de Coordinación Académica; la creación y administración de otros Directivos es exclusiva del Super Administrador.
                <?php endif; ?>
            </p>
        </div>
    </div>

    <?php if (!empty($flashExito)): ?>
        <div class="flash-banner success" role="status"><span><?= Security::e($flashExito) ?></span></div>
    <?php endif; ?>

    <?php if (!empty($flashError)): ?>
        <div class="flash-banner error" role="alert"><span><?= Security::e($flashError) ?></span></div>
    <?php endif; ?>

    <div class="form-card active">
        <div class="form-card-header">
            <h4>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                Alta de Cuenta Administrativa
            </h4>
            <span class="role-pill docente">Acceso Restringido</span>
        </div>

        <div class="form-card-body">
            <form action="/directivo/administradores/crear" method="POST" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">

                <div class="form-grid-3">
                    <div class="form-group">
                        <label for="admRol">Nivel de Acceso <span class="req-star">*</span></label>
                        <select class="form-input" name="rol_clave" id="admRol" required>
                            <option value="coordinacion_academica">Coordinación Académica</option>
                            <?php if ($actorEsSuper): ?>
                                <option value="directivo">Directivo / Administrador</option>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="admNombre">Nombre(s) <span class="req-star">*</span></label>
                        <input type="text" class="form-input" name="nombre" id="admNombre" placeholder="Ej. Laura Elena" required>
                    </div>
                    <div class="form-group">
                        <label for="admApellidos">Apellidos <span class="req-star">*</span></label>
                        <input type="text" class="form-input" name="apellidos" id="admApellidos" placeholder="Ej. Morales Torres" required>
                    </div>
                </div>

                <div class="form-grid-3">
                    <div class="form-group">
                        <label for="admUsername">Nombre de Usuario (Login) <span class="req-star">*</span></label>
                        <input type="text" class="form-input" name="username" id="admUsername" pattern="[A-Za-z0-9._-]{3,50}" placeholder="Ej. coord_academica" required>
                        <span class="input-hint">3 a 50 caracteres sin espacios (letras, números, punto o guion).</span>
                    </div>
                    <div class="form-group">
                        <label for="admCorreo">Correo Electrónico <span class="req-star">*</span></label>
                        <input type="email" class="form-input" name="correo" id="admCorreo" placeholder="coordinacion@colegiomartinie.edu.mx" required>
                    </div>
                    <div class="form-group">
                        <label for="admPass">Contraseña Temporal <span class="req-star">*</span></label>
                        <div class="input-with-btn">
                            <input type="text" class="form-input" name="password" id="admPass" minlength="8" placeholder="Mín. 8 caracteres (letras y números)" required>
                            <button type="button" class="btn-gen" onclick="generarPwdAdmin('admPass')">Generar</button>
                        </div>
                        <span class="input-hint">El sistema exigirá cambiarla en el primer inicio de sesión.</span>
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 12px; margin-top: 18px;">
                    <button type="reset" class="btn-secondary">Limpiar</button>
                    <button type="submit" class="btn-primary">Crear Cuenta Administrativa</button>
                </div>
            </form>
        </div>
    </div>

    <div class="table-card">
        <div class="table-toolbar" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
            <h4>Personal Directivo y Coordinación Registrado (<?= count($cuentas) ?>)</h4>
            <div class="export-group">
                <a href="/directivo/administradores/exportar" class="btn-export excel">Excel</a>
                <a href="/directivo/administradores/exportar-pdf" target="_blank" class="btn-export pdf">PDF</a>
            </div>
        </div>

        <div style="overflow-x: auto;">
            <table class="classes-table">
                <thead>
                    <tr>
                        <th>Usuario</th>
                        <th>Nombre Completo</th>
                        <th>Correo Electrónico</th>
                        <th>Nivel de Acceso</th>
                        <th>Último Acceso</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cuentas as $c): ?>
                        <?php
                        $cid        = (int)$c['id'];
                        $esSuper    = (int)$c['es_super_admin'] === 1;
                        $esDirectiv = $c['rol_clave'] === 'directivo';
                        $activo     = (int)$c['activo'] === 1;
                        $esPropia   = $cid === (int)$actorId;

                        $puedeEditar = $esSuper
                            ? $esPropia
                            : ($esDirectiv ? ($actorEsSuper || $esPropia) : true);

                        $puedeEstado = !$esSuper && !$esPropia && (!$esDirectiv || $actorEsSuper);
                        ?>
                        <tr class="<?= $activo ? '' : 'row-baja' ?>"
                            data-id="<?= $cid ?>"
                            data-nombre="<?= Security::e($c['nombre']) ?>"
                            data-apellidos="<?= Security::e($c['apellidos']) ?>"
                            data-username="<?= Security::e($c['username'] ?? '') ?>"
                            data-correo="<?= Security::e($c['correo']) ?>"
                            data-rol="<?= Security::e($c['rol_clave']) ?>"
                            data-super="<?= $esSuper ? '1' : '0' ?>">
                            <td style="font-weight: 700;"><?= Security::e($c['username'] ?: '—') ?></td>
                            <td style="font-weight: 600;">
                                <?= Security::e(trim($c['nombre'] . ' ' . $c['apellidos'])) ?>
                                <?php if ($esPropia): ?>
                                    <span class="grade-pill" style="margin-left: 6px; font-size: 10.5px;">Tu cuenta</span>
                                <?php endif; ?>
                            </td>
                            <td><?= Security::e($c['correo']) ?></td>
                            <td>
                                <?php if ($esSuper): ?>
                                    <span class="status-pill activo" style="background: var(--blue-light); color: var(--blue-text);">Super Administrador</span>
                                <?php elseif ($esDirectiv): ?>
                                    <span class="grade-pill">Directivo</span>
                                <?php else: ?>
                                    <span class="grade-pill" style="background: rgba(124, 58, 237, 0.12); color: var(--purple);">Coordinación Académica</span>
                                <?php endif; ?>
                            </td>
                            <td style="font-size: 12.5px; color: var(--text-muted);">
                                <?= !empty($c['ultimo_acceso']) ? Security::e(substr((string)$c['ultimo_acceso'], 0, 16)) : 'Sin acceso' ?>
                            </td>
                            <td>
                                <span class="status-pill <?= $activo ? 'activo' : 'baja' ?>"><?= $activo ? 'Activo' : 'Baja' ?></span>
                            </td>
                            <td>
                                <div class="table-actions">
                                    <?php if ($puedeEditar): ?>
                                        <button type="button" class="btn-table-action edit" onclick="abrirModalEditarAdmin(this)" title="Editar cuenta">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                        </button>
                                    <?php endif; ?>

                                    <?php if ($puedeEstado): ?>
                                        <form action="/directivo/administradores/estado" method="POST" style="margin: 0;">
                                            <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
                                            <input type="hidden" name="usuario_id" value="<?= $cid ?>">
                                            <button type="submit" class="btn-table-action <?= $activo ? 'baja' : 'reactivar' ?>" title="<?= $activo ? 'Desactivar cuenta' : 'Reactivar cuenta' ?>">
                                                <?php if ($activo): ?>
                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
                                                <?php else: ?>
                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                                <?php endif; ?>
                                            </button>
                                        </form>
                                    <?php elseif ($esSuper): ?>
                                        <span style="font-size: 11.5px; color: var(--text-muted); font-weight: 600;">Protegida</span>
                                    <?php elseif (!$puedeEditar): ?>
                                        <span style="font-size: 11.5px; color: var(--text-muted);">Solo lectura</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal-overlay" id="editAdminModal">
    <form class="modal-card" action="/directivo/administradores/editar" method="POST" autocomplete="off">
        <input type="hidden" name="csrf_token" value="<?= Security::e($csrf_token) ?>">
        <input type="hidden" name="usuario_id" id="editAdmId">

        <div class="modal-header">
            <h4>Editar Cuenta Administrativa</h4>
            <button type="button" class="icon-btn" onclick="cerrarModalEditarAdmin()">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            </button>
        </div>

        <div class="modal-body">
            <div class="form-grid-2">
                <div class="form-group">
                    <label for="editAdmNombre">Nombre(s)</label>
                    <input type="text" class="form-input" name="nombre" id="editAdmNombre" required>
                </div>
                <div class="form-group">
                    <label for="editAdmApellidos">Apellidos</label>
                    <input type="text" class="form-input" name="apellidos" id="editAdmApellidos" required>
                </div>
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label for="editAdmUsername">Nombre de Usuario</label>
                    <input type="text" class="form-input" name="username" id="editAdmUsername" pattern="[A-Za-z0-9._-]{3,50}" required>
                </div>
                <div class="form-group">
                    <label for="editAdmCorreo">Correo Electrónico</label>
                    <input type="email" class="form-input" name="correo" id="editAdmCorreo" required>
                </div>
            </div>

            <div class="form-group" id="editAdmRolWrap">
                <label for="editAdmRol">Nivel de Acceso</label>
                <select class="form-input" name="rol_clave" id="editAdmRol">
                    <option value="coordinacion_academica">Coordinación Académica</option>
                    <?php if ($actorEsSuper): ?>
                        <option value="directivo">Directivo / Administrador</option>
                    <?php endif; ?>
                </select>
            </div>

            <div class="form-group" id="editAdmPwdWrap" style="margin-top: 8px; padding-top: 14px; border-top: 1px dashed var(--border);">
                <label for="editAdmPass">Restablecer Contraseña Temporal (Opcional)</label>
                <div class="input-with-btn">
                    <input type="text" class="form-input" name="nueva_password" id="editAdmPass" minlength="8" placeholder="Dejar vacío para conservar la contraseña actual">
                    <button type="button" class="btn-gen" onclick="generarPwdAdmin('editAdmPass')">Generar</button>
                </div>
                <span class="input-hint">Al cambiarla se cierran sesiones recordadas y se exige cambio al siguiente acceso.</span>
            </div>
        </div>

        <div class="modal-footer">
            <button type="button" class="btn-secondary" onclick="cerrarModalEditarAdmin()">Cancelar</button>
            <button type="submit" class="btn-primary">Guardar Cambios</button>
        </div>
    </form>
</div>

<script>
    const ACTOR_ES_SUPER = <?= $actorEsSuper ? 'true' : 'false' ?>;

    function generarPwdAdmin(inputId) {
        const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';
        let pwd = 'Adm';
        for (let i = 0; i < 6; i++) {
            pwd += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        document.getElementById(inputId).value = pwd + '9*';
    }

    function abrirModalEditarAdmin(btn) {
        const tr      = btn.closest('tr');
        const esSuper = tr.getAttribute('data-super') === '1';

        document.getElementById('editAdmId').value        = tr.getAttribute('data-id') || '';
        document.getElementById('editAdmNombre').value    = tr.getAttribute('data-nombre') || '';
        document.getElementById('editAdmApellidos').value = tr.getAttribute('data-apellidos') || '';
        document.getElementById('editAdmUsername').value  = tr.getAttribute('data-username') || '';
        document.getElementById('editAdmCorreo').value    = tr.getAttribute('data-correo') || '';
        document.getElementById('editAdmPass').value      = '';

        const rolSel  = document.getElementById('editAdmRol');
        const rolWrap = document.getElementById('editAdmRolWrap');
        const pwdWrap = document.getElementById('editAdmPwdWrap');

        if (esSuper) {
            rolWrap.style.display = 'none';
            pwdWrap.style.display = 'none';
        } else {
            rolWrap.style.display = ACTOR_ES_SUPER ? 'flex' : 'none';
            pwdWrap.style.display = 'flex';
            rolSel.value = tr.getAttribute('data-rol') || 'coordinacion_academica';
        }

        document.getElementById('editAdminModal').classList.add('active');
    }

    function cerrarModalEditarAdmin() {
        document.getElementById('editAdminModal').classList.remove('active');
    }
</script>