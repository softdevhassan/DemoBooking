import {
    Chart,
    BarController,
    LineController,
    DoughnutController,
    PieController,
    CategoryScale,
    LinearScale,
    BarElement,
    LineElement,
    PointElement,
    ArcElement,
    Tooltip,
    Legend,
    Filler,
} from 'chart.js';

Chart.register(
    BarController,
    LineController,
    DoughnutController,
    PieController,
    CategoryScale,
    LinearScale,
    BarElement,
    LineElement,
    PointElement,
    ArcElement,
    Tooltip,
    Legend,
    Filler
);

const registry = new Set();

window.AppCharts = {
    list() {
        return Array.from(registry);
    },
    register(instance) {
        registry.add(instance);
    },
    unregister(instance) {
        registry.delete(instance);
    },
};

export { Chart };
