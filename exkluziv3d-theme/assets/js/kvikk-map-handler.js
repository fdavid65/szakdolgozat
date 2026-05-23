function ex3dGetKvikkPrices() {
    var defaults = { foxpost: 1490, mpl: 1490 };
    try {
        if (typeof exkluziv3d_kvikk_params !== 'undefined' && exkluziv3d_kvikk_params.shipping_prices) {
            var cfg = exkluziv3d_kvikk_params.shipping_prices;
            if (cfg && typeof cfg === 'object') {
                for (var key in cfg) {
                    if (Object.prototype.hasOwnProperty.call(cfg, key) && cfg[key] !== null && cfg[key] !== undefined && cfg[key] !== '') {
                        defaults[key] = parseInt(cfg[key], 10) || defaults[key] || 0;
                    }
                }
            }
        }
    } catch (e) {}
    return defaults;
}

// 1. Térkép megnyitása
window.openKvikkMap = function() {
    if (typeof kvikkMapWidget === 'undefined') {
        alert('A térkép betöltése folyamatban...');
        return;
    }

    var prices = ex3dGetKvikkPrices();
    var mapApiKey = (typeof exkluziv3d_kvikk_params !== 'undefined' && exkluziv3d_kvikk_params.map_api_key)
        ? exkluziv3d_kvikk_params.map_api_key
        : "public_api_key_here";

    kvikkMapWidget.open({
        apiKey: mapApiKey,
        language: "hu",
        currency: "HUF",
        color: { primary: "#FF7A00", text: "#343A40" },
        couriers: [
            { courier: "foxpost", type: "foxpost", price: { hu: prices.foxpost || 0 } },
            { courier: "mpl", type: "posta", price: { hu: prices.mpl || 0 } },
            { courier: "mpl", type: "automata", price: { hu: prices.mpl || 0 } },
            { courier: "mpl", type: "postapont", price: { hu: prices.mpl || 0 } }
        ],
        callback: (point) => {
            if (point && point.id) {
                window.saveKvikkPoint(point);
            }
        }
    });
};

// 2. Mentés vagy UI frissítés
window.saveKvikkPoint = function(pointData) {
    const isCheckout = jQuery('body').hasClass('woocommerce-checkout');

    if (isCheckout) {
        // Pénztár: Csak a felületet frissítjük, nincs reload!
        window.updateShippingUI(pointData, true);
    } else {
        // Fiókom: AJAX mentés és oldal frissítés
        jQuery.ajax({
            url: exkluziv3d_kvikk_params.ajax_url,
            type: 'POST',
            data: {
                action: 'save_kvikk_point',
                security: exkluziv3d_kvikk_params.nonce,
                point: pointData
            },
            success: function(res) {
                if (res.success) {
                    location.reload();
                }
            }
        });
    }
};

// 3. UI Frissítő függvény (Ez írja át a mezőket a képernyőn)
window.updateShippingUI = function(point, isNew) {
    const $ = jQuery;
    
    // Szállítási árak leképezése (Kvikk beállításokból)
    const prices = ex3dGetKvikkPrices();
    const price = prices[point.courier.toLowerCase()] || 0;

    // Szövegek átírása
    $('#p-name').text(point.name);
    $('#p-address').text((point.zip || '') + ' ' + (point.city || '') + ', ' + (point.addr || point.address || ''));
    if (point.courier) $('#p-carrier').text(point.courier.toUpperCase());
    if ($('#p-price').length) $('#p-price').text(new Intl.NumberFormat('hu-HU').format(price) + ' Ft');

    // Megjelenítés
    $('#active-point-display').removeClass('d-none').show();
    
    // Érték mentése a rejtett mezőbe (ez megy a rendelésbe)
    $('#selected-kvikk-point').val(JSON.stringify(point)).trigger('change');

    // Inline validációs hibaüzenet törlése, ha pont kiválasztva
    $('#shipping-point-error').addClass('d-none');
    const $select = $('#checkout-saved-points');
    if ($select.length) {
        $select.closest('.mb-4').removeClass('ex3d-field-error');

        // A select mezőt szinkronban tartjuk a kártyával refresh után is
        const normalize = (v) => String(v || '').trim().toLowerCase();
        const pointSig = [
            normalize(point.courier),
            normalize(point.name),
            normalize(point.city),
            normalize(point.zip),
            normalize(point.addr || point.address)
        ].join('|');

        let matchedValue = '';
        $select.find('option[data-point]').each(function() {
            const opt = $(this).data('point') || {};
            const optSig = [
                normalize(opt.courier),
                normalize(opt.name),
                normalize(opt.city),
                normalize(opt.zip),
                normalize(opt.addr || opt.address)
            ].join('|');
            if (optSig === pointSig) {
                matchedValue = $(this).val();
                return false;
            }
        });

        window.ex3dSyncingSelect = true;
        $select.val(matchedValue || '');
        if ($select.hasClass('select2-hidden-accessible')) {
            $select.trigger('change.select2');
        }
        window.ex3dSyncingSelect = false;
    }

        // Step 1 "Tovább" gomb engedélyezése
        if (typeof window.updateStep1Button === 'function') { window.updateStep1Button(); }
        if (typeof window.saveCheckoutDraft === 'function') { window.saveCheckoutDraft(); }
        if (typeof window.ex3dRequestCheckoutRefresh === 'function') {
            window.ex3dRequestCheckoutRefresh('pickup');
        } else {
            $(document.body).trigger('update_checkout');
        }
    
    // Mentés felkínálása (ha új és be van lépve)
    if (isNew && $('body').hasClass('logged-in')) {
        $('#save-point-wrap').removeClass('d-none').show();
    } else {
        $('#save-point-wrap').addClass('d-none');
    }
};

