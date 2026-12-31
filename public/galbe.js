/*
 * Galbe: optional tooltips, for mouse, touch and keyboard.
 *
 * Load it once, with a plain script tag or as a module. Everything it shows is
 * already in the data table of each chart.
 */
(() => {
  if (window.galbeLoaded) {
    return;
  }
  window.galbeLoaded = true;

  const CHARTS = '.galbe > svg';
  let active = null;

  // The server describes the plot in a "data-galbe" element: its kind and its four sides.
  function read(svg) {
    const zone = svg.querySelector('[data-galbe]');
    const table = svg.parentNode.querySelector('table');
    if (!zone || !table) {
      return null;
    }

    const [kind, ...sides] = zone.dataset.galbe.split(' ');
    const [left, top, right, bottom] = sides.map(Number);
    const marks = [...svg.querySelectorAll('[data-galbe-rows]')];
    const rows = table.tBodies[0].rows;

    return { svg, zone, table, kind, left, top, right, bottom, marks, rows, count: kind === 'donut' ? marks.length : rows.length };
  }

  // Item under the pointer, or -1.
  function locate(chart, event) {
    if (chart.kind === 'donut') {
      return chart.marks.indexOf(event.target);
    }
    const point = new DOMPoint(event.clientX, event.clientY).matrixTransform(chart.svg.getScreenCTM().inverse());
    const [value, start, end] = chart.kind === 'rows' ? [point.y, chart.top, chart.bottom] : [point.x, chart.left, chart.right];
    const index = Math.floor(((value - start) / (end - start)) * chart.count);

    return index >= 0 && index < chart.count ? index : -1;
  }

  function element(name, className, text) {
    const created = document.createElement(name);
    created.className = className;
    created.textContent = text;

    return created;
  }

  function fill(tooltip, chart, index) {
    const mark = chart.marks[index];
    const rows = mark ? mark.dataset.galbeRows.split(' ').map((row) => chart.rows[row]) : [chart.rows[index]];
    const grouped = rows.length > 1;
    const line = (name, value) => {
      const created = element('div', 'galbe-tooltip-line', '');
      created.append(element('span', '', name), ' ', element('strong', '', value));
      tooltip.append(created);
    };

    tooltip.append(element('div', 'galbe-tooltip-title', grouped ? mark.dataset.galbeName : rows[0].cells[0].textContent));
    for (const row of rows) {
      const [label, ...values] = [...row.cells].map((cell) => cell.textContent);
      if (grouped) {
        line(label, values.join(' · '));
      } else {
        values.forEach((value, column) => line(chart.table.tHead.rows[0].cells[column + 1].textContent, value));
      }
    }
  }

  // Marks the current item, behind the data: a guide on lines, a band on bars, a dot on donuts.
  function draw(chart, index) {
    const { kind, left, top, right, bottom } = chart;
    const cursor = document.createElementNS('http://www.w3.org/2000/svg', kind === 'donut' ? 'circle' : 'rect');
    const set = (attributes) => Object.entries(attributes).forEach(([name, value]) => cursor.setAttribute(name, value));
    const width = (right - left) / chart.count;
    const height = (bottom - top) / chart.count;

    if (kind === 'donut') {
      const mark = chart.marks[index];
      const { x, y } = mark.getPointAtLength(mark.getTotalLength() / 2);
      set({ cx: x, cy: y, r: 5 });
    } else if (kind === 'rows') {
      set({ x: left, y: top + index * height, width: right - left, height, 'fill-opacity': 0.15 });
    } else if (kind === 'line') {
      set({ x: left + (index + 0.5) * width - 0.5, y: top, width: 1, height: bottom - top });
    } else {
      set({ x: left + index * width, y: top, width, height: bottom - top, 'fill-opacity': 0.15 });
    }
    cursor.setAttribute('pointer-events', 'none');
    chart.zone.append(cursor);

    return cursor;
  }

  // Above the plot, so that it never hides the data. On rows, above the current one and on the right.
  function place(tooltip, chart, index) {
    const matrix = chart.svg.getScreenCTM();
    const figure = chart.svg.parentNode.getBoundingClientRect();
    const toScreen = (x, y) => new DOMPoint(x, y).matrixTransform(matrix);
    const isRow = chart.kind === 'rows';
    const height = (chart.bottom - chart.top) / chart.count;
    const [top, bottom] = isRow ? [chart.top + index * height, chart.top + (index + 1) * height] : [chart.top, chart.bottom];
    const middle = chart.kind === 'donut' ? (chart.left + chart.right) / 2 : chart.left + ((index + 0.5) * (chart.right - chart.left)) / chart.count;

    const above = toScreen(0, top).y - tooltip.offsetHeight - 4;
    const x = isRow ? figure.width : toScreen(middle, 0).x - figure.left - tooltip.offsetWidth / 2;
    tooltip.style.left = `${Math.max(0, Math.min(figure.width - tooltip.offsetWidth, x))}px`;
    tooltip.style.top = `${(above < 0 ? toScreen(0, bottom).y + 4 : above) - figure.top}px`;
  }

  function hide() {
    active?.tooltip.remove();
    active?.cursor.remove();
    active = null;
  }

  function show(chart, index) {
    if (active?.svg === chart.svg && active.index === index) {
      return;
    }
    hide();
    if (index < 0) {
      return;
    }

    const tooltip = element('div', 'galbe-tooltip', '');
    tooltip.setAttribute('role', 'status');
    chart.svg.parentNode.append(tooltip);
    fill(tooltip, chart, index);
    place(tooltip, chart, index);
    active = { svg: chart.svg, index, tooltip, cursor: draw(chart, index) };
  }

  function onPointer(event) {
    if (event.target.closest?.('.galbe-tooltip')) {
      return;
    }
    const svg = event.target.closest?.(CHARTS);
    const chart = svg && read(svg);
    if (chart) {
      show(chart, locate(chart, event));
    } else if (active && !active.svg.matches(':focus-visible')) {
      hide();
    }
  }

  function onKey(event) {
    if (event.key === 'Escape') {
      hide();
      return;
    }
    const svg = event.target;
    if (event.altKey || event.ctrlKey || event.metaKey || !svg.matches?.(CHARTS)) {
      return;
    }
    const chart = read(svg);
    if (!chart) {
      return;
    }

    const last = chart.count - 1;
    const current = active?.svg === svg ? active.index : -1;
    const next = {
      ArrowRight: current + 1,
      ArrowDown: current + 1,
      ArrowLeft: current < 0 ? last : current - 1,
      ArrowUp: current < 0 ? last : current - 1,
      Home: 0,
      End: last,
    }[event.key];
    if (next !== undefined) {
      event.preventDefault();
      show(chart, Math.max(0, Math.min(last, next)));
    }
  }

  // Without this script, a chart must not be a tab stop that does nothing.
  function prepare() {
    for (const svg of document.querySelectorAll(`${CHARTS}:not([tabindex])`)) {
      if (read(svg)) {
        svg.setAttribute('tabindex', '0');
        // The browser would show it over the tooltip; "aria-label" has the same text.
        svg.querySelector(':scope > title')?.remove();
      }
    }
    if (active && !active.svg.isConnected) {
      hide();
    }
  }

  document.addEventListener('pointermove', onPointer);
  document.addEventListener('pointerdown', onPointer);
  document.documentElement.addEventListener('pointerleave', (event) => event.pointerType === 'mouse' && hide());
  document.addEventListener('keydown', onKey);
  document.addEventListener('focusin', (event) => {
    if (event.target.matches?.(CHARTS) && event.target.matches(':focus-visible') && active?.svg !== event.target) {
      const chart = read(event.target);
      chart && show(chart, 0);
    }
  });
  document.addEventListener('focusout', (event) => active?.svg === event.target && hide());

  // Turbo keeps a copy of the page, then replaces or morphs it.
  document.addEventListener('turbo:before-cache', hide);
  document.addEventListener('turbo:morph', prepare);

  // Charts may arrive at any time: Turbo frames and streams, Live Components, fetch.
  new MutationObserver(prepare).observe(document.documentElement, { childList: true, subtree: true });
  prepare();
})();
