/* Safe plaintext preview. Keep normalization aligned with App\View\Helper\PlainTextHelper. */
(function () {
    'use strict';
    function normalize(text, multiline) {
        const value = text.replace(/\r\n?/g, '\n').replace(/[^\S\n]+/gu, ' ')
            .split('\n').map(line => line.trim()).join('\n').replace(/\n{3,}/g, '\n\n').trim();
        return multiline ? value : value.replace(/\n+/g, ' ');
    }
    if (typeof module !== 'undefined' && module.exports) module.exports = { normalize };
    if (typeof document === 'undefined') return;
    const input = document.getElementById('cms-value');
    const preview = document.querySelector('[data-text-preview]');
    if (!input || !preview) return;
    const frame = preview.querySelector('iframe');
    const windowElement = preview.querySelector('.cms-preview-window');
    const metrics = preview.querySelector('[data-preview-metrics]');
    const crop = preview.querySelector('.cms-preview-crop');
    let width = 1440;
    let scheduled = false;
    function fit() {
        const doc = frame.contentDocument;
        const region = doc && doc.querySelector('[data-preview-region]');
        const text = doc && doc.getElementById('cms-preview-text');
        if (!region || !text) return;
        const rect = region.getBoundingClientRect();
        const scale = Math.min(1, windowElement.clientWidth / rect.width);
        frame.style.transform = `scale(${scale}) translate(${-rect.left}px, ${-rect.top}px)`;
        const height = Math.ceil(rect.height * scale) + 2;
        crop.style.height = `${height}px`;
        windowElement.style.height = `${height}px`;
        frame.style.height = `${Math.max(1200, Math.ceil(rect.bottom) + 24)}px`;
        const sample = text.querySelector('p') || text;
        const style = frame.contentWindow.getComputedStyle(sample);
        metrics.textContent = `${width}px screen · ${Math.round(sample.getBoundingClientRect().width)}px text column · ${parseFloat(style.fontSize).toFixed(1)}px font · ${Math.round(scale * 100)}% preview scale`;
    }
    function queueFit() {
        if (scheduled) return;
        scheduled = true;
        requestAnimationFrame(() => { scheduled = false; fit(); });
    }
    function update() {
        const counter = document.querySelector('[data-character-count]');
        counter.textContent = `${Array.from(input.value).length} / ${input.maxLength} characters`;
        const words = input.value.trim().split(/\s+/u).filter(Boolean).length;
        const limit = Number(input.dataset.wordLimit);
        const wordCounter = document.querySelector('[data-word-count]');
        if (wordCounter) wordCounter.textContent = `${words} / ${limit} words`;
        input.setCustomValidity(limit && words > limit ? `Use no more than ${limit} words for this field.` : '');
        const doc = frame.contentDocument;
        const text = doc && doc.getElementById('cms-preview-text');
        if (!text) return;
        const multiline = text.dataset.multiline === 'true';
        const value = normalize(input.value, multiline);
        text.replaceChildren();
        if (multiline && value) {
            value.split('\n\n').forEach(paragraph => {
                const p = doc.createElement('p');
                paragraph.split('\n').forEach((line, index) => {
                    if (index) p.append(doc.createElement('br'));
                    p.append(doc.createTextNode(line));
                });
                text.append(p);
            });
        } else text.textContent = value;
        queueFit();
    }
    frame.addEventListener('load', () => {
        update();
        const doc = frame.contentDocument;
        if (doc.fonts) doc.fonts.ready.then(queueFit);
        new ResizeObserver(queueFit).observe(doc.querySelector('[data-preview-region]'));
    });
    preview.querySelectorAll('[data-preview-width]').forEach(button => {
        button.addEventListener('click', () => {
            width = Number(button.dataset.previewWidth);
            frame.style.width = `${width}px`;
            preview.querySelectorAll('[data-preview-width]').forEach(option => {
                option.setAttribute('aria-pressed', String(option === button));
            });
            queueFit();
        });
    });
    input.addEventListener('input', update);
    new ResizeObserver(queueFit).observe(windowElement);
    // A cached iframe can load before this deferred script runs.
    if (frame.contentDocument && frame.contentDocument.readyState === 'complete') update();
})();
