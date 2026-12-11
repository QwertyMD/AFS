const modal = document.getElementById("task-modal");
const modalTitle = modal.querySelector(".modal-header h2");
const modalBody = modal.querySelector(".modal-body");
const searchInput = document.getElementById("search");
const paginationContainer = document.getElementById("pagination-links");

let controller = null;
let timeoutId;
let currentPageUrl = null;

async function openDeleteModal(button) {
    const id = button.dataset.id;

    modalTitle.textContent = "Confirm Deletion?";
    modalBody.innerHTML = "<p>Loading...</p>";
    modal.classList.add("open");

    try {
        const response = await fetch(`/tasks/${id}/delete`);

        if (!response.ok) throw new Error("Could not load content");

        const deleteForm = await response.text();
        modalBody.innerHTML = deleteForm;
    } catch {
        modalBody.innerHTML = "<p>Failed to load content</p>";
    }
}

document.addEventListener("click", (e) => {
    if (e.target.closest(".modal-close, [data-modal-close]") || e.target === modal) {
        modal.classList.remove("open");
    }
});

async function confirmDelete(button) {
    const id = button.dataset.id;
    const form = document.getElementById("delete-confirmation");
    const token = form.querySelector('input[name="_token"]').value;
    button.disabled = true;
    button.textContent = "Deleting...";

    try {
        const response = await fetch(`/tasks/${id}`, {
            method: "DELETE",
            headers: {
                "X-CSRF-TOKEN": token,
                "X-Requested-With": "XMLHttpRequest",
                Accept: "application/json",
            },
        });

        if (!response.ok) {
            throw new Error(`Request failed with status ${response.status}`);
        }

        modal.classList.remove("open");
        await fetchTasks(currentPageUrl);
    } catch (error) {
        console.error(error);
        alert("Could not delete the task. Please try again.");
    } finally {
        button.disabled = false;
        button.textContent = "Yes, Delete";
    }
}

function escapeHtml(value) {
    const div = document.createElement("div");
    div.textContent = value ?? "";
    return div.innerHTML;
}

function formatStatus(status) {
    const text = (status || "").replaceAll("_", " ");
    return text.charAt(0).toUpperCase() + text.slice(1);
}

function formatDueDate(dueDate) {
    if (!dueDate) return "Not set";
    const parsed = new Date(dueDate);
    if (Number.isNaN(parsed.getTime())) return "Not set";
    return parsed.toLocaleDateString("en-US", {
        month: "short",
        day: "2-digit",
        year: "numeric",
    });
}

function renderTable(tasks) {
    const tbody = document.querySelector("table tbody");
    tbody.innerHTML = "";

    if (tasks.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="4">
                    <div class="empty-state">
                        <h3>No tasks found</h3>
                        <p>Try a different search term.</p>
                    </div>
                </td>
            </tr>
        `;
        return;
    }

    tbody.innerHTML = tasks
        .map(
            (task) => `
            <tr>
                <td>
                    <strong>${escapeHtml(task.title)}</strong>
                </td>
                <td>
                    <span class="badge badge-${escapeHtml(task.status)}">
                        ${escapeHtml(formatStatus(task.status))}
                    </span>
                </td>
                <td>
                    ${escapeHtml(formatDueDate(task.due_date))}
                </td>
                <td>
                    <div class="actions">
                        <a href="/tasks/${task.id}" class="btn btn-outline">View</a>
                        <a href="/tasks/${task.id}/edit" class="btn btn-secondary">Edit</a>
                        <button class="btn btn-danger" data-id="${task.id}" onclick="openDeleteModal(this)">
                            Delete
                        </button>
                    </div>
                </td>
            </tr>
        `
        )
        .join("");
}

async function fetchTasks(url = null) {
    if (controller) controller.abort();
    controller = new AbortController();

    const targetUrl = url
        ? url
        : `/tasks?${new URLSearchParams({ search: searchInput.value })}`;
    currentPageUrl = targetUrl;

    const options = {
        headers: {
            Accept: "application/json",
            "X-Requested-With": "XMLHttpRequest",
        },
        signal: controller.signal,
    };

    try {
        const response = await fetch(targetUrl, options);

        if (!response.ok) {
            throw new Error(`Server responded with: ${response.status}`);
        }

        const data = await response.json();
        renderTable(data.tasks);
        if (paginationContainer && typeof data.pagination === "string") {
            paginationContainer.innerHTML = data.pagination;
        }
    } catch (error) {
        if (error.name !== "AbortError") {
            console.error("Error occurred:", error);
        }
    }
}

if (searchInput) {
    searchInput.addEventListener("input", () => {
        clearTimeout(timeoutId);
        timeoutId = setTimeout(() => fetchTasks(), 300);
    });
}

if (paginationContainer) {
    paginationContainer.addEventListener("click", (e) => {
        const link = e.target.closest("a[href]");
        if (!link) return;
        e.preventDefault();
        fetchTasks(link.href);
    });
}
