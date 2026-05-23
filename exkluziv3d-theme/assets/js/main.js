document.addEventListener('DOMContentLoaded', function () {
    // GLightbox + Plyr integráció a termék galériához
    if (typeof GLightbox === 'undefined') {
        return;
    }

    GLightbox({
        selector: '.glightbox',
        touchNavigation: true,
        loop: true,
        autoplayVideos: true,
        plyr: {
            config: {
                controls: ['play', 'progress', 'mute', 'volume'],
                settings: [],
                fullscreen: {
                    enabled: false,
                    fallback: false,
                    iosNative: false
                },
                youtube: {
                    noCookie: false,
                    rel: 0,
                    showinfo: 0,
                    iv_load_policy: 3,
                    modestbranding: 1
                }
            }
        }
    });
});
jQuery(document).ready(function($) {

    /* ==============================================
       1. ALAP FUNKCIÓK (Lightbox, Tooltip)
       ============================================== */
    if (typeof GLightbox !== 'undefined') {
        const lightbox = GLightbox({ selector: '.glightbox', touchNavigation: true, loop: true });
    }

    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });


    /* ==============================================
       SELECT2 INICIALIZÁLÁSA AZ ÁTVEVŐHELYHEZ
       ============================================== */
    function initShippingSelect2() {
        if ($.fn.select2) {
            $('.ex3d-select2').select2({
                placeholder: "-- Válassz átvevőhelyet --",
                allowClear: false,
                width: '100%',
                minimumResultsForSearch: Infinity,
                // Itt adhatunk neki egyedi stílust
                containerCssClass: "ex3d-select2-container",
                dropdownCssClass: "ex3d-select2-dropdown"
            });
        }
    }

    initShippingSelect2();

    // Ha a WooCommerce frissíti a pénztárt (AJAX), újra kell indítani
    $(document.body).on('updated_checkout', function() {
        initShippingSelect2();
    });

    /* ==============================================
       2. AJAX KERESŐ MODAL
       ============================================== */
    var searchModal = $('#search-modal');
    var searchField = $('#live-search-field');
    var searchResults = $('.live-search-results');
    var searchTimer;

    $(document).on('click', '#search-icon-trigger', function(e) {
        e.preventDefault();
        searchModal.fadeIn(300);
        setTimeout(() => searchField.focus(), 100);
    });

    $('.close-search-modal, .search-modal-overlay').on('click', function(e) {
        if (e.target !== this) return;
        searchModal.fadeOut(300);
    });

    searchField.on('input', function() {
        var term = $(this).val();
        clearTimeout(searchTimer);
        if (term.length < 3) {
            searchResults.find('.search-result-item, .search-no-results').remove();
            return;
        }
        $('.search-loader').show();
        searchTimer = setTimeout(function() {
            $.post(ajax_search_params.ajax_url, {
                action: 'exkluziv3d_live_search',
                term: term,
                security: ajax_search_params.security
            }, function(res) {
                $('.search-loader').hide();
                searchResults.find('.search-result-item, .search-no-results').remove();
                searchResults.append(res);
            });
        }, 500);
    });

    /* ==============================================
       3. KOSÁR FRISSÍTÉS ÉS MENNYISÉG
       ============================================== */
    var cartTimeout;
    $(document).on('change', 'input.qty', function() {
        if (cartTimeout) clearTimeout(cartTimeout);
        cartTimeout = setTimeout(function() {
            $('button[name="update_cart"]').prop('disabled', false).trigger('click');
        }, 800);
    });

    $(document).on('click', '.qty-plus, .qty-minus, .plus-btn, .minus-btn', function(e) {
        e.preventDefault();

        var $input = $(this).closest('.quantity-selector, .quantity-input-group').find('input.qty');
        if (!$input.length) return;

        var currentVal = parseFloat($input.val()) || 0;
        var stepAttr = $input.attr('step');
        var step = (!stepAttr || stepAttr === 'any') ? 1 : parseFloat(stepAttr);
        var min = parseFloat($input.attr('min'));
        var max = parseFloat($input.attr('max'));

        if (isNaN(step) || step <= 0) step = 1;
        if (isNaN(min)) min = 0;

        if ($(this).hasClass('qty-plus') || $(this).hasClass('plus-btn')) {
            var nextVal = currentVal + step;
            if (!isNaN(max) && nextVal > max) nextVal = max;
            $input.val(nextVal);
        } else {
            var prevVal = currentVal - step;
            if (prevVal < min) prevVal = min;
            $input.val(prevVal);
        }

        $input.trigger('change');
    });

    /* ==============================================
       4. KAPCSOLAT URLAP (AJAX)
       ============================================== */
    var $contactForm = $('#exkluziv3d-contact-form');
    if ($contactForm.length) {
        $contactForm.on('submit', function(e) {
            e.preventDefault();

            var form = this;
            var $form = $(this);
            var $submitBtn = $form.find('button[type="submit"]');
            var $spinner = $submitBtn.find('.spinner-border');
            var $messageBox = $('#form-message');

            if (form.checkValidity() === false) {
                e.stopPropagation();
                $form.addClass('was-validated');
                return;
            }

            $submitBtn.prop('disabled', true);
            $spinner.removeClass('d-none');
            $messageBox.removeClass('alert alert-success alert-danger').empty();

            $.ajax({
                url: $form.attr('action'),
                type: 'POST',
                dataType: 'json',
                data: $form.serialize()
            }).done(function(response) {
                if (response && response.success) {
                    $messageBox
                        .addClass('alert alert-success')
                        .text(response.data && response.data.message ? response.data.message : 'Uzenetedet elkuldtuk.');
                    form.reset();
                    $form.removeClass('was-validated');
                } else {
                    $messageBox
                        .addClass('alert alert-danger')
                        .text(response && response.data && response.data.message ? response.data.message : 'A kuldes sikertelen volt.');
                }
            }).fail(function() {
                $messageBox
                    .addClass('alert alert-danger')
                    .text('Szerver hiba tortent. Probald ujra kesobb.');
            }).always(function() {
                $submitBtn.prop('disabled', false);
                $spinner.addClass('d-none');
            });
        });
    }

     /* ==============================================
         5. PÉNZTÁR FOLYAMAT + OTP LOGIN
         ============================================== */
     if ($('body').hasClass('woocommerce-checkout')) {
        let currentStep = 1;
        const checkoutStorageKey = 'ex3d_checkout_draft_v1';
        const checkoutStepStorageKey = 'ex3d_checkout_step_v1';
        let checkoutRefreshTimer = null;
        let lastUpdatedCheckoutAt = 0;

        $(document.body).on('updated_checkout', function() {
            lastUpdatedCheckoutAt = Date.now();
        });

        function forceUpdateOrderReviewViaAjax() {
            if (typeof wc_checkout_params === 'undefined') return;
            var $checkoutForm = $('form.checkout');
            if (!$checkoutForm.length) return;

            var url = String(wc_checkout_params.wc_ajax_url || '').replace('%%endpoint%%', 'update_order_review');
            if (!url) return;

            $.ajax({
                type: 'POST',
                url: url,
                data: {
                    security: wc_checkout_params.update_order_review_nonce,
                    payment_method: $('input[name="payment_method"]:checked').val() || '',
                    post_data: $checkoutForm.serialize()
                },
                success: function(result) {
                    if (!result || !result.fragments) return;
                    $.each(result.fragments, function(selector, html) {
                        var $target = $(selector);
                        if ($target.length) {
                            $target.replaceWith(html);
                        }
                    });
                    $(document.body).trigger('updated_checkout');
                }
            });
        }

        function requestCheckoutRefresh(reason) {
            if (!$('body').hasClass('woocommerce-checkout')) return;
            if (checkoutRefreshTimer) clearTimeout(checkoutRefreshTimer);
            checkoutRefreshTimer = setTimeout(function() {
                var requestStartedAt = Date.now();
                var $checkoutForm = $('form.checkout');
                if ($checkoutForm.length) {
                    $checkoutForm.trigger('update');
                }
                $(document.body).trigger('update_checkout');
                if (reason === 'payment' || reason === 'step3') {
                    $(document.body).trigger('payment_method_selected');
                }

                // Fallback: ha valami script konfliktus miatt nem fut le a Woo update handler,
                // akkor közvetlen AJAX hívással frissítjük a fragmenteket.
                setTimeout(function() {
                    if (lastUpdatedCheckoutAt < requestStartedAt) {
                        forceUpdateOrderReviewViaAjax();
                    }
                }, 700);
            }, 40);
        }

        // Globális hook, hogy más checkout scriptek egységesen ezt használják.
        window.ex3dRequestCheckoutRefresh = requestCheckoutRefresh;

        // Kezdeti DOM állapot kényszerítése (BFCache & race condition védelem)
        // step-1 látható, minden más zárolt
        $('#step-1').removeClass('d-none step-locked');
        $('.checkout-step-panel').not('#step-1').addClass('d-none step-locked');

        // BFCache: böngésző vissza-navigálásnál a mentett lépés visszaállítása
        window.addEventListener('pageshow', function(e) {
            if (e.persisted) {
                restoreCurrentStep();
            }
        });

        function saveCurrentStep(step) {
            try { localStorage.setItem(checkoutStepStorageKey, String(step)); } catch (e) {}
        }

        function getSavedStep() {
            var raw = '1';
            try { raw = localStorage.getItem(checkoutStepStorageKey) || '1'; } catch (e) { raw = '1'; }
            var step = parseInt(raw, 10);
            if (!step || step < 1 || step > 3) return 1;
            return step;
        }

        function getRestorableStep() {
            var savedStep = getSavedStep();
            var target = 1;
            if (savedStep >= 2 && validateStep1(false)) {
                target = 2;
            }
            if (savedStep >= 3 && validateStep1(false) && validateStep2(false)) {
                target = 3;
            }
            return target;
        }

        function restoreCurrentStep() {
            switchStep(getRestorableStep());
        }
        // --- Gomb engedélyezési logika ---
        // Globálisan elérhető, hogy a kvikk-map-handler is hívhassa
        window.updateStep1Button = function() {
            var hasPoint = !!$('#selected-kvikk-point').val();
            var $btn = $('#step-1 .next-step[data-next="2"]');
            $btn.prop('disabled', !hasPoint).attr('aria-disabled', !hasPoint);
        };

        function updateStep2Button() {
            var ok = isStep2Valid(false);
            var $btn = $('#step-2 .next-step[data-next="3"]');
            $btn.prop('disabled', !ok).attr('aria-disabled', !ok);
            return ok;
        }

        function getStep2InvalidField() {
            var invalid = null;
            $('#step-2').find('input, select, textarea').each(function() {
                if (invalid) return;
                var $f = $(this);
                if ($f.is(':disabled') || $f.attr('type') === 'hidden' || $f.is('[type="button"], [type="submit"], [type="reset"]')) return;
                if (!$f.is(':visible')) return;
                if (typeof this.checkValidity === 'function' && !this.checkValidity()) invalid = this;
            });
            return invalid;
        }

        function isStep2Valid(showErrors) {
            var invalidField = getStep2InvalidField();
            if (!invalidField) {
                $('#billing-step-error').addClass('d-none');
                return true;
            }
            if (showErrors) {
                $('#billing-step-error').removeClass('d-none');
                invalidField.reportValidity();
                invalidField.focus();
                $('#billing-step-error')[0].scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
            return false;
        }

        function validateStep1(showErrors) {
            var ok = !!$('#selected-kvikk-point').val();
            var $select = $('#checkout-saved-points');
            if (ok) {
                $('#shipping-point-error').addClass('d-none');
                if ($select.length) {
                    $select.closest('.mb-4').removeClass('ex3d-field-error');
                }
                return true;
            }
            if (showErrors) {
                $('#shipping-point-error').removeClass('d-none');
                if ($select.length) {
                    $select.closest('.mb-4').addClass('ex3d-field-error');
                }
                if ($('#shipping-point-error').length) {
                    $('#shipping-point-error')[0].scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }
            }
            return false;
        }

        function validateStep2(showErrors) {
            return isStep2Valid(showErrors);
        }

        function saveCheckoutDraft() {
            var data = {};
            $('form.checkout').find('input, select, textarea').each(function() {
                var $field = $(this);
                var name = $field.attr('name');
                if (!name) return;
                if ($field.is('[type="password"], [type="file"]')) return;
                if ($field.is('[type="radio"]')) {
                    if ($field.is(':checked')) data[name] = $field.val();
                    return;
                }
                if ($field.is('[type="checkbox"]')) {
                    data[name] = $field.is(':checked');
                    return;
                }
                data[name] = $field.val();
            });
            try { localStorage.setItem(checkoutStorageKey, JSON.stringify(data)); } catch (e) {}
        }
        window.saveCheckoutDraft = saveCheckoutDraft;

        function restoreCheckoutDraft() {
            var raw = null;
            try { raw = localStorage.getItem(checkoutStorageKey); } catch (e) { raw = null; }
            if (!raw) return;

            var data = null;
            try { data = JSON.parse(raw); } catch (e) { data = null; }
            if (!data || typeof data !== 'object') return;

            Object.keys(data).forEach(function(name) {
                var value = data[name];
                var $fields = $('form.checkout').find('[name="' + name.replace(/"/g, '\\"') + '"]');
                if (!$fields.length) return;

                var $first = $fields.first();
                if ($first.is('[type="radio"]')) {
                    if (!$fields.is(':checked')) $fields.filter('[value="' + String(value).replace(/"/g, '\\"') + '"]').prop('checked', true).trigger('change');
                    return;
                }
                if ($first.is('[type="checkbox"]')) {
                    if (!$first.is(':checked')) $first.prop('checked', !!value).trigger('change');
                    return;
                }
                if (!$first.val()) $first.val(value).trigger('change');
            });

            var rawPoint = $('#selected-kvikk-point').val();
            if (rawPoint && typeof window.updateShippingUI === 'function') {
                try { window.updateShippingUI(JSON.parse(rawPoint), false); } catch (e) {}
            }
        }

        // Kezdeti állapot beállítása
        window.updateStep1Button();
        updateStep2Button();
        restoreCheckoutDraft();
        setTimeout(function() {
            window.updateStep1Button();
            updateStep2Button();
        }, 100);

        // Form draft mentés minden mezőváltozáskor
        $(document).on('input change', 'form.checkout input, form.checkout select, form.checkout textarea', function() {
            saveCheckoutDraft();
            if ($(this).closest('#step-2').length) {
                if (updateStep2Button()) $('#billing-step-error').addClass('d-none');
            }
        });

        // --- Next gomb: háromrétegű védelem ---
        // 1. réteg: a gomb disabled → klikk esemény nem tüzel (natív)
        // 2. réteg: JS validáció → return ha nincs pont
        // 3. réteg: CSS step-locked → DevTools-bypass ellen
        $(document).on('click', '.next-step', function(e) {
            e.preventDefault();
            e.stopImmediatePropagation();

            var target = parseInt($(this).data('next'), 10);

            // Step 1: pont kiválasztás kötelező
            if (target >= 2 && !validateStep1(true)) return false;

            // Step 2: HTML5 validáció
            if (target >= 3 && !validateStep2(true)) return false;

            switchStep(target);
        });

        // Timeline pontok kattinthatók (előre csak valid állapotban)
        $(document).on('click keydown', '.checkout-steps-nav .step-item', function(e) {
            if (e.type === 'keydown' && e.key !== 'Enter' && e.key !== ' ') return;
            e.preventDefault();

            var target = parseInt($(this).data('step'), 10);
            if (!target || target === currentStep) return;

            if (target < currentStep) {
                switchStep(target);
                return;
            }

            if (target >= 2 && !validateStep1(true)) return;
            if (target >= 3 && !validateStep2(true)) {
                switchStep(2);
                return;
            }

            switchStep(target);
        });

        $(document).on('click', '.prev-step', function(e) {
            e.preventDefault();
            switchStep(parseInt($(this).data('prev'), 10));
        });

        function maybeShowOtpCheckoutModal(step) {
            if (step !== 1) return;
            if ($('body').hasClass('logged-in')) return;
            if (window.ex3dOtpCheckoutModalShown) return;
            var modalEl = document.getElementById('ex3d-otp-checkout-modal');
            if (!modalEl || typeof bootstrap === 'undefined' || !bootstrap.Modal) return;
            window.ex3dOtpCheckoutModalShown = true;
            var modal = bootstrap.Modal.getOrCreateInstance(modalEl, {backdrop: 'static'});
            modal.show();
        }

        function switchStep(step) {
            // step-locked eltávolítása a célpanelről, visszaállítás a többire
            $('.checkout-step-panel').addClass('d-none step-locked');
            var $panel = $('#step-' + step);
            $panel.removeClass('d-none step-locked step-entering');

            // Belépési animáció
            requestAnimationFrame(function() {
                $panel.addClass('step-entering');
                setTimeout(function() { $panel.removeClass('step-entering'); }, 500);
            });

            $('.step-item').removeClass('active completed');
            $('.step-item[data-step="' + step + '"]').addClass('active');
            for (var i = 1; i < step; i++) {
                $('.step-item[data-step="' + i + '"]').addClass('completed');
            }
            currentStep = step;
            saveCurrentStep(step);
            updateStep2Button();

            // görgetés szándékosan kikapcsolva

            // AOS frissítése az újonnan láthatóvá vált elemekre
            if (typeof AOS !== 'undefined') { setTimeout(function() { AOS.refresh(); }, 60); }

            // Frissítés a fizetéshez
            if (step === 3) {
                requestCheckoutRefresh('step3');
            }

            // OTP belépés modal az 1. lépésnél (vendégeknek)
            maybeShowOtpCheckoutModal(step);
        }

        // Kezdeti lépés: mentett állapot visszaállítása (validációval védve)
        restoreCurrentStep();

        // Oldalbetöltéskor is ellenőrizzük az aktuális lépést az OTP modalhoz
        maybeShowOtpCheckoutModal(currentStep || 1);

        // OTP modal extra UI: sötétebb háttér + vendégként vásárlás
        var $otpModal = $('#ex3d-otp-checkout-modal');
        if ($otpModal.length) {
            $otpModal.on('shown.bs.modal', function() {
                $('.modal-backdrop').addClass('ex3d-otp-backdrop');
            });
            $otpModal.on('hidden.bs.modal', function() {
                $('.modal-backdrop').removeClass('ex3d-otp-backdrop');
            });

            $(document).on('click', '#ex3d-otp-guest-continue', function() {
                var modalEl = document.getElementById('ex3d-otp-checkout-modal');
                if (modalEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                    var modal = bootstrap.Modal.getInstance(modalEl) || bootstrap.Modal.getOrCreateInstance(modalEl);
                    modal.hide();
                }
                window.ex3dOtpCheckoutModalShown = true;
            });
        }


        // Pont választó change handler (egyetlen példány)
        $(document).on('change', '#checkout-saved-points', function() {
            if (window.ex3dSyncingSelect) return;
            var val = $(this).val();
            if (val === 'new_map') {
                if (typeof window.openKvikkMap === 'function') window.openKvikkMap();
                $(this).val('');
            } else if (typeof val === 'string' && val.indexOf('saved_') === 0) {
                var data = $(this).find(':selected').data('point');
                if (data && typeof window.updateShippingUI === 'function') {
                    window.updateShippingUI(data, false);
                }
            }
            if (val && val !== 'new_map') {
                $('#shipping-point-error').addClass('d-none');
                $(this).closest('.mb-4').removeClass('ex3d-field-error');
            }
            setTimeout(window.updateStep1Button, 60);
            saveCheckoutDraft();

            // Szállítási sor/összeg azonnali frissítése a 3. lépés összegzéséhez
            requestCheckoutRefresh('pickup');
        });

        // Rejtett csomagpont mező módosítása esetén is kötelező az újraszámolás.
        $(document).on('change', '#selected-kvikk-point', function() {
            requestCheckoutRefresh('pickup');
        });

        // Térképes pontválasztó gomb (select nélküli módhoz is)
        $(document).on('click', '#open-kvikk-map-btn, #change-point-btn', function(e) {
            e.preventDefault();
            if (typeof window.openKvikkMap === 'function') {
                window.openKvikkMap();
            }
        });

        // Kiválasztott pont törlése
        $(document).on('click', '#clear-point-btn', function(e) {
            e.preventDefault();
            $('#selected-kvikk-point').val('').trigger('change');
            $('#active-point-display').addClass('d-none').hide();
            $('#shipping-point-error').removeClass('d-none');

            var $select = $('#checkout-saved-points');
            if ($select.length) {
                $select.val('');
                $select.closest('.mb-4').addClass('ex3d-field-error');
            }

            if (typeof window.updateStep1Button === 'function') {
                window.updateStep1Button();
            }

            if ($('#save_point_to_account').length) {
                $('#save_point_to_account').prop('checked', false);
                $('#save-point-wrap').addClass('d-none').hide();
            }
        });

        function ex3dUpdatePlaceOrderDisabled() {
            var $btn   = $('#place_order');
            var $terms = $('#terms');
            if (!$btn.length || !$terms.length) return;

            var checked = $terms.is(':checked');
            $btn.prop('disabled', !checked)
                .attr('aria-disabled', checked ? 'false' : 'true')
                .toggleClass('disabled', !checked);
        }

        // Terms checkbox validáció + gomb letiltása a 3. lépésben
        $(document).on('change', '#terms', function() {
            if ($(this).is(':checked')) {
                $('#terms-step-error').addClass('d-none');
            }
            ex3dUpdatePlaceOrderDisabled();
        });

        // Place order kattintáskor továbbra is védekezünk (fallback)
        $(document).on('click', '#place_order', function(e) {
            var $terms = $('#terms');
            if (!$terms.length) return;
            if (!$terms.is(':checked')) {
                e.preventDefault();
                e.stopImmediatePropagation();
                $('#terms-step-error').removeClass('d-none');
                $terms.trigger('focus');
                ex3dUpdatePlaceOrderDisabled();
                return false;
            }
            $('#terms-step-error').addClass('d-none');
        });

        // Enter/implicit submit esetére is védjük
        $(document).on('submit', 'form.checkout', function(e) {
            var $terms = $('#terms');
            if (!$terms.length) return;
            if (!$terms.is(':checked')) {
                e.preventDefault();
                $('#terms-step-error').removeClass('d-none');
                ex3dUpdatePlaceOrderDisabled();
                return false;
            }
            $('#terms-step-error').addClass('d-none');
        });

        // Initial állapot: ha nincs bepipálva, legyen inaktív a gomb
        ex3dUpdatePlaceOrderDisabled();

        // WooCommerce AJAX frissítés után (payment / order_review) újragombosítjuk az állapotot
        $(document.body).on('updated_checkout payment_method_selected', function() {
            ex3dUpdatePlaceOrderDisabled();
        });
    }
    
    /* ==============================================
       ÁLTALÁNOS OTP LOGIN (checkout + account)
       ============================================== */
    if (typeof ex3dOtpParams === 'object') {
        var $otpBox = $('#ex3d-otp-checkout-box, #ex3d-otp-account-box');
        if ($otpBox.length) {
            var $otpEmail      = $('#ex3d-otp-email');
            var $otpCode       = $('#ex3d-otp-code'); // rejtett mező checkout esetén, látható az account oldalon
            var $otpSendBtn    = $('#ex3d-otp-send');
            var $otpVerify     = $('#ex3d-otp-verify');
            var $otpMsg        = $('#ex3d-otp-message');
            var $otpCodeWrap   = $('#ex3d-otp-code-wrapper');
            var $otpEmailDisp  = $('#ex3d-otp-email-display');
            var $otpDigits     = $('.ex3d-otp-digit');
            var isCheckoutOtp  = $('#ex3d-otp-checkout-box').length > 0;
            var isAccountOtp   = $('#ex3d-otp-account-box').length > 0;
            var usingMultiDigits = $otpDigits.length === 6;
            var $otpResendBtn   = $('#ex3d-otp-resend');
            var $otpEmailRow    = $('#ex3d-otp-email-row');
            var $otpConsentWrap = $('#ex3d-otp-consent-wrap');
            var $otpConsent     = $('#ex3d-otp-consent');
            var $otpModalTitle  = $('#ex3d-otp-checkout-modal-label');

            var otpSending        = false;
            var otpVerifying      = false;
            var resendAvailableAt = 0;
            var otpNeedsConsent   = false;
            var otpTitleOtp       = $otpModalTitle.length ? $otpModalTitle.text() : '';
            var otpTitlePassword  = 'Belépés jelszóval';

            function ex3dNormalizeOtp(value) {
                return String(value || '').replace(/\D+/g, '').slice(0, 6);
            }

            function ex3dSetOtpMessage(text, type) {
                $otpMsg.removeClass('text-success text-danger');
                if (type === 'success') $otpMsg.addClass('text-success');
                if (type === 'error') $otpMsg.addClass('text-danger');
                $otpMsg.text(text || '');
            }

            function ex3dUpdateResendState() {
                if (!resendAvailableAt) return;
                var now = Date.now();
                var remainingMs = resendAvailableAt - now;
                if (remainingMs <= 0) {
                    if (isCheckoutOtp && $otpResendBtn.length) {
                        $otpResendBtn.prop('disabled', false).attr('aria-disabled', 'false');
                        var readyTitle = 'Kód újraküldése';
                        $otpResendBtn.attr('title', readyTitle).attr('data-bs-original-title', readyTitle);
                    } else {
                        $otpSendBtn.prop('disabled', false).attr('aria-disabled', 'false');
                        $otpSendBtn.text('Kód küldése');
                    }
                    resendAvailableAt = 0;
                    return;
                }
                var seconds = Math.ceil(remainingMs / 1000);
                if (isCheckoutOtp && $otpResendBtn.length) {
                    $otpResendBtn.prop('disabled', true).attr('aria-disabled', 'true');
                    var title = 'Kód újraküldése ' + seconds + ' mp múlva';
                    $otpResendBtn.attr('title', title).attr('data-bs-original-title', title);
                } else {
                    $otpSendBtn.prop('disabled', true).attr('aria-disabled', 'true');
                    $otpSendBtn.text('Újraküldés (' + seconds + 's)');
                }
                window.setTimeout(ex3dUpdateResendState, 500);
            }

            function ex3dGetCombinedDigits() {
                if (!usingMultiDigits) {
                    return ex3dNormalizeOtp($otpCode.val());
                }
                var code = '';
                $otpDigits.each(function() {
                    var v = String($(this).val() || '').replace(/\D+/g, '');
                    if (v) {
                        code += v.charAt(0);
                    }
                });
                return ex3dNormalizeOtp(code);
            }

            function ex3dSyncHiddenCodeAndButton() {
                var code = ex3dGetCombinedDigits();
                $otpCode.val(code);
                $otpVerify.prop('disabled', code.length !== 6);
            }

            function ex3dInitMultiDigitInputs() {
                if (!usingMultiDigits) return;

                $otpDigits.each(function(index) {
                    var $field = $(this);

                    $field.on('input', function() {
                        var val = String($field.val() || '').replace(/\D+/g, '');
                        if (val.length > 1) {
                            val = val.charAt(val.length - 1);
                        }
                        $field.val(val);

                        if (val && index < $otpDigits.length - 1) {
                            $otpDigits.eq(index + 1).trigger('focus');
                        }

                        ex3dSetOtpMessage('', null);
                        ex3dSyncHiddenCodeAndButton();
                    });

                    $field.on('keydown', function(e) {
                        if (e.key === 'Backspace' && !$field.val() && index > 0) {
                            e.preventDefault();
                            var $prev = $otpDigits.eq(index - 1);
                            $prev.val('');
                            $prev.trigger('focus');
                            ex3dSyncHiddenCodeAndButton();
                        }
                    });
                });

                // Paste támogatás az első mezőre
                $otpDigits.first().on('paste', function(e) {
                    e.preventDefault();
                    var text = (e.originalEvent.clipboardData || window.clipboardData).getData('text') || '';
                    var digits = ex3dNormalizeOtp(text);
                    for (var i = 0; i < $otpDigits.length; i++) {
                        $otpDigits.eq(i).val(digits.charAt(i) || '');
                    }
                    ex3dSyncHiddenCodeAndButton();
                    var lastIndex = Math.min(digits.length, $otpDigits.length) - 1;
                    if (lastIndex >= 0) {
                        $otpDigits.eq(lastIndex).trigger('focus');
                    }
                });

                // induláskor biztosan üres állapot
                $otpDigits.val('');
                ex3dSyncHiddenCodeAndButton();
            }

            $otpEmail.on('input', function() {
                ex3dSetOtpMessage('', null);
            });

            if (!usingMultiDigits) {
                // Egymezős kód bevitel (My Account oldal)
                $otpCode.on('input', function() {
                    var normalized = ex3dNormalizeOtp($(this).val());
                    $(this).val(normalized.replace(/(\d{3})(\d{0,3})/, function(_, a, b) {
                        return b ? a + ' ' + b : a;
                    }));
                    ex3dSetOtpMessage('', null);
                    $otpVerify.prop('disabled', normalized.length !== 6);
                });
            } else {
                ex3dInitMultiDigitInputs();
            }

            $otpSendBtn.on('click', function() {
                if (otpSending) return;

                var email = String($otpEmail.val() || '').trim();
                if (!email) {
                    ex3dSetOtpMessage('Kérlek, add meg az email címedet.', 'error');
                    $otpEmail.trigger('focus');
                    return;
                }

                otpSending = true;
                $otpSendBtn.prop('disabled', true).attr('aria-disabled', 'true');
                ex3dSetOtpMessage('Kód küldése folyamatban...', null);

                $.ajax({
                    url: ex3dOtpParams.ajax_url,
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        action: 'ex3d_otp_request',
                        nonce: ex3dOtpParams.request_nonce,
                        email: email,
                        context: ex3dOtpParams.context || 'checkout'
                    }
                }).done(function(resp) {
                    if (resp && resp.success) {
                        var userExists = null;
                        if (resp.data && typeof resp.data.user_exists !== 'undefined') {
                            userExists = !!resp.data.user_exists;
                        }
                        if (usingMultiDigits) {
                            // 6 mezős kód bevitel (checkout + account)
                            if ($otpEmailDisp.length) {
                                $otpEmailDisp.text(email);
                            }
                            if ($otpCodeWrap.length) {
                                $otpCodeWrap.removeClass('d-none');
                            }
                            if ($otpEmailRow.length) {
                                $otpEmailRow.addClass('d-none');
                            } else {
                                $otpEmail.prop('readonly', true).addClass('bg-light');
                            }
                            $otpDigits.val('');
                            ex3dSyncHiddenCodeAndButton();
                            $otpDigits.first().trigger('focus');

                            if (isCheckoutOtp && $otpResendBtn.length) {
                                $otpSendBtn.addClass('d-none');
                                $otpResendBtn.removeClass('d-none');
                                $otpVerify.removeClass('d-none');
                            }

                            // GDPR blokk csak új fiók létrehozásánál jelenjen meg
                            otpNeedsConsent = !!($otpConsentWrap.length && userExists === false);
                            if (otpNeedsConsent) {
                                $otpConsent.prop('checked', false);
                                $otpConsentWrap.removeClass('d-none');
                            } else if ($otpConsentWrap.length) {
                                $otpConsentWrap.addClass('d-none');
                            }
                        } else {
                            // Fallback: egymezős kód bevitel
                            $otpCode.prop('disabled', false).attr('aria-disabled', 'false');
                            $otpCode.trigger('focus');
                        }

                        ex3dSetOtpMessage(resp.data && resp.data.message ? resp.data.message : 'Elküldtük a belépési kódot. Ha nem érkezik meg pár percen belül, nézd meg a spam és promóciók mappát is.', 'success');
                        var cooldown = (resp.data && resp.data.resend_after ? resp.data.resend_after : (ex3dOtpParams.resend_seconds || 60)) * 1000;
                        resendAvailableAt = Date.now() + cooldown;
                        ex3dUpdateResendState();
                    } else {
                        var msg = resp && resp.data && resp.data.message ? resp.data.message : 'A kód küldése nem sikerült. Próbáld újra.';
                        ex3dSetOtpMessage(msg, 'error');
                        $otpSendBtn.prop('disabled', false).attr('aria-disabled', 'false');
                    }
                }).fail(function() {
                    ex3dSetOtpMessage('A kód küldése nem sikerült. Próbáld újra.', 'error');
                    $otpSendBtn.prop('disabled', false).attr('aria-disabled', 'false');
                }).always(function() {
                    otpSending = false;
                });
            });

            $otpVerify.on('click', function() {
                if (otpVerifying) return;

                var email = String($otpEmail.val() || '').trim();
                var code  = ex3dGetCombinedDigits();
                var consentOk = true;

                if (isCheckoutOtp && $otpConsentWrap.length && !$otpConsentWrap.hasClass('d-none')) {
                    consentOk = $otpConsent.is(':checked');
                }

                if (!email || code.length !== 6) {
                    ex3dSetOtpMessage('Kérlek, add meg az email címedet és a kódot.', 'error');
                    return;
                }

                if (!consentOk) {
                    ex3dSetOtpMessage('A fiók létrehozásához kérlek, fogadd el az adatkezelési tájékoztatót.', 'error');
                    return;
                }

                otpVerifying = true;
                $otpVerify.prop('disabled', true).attr('aria-disabled', 'true');
                ex3dSetOtpMessage('Kód ellenőrzése...', null);

                $.ajax({
                    url: ex3dOtpParams.ajax_url,
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        action: 'ex3d_otp_verify',
                        nonce: ex3dOtpParams.verify_nonce,
                        email: email,
                        code: code,
                        context: ex3dOtpParams.context || 'checkout',
                        consent: consentOk ? '1' : '',
                        redirect_to: window.location.href
                    }
                }).done(function(resp) {
                    if (resp && resp.success) {
                        ex3dSetOtpMessage(resp.data && resp.data.message ? resp.data.message : 'Sikeres azonosítás, kérlek várj...', 'success');
                        var redirect = resp.data && resp.data.redirect ? resp.data.redirect : window.location.href;
                        window.location.href = redirect;
                    } else {
                        var msg = resp && resp.data && resp.data.message ? resp.data.message : 'A kód nem érvényes vagy lejárt.';
                        ex3dSetOtpMessage(msg, 'error');
                        if (usingMultiDigits) {
                            $otpDigits.val('');
                            ex3dSyncHiddenCodeAndButton();
                            if ($otpDigits.length) {
                                $otpDigits.first().trigger('focus');
                            }
                        } else if ($otpCode.length) {
                            $otpCode.val('');
                            $otpVerify.prop('disabled', true).attr('aria-disabled', 'true');
                        }
                    }
                }).fail(function() {
                    ex3dSetOtpMessage('A kód ellenőrzése nem sikerült. Próbáld újra.', 'error');
                    if (usingMultiDigits) {
                        $otpDigits.val('');
                        ex3dSyncHiddenCodeAndButton();
                    }
                    if (!usingMultiDigits) {
                        $otpVerify.prop('disabled', false).attr('aria-disabled', 'false');
                    }
                }).always(function() {
                    otpVerifying = false;
                });
            });
        
            // Újraküldés ikon (csak checkout modalban használjuk)
            if (isCheckoutOtp && $otpResendBtn.length && typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
                new bootstrap.Tooltip($otpResendBtn[0]);

                $otpResendBtn.on('click', function() {
                    // Küldés ugyanazzal a logikával, mint az első gombnál.
                    if (otpSending) return;

                    var email = String($otpEmail.val() || '').trim();
                    if (!email) {
                        ex3dSetOtpMessage('Kérlek, add meg az email címedet.', 'error');
                        return;
                    }

                    otpSending = true;
                    $otpResendBtn.prop('disabled', true).attr('aria-disabled', 'true');
                    ex3dSetOtpMessage('Kód újraküldése folyamatban...', null);

                    $.ajax({
                        url: ex3dOtpParams.ajax_url,
                        type: 'POST',
                        dataType: 'json',
                        data: {
                            action: 'ex3d_otp_request',
                            nonce: ex3dOtpParams.request_nonce,
                            email: email,
                            context: ex3dOtpParams.context || 'checkout'
                        }
                    }).done(function(resp) {
                        if (resp && resp.success) {
                            ex3dSetOtpMessage(resp.data && resp.data.message ? resp.data.message : 'Elküldtük a belépési kódot. Ha nem érkezik meg pár percen belül, nézd meg a spam és promóciók mappát is.', 'success');
                            var cooldown = (resp.data && resp.data.resend_after ? resp.data.resend_after : (ex3dOtpParams.resend_seconds || 60)) * 1000;
                            resendAvailableAt = Date.now() + cooldown;
                            ex3dUpdateResendState();
                        } else {
                            var msg = resp && resp.data && resp.data.message ? resp.data.message : 'A kód küldése nem sikerült. Próbáld újra.';
                            ex3dSetOtpMessage(msg, 'error');
                        }
                    }).fail(function() {
                        ex3dSetOtpMessage('A kód küldése nem sikerült. Próbáld újra.', 'error');
                    }).always(function() {
                        otpSending = false;
                    });
                });
            }
        
            // Jelszavas login váltás (csak checkout modalban releváns)
            $(document).on('click', '#ex3d-switch-to-password', function(e) {
                e.preventDefault();
                $('#ex3d-otp-view').addClass('d-none');
                $('#ex3d-password-view').removeClass('d-none');
                ex3dSetOtpMessage('', null);
                if ($otpModalTitle.length) {
                    $otpModalTitle.text(otpTitlePassword);
                }
            });

            $(document).on('click', '#ex3d-switch-to-otp', function(e) {
                e.preventDefault();
                $('#ex3d-password-view').addClass('d-none');
                $('#ex3d-otp-view').removeClass('d-none');
                ex3dSetOtpMessage('', null);
                if ($otpModalTitle.length && otpTitleOtp) {
                    $otpModalTitle.text(otpTitleOtp);
                }
            });

            $(document).on('click', '#ex3d-password-login-btn', function() {
                var loginVal = String($('#ex3d-password-login').val() || '').trim();
                var passVal  = String($('#ex3d-password-field').val() || '');
                if (!loginVal || !passVal) {
                    ex3dSetOtpMessage('Kérlek, töltsd ki az összes mezőt.', 'error');
                    return;
                }

                ex3dSetOtpMessage('Bejelentkezés folyamatban...', null);

                $.ajax({
                    url: ex3dOtpParams.ajax_url,
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        action: 'ex3d_password_login',
                        nonce: ex3dOtpParams.password_nonce,
                        login: loginVal,
                        password: passVal,
                        redirect_to: window.location.href
                    }
                }).done(function(resp) {
                    if (resp && resp.success) {
                        ex3dSetOtpMessage(resp.data && resp.data.message ? resp.data.message : 'Sikeres bejelentkezés, kérlek várj...', 'success');
                        var redirect = resp.data && resp.data.redirect ? resp.data.redirect : window.location.href;
                        window.location.href = redirect;
                    } else {
                        var msg = resp && resp.data && resp.data.message ? resp.data.message : 'A bejelentkezés nem sikerült. Ellenőrizd az adatokat.';
                        ex3dSetOtpMessage(msg, 'error');
                    }
                }).fail(function() {
                    ex3dSetOtpMessage('A bejelentkezés nem sikerült. Próbáld újra.', 'error');
                });
            });
        }
    }
});


