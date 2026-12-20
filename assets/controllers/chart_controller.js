import { Controller } from '@hotwired/stimulus';
import * as echarts from 'echarts/dist/echarts.esm.min.mjs';

export default class extends Controller {
    static targets = ['canvas'];
    static values = { type: String, title: String, labels: Array, values: Array };

    connect() {
        this.chart = echarts.init(this.canvasTarget);
        this.chart.setOption(this.option());
        this.observer = new ResizeObserver(() => this.chart.resize());
        this.observer.observe(this.canvasTarget);
    }

    disconnect() {
        this.observer.disconnect();
        this.chart.dispose();
    }

    exportPng() {
        this.download(this.chart.getDataURL({ pixelRatio: 2, backgroundColor: '#fff' }), 'png');
    }

    exportSvg() {
        const chart = echarts.init(null, null, { renderer: 'svg', ssr: true, width: this.chart.getWidth(), height: this.chart.getHeight() });
        chart.setOption({ ...this.option(), animation: false, backgroundColor: '#fff' });
        this.download(`data:image/svg+xml;charset=utf-8,${encodeURIComponent(chart.renderToSVGString())}`, 'svg');
        chart.dispose();
    }

    download(href, extension) {
        Object.assign(document.createElement('a'), { href, download: `${this.titleValue || 'chart'}.${extension}` }).click();
    }

    option() {
        const type = this.typeValue;
        const option = { title: { text: this.titleValue }, tooltip: { trigger: 'pie' === type ? 'item' : 'axis' } };

        if ('pie' === type) {
            const data = this.labelsValue.map((name, i) => ({ name, value: this.valuesValue[i] }));

            return { ...option, legend: { bottom: 0 }, series: [{ type, data }] };
        }

        const [labels, values] = 'histogram' === type ? histogram(this.valuesValue) : [this.labelsValue, this.valuesValue];

        return {
            ...option,
            xAxis: { type: 'category', data: labels },
            yAxis: {},
            series: [{ type: 'line' === type ? 'line' : 'bar', data: values, ...('histogram' === type && { barCategoryGap: 0 }) }],
        };
    }
}

function histogram(values) {
    const counts = Array(10).fill(0);
    values.forEach((value) => counts[Math.min(Math.floor(value / 10), 9)]++);

    return [counts.map((_, i) => `${i * 10}–${i * 10 + 10}`), counts];
}
