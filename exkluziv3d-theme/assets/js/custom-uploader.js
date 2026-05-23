jQuery(document).ready(function($) {
    const zone = $('#ex3d-dropzone');
    const input = $('#ex3d-file-input');
    const previewContainer = $('#ex3d-previews');
    const hiddenInput = $('#ex3d-hidden-input');
    let filesArr = [];

    if(!zone.length) return;

    // 1. Kattintáskezelés: a dropzone kattintása megnyitja a fájlválasztót (buborékolás és törlés gomb kivéve)
    zone.on('click', function(e) {
        // Ha már az inputra kattintottunk (buborékolás), ne csinálj semmit
        if (e.target === input[0]) return;
        
        // Ha a törlés gombra kattintottunk, ne nyissa meg a fájlkezelőt
        if ($(e.target).closest('.btn-remove').length) return;

        // Egyébként nyisd meg a fájlkezelőt
        input.click();
    });

    input.on('change', function(e) {
        handleFiles(this.files);
    });

    // 2. DRAG & DROP
    zone.on('dragover', function(e) {
        e.preventDefault();
        $(this).addClass('border-primary bg-white shadow');
    });

    zone.on('dragleave', function() {
        $(this).removeClass('border-primary bg-white shadow');
    });

    zone.on('drop', function(e) {
        e.preventDefault();
        $(this).removeClass('border-primary bg-white shadow');
        handleFiles(e.originalEvent.dataTransfer.files);
    });

    // 3. FÁJLOK FELDOLGOZÁSA ÉS ELŐNÉZET
    function handleFiles(files) {
        const max = zone.data('max-files');
        
        Array.from(files).forEach(file => {
            if (filesArr.length >= max) {
                alert('Maximum ' + max + ' kép tölthető fel!');
                return;
            }

            // Kliensoldali előnézet generálása (Azonnal megjelenik)
            const reader = new FileReader();
            const tempId = 'f' + Math.floor(Math.random() * 100000);

            reader.onload = function(e) {
                const html = `
                    <div class="col-4 col-md-3" id="${tempId}">
                        <div class="position-relative border rounded-3 overflow-hidden bg-white shadow-sm">
                            <div class="ratio ratio-1x1">
                                <img src="${e.target.result}" class="object-fit-cover">
                            </div>
                            <button type="button" class="btn btn-danger btn-sm position-absolute top-0 end-0 m-1 btn-remove" 
                                    style="width:22px; height:22px; padding:0; line-height:1; z-index:10;">&times;</button>
                            <div class="loader-status position-absolute bottom-0 start-0 w-100 bg-dark bg-opacity-50 text-white text-center small py-1" style="font-size:10px;">
                                <span class="spinner-border spinner-border-sm" style="width:10px; height:10px;"></span> Töltés...
                            </div>
                        </div>
                    </div>`;
                previewContainer.append(html);
                uploadFile(file, tempId);
            };
            reader.readAsDataURL(file);
        });
    }

    // 4. FELTÖLTÉS AJAX-SZAL
    function uploadFile(file, tempId) {
        let formData = new FormData();
        formData.append('action', 'ex3d_upload');
        formData.append('nonce', exkluziv3d_uploader_params.nonce);
        formData.append('product_id', zone.data('product-id'));
        formData.append('file', file);

        $.ajax({
            url: exkluziv3d_uploader_params.ajax_url,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(res) {
                if (res.success) {
                    // Siker: Elmentjük a végleges filenevet
                    $(`#${tempId} .loader-status`).html('<i class="bi bi-check-lg"></i> Kész').addClass('bg-success').fadeOut(2000);
                    $(`#${tempId} .btn-remove`).attr('data-filename', res.data.filename);
                    filesArr.push(res.data.filename);
                    hiddenInput.val(filesArr.join(', '));
                } else {
                    alert(res.data.msg);
                    $(`#${tempId}`).remove();
                }
            }
        });
    }

    // 5. TÖRLÉS
    $(document).on('click', '.btn-remove', function(e) {
        e.stopPropagation(); // Ne nyissa meg a fájlkezelőt törléskor!
        const btn = $(this);
        const filename = btn.attr('data-filename');
        const id = $(this).closest('.col-4').attr('id');

        if (filename) {
            $.post(exkluziv3d_uploader_params.ajax_url, {
                action: 'ex3d_delete_file',
                nonce: exkluziv3d_uploader_params.nonce,
                filename: filename
            });
            filesArr = filesArr.filter(f => f !== filename);
            hiddenInput.val(filesArr.join(', '));
        }
        $(`#${id}`).remove();
    });
});