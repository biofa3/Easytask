document.addEventListener("DOMContentLoaded", () => {
  const app = document.getElementById("tasks-app");
  if (!app) return;

  const csrfToken = app.dataset.csrfToken;
  const currentView = app.dataset.view || "list";

  // État courant des filtres
  const state = {
    status: app.dataset.currentStatus || "",
    search: app.dataset.currentSearch || "",
    sort: app.dataset.currentSort || "due_date",
  };

  // --- 1. SÉCURITÉ : Échappement HTML contre les failles XSS côté client ---
  function escapeHtml(value) {
    if (value === null || value === undefined) return "";
    return String(value)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;")
      .replace(/'/g, "&#039;");
  }

  function formatDateFr(dateStr) {
    if (!dateStr) return "";
    const parts = dateStr.split("-");
    return parts.length === 3 ? `${parts[2]}/${parts[1]}/${parts[0]}` : dateStr;
  }

  function getStatusBadgeClass(status) {
    if (status === "en cours") return "badge-status-progress";
    if (status === "terminée") return "badge-status-done";
    return "badge-status-todo";
  }

  function getPriorityBadgeClass(priority) {
    if (priority === "haute") return "badge-prio-haute";
    if (priority === "basse") return "badge-prio-basse";
    return "badge-prio-normale";
  }

  // --- 2. NOTIFICATION DYNAMIQUE (Toast / Alerte sans rechargement) ---
  function showNotification(message, type = "success") {
    const container = document.getElementById("ajax-alert-container");
    if (!container) return;

    container.innerHTML = `
            <div class="alert alert-${type} alert-dismissible fade show rounded-3 py-2 px-3 small" role="alert">
                <i class="bi bi-check-circle me-1"></i> ${escapeHtml(message)}
                <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert" aria-label="Fermer"></button>
            </div>
        `;

    setTimeout(() => {
      const alertEl = container.querySelector(".alert");
      if (alertEl) alertEl.remove();
    }, 3000);
  }

  // --- 3. MISE À JOUR EN TEMPS RÉEL DES COMPTEURS & BARRE DE PROGRESSION ---
  function updateStatsUI(stats) {
    if (!stats) return;

    const setText = (id, val) => {
      const el = document.getElementById(id);
      if (el) el.textContent = val;
    };

    setText("stat-total", stats.total);
    setText("stat-todo", stats["à faire"]);
    setText("stat-in-progress", stats["en cours"]);
    setText("stat-done", stats["terminée"]);
    setText("stat-percent", `${stats.percent} % terminé`);
    setText(
      "header-stats-summary",
      `${stats.total} tâche(s) au total, ${stats["terminée"]} terminée(s)`,
    );

    const progressBar = document.getElementById("stat-progress-bar");
    if (progressBar) {
      progressBar.style.width = `${stats.percent}%`;
    }

    // Compteurs des onglets de filtre
    setText("tab-count-all", `Toutes (${stats.total})`);
    setText("tab-count-todo", `À faire (${stats["à faire"]})`);
    setText("tab-count-progress", `En cours (${stats["en cours"]})`);
    setText("tab-count-done", `Terminée (${stats["terminée"]})`);
  }

  // --- 4. RENDU DYNAMIQUE DE LA VUE LISTE ---
  function renderListView(tasks) {
    const container = document.getElementById("tasks-list-container");
    if (!container) return;

    if (!tasks || tasks.length === 0) {
      container.innerHTML = `
                <div class="card-et p-5 text-center">
                    <i class="bi bi-clipboard-check fs-1 text-muted"></i>
                    <h2 class="h5 mt-3">Aucune tâche trouvée</h2>
                    <p class="text-muted small mb-3">Créez votre première tâche ou modifiez vos filtres de recherche.</p>
                    <a href="index.php?action=task_create" class="btn btn-et-primary btn-sm rounded-3">
                        <i class="bi bi-plus-lg me-1"></i> Ajouter une tâche
                    </a>
                </div>
            `;
      return;
    }

    const rowsHtml = tasks
      .map((t) => {
        const isDone = t.status === "terminée";
        const priorityLabel = t.priority
          ? t.priority.charAt(0).toUpperCase() + t.priority.slice(1)
          : "Normale";
        const dueDateHtml = t.due_date
          ? `<i class="bi bi-calendar3 me-1"></i>${escapeHtml(formatDateFr(t.due_date))}`
          : "<span>—</span>";

        return `
                <tr>
                    <td class="ps-4 py-3">
                        <div class="fw-semibold ${isDone ? "task-done-title" : ""}">${escapeHtml(t.title)}</div>
                        ${t.description ? `<div class="text-muted small text-truncate" style="max-width: 380px;">${escapeHtml(t.description)}</div>` : ""}
                    </td>
                    <td>
                        <span class="badge rounded-pill px-3 py-2 fw-medium ${getPriorityBadgeClass(t.priority)}">
                            ${escapeHtml(priorityLabel)}
                        </span>
                    </td>
                    <td>
                        <select aria-label="Changer le statut"
                                data-task-id="${Number(t.id)}"
                                class="form-select form-select-sm rounded-pill border-0 fw-medium js-status-select ${getStatusBadgeClass(t.status)}"
                                style="width: auto; cursor: pointer;">
                            <option value="à faire" ${t.status === "à faire" ? "selected" : ""}>à faire</option>
                            <option value="en cours" ${t.status === "en cours" ? "selected" : ""}>en cours</option>
                            <option value="terminée" ${t.status === "terminée" ? "selected" : ""}>terminée</option>
                        </select>
                    </td>
                    <td class="small text-muted">${dueDateHtml}</td>
                    <td class="text-end pe-4">
                        <div class="btn-group btn-group-sm">
                            <a href="index.php?action=task_edit&id=${Number(t.id)}" class="btn btn-outline-secondary" title="Modifier">
                                <i class="bi bi-pencil"></i> Modifier
                            </a>
                            <button type="button"
                                    class="btn btn-outline-danger"
                                    title="Supprimer"
                                    data-bs-toggle="modal"
                                    data-bs-target="#deleteTaskModal"
                                    data-task-id="${Number(t.id)}"
                                    data-task-title="${escapeHtml(t.title)}">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `;
      })
      .join("");

    container.innerHTML = `
            <div class="card-et overflow-hidden">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-uppercase text-muted">
                            <tr>
                                <th class="ps-4">Tâche</th>
                                <th>Priorité</th>
                                <th>Statut rapide</th>
                                <th>Échéance</th>
                                <th class="text-end pe-4">Actions</th>
                            </tr>
                        </thead>
                        <tbody>${rowsHtml}</tbody>
                    </table>
                </div>
            </div>
        `;
  }

  // --- 5. RENDU DYNAMIQUE DE LA VUE KANBAN (3 COLONNES) ---
  function renderKanbanView(tasks) {
    const columns = {
      "à faire": {
        listId: "kanban-list-todo",
        countId: "kanban-count-todo",
        items: [],
      },
      "en cours": {
        listId: "kanban-list-progress",
        countId: "kanban-count-progress",
        items: [],
      },
      terminée: {
        listId: "kanban-list-done",
        countId: "kanban-count-done",
        items: [],
      },
    };

    if (!document.getElementById("kanban-list-todo")) return;

    (tasks || []).forEach((t) => {
      const norm = String(t.status || "")
        .trim()
        .toLowerCase();
      const key = columns[norm] ? norm : "à faire";
      columns[key].items.push(t);
    });

    Object.entries(columns).forEach(([statusKey, col]) => {
      const countEl = document.getElementById(col.countId);
      if (countEl) countEl.textContent = col.items.length;

      const listEl = document.getElementById(col.listId);
      if (!listEl) return;

      if (col.items.length === 0) {
        listEl.innerHTML = `
                    <div class="text-center text-muted small py-5 border border-dashed rounded-3 bg-white bg-opacity-50">
                        Aucune tâche « ${escapeHtml(statusKey)} »
                    </div>
                `;
        return;
      }

      listEl.innerHTML = col.items
        .map((t) => {
          const isDone = t.status === "terminée";
          const priorityLabel = t.priority
            ? t.priority.charAt(0).toUpperCase() + t.priority.slice(1)
            : "Normale";
          const dueDateHtml = t.due_date
            ? `<i class="bi bi-calendar3 me-1"></i>${escapeHtml(formatDateFr(t.due_date))}`
            : "<span>Sans échéance</span>";

          return `
                    <div class="kanban-card p-3 shadow-xs"
                         draggable="true"
                         data-task-id="${Number(t.id)}"
                         data-task-status="${escapeHtml(t.status)}">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                            <div class="fw-semibold ${isDone ? "task-done-title" : ""}">${escapeHtml(t.title)}</div>
                            <span class="badge rounded-pill ${getPriorityBadgeClass(t.priority)}">${escapeHtml(priorityLabel)}</span>
                        </div>
                        ${t.description ? `<p class="text-muted small mb-2" style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">${escapeHtml(t.description)}</p>` : ""}
                        <div class="d-flex justify-content-between align-items-center pt-2 mt-2 border-top">
                            <div class="small text-muted">${dueDateHtml}</div>
                            <div class="d-flex align-items-center gap-1">
                                <select aria-label="Déplacer la tâche"
                                        data-task-id="${Number(t.id)}"
                                        class="form-select form-select-sm py-0 px-2 border-0 bg-light small js-status-select"
                                        style="width: auto;">
                                    <option value="à faire" ${t.status === "à faire" ? "selected" : ""}>à faire</option>
                                    <option value="en cours" ${t.status === "en cours" ? "selected" : ""}>en cours</option>
                                    <option value="terminée" ${t.status === "terminée" ? "selected" : ""}>terminée</option>
                                </select>
                                <a href="index.php?action=task_edit&id=${Number(t.id)}" class="btn btn-sm btn-link text-secondary p-1" title="Modifier">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <button type="button"
                                        class="btn btn-sm btn-link text-danger p-1"
                                        title="Supprimer"
                                        data-bs-toggle="modal"
                                        data-bs-target="#deleteTaskModal"
                                        data-task-id="${Number(t.id)}"
                                        data-task-title="${escapeHtml(t.title)}">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                `;
        })
        .join("");
    });

    bindKanbanCards();
  }

  // --- 6. APPELS ASYNCHRONES (FETCH + ASYNC / AWAIT) ---
  async function fetchFilteredTasks() {
    const params = new URLSearchParams({
      action: "api_tasks",
      sort: state.sort,
    });

    if (currentView === "list" && state.status !== "") {
      params.set("status", state.status);
    }
    if (state.search.trim() !== "") {
      params.set("search", state.search.trim());
    }

    try {
      const response = await fetch(`index.php?${params.toString()}`);
      const data = await response.json();

      if (data.success) {
        updateStatsUI(data.stats);
        if (currentView === "kanban") {
          renderKanbanView(data.tasks);
        } else {
          renderListView(data.tasks);
        }
      }
    } catch (err) {
      console.error("Erreur lors du filtrage asynchrone :", err);
    }
  }

  async function updateTaskStatusAsync(taskId, newStatus) {
    const formData = new FormData();
    formData.append("csrf_token", csrfToken);
    formData.append("id", taskId);
    formData.append("status", newStatus);
    if (currentView === "list" && state.status !== "") {
      formData.append("filter_status", state.status);
    }
    if (state.search.trim() !== "") {
      formData.append("search", state.search.trim());
    }
    formData.append("sort", state.sort);

    try {
      const response = await fetch("index.php?action=api_task_status", {
        method: "POST",
        body: formData,
      });
      const data = await response.json();

      if (data.success) {
        updateStatsUI(data.stats);
        if (currentView === "kanban") {
          renderKanbanView(data.tasks);
        } else {
          renderListView(data.tasks);
        }
        showNotification(data.message);
      }
    } catch (err) {
      console.error("Erreur lors de la mise à jour du statut :", err);
    }
  }

  async function deleteTaskAsync(taskId) {
    const formData = new FormData();
    formData.append("csrf_token", csrfToken);
    formData.append("id", taskId);
    if (currentView === "list" && state.status !== "") {
      formData.append("filter_status", state.status);
    }
    if (state.search.trim() !== "") {
      formData.append("search", state.search.trim());
    }
    formData.append("sort", state.sort);

    try {
      const response = await fetch("index.php?action=api_task_delete", {
        method: "POST",
        body: formData,
      });
      const data = await response.json();

      if (data.success) {
        updateStatsUI(data.stats);
        if (currentView === "kanban") {
          renderKanbanView(data.tasks);
        } else {
          renderListView(data.tasks);
        }
        showNotification(data.message, "warning");
      }
    } catch (err) {
      console.error("Erreur lors de la suppression :", err);
    }
  }

  // --- 7. ÉCOUTEURS D'ÉVÉNEMENTS (Recherche, Filtres, Tri, Statut, Modale, Drag & Drop) ---

  // Recherche en temps réel avec debounce (300 ms)
  const searchInput = document.getElementById("search-input");
  let searchTimer = null;
  if (searchInput) {
    searchInput.addEventListener("input", (e) => {
      clearTimeout(searchTimer);
      searchTimer = setTimeout(() => {
        state.search = e.target.value;
        fetchFilteredTasks();
      }, 300);
    });
  }

  // Onglets de filtre par statut (sans rechargement)
  document.querySelectorAll(".js-status-tab").forEach((tab) => {
    tab.addEventListener("click", (e) => {
      e.preventDefault();
      document.querySelectorAll(".js-status-tab").forEach((btn) => {
        btn.classList.remove("btn-dark");
        btn.classList.add("btn-outline-secondary");
      });
      tab.classList.remove("btn-outline-secondary");
      tab.classList.add("btn-dark");

      state.status = tab.dataset.status || "";
      fetchFilteredTasks();
    });
  });

  // Tri instantané
  const sortSelect = document.getElementById("sort-select");
  if (sortSelect) {
    sortSelect.addEventListener("change", (e) => {
      state.sort = e.target.value;
      fetchFilteredTasks();
    });
  }

  // Empêcher le rechargement si l'utilisateur appuie sur Entrée dans le formulaire de recherche
  const filterForm = document.getElementById("filter-form");
  if (filterForm) {
    filterForm.addEventListener("submit", (e) => {
      e.preventDefault();
      if (searchInput) state.search = searchInput.value;
      fetchFilteredTasks();
    });
  }

  // Changement rapide de statut par délégation d'événement (fonctionne aussi après re-rendu AJAX)
  app.addEventListener("change", (e) => {
    if (e.target.classList.contains("js-status-select")) {
      const taskId = e.target.dataset.taskId;
      const newStatus = e.target.value;
      updateTaskStatusAsync(taskId, newStatus);
    }
  });

  // Modale de confirmation + suppression asynchrone
  const deleteModal = document.getElementById("deleteTaskModal");
  const deleteForm = document.getElementById("deleteTaskForm");
  if (deleteModal) {
    deleteModal.addEventListener("show.bs.modal", (event) => {
      const button = event.relatedTarget;
      document.getElementById("deleteTaskId").value =
        button.getAttribute("data-task-id");
      document.getElementById("deleteTaskTitle").textContent =
        button.getAttribute("data-task-title");
    });
  }
  if (deleteForm) {
    deleteForm.addEventListener("submit", (e) => {
      e.preventDefault();
      const taskId = document.getElementById("deleteTaskId").value;
      const modalInstance = bootstrap.Modal.getInstance(deleteModal);
      if (modalInstance) modalInstance.hide();
      deleteTaskAsync(taskId);
    });
  }

  // Drag & Drop Kanban asynchrone
  let draggedTaskId = null;
  let draggedOriginStatus = null;

  function bindKanbanCards() {
    document.querySelectorAll(".kanban-card").forEach((card) => {
      card.addEventListener("dragstart", () => {
        draggedTaskId = card.dataset.taskId;
        draggedOriginStatus = card.dataset.taskStatus;
        card.classList.add("dragging");
      });

      card.addEventListener("dragend", () => {
        card.classList.remove("dragging");
      });
    });
  }

  document.querySelectorAll(".kanban-column").forEach((column) => {
    column.addEventListener("dragover", (e) => {
      e.preventDefault();
      column.classList.add("drag-over");
    });

    column.addEventListener("dragleave", () => {
      column.classList.remove("drag-over");
    });

    column.addEventListener("drop", (e) => {
      e.preventDefault();
      column.classList.remove("drag-over");

      const targetStatus = column.dataset.status;
      if (
        draggedTaskId &&
        targetStatus &&
        targetStatus !== draggedOriginStatus
      ) {
        updateTaskStatusAsync(draggedTaskId, targetStatus);
      }
    });
  });

  bindKanbanCards();
});
