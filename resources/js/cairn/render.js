import { compile } from '@r0kshan/cairn';

// Cairn diagnostic codes that are irrelevant to Mercator: nothing in the data model can fix
// them, so they are hidden rather than cluttering the UI.
//   W0540 - "system-to-system flow without protocol": application_flows has no protocol/format
//           column (see §3 of the spec), this warning would always be present.
//   W0510 - "isolated element": a service, module or database without any flow is a normal
//           state of the inventory, not a mistake in the diagram.
const IGNORED_DIAGNOSTIC_CODES = ['W0540', 'W0510'];

// The SVG produced by Cairn only has a `viewBox`, without explicit `width`/`height`: left alone,
// the browser stretches it to the full width of its container (artificially enlarged text). Its
// natural size is pinned instead, and the container (overflow: auto) scrolls when needed.
function pinSvgToNaturalSize(svgEl) {
    if (!svgEl || !svgEl.viewBox || !svgEl.viewBox.baseVal) {
        return;
    }

    const viewBox = svgEl.viewBox.baseVal;

    if (viewBox.width > 0 && viewBox.height > 0) {
        svgEl.setAttribute('width', viewBox.width);
        svgEl.setAttribute('height', viewBox.height);
        svgEl.style.maxWidth = 'none';
    }
}

function alertLine(className, message) {
    const div = document.createElement('div');
    div.className = 'alert ' + className + ' py-1 px-2 mb-1 small';
    div.textContent = message;

    return div;
}

export function renderDiagnostics(diagnostics, diagnosticsEl) {
    if (!diagnosticsEl) {
        return;
    }

    diagnosticsEl.replaceChildren();

    const relevant = (diagnostics || []).filter((d) => !IGNORED_DIAGNOSTIC_CODES.includes(d.code));
    const errors = relevant.filter((d) => d.severity === 'error');
    const warnings = relevant.filter((d) => d.severity === 'warning');

    errors.forEach((d) => diagnosticsEl.append(alertLine('alert-danger', d.message)));
    warnings.forEach((d) => diagnosticsEl.append(alertLine('alert-warning', d.message)));

    diagnosticsEl.classList.toggle('d-none', errors.length === 0 && warnings.length === 0);
}

export function renderError(message, diagnosticsEl) {
    if (!diagnosticsEl) {
        return;
    }

    diagnosticsEl.replaceChildren(alertLine('alert-danger', message));
    diagnosticsEl.classList.remove('d-none');
}

/**
 * Compiles a Cairn DSL and renders it into diagramEl (diagnostics into diagnosticsEl).
 * Returns the rendered <svg> element, or null when nothing could be drawn.
 */
export async function renderDsl(dsl, { diagramEl, diagnosticsEl }) {
    const result = await compile(dsl);

    diagramEl.replaceChildren();
    renderDiagnostics(result.diagnostics, diagnosticsEl);

    if (result.svg === null || result.svg === undefined) {
        return null;
    }

    diagramEl.innerHTML = result.svg;

    const svgEl = diagramEl.querySelector('svg');
    pinSvgToNaturalSize(svgEl);

    return svgEl;
}

function safeFilename(name) {
    const base = String(name || '')
        .normalize('NFKD')
        .replace(/[̀-ͯ]/g, '')
        .replace(/[^A-Za-z0-9._-]+/g, '_')
        .replace(/^[._]+|_+$/g, '')
        .slice(0, 100);

    return (base || 'cairn') + '.svg';
}

/**
 * Downloads the given <svg> element as a standalone .svg file named after the diagram.
 */
export function downloadSvg(svgEl, filename) {
    if (!svgEl) {
        return;
    }

    const clone = svgEl.cloneNode(true);

    if (!clone.getAttribute('xmlns')) {
        clone.setAttribute('xmlns', 'http://www.w3.org/2000/svg');
    }

    const source = '<?xml version="1.0" encoding="UTF-8"?>\n' + new XMLSerializer().serializeToString(clone);
    const url = URL.createObjectURL(new Blob([source], { type: 'image/svg+xml;charset=utf-8' }));

    const link = document.createElement('a');
    link.href = url;
    link.download = safeFilename(filename);
    document.body.append(link);
    link.click();
    link.remove();

    setTimeout(() => URL.revokeObjectURL(url), 0);
}

/**
 * Fetches the JSON payload of a saved diagram ({dsl, hidden} or {empty, hidden}).
 */
export async function fetchDsl(url) {
    const response = await fetch(url, {
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        },
    });

    if (!response.ok) {
        throw new Error('http_error');
    }

    return response.json();
}
