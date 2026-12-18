"use strict";

import ApexCharts from 'apexcharts';
window.ApexCharts = ApexCharts;

let grafica = null;
let graficaExtra = null;
let graficaPastel = null;
let graficaDona = null;

function limpiarGraficas(){
    if (grafica) grafica.destroy(); grafica = null; 
    if (graficaExtra) graficaExtra.destroy(); graficaExtra = null; 
    if (graficaPastel) graficaPastel.destroy(); graficaPastel = null; 
    if (graficaDona) graficaDona.destroy(); graficaDona = null; 

    const contenedores = ['grafica-barras', 'grafica-pastel', 'grafica-dona', 'grafica-barras-extra'];
    contenedores.forEach((id) =>{
        const el = document.getElementById(id);
        if (!el) return;
        el.innerHTML = '';
        el.classList.add('hidden');
    });
}

function renderizarDatos(payload){
    const resultado = Array.isArray(payload) ? payload[0] : (payload?.datos ?? payload);
    limpiarGraficas();

    if (!resultado || Object.keys(resultado).length === 0){
        return;
    }

    if ('dosGraficos' in resultado){
        crearGraficaBarras(resultado.menos);
        crearGraficaBarrasExtra(resultado.mas);
    }else if (resultado.graficos){
        if ('barras' in resultado.graficos) crearGraficaBarras(resultado);
        if ('pastel' in resultado.graficos) generarGraficaPastel(resultado);
        if ('dona' in resultado.graficos) generarGraficaDona(resultado);
    }
}

function crearGraficaBarras(datos){
    const contenedor = document.getElementById('grafica-barras');
    contenedor.classList.remove('hidden');

    const opciones = {
        chart: {
            type: 'bar',
            width: '100%',
            height: 350,
            toolbar: { show: true },
        },
        plotOptions: {
            bar: {
                borderRadius: 4,
                horizontal: false,
            },
        },
        series: [{
            name: 'Cantidades',
            data: datos.series,
        }],
        xaxis: {
            categories: datos.labels,
        },
        colors: [datos.color || '#4A90E2'],
        title: {
            text: datos.graficos.barras,
            align: 'center',
        },
    };

    grafica = new ApexCharts(contenedor, opciones);
    grafica.render();
}

function crearGraficaBarrasExtra(datos){
    const contenedor = document.getElementById('grafica-barras-extra');
    contenedor.classList.remove('hidden');

    const opciones = {
        chart: {
            type: 'bar',
            width: '100%',
            height: 350,
            toolbar: { show: true },
        },
        plotOptions: {
            bar: {
                borderRadius: 4,
                horizontal: false,
            },
        },
        series: [{
            name: 'Cantidades',
            data: datos.series,
        }],
        xaxis: {
            categories: datos.labels,
        },
        colors: [datos.color || '#4A90E2'],
        title: {
            text: datos.graficos.barras,
            align: 'center',
        },
    };

    graficaExtra = new ApexCharts(contenedor, opciones);
    graficaExtra.render();
}

function generarGraficaPastel(datos){
    const contenedor = document.getElementById('grafica-pastel');
    contenedor.classList.remove('hidden');

    const opciones = {
        chart: {
            type: 'pie',
            width: '100%',
            height: 350,
            toolbar: { show: true },
        },
        series: datos.series,
        labels: datos.labels,
        responsive: [{
            breakpoint: 480,
            options: {
                chart: { width: 200 },
                legend: { position: 'bottom' },
            },
        }],
        title: {
            text: datos.graficos.pastel,
            align: 'center',
        },
        legend: {
            position: 'bottom',
        },
    };

    graficaPastel = new ApexCharts(contenedor, opciones);
    graficaPastel.render();
}

function generarGraficaDona(datos){
    const contenedor = document.getElementById('grafica-dona');
    contenedor.classList.remove('hidden');

    const opciones = {
        chart: {
            type: 'donut',
            width: '100%',
            height: 350,
            toolbar: { show: true },
        },
        series: datos.series,
        labels: datos.labels,
        colors: datos.colors || [datos.color || '#7B1FA3'],
        plotOptions: {
            pie: {
                donut: {
                    size: '70%',
                    labels: {
                        show: true,
                        name: {
                            show: true,
                            fontSize: '18px',
                            fontFamily: 'Helvetica, Arial, sans-serif',
                            offsetY: -10,
                            color: '#373d3f',
                            formatter: () => 'Total Usuarios',
                        },
                        value: {
                            show: true,
                            fontSize: '24px',
                            fontFamily: 'Helvetica, Arial, sans-serif',
                            fontWeight: 'bold',
                            offsetY: 10,
                            formatter: () => datos.total,
                        },
                        total: {
                            show: true,
                            label: 'Total Usuarios',
                            color: '#373d3f',
                            fontSize: '16px',
                            fontFamily: 'Helvetica, Arial, sans-serif',
                            formatter: () => datos.total,
                        },
                    },
                },
            },
        },
        dataLabels: {
            enabled: true,
            formatter: (val) => val.toFixed(1) + '%',
            dropShadow: {
                enabled: true,
                top: 1,
                left: 1,
                blur: 1,
                opacity: 0.45,
            },
        },
        legend: {
            position: 'bottom',
        },
    };

    graficaDona = new ApexCharts(contenedor, opciones);
    graficaDona.render();
}

document.addEventListener('livewire:init', () =>{
    Livewire.on('graficas-actualizadas', (event) =>{
        renderizarDatos(event);
    });
});