// Fejléc "Bejelentkezés" ikon és Fiókom oldali CTA: globális OTP/jelszavas modal megnyitása, oldalváltás nélkül
jQuery(function($) {
    var $triggers = $('#ex3d-header-login, #ex3d-open-otp-modal-account');
    if ($triggers.length && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        $triggers.on('click', function(e) {
            // Ha valamiért mégis be lenne jelentkezve, engedjük a My Account oldalra navigálni (header link)
            if ($('body').hasClass('logged-in') && this.id === 'ex3d-header-login') {
                return;
            }

            e.preventDefault();
            var modalEl = document.getElementById('ex3d-otp-checkout-modal');
            if (!modalEl) return;

            var modal = bootstrap.Modal.getInstance(modalEl) || bootstrap.Modal.getOrCreateInstance(modalEl, {backdrop: 'static'});
            modal.show();
        });
    }
});


// Telefonszám formázása: magyar számoknál "+36 20 123 1234" minta, más országot békén hagyjuk
jQuery(function($) {
    function ex3dFormatHuPhone(raw) {
        if (!raw) return null;
        var digits = String(raw).replace(/\D+/g, '');
        if (!digits) return null;

        var nsn = '';
        if (digits.indexOf('0036') === 0 && digits.length === 13) {
            nsn = digits.slice(4); // 0036 + 9 számjegy
        } else if (digits.indexOf('36') === 0 && digits.length === 11) {
            nsn = digits.slice(2); // 36 + 9 számjegy
        } else if (digits.indexOf('06') === 0 && digits.length === 11) {
            nsn = digits.slice(2); // 06 + 9 számjegy
        } else if (digits.length === 9) {
            nsn = digits; // csak a belföldi 9 számjegy
        } else {
            return null; // nem tipikus magyar forma, nem formázzuk
        }

        if (nsn.length !== 9) {
            return null;
        }

        var part1 = nsn.slice(0, 2);
        var part2 = nsn.slice(2, 5);
        var part3 = nsn.slice(5);

        return '+36 ' + part1 + ' ' + part2 + ' ' + part3;
    }

    function ex3dApplyPhoneFormat() {
        var $field = $('#billing_phone');
        if (!$field.length) return;
        var raw = $.trim($field.val() || '');
        if (!raw) return;
        var formatted = ex3dFormatHuPhone(raw);
        if (formatted) {
            $field.val(formatted);
        }
    }

    // Blur eseményen formázunk, hogy az autocomplete zavartalanul működjön
    $(document).on('blur', '#billing_phone', ex3dApplyPhoneFormat);
});


