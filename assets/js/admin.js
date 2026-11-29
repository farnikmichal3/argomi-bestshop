import './shared.js';
import 'admin-lte';
import hugerte from 'hugerte';
import { Tab } from 'bootstrap';
import 'hugerte/models/dom';
import 'hugerte/themes/silver';
import 'hugerte/icons/default';
import 'hugerte/skins/ui/oxide/skin.js';
import 'hugerte/plugins/lists';
import 'hugerte/plugins/link';
import 'hugerte/plugins/image';
import 'hugerte/plugins/table';
import 'hugerte/plugins/code';
import 'hugerte/plugins/wordcount';

const initProductDescriptionEditor = (textarea) => {
    if (textarea.dataset.hugerteInitialized === 'true') {
        return;
    }

    let editorInstance;
    hugerte.init({
        target: textarea,
        height: 420,
        menubar: 'edit insert format table',
        plugins: 'lists link image table code wordcount',
        toolbar: 'undo redo | blocks | bold italic underline | alignleft aligncenter alignright | bullist numlist | link image table | removeformat | code',
        toolbar_mode: 'sliding',
        file_picker_types: 'image',
        file_picker_callback: async (callback, value, meta) => {
            if (meta.filetype !== 'image') {
                return;
            }

            const pickerUrl = textarea.dataset.mediaPickerUrl;
            if (!pickerUrl) {
                editorInstance.windowManager.alert(textarea.dataset.mediaPickerUnavailable ?? '');
                return;
            }

            try {
                const response = await fetch(pickerUrl, {
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json' },
                });
                if (!response.ok) {
                    throw new Error('Media picker request failed.');
                }

                const assets = await response.json();
                if (!Array.isArray(assets) || assets.length === 0) {
                    editorInstance.windowManager.alert(textarea.dataset.mediaPickerEmpty ?? '');
                    return;
                }

                const options = assets
                    .filter((asset) => typeof asset.value === 'string' && typeof asset.title === 'string')
                    .map((asset) => ({ value: asset.value, text: asset.title }));
                if (options.length === 0) {
                    editorInstance.windowManager.alert(textarea.dataset.mediaPickerEmpty ?? '');
                    return;
                }

                editorInstance.windowManager.open({
                    title: textarea.dataset.mediaPickerTitle ?? '',
                    size: 'large',
                    body: {
                        type: 'panel',
                        items: [{
                            type: 'selectbox',
                            name: 'mediaAsset',
                            label: textarea.dataset.mediaPickerLabel ?? '',
                            items: options,
                        }],
                    },
                    buttons: [
                        { type: 'cancel', text: textarea.dataset.mediaPickerCancel ?? '' },
                        { type: 'submit', text: textarea.dataset.mediaPickerInsert ?? '', primary: true },
                    ],
                    onSubmit: (api) => {
                        const selected = assets.find((asset) => asset.value === api.getData().mediaAsset);
                        if (selected) {
                            callback(selected.value, {
                                alt: selected.alt ?? selected.title,
                                title: selected.title,
                            });
                        }
                        api.close();
                    },
                });
            } catch {
                editorInstance.windowManager.alert(textarea.dataset.mediaPickerFailed ?? '');
            }
        },
        branding: false,
        promotion: false,
        statusbar: true,
        resize: true,
        content_style: 'body { font-family: system-ui, sans-serif; font-size: 15px; line-height: 1.6; }',
        setup: (editor) => {
            editorInstance = editor;
            editor.on('init', () => {
                textarea.dataset.hugerteInitialized = 'true';
            });
        },
    });
};

const saveProductDescriptionEditors = (container) => {
    container.querySelectorAll('textarea[data-hugerte]').forEach((textarea) => {
        const editor = hugerte.get(textarea.id);
        editor?.save();
    });
};

// Editor se inicializuje až při otevření jazykové záložky. Skryté instance
// tak nezabírají místo a nezpůsobují problémy s rozměry editoru.
document.querySelectorAll('[data-product-locale-tabs]').forEach((tabList) => {
    const form = tabList.closest('form');
    const tabContainer = tabList.closest('[data-product-locale-editor]');
    if (!form || !tabContainer) {
        return;
    }

    tabList.querySelectorAll('[data-bs-toggle="tab"]').forEach((tab) => {
        tab.addEventListener('show.bs.tab', () => {
            saveProductDescriptionEditors(tabContainer);
        });
        tab.addEventListener('shown.bs.tab', () => {
            const target = tab.getAttribute('data-bs-target');
            if (!target) {
                return;
            }
            const panel = tabContainer.querySelector(target);
            panel?.querySelectorAll('textarea[data-hugerte]').forEach(initProductDescriptionEditor);
        });
    });

    // První aktivní panel může být zobrazen už při načtení stránky.
    const activePanel = tabContainer.querySelector('.tab-pane.active');
    activePanel?.querySelectorAll('textarea[data-hugerte]').forEach(initProductDescriptionEditor);

    form.addEventListener('submit', (event) => {
        saveProductDescriptionEditors(tabContainer);

        // HTML validace ignoruje povinná pole v neaktivních záložkách.
        // Projdeme proto všechna pole a v případě chyby otevřeme správný jazyk.
        const invalidControl = Array.from(form.elements).find((control) =>
            control instanceof HTMLInputElement
            || control instanceof HTMLSelectElement
            || control instanceof HTMLTextAreaElement
                ? control.willValidate && !control.checkValidity()
                : false,
        );

        if (!invalidControl) {
            return;
        }

        const invalidPanel = invalidControl.closest('[data-product-locale-panel]');
        if (invalidPanel) {
            const panelId = invalidPanel.id;
            const tab = tabList.querySelector(`[data-bs-target="#${panelId}"]`);
            if (tab) {
                Tab.getOrCreateInstance(tab).show();
            }
        }

        event.preventDefault();
        window.setTimeout(() => invalidControl.reportValidity(), 0);
    });
});