// 4. Egyéb események (Törlés)
function ex3dClearDeletedPointFromCheckoutDraft(uid) {
    if (!uid || typeof window.localStorage === 'undefined') return;

    var storageKey = 'ex3d_checkout_draft_v1';
    var raw;
    try {
        raw = localStorage.getItem(storageKey);
    } catch (e) {
        raw = null;
    }
    if (!raw) return;

    var data;
    try {
        data = JSON.parse(raw);
    } catch (e) {
        data = null;
    }
    if (!data || typeof data !== 'object') return;

    var rawPoint = data['selected_kvikk_point'];
    if (!rawPoint) return;

    var point;
    try {
        point = JSON.parse(rawPoint);
    } catch (e) {
        point = null;
    }
    if (!point || typeof point !== 'object') return;

    if (point.uid && String(point.uid) === String(uid)) {
        data['selected_kvikk_point'] = '';
        try {
            localStorage.setItem(storageKey, JSON.stringify(data));
        } catch (e) {}
    }
}

function ex3dDeleteKvikkPoint(uid) {
    jQuery.post(exkluziv3d_kvikk_params.ajax_url, {
        action: 'delete_kvikk_point',
        security: exkluziv3d_kvikk_params.nonce,
        uid: uid
    }, function(res) {
        if (res.success) {
            var $card = jQuery('#point-' + uid);

            $card.fadeOut(200, function() {
                jQuery(this).remove();

                // Ha már nincs egyetlen mentett pont sem, jelenjen meg az üres állapot szövege.
                if (jQuery('#saved-points-list').find('.delete-point-btn').length === 0) {
                    jQuery('#saved-points-list').html('<div class="col-12"><p class="text-muted italic">Még nem mentettél el átvevőhelyet.</p></div>');
                }
            });

            ex3dClearDeletedPointFromCheckoutDraft(uid);
        }
    });
}

jQuery(document).ready(function($) {
    let kvikkDeleteUid = null;
    let kvikkDeleteModalInstance = null;

    $(document).on('click', '.delete-point-btn', function(e) {
        e.preventDefault();
        kvikkDeleteUid = $(this).data('uid');

        const modalEl = document.getElementById('kvikkDeleteModal');

        if (modalEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
            kvikkDeleteModalInstance = bootstrap.Modal.getOrCreateInstance(modalEl);
            kvikkDeleteModalInstance.show();
        } else {
            // Fallback: régi confirm, ha valamiért nincs Bootstrap modal
            if (confirm('Biztosan törlöd ezt az átvevőhelyet?')) {
                ex3dDeleteKvikkPoint(kvikkDeleteUid);
            }
        }
    });

    $(document).on('click', '#kvikkDeleteConfirmBtn', function() {
        if (!kvikkDeleteUid) {
            return;
        }

        ex3dDeleteKvikkPoint(kvikkDeleteUid);
        kvikkDeleteUid = null;

        if (kvikkDeleteModalInstance) {
            kvikkDeleteModalInstance.hide();
        }
    });
});