// Névmezők automatikus normalizálása: csak az első betű nagy, a többi kis
jQuery(function($) {
    function ex3dNormalizeNameValue(value) {
        if (!value) return '';
        var trimmed = String(value).trim();
        if (!trimmed) return '';
        var first = trimmed.charAt(0).toLocaleUpperCase('hu-HU');
        var rest  = trimmed.slice(1).toLocaleLowerCase('hu-HU');
        return first + rest;
    }

    $(document).on('blur', '#billing_first_name, #billing_last_name', function() {
        var normalized = ex3dNormalizeNameValue($(this).val());
        $(this).val(normalized);
    });
});


// Gombfelirat kezelése (stabilan, AJAX újrarender után is) + kosár toast
jQuery(function($) {
    $(document.body).on('adding_to_cart', function(event, $button) {
        if (!$button || !$button.length || !$button.closest('.product-card').length) return;
        $button.addClass('loading');
    });

    $(document.body).on('added_to_cart', function(event, fragments, cartHash, $button) {
        var productName = '';

        if ($button && $button.length) {
            // Próbáljuk meg a termék nevét a kártyáról vagy single oldalról kiolvasni.
            var $cardTitle = $button.closest('.product-card').find('.product-title a');
            if ($cardTitle.length) {
                productName = $.trim($cardTitle.text());
            } else {
                var $singleTitle = $('.single-product .product_title');
                if ($singleTitle.length) {
                    productName = $.trim($singleTitle.text());
                }
            }

            if ($button.closest('.product-card').length) {
                setTimeout(function() {
                    $button.removeClass('loading added');
                }, 150);
            }
        }

        // Bootstrap toast visszajelzés a kosárba helyezésről
        var toastEl = document.getElementById('ex3dAddToCartToast');
        if (toastEl && typeof bootstrap !== 'undefined' && bootstrap.Toast) {
            var bodyEl = document.getElementById('ex3dAddToCartToastBody');
            if (bodyEl) {
                if (productName) {
                    bodyEl.textContent = '"' + productName + '" a kosárba került.';
                } else {
                    bodyEl.textContent = 'A termék a kosárba került.';
                }
            }

            var toast = bootstrap.Toast.getOrCreateInstance(toastEl, { delay: 2500 });
            toast.show();
        }
    });

    // function ex3dGetPlaceOrderText() {
    //     var method = $('input[name="payment_method"]:checked').val() || '';
    //     return (method === 'cod' || method === 'bacs') ? 'Fizetési kötelezettséggel járó megrendelés' : 'Megrendelés';
    // }

    function ex3dApplyPlaceOrderText() {
        var text = ex3dGetPlaceOrderText();
        var $btn = $('#place_order');
        if (!$btn.length) return;
        $btn.text(text);
        $btn.attr('data-value', text);
        $btn.val(text);
    }

    $(document.body).on('change', 'input[name="payment_method"]', function() {
        ex3dApplyPlaceOrderText();
        if (typeof window.ex3dRequestCheckoutRefresh === 'function') {
            window.ex3dRequestCheckoutRefresh('payment');
        } else {
            $(document.body).trigger('update_checkout');
            $(document.body).trigger('payment_method_selected');
        }
    });

    $(document).on('click', '.payment-card-label', function() {
        setTimeout(function() {
            ex3dApplyPlaceOrderText();
            if (typeof window.ex3dRequestCheckoutRefresh === 'function') {
                window.ex3dRequestCheckoutRefresh('payment');
            } else {
                $(document.body).trigger('update_checkout');
                $(document.body).trigger('payment_method_selected');
            }
        }, 10);
    });

    // WooCommerce AJAX újrarendereli a gombot, ezért minden refresh után újraalkalmazzuk.
    $(document.body).on('updated_checkout payment_method_selected', function() {
        ex3dApplyPlaceOrderText();
        setTimeout(ex3dApplyPlaceOrderText, 30);
    });

    ex3dApplyPlaceOrderText();
});

