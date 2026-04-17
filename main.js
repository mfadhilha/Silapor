function initUpload(inputId, areaId, previewId) {
    const input = document.getElementById(inputId);
    const area  = document.getElementById(areaId);
    const prev  = document.getElementById(previewId);
    if (!input || !area) return;

    area.addEventListener('click', () => input.click());

    area.addEventListener('dragover', e => {
        e.preventDefault();
        area.classList.add('drag-over');
    });
    area.addEventListener('dragleave', () => area.classList.remove('drag-over'));
    area.addEventListener('drop', e => {
        e.preventDefault();
        area.classList.remove('drag-over');
        input.files = e.dataTransfer.files;
        showPreview(input.files, prev);
    });

    input.addEventListener('change', () => showPreview(input.files, prev));
}

function showPreview(files, container) {
    if (!container) return;
    container.innerHTML = '';
    Array.from(files).forEach(file => {
        if (!file.type.startsWith('image/')) return;
        const reader = new FileReader();
        reader.onload = e => {
            const img = document.createElement('img');
            img.src = e.target.result;
            img.className = 'foto-preview-item';
            container.appendChild(img);
        };
        reader.readAsDataURL(file);
    });
}

function copyText(text, btn) {
    navigator.clipboard.writeText(text).then(() => {
        const orig = btn.textContent;
        btn.textContent = 'Tersalin';
        setTimeout(() => btn.textContent = orig, 2000);
    });
}

document.addEventListener('DOMContentLoaded', () => {
    const alerts = document.querySelectorAll('.alert[data-auto-close]');
    alerts.forEach(a => {
        setTimeout(() => {
            a.style.transition = 'opacity 0.4s';
            a.style.opacity = '0';
            setTimeout(() => a.remove(), 400);
        }, 3500);
    });
});
