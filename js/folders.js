(function () {
  'use strict';

  const explorer = document.getElementById('exploradorCarpetas');
  if (!explorer) return;

  const eventoId = explorer.dataset.eventoId;
  const grid = document.getElementById('carpetasGrid');
  const breadcrumb = document.getElementById('migasCarpetas');
  const photoHeading = document.getElementById('tituloFotosCarpeta');
  const emptyMessage = document.getElementById('contenedorVacio');
  const backButton = document.getElementById('btnVolverCarpeta');
  const createButton = document.getElementById('btnNuevaCarpeta');
  const uploadButton = explorer.querySelector('.btn-agregar-foto-evento');
  const uploadHint = document.getElementById('indicacionSubirCarpeta');
  const form = document.getElementById('formCarpeta');
  const nameInput = document.getElementById('nombreCarpeta');
  const nameLabel = document.getElementById('etiquetaNombreCarpeta');
  const saveFolderButton = document.getElementById('btnGuardarCarpeta');
  const cancelButton = document.getElementById('btnCancelarCarpeta');
  const message = document.getElementById('mensajeCarpetas');
  const csrfMeta = document.querySelector('meta[name="csrf-token"]');
  const csrfToken = csrfMeta ? csrfMeta.content : '';
  let currentFolderId = explorer.dataset.carpetaId || '';
  let breadcrumbs = [];
  let currentFolderIsValid = false;
  let editingFolderId = null;

  function updateUploadControls() {
    const canUpload = Boolean(currentFolderId && currentFolderIsValid);
    if (uploadButton) {
      uploadButton.hidden = !canUpload;
      uploadButton.disabled = !canUpload;
      uploadButton.dataset.subcarpetaId = canUpload ? currentFolderId : '';
    }
    if (uploadHint) {
      uploadHint.hidden = canUpload;
      uploadHint.textContent = currentFolderId
        ? 'No se pudo validar la carpeta. Vuelve a seleccionarla para subir fotos.'
        : 'Entra a una carpeta para subir fotos.';
    }
    if (photoHeading) {
      photoHeading.textContent = currentFolderId
        ? 'Fotos de esta carpeta'
        : 'Entra a una carpeta para ver sus fotos';
    }
    if (emptyMessage && !currentFolderId) {
      emptyMessage.textContent = 'Las fotografías están dentro de sus carpetas.';
    } else if (emptyMessage) {
      emptyMessage.textContent = 'Esta carpeta aún no tiene fotos.';
    }
  }

  function showMessage(text, isError) {
    if (!message) return;
    message.textContent = text;
    message.className = isError ? 'alerta alerta-error' : 'alerta alerta-exito';
    message.hidden = false;
  }

  function updateUrl(folderId) {
    const url = new URL(window.location.href);
    if (folderId) url.searchParams.set('carpeta_id', folderId);
    else url.searchParams.delete('carpeta_id');
    window.history.pushState({ carpetaId: folderId }, '', url);
  }

  function renderBreadcrumbs() {
    if (!breadcrumb) return;
    breadcrumb.replaceChildren();
    const levels = [{ id: '', nombre: 'Evento' }, ...breadcrumbs];
    levels.forEach((folder, index) => {
      if (index > 0) {
        const divider = document.createElement('span');
        divider.className = 'migas-separador';
        divider.setAttribute('aria-hidden', 'true');
        divider.textContent = '/';
        breadcrumb.appendChild(divider);
      }
      const current = index === levels.length - 1;
      if (current) {
        const label = document.createElement('span');
        label.setAttribute('aria-current', 'page');
        label.textContent = folder.nombre;
        breadcrumb.appendChild(label);
      } else {
        const link = document.createElement('button');
        link.type = 'button';
        link.textContent = folder.nombre;
        link.addEventListener('click', () => navigateTo(folder.id));
        breadcrumb.appendChild(link);
      }
    });
    if (backButton) backButton.hidden = !currentFolderId;
  }

  function renderFolders(folders) {
    if (!grid) return;
    grid.replaceChildren();
    folders.forEach((folder) => {
      const card = document.createElement('article');
      card.className = 'carpeta-card';

      const open = document.createElement('button');
      open.type = 'button';
      open.className = 'carpeta-abrir';
      open.setAttribute('aria-label', 'Abrir carpeta ' + folder.nombre);
      const icon = document.createElement('span');
      icon.className = 'carpeta-icono';
      icon.setAttribute('aria-hidden', 'true');
      icon.textContent = '📁';
      const name = document.createElement('strong');
      name.textContent = folder.nombre;
      const count = document.createElement('small');
      const photoCount = Number(folder.cantidad_fotos) || 0;
      const childCount = Number(folder.cantidad_carpetas) || 0;
      count.textContent = photoCount + ' fotos · ' + childCount + ' carpetas';
      open.append(icon, name, count);
      open.addEventListener('click', () => navigateTo(String(folder.id)));
      card.appendChild(open);

      if (createButton) {
        const actions = document.createElement('div');
        actions.className = 'carpeta-admin-acciones';
        const rename = document.createElement('button');
        rename.type = 'button';
        rename.className = 'btn btn--ghost';
        rename.textContent = 'Renombrar';
        rename.addEventListener('click', () => openFolderForm(folder));
        const remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'btn btn--ghost';
        remove.textContent = 'Eliminar';
        remove.addEventListener('click', () => deleteFolder(folder));
        actions.append(rename, remove);
        card.appendChild(actions);
      }
      grid.appendChild(card);
    });
  }

  async function loadFolder(folderId, changeUrl) {
    currentFolderId = folderId || '';
    if (changeUrl) updateUrl(currentFolderId);
    if (message) message.hidden = true;
    if (explorer) explorer.dataset.carpetaId = currentFolderId;
    currentFolderIsValid = false;
    updateUploadControls();

    try {
      const params = new URLSearchParams({ evento_id: eventoId, tree: '1' });
      if (currentFolderId) params.set('parent_id', currentFolderId);
      const response = await fetch('php/get_subcarpetas.php?' + params.toString(), {
        credentials: 'same-origin'
      });
      const result = await response.json();
      if (!response.ok || !result.exito || !Array.isArray(result.carpetas)) {
        throw new Error(result.mensaje || 'No se pudieron cargar las carpetas.');
      }
      breadcrumbs = result.migas || [];
      currentFolderIsValid = !currentFolderId || breadcrumbs.length > 0;
      renderBreadcrumbs();
      renderFolders(result.carpetas);
      updateUploadControls();
      if (typeof window.filtrarGaleriaPorSubcarpeta === 'function') {
        window.filtrarGaleriaPorSubcarpeta(currentFolderId);
      }
    } catch (error) {
      currentFolderIsValid = false;
      updateUploadControls();
      console.error('Error al cargar carpetas del evento:', error);
      showMessage(error.message || 'No se pudieron cargar las carpetas.', true);
    }
  }

  function navigateTo(folderId) {
    loadFolder(folderId, true);
  }

  async function sendFolderAction(url, data) {
    const response = await fetch(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      credentials: 'same-origin',
      body: JSON.stringify({ ...data, csrf_token: csrfToken })
    });
    const result = await response.json();
    if (!response.ok || !result.exito) {
      throw new Error(result.mensaje || 'No se pudo completar la acción.');
    }
    return result;
  }

  function openFolderForm(folder = null) {
    editingFolderId = folder ? String(folder.id) : null;
    form.hidden = false;
    nameInput.value = folder ? folder.nombre : '';
    nameLabel.textContent = editingFolderId ? 'Nuevo nombre de la carpeta' : 'Nombre de la carpeta';
    saveFolderButton.textContent = editingFolderId ? 'Guardar nombre' : 'Guardar';
    nameInput.focus();
  }

  async function deleteFolder(folder) {
    const photoCount = Number(folder.cantidad_fotos) || 0;
    const childCount = Number(folder.cantidad_carpetas) || 0;
    const content = photoCount || childCount
      ? 'Contiene ' + photoCount + ' fotos y ' + childCount + ' carpetas. Su contenido se moverá al nivel superior. ¿Eliminarla?'
      : '¿Eliminar la carpeta "' + folder.nombre + '"?';
    if (!window.confirm(content)) return;

    try {
      const result = await sendFolderAction('php/delete_subcarpeta.php', {
        id: folder.id,
        confirmar_contenido: photoCount > 0 || childCount > 0
      });
      showMessage(result.mensaje, false);
      await loadFolder(currentFolderId, false);
    } catch (error) {
      showMessage(error.message, true);
    }
  }

  if (backButton) {
    backButton.addEventListener('click', () => {
      const parentId = breadcrumbs.length > 1
        ? String(breadcrumbs[breadcrumbs.length - 2].id)
        : '';
      navigateTo(parentId);
    });
  }

  if (createButton && form && nameInput) {
    createButton.addEventListener('click', () => {
      openFolderForm();
    });
    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      const name = nameInput.value.trim();
      if (!name) {
        showMessage('Escribe un nombre para la carpeta.', true);
        nameInput.focus();
        return;
      }
      const submit = form.querySelector('button[type="submit"]');
      submit.disabled = true;
      try {
        const result = editingFolderId
          ? await sendFolderAction('php/rename_subcarpeta.php', {
            id: editingFolderId,
            nombre: name
          })
          : await sendFolderAction('php/create_subcarpeta.php', {
            evento_id: eventoId,
            parent_id: currentFolderId || null,
            nombre: name
          });
        form.hidden = true;
        editingFolderId = null;
        showMessage(result.mensaje, false);
        await loadFolder(currentFolderId, false);
      } catch (error) {
        showMessage(error.message, true);
      } finally {
        submit.disabled = false;
      }
    });
  }

  if (cancelButton && form) {
    cancelButton.addEventListener('click', () => {
      form.hidden = true;
      editingFolderId = null;
    });
  }

  window.addEventListener('popstate', () => {
    const folderId = new URLSearchParams(window.location.search).get('carpeta_id') || '';
    loadFolder(folderId, false);
  });

  loadFolder(currentFolderId, false);
})();