// Jelszó és megerősítés mezők azonnali egyezés ellenőrzése + erősség doboz áthelyezése
jQuery(function($) {
    function ex3dInitPasswordMatchWatcher() {
        var $p1 = $('#password_1');
        var $p2 = $('#password_2');

        if (!$p1.length || !$p2.length) {
            return;
        }

        var $container = $p2.closest('.col-md-6, .col-12, .form-group, .mb-3');
        if (!$container.length) {
            $container = $p2.parent();
        }

        var $msg = $('#ex3d-password-match-msg');
        if (!$msg.length) {
            $msg = $('<div id="ex3d-password-match-msg" class="small mt-2 d-none"></div>');
            $container.append($msg);
        }

        function updateMatchState() {
            var v1 = String($p1.val() || '');
            var v2 = String($p2.val() || '');

            if (!v1 && !v2) {
                $msg.text('').addClass('d-none').removeClass('text-danger');
                $p2.removeClass('is-invalid');
                return;
            }

            if (!v2) {
                $msg.text('').addClass('d-none').removeClass('text-danger');
                $p2.removeClass('is-invalid');
                return;
            }

            if (v1 === v2) {
                $msg.text('').addClass('d-none').removeClass('text-danger');
                $p2.removeClass('is-invalid');
            } else {
                $msg.text('A jelszavak nem egyeznek.').removeClass('d-none').addClass('text-danger');
                $p2.addClass('is-invalid');
            }
        }

        $p1.on('input change', updateMatchState);
        $p2.on('input change blur', updateMatchState);

        $p2.closest('form').on('submit', function(e) {
            var v1 = String($p1.val() || '');
            var v2 = String($p2.val() || '');
            if (v1 && v2 && v1 !== v2) {
                updateMatchState();
                e.preventDefault();
                e.stopImmediatePropagation();
            }
        });
    }

    function ex3dRelocatePasswordStrength() {
        $('.woocommerce-ResetPassword').each(function() {
            var $form = $(this);
            var $strength = $form.find('.woocommerce-password-strength').first();
            if (!$strength.length) {
                return;
            }

            var $row = $form.find('.row.g-3.mb-3').first();
            if (!$row.length) {
                return;
            }

            // Ha már jó helyen van (közvetlenül a sor után), nem kell mozgatni.
            if ($strength.prev()[0] === $row[0]) {
                return;
            }

            $strength.detach();
            $strength.insertAfter($row);
        });
    }

    ex3dInitPasswordMatchWatcher();
    // Első betöltéskor és minden Woo jelszó-erősség eseménynél igazítjuk a helyét.
    ex3dRelocatePasswordStrength();
    $(document.body).on('wc-password-strength-added wc-password-strength-show wc-password-strength-hide', ex3dRelocatePasswordStrength);
});