// Obecné jazykové záložky lokalizovaných formulářů (kategorie a další entity).
document.querySelectorAll('[data-locale-tabs]').forEach((tabList) => {
    const form = tabList.closest('form');
    const localeEditor = tabList.closest('[data-locale-editor]');
    if (!form || !localeEditor) {
        return;
    }

    const activatePanelFor = (control) => {
        const panel = control.closest('[data-locale-panel]');
        if (!panel) {
            return;
        }
        const tab = tabList.querySelector(`[data-bs-target="#${panel.id}"]`);
        if (tab) {
            Tab.getOrCreateInstance(tab).show();
        }
    };

    // Po serverové validaci otevři jazyk, ve kterém formulář obsahuje chybu.
    const serverInvalidControl = localeEditor.querySelector('[aria-invalid="true"], .is-invalid');
    if (serverInvalidControl) {
        activatePanelFor(serverInvalidControl);
    }

    form.addEventListener('submit', (event) => {
        const invalidControl = Array.from(form.elements).find((control) =>
            control instanceof HTMLInputElement
            || control instanceof HTMLSelectElement
            || control instanceof HTMLTextAreaElement
                ? control.willValidate && !control.checkValidity()
                : false,
        );

        if (!invalidControl) {
            return;
        }

        activatePanelFor(invalidControl);
        event.preventDefault();
        window.setTimeout(() => invalidControl.reportValidity(), 0);
    });
});

// Ostatní formuláře mohou obsahovat HugeRTE mimo jazykové záložky.
document.querySelectorAll('textarea[data-hugerte]').forEach((textarea) => {
    if (textarea.closest('[data-product-locale-editor]')) {
        return;
    }
    initProductDescriptionEditor(textarea);
});

document.querySelectorAll('form[data-product-image-management]').forEach((form) => {
    const imageSelect = form.elements.namedItem('imageId');
    const sortOrderInput = form.elements.namedItem('sortOrder');

    if (!(imageSelect instanceof HTMLSelectElement)
        || !(sortOrderInput instanceof HTMLInputElement)) {
        return;
    }

    let imageConfiguration;
    try {
        imageConfiguration = JSON.parse(form.dataset.imageConfiguration ?? '{}');
    } catch {
        return;
    }

    imageSelect.addEventListener('change', () => {
        const selectedImage = imageConfiguration[imageSelect.value];
        if (!selectedImage) {
            return;
        }

        form.querySelectorAll('input[name^="altText_"]').forEach((input) => {
            if (!(input instanceof HTMLInputElement)) {
                return;
            }
            const locale = input.name.slice('altText_'.length);
            input.value = selectedImage.altTranslations?.[locale] ?? '';
            input.dispatchEvent(new Event('input', { bubbles: true }));
        });
        sortOrderInput.value = String(selectedImage.sortOrder);
        sortOrderInput.dispatchEvent(new Event('input', { bubbles: true }));
    });
});

document.querySelectorAll('tbody[data-category-sortable]').forEach((group) => {
    let draggedRow = null;

    const updateOrder = () => {
        const formId = group.dataset.formId;
        const form = formId ? document.getElementById(formId) : null;
        const input = form?.querySelector('input[name="orderedCategoryIds"]');
        if (!input) {
            return;
        }

        const ids = Array.from(group.querySelectorAll('tr[data-category-id]'))
            .map((row) => Number(row.dataset.categoryId));
        input.value = JSON.stringify(ids);
    };

    group.addEventListener('dragstart', (event) => {
        const row = event.target.closest('tr[data-category-id]');
        if (!row) {
            return;
        }

        draggedRow = row;
        row.classList.add('table-active');
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', row.dataset.categoryId);
    });

    group.addEventListener('dragover', (event) => {
        if (!draggedRow) {
            return;
        }

        const targetRow = event.target.closest('tr[data-category-id]');
        if (!targetRow || targetRow === draggedRow) {
            return;
        }

        event.preventDefault();
        const bounds = targetRow.getBoundingClientRect();
        const insertAfter = event.clientY > bounds.top + bounds.height / 2;
        group.insertBefore(draggedRow, insertAfter ? targetRow.nextSibling : targetRow);
    });

    group.addEventListener('drop', (event) => {
        if (!draggedRow) {
            return;
        }

        event.preventDefault();
        updateOrder();
    });

    group.addEventListener('dragend', () => {
        if (draggedRow) {
            draggedRow.classList.remove('table-active');
        }
        draggedRow = null;
        updateOrder();
    });
});
