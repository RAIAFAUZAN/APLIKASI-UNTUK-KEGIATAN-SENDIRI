@php
    $tinymceSelector = $selector ?? '.js-rich-editor';
    $tinymceFormSelector = $formSelector ?? null;
    $tinymceHeight = $height ?? 420;
@endphp

@once
    <script src="https://cdn.jsdelivr.net/npm/tinymce@8/tinymce.min.js" referrerpolicy="origin" crossorigin="anonymous"></script>
    <script>
        window.FokusinTinyMce = window.FokusinTinyMce || {
            init: function (options) {
                const selector = options.selector || '.js-rich-editor';
                const formSelector = options.formSelector || null;
                const uploadUrl = options.uploadUrl || '';
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
                    || document.querySelector('input[name="_token"]')?.value
                    || '';

                function showWarning(message) {
                    document.querySelectorAll(selector).forEach(function (textarea) {
                        if (textarea.dataset.tinymceWarningShown === '1') {
                            return;
                        }

                        const warning = document.createElement('div');
                        warning.className = 'small';
                        warning.style.color = '#b45309';
                        warning.style.marginTop = '6px';
                        warning.textContent = message;
                        textarea.insertAdjacentElement('afterend', warning);
                        textarea.dataset.tinymceWarningShown = '1';
                    });
                }

                if (! window.tinymce) {
                    showWarning('TinyMCE belum bisa dimuat. Periksa koneksi CDN.');
                    return;
                }

                window.tinymce.init({
                    selector: selector,
                    base_url: 'https://cdn.jsdelivr.net/npm/tinymce@8',
                    suffix: '.min',
                    license_key: 'gpl',
                    plugins: 'anchor autolink charmap code codesample directionality emoticons fullscreen image insertdatetime link lists media nonbreaking pagebreak preview quickbars save searchreplace table visualblocks visualchars wordcount',
                    toolbar: 'undo redo | blocks fontfamily fontsize | bold italic underline strikethrough | forecolor backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | link image media table codesample | charmap emoticons | preview fullscreen code | removeformat',
                    height: options.height || 420,
                    min_height: options.minHeight || 320,
                    menubar: 'file edit view insert format tools table help',
                    branding: false,
                    promotion: false,
                    paste_data_images: true,
                    relative_urls: false,
                    automatic_uploads: true,
                    images_upload_url: uploadUrl,
                    images_upload_credentials: true,
                    images_upload_handler: function (blobInfo, progress) {
                        return new Promise(function (resolve, reject) {
                            if (! uploadUrl) {
                                reject('URL upload gambar belum dikonfigurasi.');
                                return;
                            }

                            const xhr = new XMLHttpRequest();
                            xhr.withCredentials = true;
                            xhr.open('POST', uploadUrl);
                            xhr.setRequestHeader('X-CSRF-TOKEN', csrf);

                            xhr.upload.onprogress = function (event) {
                                if (event.lengthComputable && typeof progress === 'function') {
                                    progress(event.loaded / event.total * 100);
                                }
                            };

                            xhr.onload = function () {
                                if (xhr.status < 200 || xhr.status >= 300) {
                                    reject('Upload gambar gagal: HTTP ' + xhr.status);
                                    return;
                                }

                                let json = null;

                                try {
                                    json = JSON.parse(xhr.responseText);
                                } catch (error) {
                                    reject('Response upload tidak valid.');
                                    return;
                                }

                                if (! json || typeof json.location !== 'string') {
                                    reject('Response upload tidak memiliki lokasi file.');
                                    return;
                                }

                                resolve(json.location);
                            };

                            xhr.onerror = function () {
                                reject('Upload gambar gagal karena koneksi.');
                            };

                            const formData = new FormData();
                            formData.append('file', blobInfo.blob(), blobInfo.filename());
                            xhr.send(formData);
                        });
                    },
                    setup: function (editorInstance) {
                        editorInstance.on('change keyup undo redo', function () {
                            window.tinymce.triggerSave();
                            document.dispatchEvent(new CustomEvent('fokusin:tinymce-change', {
                                detail: { id: editorInstance.id }
                            }));
                        });
                    },
                });

                if (formSelector) {
                    document.querySelectorAll(formSelector).forEach(function (form) {
                        form.addEventListener('submit', function () {
                            window.tinymce.triggerSave();
                        });
                    });
                }
            }
        };
    </script>
@endonce

<script>
    document.addEventListener('DOMContentLoaded', function () {
        window.FokusinTinyMce.init({
            selector: @json($tinymceSelector),
            formSelector: @json($tinymceFormSelector),
            uploadUrl: @json(route('uploads.tinymce')),
            height: @json($tinymceHeight),
            minHeight: 320,
        });
    });
</script>
