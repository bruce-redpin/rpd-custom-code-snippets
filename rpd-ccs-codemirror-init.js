jQuery(document).ready(function ($) {
    const textarea = document.getElementById('rpd_ccs_code_body');
    if (!textarea || typeof wp === 'undefined' || !wp.codeEditor) return;

    const type = jQuery('#rpd_ccs_code_type').val(); // Get selected type: css or js
    const mode = type === 'js' ? 'javascript' : 'css';

    const editor = null;
console.log('mode = '+mode);
    if (mode == 'css') {
        editor = wp.codeEditor.initialize(textarea, {
            codemirror: {
                lineNumbers: true,
                mode: mode,
                theme: 'dracula', // 🎯 VS Code–like theme
                indentUnit: 4,
                indentWithTabs: true,
                lineWrapping: true,
                extraKeys: {
                    Tab: function (cm) {
                        if (cm.somethingSelected()) {
                            cm.indentSelection("add");
                        } else {
                            cm.replaceSelection("\t", "end");
                        }
                    },
                    "Shift-Tab": function (cm) {
                        cm.indentSelection("subtract");
                    }
                }
            }
        });

    } else {
        editor = wp.codeEditor.initialize(textarea, {
            codemirror: {
                lineNumbers: true,
                mode: mode,
                gutters: ["CodeMirror-lint-markers"],
                lint: true,
                theme: 'dracula', // 🎯 VS Code–like theme
                indentUnit: 4,
                indentWithTabs: true,
                lineWrapping: true,
                extraKeys: {
                    Tab: function (cm) {
                        if (cm.somethingSelected()) {
                            cm.indentSelection("add");
                        } else {
                            cm.replaceSelection("\t", "end");
                        }
                    },
                    "Shift-Tab": function (cm) {
                        cm.indentSelection("subtract");
                    }
                }
            }
        });
    }

console.log('setup done!');

    // Optional: Change mode when dropdown changes
    jQuery('#rpd_ccs_code_type').on('change', function () {
        const newMode = this.value === 'js' ? 'javascript' : 'css';
        editor.codemirror.setOption('mode', newMode);
    });
});
