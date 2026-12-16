function themeColors() {
    const root = document.documentElement;
    const isDark = root.classList.contains('dark');
    const accent = getComputedStyle(root).getPropertyValue('--accent').trim() || '#3b82f6';

    return {
        accent,
        text: isDark ? '#cbd5e1' : '#475569',
        grid: isDark ? 'rgba(148, 163, 184, 0.14)' : 'rgba(148, 163, 184, 0.22)',
        tooltipBg: isDark ? '#0f172a' : '#ffffff',
        tooltipText: isDark ? '#f8fafc' : '#0f172a',
        tooltipBorder: isDark ? '#334155' : '#cbd5e1',
        palette: [accent, '#10b981', '#f59e0b', '#f43f5e', '#64748b'],
    };
}

export function registerChartCard() {
    window.Alpine.data('chartCard', (config = {}) => {
        let chart = null;
        let resizeObserver = null;

        return {
            hasData: Array.isArray(config.datasets) && config.datasets.some((ds) => Array.isArray(ds.data) && ds.data.length > 0),
            async init() {
                if (!this.hasData) return;

                const { Chart } = await import('../charts.js');
                const canvas = this.$refs.canvas;
                if (!canvas) return;

                const createOrUpdate = () => {
                    const rect = this.$el.getBoundingClientRect();
                    if (rect.width <= 0 || rect.height <= 0) return;
                    if (chart) {
                        chart.resize();
                        return;
                    }

                    Chart.getChart(canvas)?.destroy();
                    const colors = themeColors();
                    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

                    const datasets = (config.datasets || []).map((ds, idx) => {
                        const color = colors.palette[idx % colors.palette.length];
                        const isPie = config.type === 'doughnut' || config.type === 'pie';
                        return {
                            ...ds,
                            borderColor: isPie ? '#ffffff' : color,
                            backgroundColor: isPie
                                ? colors.palette
                                : (config.type === 'line' ? `${color}26` : color),
                            borderWidth: isPie ? 2 : 2,
                            tension: 0.35,
                            fill: config.type === 'line',
                            borderRadius: config.type === 'bar' ? 6 : 0,
                        };
                    });

                    chart = new Chart(canvas, {
                        type: config.type || 'bar',
                        data: {
                            labels: config.labels || [],
                            datasets,
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            animation: reducedMotion ? false : { duration: 300 },
                            plugins: {
                                legend: {
                                    labels: {
                                        color: colors.text,
                                        font: { family: 'Lexend', size: 12 },
                                    },
                                },
                                tooltip: {
                                    backgroundColor: colors.tooltipBg,
                                    titleColor: colors.tooltipText,
                                    bodyColor: colors.tooltipText,
                                    borderColor: colors.tooltipBorder,
                                    borderWidth: 1,
                                },
                            },
                            scales: (config.type === 'doughnut' || config.type === 'pie') ? {} : {
                                x: {
                                    ticks: { color: colors.text, font: { family: 'Lexend', size: 11 } },
                                    grid: { color: colors.grid },
                                },
                                y: {
                                    ticks: { color: colors.text, font: { family: 'Lexend', size: 11 } },
                                    grid: { color: colors.grid },
                                    beginAtZero: true,
                                },
                            },
                        },
                    });

                    window.AppCharts?.register(chart);
                };

                resizeObserver = new ResizeObserver(() => createOrUpdate());
                resizeObserver.observe(this.$el);
                createOrUpdate();

                window.addEventListener('appearance:changed', () => {
                    if (!chart) return;
                    const c = themeColors();
                    chart.options.plugins.legend.labels.color = c.text;
                    chart.options.plugins.tooltip.backgroundColor = c.tooltipBg;
                    chart.options.plugins.tooltip.titleColor = c.tooltipText;
                    chart.options.plugins.tooltip.bodyColor = c.tooltipText;
                    chart.options.plugins.tooltip.borderColor = c.tooltipBorder;
                    if (chart.options.scales?.x) {
                        chart.options.scales.x.ticks.color = c.text;
                        chart.options.scales.x.grid.color = c.grid;
                    }
                    if (chart.options.scales?.y) {
                        chart.options.scales.y.ticks.color = c.text;
                        chart.options.scales.y.grid.color = c.grid;
                    }
                    chart.data.datasets.forEach((ds, idx) => {
                        const col = c.palette[idx % c.palette.length];
                        const isPie = chart.config.type === 'doughnut' || chart.config.type === 'pie';
                        if (isPie) {
                            ds.backgroundColor = c.palette;
                        } else {
                            ds.borderColor = col;
                            ds.backgroundColor = chart.config.type === 'line' ? `${col}26` : col;
                        }
                    });
                    chart.update('none');
                });
            },
            destroy() {
                resizeObserver?.disconnect();
                if (chart) {
                    window.AppCharts?.unregister(chart);
                    chart.destroy();
                    chart = null;
                }
            },
        };
    });
}
