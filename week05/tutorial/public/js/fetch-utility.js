// Reads the CSRF token from <meta name="csrf-token"> in the layout
function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.content : "";
}

function isSameOrigin(url) {
    return new URL(url, window.location.href).origin === window.location.origin;
}

// Base function: adds our default headers and throws an Error for 4xx / 5xx responses
async function sendRequest(url, options = {}) {
    const headers = {};

    // Only our own Laravel app should receive these headers
    if (isSameOrigin(url)) {
        headers["X-Requested-With"] = "XMLHttpRequest";
        headers["X-CSRF-TOKEN"] = getCsrfToken();
    }

    const response = await fetch(url, {
        cache: "no-store",
        ...options,
        headers: { ...headers, ...options.headers },
    });

    if (!response.ok) {
        const error = new Error(
            "Request failed with status " + response.status,
        );
        error.status = response.status;

        try {
            error.data = await response.json(); // e.g. Laravel validation errors
        } catch {
            error.data = null; // the body was not JSON
        }

        throw error;
    }

    return response;
}

// GET (or any request) that returns HTML, e.g. a partial view
async function fetchHtml(url, options = {}) {
    const response = await sendRequest(url, {
        ...options,
        headers: { Accept: "text/html", ...options.headers },
    });
    return response.text();
}

// Request that returns JSON
async function fetchJson(url, options = {}) {
    const response = await sendRequest(url, {
        ...options,
        headers: { Accept: "application/json", ...options.headers },
    });
    return response.json();
}

// Sends an HTML <form> using fetch (works for create and edit forms)
function submitForm(form) {
    return fetchJson(form.getAttribute("action"), {
        method: "POST",
        body: new FormData(form), // includes _token and _method
    });
}

// Runs callback only after the user stops calling it for `delay` ms
function debounce(callback, delay = 400) {
    let timer;
    return (...args) => {
        clearTimeout(timer);
        timer = setTimeout(() => callback(...args), delay);
    };
}
