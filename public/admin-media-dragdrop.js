// Mediathek: Einträge per Drag & Drop in Ordner verschieben, Ordner per Doppelklick öffnen
(function () {
    const { moveUrl, folderUrl } = document.currentScript.dataset;

    function showMessage(type, text) {
        const message = document.createElement('div');
        message.className = `alert alert-${type}`;
        message.textContent = text;
        document.querySelector('.content-body, .content-wrapper, body').prepend(message);
    }

    async function moveToFolder(fileId, folderId) {
        try {
            const response = await fetch(moveUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ fileId, folderId }),
            });
            const data = await response.json();

            if (!data.success) {
                showMessage('danger', data.message);
                return;
            }

            showMessage('success', 'Medium wurde verschoben.');
            setTimeout(() => window.location.reload(), 800);
        } catch (error) {
            console.error(error);
            showMessage('danger', 'Fehler beim Verschieben.');
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('tr[data-id]').forEach(function (row) {
            // Der Name beginnt in der Liste immer mit dem Symbol aus Media::getIcon()
            const isFolder = row.querySelector('td[data-column="name"]')?.textContent.trim().startsWith('📁');

            row.draggable = true;
            row.addEventListener('dragstart', function (event) {
                event.dataTransfer.effectAllowed = 'move';
                event.dataTransfer.setData('text/plain', row.dataset.id);
                row.style.opacity = '0.5';
            });
            row.addEventListener('dragend', () => { row.style.opacity = ''; });

            if (!isFolder) {
                return;
            }

            row.style.cursor = 'pointer';
            row.addEventListener('dragover', function (event) {
                event.preventDefault();
                event.dataTransfer.dropEffect = 'move';
                row.style.outline = '2px solid #0c5460';
            });
            row.addEventListener('dragleave', () => { row.style.outline = ''; });
            row.addEventListener('drop', function (event) {
                event.preventDefault();
                row.style.outline = '';

                const fileId = event.dataTransfer.getData('text/plain');
                if (fileId && fileId !== row.dataset.id) {
                    moveToFolder(fileId, row.dataset.id);
                }
            });
            row.addEventListener('dblclick', function () {
                const url = new URL(folderUrl, window.location.href);
                url.searchParams.set('filters[parent][comparison]', '=');
                url.searchParams.set('filters[parent][value]', row.dataset.id);
                window.location.href = url;
            });
        });
    });
})();
