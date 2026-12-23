"use strict";

import ApexCharts from 'apexcharts';
window.ApexCharts = ApexCharts;

const instancias = {
    barras: null,
    extra: null,
    pastel: null,
    dona: null,
};

function destruirTodo() {
    Object.keys(instancias).forEach((k) => {
        if (instancias[k]) {
            try { instancias[k].destroy(); } catch (_) {}
            instancias[k] = null;
        }
    });
    ['grafica-barras', 'grafica-barras-extra', 'grafica-pastel', 'grafica-dona'].forEach((id) => {
        const el = document.getElementById(id);
        if (el) el.classList.add('hidden');
    });
}

function montarBarras(id, key, datos) {
    const el = document.getElementById(id);
    if (!el || !datos?.series?.length) return;
    el.classList.remove('hidden');

    instancias[key] = new ApexCharts(el, {
        chart: { type: 'bar', width: '100%', height: 350, toolbar: { show: true } },
        plotOptions: { bar: { borderRadius: 4, horizontal: false } },
        series: [{ name: 'Cantidades', data: datos.series }],
        xaxis: { categories: datos.labels || [] },
        colors: [datos.color || '#7B1FA3'],
        title: { text: datos.graficos?.barras || '', align: 'center' },
    });
    instancias[key].render();
}

function montarPastel(datos) {
    const el = document.getElementById('grafica-pastel');
    if (!el || !datos?.series?.length) return;
    el.classList.remove('hidden');

    instancias.pastel = new ApexCharts(el, {
        chart: { type: 'pie', width: '100%', height: 350, toolbar: { show: true } },
        series: datos.series,
        labels: datos.labels || [],
        title: { text: datos.graficos?.pastel || '', align: 'center' },
        legend: { position: 'bottom' },
    });
    instancias.pastel.render();
}

window.renderizarAnalisisDatos = function (resultado) {
    destruirTodo();
    if (!resultado || typeof resultado !== 'object') return;

    requestAnimationFrame(() => {
        if (resultado.dosGraficos) {
            montarBarras('grafica-barras', 'barras', resultado.menos);
            montarBarras('grafica-barras-extra', 'extra', resultado.mas);
            return;
        }
        if (resultado.graficos?.barras) montarBarras('grafica-barras', 'barras', resultado);
        if (resultado.graficos?.pastel) montarPastel(resultado);
    });
};