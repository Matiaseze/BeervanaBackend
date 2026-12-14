/* Interacciones compartidas: el HTML y el CSS de todos los modales usan la misma base. */
(() => {
    'use strict';
    const start = () => {
        if (!window.bootstrap) return;
        const modalElement = document.getElementById('modal-confirmacion');
        if (modalElement) {
            const dialog = bootstrap.Modal.getOrCreateInstance(modalElement);
            const accept = document.getElementById('confirmacion-aceptar');
            const bypass = new WeakSet();
            let pending = null;
            let confirmed = false;
            document.addEventListener('submit', event => {
                const form = event.target;
                if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-confirm-title')) return;
                if (bypass.has(form)) { bypass.delete(form); return; }
                event.preventDefault();
                if (pending) return;
                pending = { form, submitter: event.submitter, focus: event.submitter || document.activeElement };
                confirmed = false;
                document.getElementById('confirmacion-titulo').textContent = form.dataset.confirmTitle;
                document.getElementById('confirmacion-mensaje').textContent = form.dataset.confirmMessage || '';
                accept.textContent = form.dataset.confirmButton || 'Confirmar';
                accept.disabled = false;
                dialog.show();
            });
            modalElement.addEventListener('shown.bs.modal', () => modalElement.querySelector('[data-bs-dismiss]').focus());
            accept.addEventListener('click', () => {
                if (!pending || confirmed) return;
                confirmed = true;
                accept.disabled = true;
                dialog.hide();
            });
            modalElement.addEventListener('hidden.bs.modal', () => {
                const task = pending;
                pending = null;
                if (confirmed && task?.form.isConnected) {
                    bypass.add(task.form);
                    // Conserva validación HTML, _token, _method y el submitter original.
                    task.form.requestSubmit(task.submitter?.isConnected ? task.submitter : undefined);
                    bypass.delete(task.form);
                }
                if (task?.focus?.isConnected) task.focus.focus();
                confirmed = false;
            });
        }
        const userModal = document.getElementById('modal-accion-usuario');
        if (!userModal) return;
        const form = document.getElementById('form-accion-usuario');
        const confirm = document.getElementById('accion-usuario-confirmar');
        const method = document.getElementById('accion-usuario-metodo');
        const actions = {
            bloquear: { title: 'Bloquear usuario', button: 'Bloquear usuario', message: 'Se cerrarán sus sesiones y no podrá acceder al sistema. Podés desbloquearlo cuando quieras.' },
            desbloquear: { title: 'Desbloquear usuario', button: 'Desbloquear usuario', message: 'Volverá a poder iniciar sesión y operar con su cuenta.' },
            eliminar: { title: 'Eliminar usuario', button: 'Eliminar usuario', message: 'La cuenta desaparece del panel: no va a figurar ni entre los activos ni entre los bloqueados. Sus pedidos, facturas y cobros se conservan.' },
        };
        userModal.addEventListener('show.bs.modal', event => {
            const trigger = event.relatedTarget;
            const type = trigger?.dataset.userAction;
            const action = actions[type];
            const url = trigger?.dataset.actionUrl;
            if (!action || !url) { event.preventDefault(); return; }
            form.action = url;
            method.disabled = type !== 'eliminar';
            const name = trigger.dataset.userName || '';
            document.getElementById('modal-accion-titulo').textContent = action.title;
            document.getElementById('modal-accion-nombre').textContent = name;
            document.getElementById('modal-accion-email').textContent = trigger.dataset.userEmail || '';
            const role = document.getElementById('modal-accion-rol');
            role.textContent = trigger.dataset.userRole || '';
            role.hidden = !role.textContent;
            document.getElementById('modal-accion-iniciales').textContent = name.trim().split(/\s+/).slice(0, 2).map(part => Array.from(part)[0] || '').join('').toUpperCase();
            document.getElementById('modal-accion-mensaje').textContent = action.message;
            confirm.textContent = action.button;
            confirm.disabled = false;
        });
        userModal.addEventListener('shown.bs.modal', () => userModal.querySelector('.modal-footer [data-bs-dismiss]').focus());
        form.addEventListener('submit', event => {
            if (confirm.disabled) { event.preventDefault(); return; }
            confirm.disabled = true;
        });
        userModal.addEventListener('hidden.bs.modal', () => {
            form.removeAttribute('action');
            confirm.disabled = true;
            method.disabled = true;
        });
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
    else start();
})();
