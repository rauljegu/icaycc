<?php
$descripcionComunicacion = (string)($comunicacionUnidad['descripcion'] ?? '');
?>

<section id="comunicacionDescripcion" class="mt-4">
    <div class="card bg-primary text-white">
        <div class="card-header">
            <i class="fa-solid fa-bullhorn me-2"></i>
            Descripción de la Unidad de Comunicación
        </div>

        <div class="card-body bg-light text-dark">
            <?php if (!empty($comunicacionMensaje)): ?>
                <?php
                $tipoMensaje = is_array($comunicacionMensaje)
                    ? ($comunicacionMensaje['tipo'] ?? 'success')
                    : 'danger';

                $textoMensaje = is_array($comunicacionMensaje)
                    ? ($comunicacionMensaje['texto'] ?? '')
                    : $comunicacionMensaje;
                ?>
                <div class="alert alert-<?= agenda_h($tipoMensaje) ?>">
                    <?= agenda_h($textoMensaje) ?>
                </div>
            <?php endif; ?>

            <?php if (!$comunicacionUnidad): ?>
                <div class="alert alert-danger">
                    No se encontró el registro de la Unidad de Comunicación
                    (id_unidades = 3).
                </div>
            <?php else: ?>
                <p class="text-muted">
                    Edita la descripción institucional. Los responsables e integrantes
                    continúan administrándose desde Personal y Adscripciones.
                </p>

                <form method="POST" autocomplete="off">
                    <input
                        type="hidden"
                        name="csrf_comunicacion"
                        value="<?= agenda_h($_SESSION['csrf_comunicacion']) ?>"
                    >

                    <div class="mb-3">
                        <label class="form-label fw-bold">Descripción</label>

                        <div id="comunicacionEditor" style="display:none"><?= agenda_sanitizar_descripcion($descripcionComunicacion) ?></div>

                        <textarea
                            id="comunicacionDescripcionTexto"
                            name="descripcion"
                            class="form-control"
                            rows="10"
                        ><?= agenda_h($descripcionComunicacion) ?></textarea>

                        <div class="form-text">
                            Puedes utilizar encabezados, negritas, cursivas, colores,
                            tamaños, alineación, listas, enlaces y tablas.
                        </div>
                    </div>

                    <button
                        type="submit"
                        name="guardar_descripcion_comunicacion"
                        class="btn btn-primary"
                    >
                        <i class="fa-solid fa-floppy-disk me-2"></i>
                        Guardar descripción
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</section>

<link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/summernote/0.9.1/summernote-lite.min.css"
>

<style>
#comunicacionDescripcion .note-editor.note-frame {
    border-color: #ced4da;
    border-radius: .375rem;
}
#comunicacionDescripcion .note-editable {
    min-height: 260px;
    color: #212529;
}
#comunicacionDescripcion .note-toolbar {
    background: #f8f9fa;
}
</style>

<script>
(function () {
    function cargarScript(url) {
        return new Promise(function (resolve, reject) {
            const script = document.createElement('script');
            script.src = url;
            script.onload = resolve;
            script.onerror = reject;
            document.head.appendChild(script);
        });
    }

    function iniciarEditor() {
        const editor = document.getElementById('comunicacionEditor');
        const textarea = document.getElementById('comunicacionDescripcionTexto');

        if (!editor || !textarea || !window.jQuery ||
            !jQuery.fn || !jQuery.fn.summernote) {
            return;
        }

        const $editor = jQuery(editor);
        const $textarea = jQuery(textarea);

        $editor.summernote({
            lang: 'es-ES',
            height: 260,
            minHeight: 220,
            maxHeight: 600,
            tabsize: 2,
            dialogsInBody: true,
            disableDragAndDrop: true,
            toolbar: [
                ['style', ['style']],
                ['font', ['bold', 'italic', 'underline', 'strikethrough', 'superscript', 'subscript', 'clear']],
                ['fontname', ['fontname']],
                ['fontsize', ['fontsize']],
                ['color', ['color']],
                ['para', ['ul', 'ol', 'paragraph']],
                ['table', ['table']],
                ['insert', ['link']],
                ['view', ['undo', 'redo', 'fullscreen', 'help']]
            ],
            styleTags: ['p', 'blockquote', 'h1', 'h2', 'h3', 'h4'],
            callbacks: {
                onPaste: function (e) {
                    const clipboard = (e.originalEvent || e).clipboardData;
                    if (clipboard && clipboard.items) {
                        for (let i = 0; i < clipboard.items.length; i++) {
                            if (
                                clipboard.items[i].type &&
                                clipboard.items[i].type.indexOf('image/') === 0
                            ) {
                                e.preventDefault();
                                alert('No se pueden pegar imágenes en esta descripción.');
                                return false;
                            }
                        }
                    }
                }
            }
        });

        $editor.closest('form').on('submit', function () {
            $textarea.val($editor.summernote('code'));
        });

        editor.style.display = 'block';
        textarea.style.display = 'none';
    }

    function cargarEditor() {
        const CDN = 'https://cdnjs.cloudflare.com/ajax/libs/summernote/0.9.1/';
        const jq = window.jQuery
            ? Promise.resolve()
            : cargarScript('https://code.jquery.com/jquery-3.7.1.min.js');

        jq.then(function () {
            return (jQuery.fn && jQuery.fn.summernote)
                ? Promise.resolve()
                : cargarScript(CDN + 'summernote-lite.min.js');
        }).then(function () {
            return cargarScript(CDN + 'lang/summernote-es-ES.min.js')
                .catch(function () {});
        }).then(iniciarEditor).catch(function (error) {
            console.error('Error al cargar Summernote:', error);
        });
    }

    if (document.readyState === 'complete') {
        cargarEditor();
    } else {
        window.addEventListener('load', cargarEditor, { once: true });
    }
})();
</script>
