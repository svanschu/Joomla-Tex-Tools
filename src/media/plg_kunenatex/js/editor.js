/**
 * Button for the editors of Kunena (CKEditor 4 and SCEditor). It opens a dialog with a preview of the formula. Needs to
 * run after the script of the editor and before Kunena creates the editor, which it does when the page is ready.
 */
(() => {
    const text = key => Joomla.Text._('PLG_KUNENATEX_EDITOR_' + key);
    const icon = Joomla.getOptions('system.paths', {}).root + '/media/plg_kunenatex/images/tex.png';
    const stripTag = formula => formula.replace(/^\s*\[tex\]|\[\/tex\]\s*$/gi, '');

    let dialog;
    let formula;
    let preview;
    let onInsert;
    let timer;
    let running = Promise.resolve();

    const render = async () => {
        const source = formula.value.trim();

        if (window.katex) {
            katex.render(source, preview, {displayMode: true, throwOnError: false});
            return;
        }

        // Without this function the library is not loaded yet, or not at all
        await window.MathJax?.startup?.promise;

        if (!window.MathJax?.typesetPromise) {
            preview.textContent = source;
            return;
        }

        MathJax.typesetClear([preview]);
        preview.textContent = source ? '\\[' + source + '\\]' : '';
        await MathJax.typesetPromise([preview]);
    };

    // One after the other, MathJax must not work on the element twice at the same time
    const update = () => {
        running = running.then(render).catch(error => console.error(error));
    };

    const create = () => {
        dialog = document.createElement('dialog');
        dialog.className = 'kunenatex-dialog';
        dialog.innerHTML = `
            <form method="dialog">
                <label for="kunenatex-formula"></label>
                <textarea id="kunenatex-formula" class="form-control" rows="4" spellcheck="false" required></textarea>
                <p></p>
                <div class="kunenatex-preview"></div>
                <div class="kunenatex-buttons">
                    <button type="submit" value="cancel" class="btn btn-secondary" formnovalidate></button>
                    <button type="submit" value="insert" class="btn btn-primary"></button>
                </div>
            </form>`;
        formula = dialog.querySelector('textarea');
        preview = dialog.querySelector('.kunenatex-preview');
        dialog.querySelector('label').textContent = text('FORMULA');
        dialog.querySelector('p').textContent = text('PREVIEW');
        dialog.querySelector('[value=cancel]').textContent = text('CANCEL');
        dialog.querySelector('[value=insert]').textContent = text('INSERT');

        formula.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(update, 200);
        });
        dialog.addEventListener('close', () => {
            if (dialog.returnValue === 'insert') {
                onInsert('[tex]' + formula.value.trim() + '[/tex]');
            }
        });
        document.body.append(dialog);
    };

    /**
     * @param {string}   selected  The text that is selected in the editor
     * @param {Function} callback  Gets the formula with the tag
     */
    const open = (selected, callback) => {
        if (!dialog) {
            create();
        }

        onInsert = callback;
        formula.value = stripTag(selected);
        // Escape does not set a value, it would keep the one of the last time
        dialog.returnValue = '';
        dialog.showModal();
        formula.focus();
        update();
    };

    if (window.CKEDITOR) {
        CKEDITOR.plugins.add('kunenatex', {
            init(editor) {
                editor.addCommand('kunenatex', {
                    exec() {
                        const selection = editor.getSelection();
                        const ranges = selection.getRanges();

                        open(selection.getSelectedText(), value => {
                            editor.focus();
                            editor.getSelection().selectRanges(ranges);
                            editor.insertText(value);
                        });
                    }
                });
                editor.ui.addButton('KunenaTex', {
                    label: text('BUTTON'),
                    command: 'kunenatex',
                    toolbar: 'insert',
                    icon
                });

                // The editor takes the index in x[i] for italic and adds [/i] to the message. Hide the brackets of a
                // formula while the editor (priority 10) translates the BBCode to HTML.
                editor.on('setData', event => {
                    event.data.dataValue = event.data.dataValue.replace(
                        /(\[tex\])([\s\S]*?)(\[\/tex\])/gi,
                        (match, start, content, end) => start + content.replaceAll('[', '\uE000') + end
                    );
                }, null, null, 1);
                editor.on('setData', event => {
                    event.data.dataValue = event.data.dataValue.replaceAll('\uE000', '[');
                }, null, null, 11);
            }
        });
        CKEDITOR.on('instanceCreated', ({editor}) => {
            editor.on('configLoaded', () => {
                editor.config.extraPlugins += ',kunenatex';
            });
        });
    }

    if (window.sceditor) {
        // The tags stay visible as text, but BBCode between them is not translated
        sceditor.formats.bbcode.set('tex', {
            tags: {
                span: {
                    'data-kunenatex': null
                }
            },
            allowedChildren: ['#', '#newline'],
            format: (element, content) => content,
            html: '<span data-kunenatex="1">[tex]{0}[/tex]</span>'
        });
        sceditor.command.set('tex', {
            exec() {
                const helper = this.getRangeHelper();
                const range = helper.cloneSelected();

                open(range?.toString() ?? '', value => {
                    this.focus();
                    if (range) {
                        helper.selectRange(range);
                    }
                    this.insert(value);
                });
            },
            txtExec(caller, selected) {
                open(selected, value => this.insert(value));
            },
            tooltip: text('BUTTON')
        });

        // Kunena has no setting for additional buttons
        const createEditor = sceditor.create;
        sceditor.create = (textarea, options) => createEditor(textarea, {
            ...options,
            toolbar: options.toolbar + '|tex'
        });
    }
})();
