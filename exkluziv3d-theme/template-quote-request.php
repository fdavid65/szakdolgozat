<?php
/**
 * Template Name: Egyedi Ajánlatkérés
 */

get_header(); ?>

<div class="container py-5">

    <!-- FEJLEC -->
    <div class="text-center mb-5" data-aos="fade-down" data-aos-duration="550">
        <h1 class="display-4 fw-bold mb-2">Egyedi Ajánlatkérés</h1>
        <p class="text-muted mb-0">Hozd a fájlt vagy a linket – mi kinyomtatjuk. Kérj egyedi ajánlatot percek alatt.</p>
    </div>

    <!-- UZEMMOD VALTO -->
    <div class="text-center mb-4" data-aos="fade-up" data-aos-delay="80" data-aos-duration="500">
        <div class="d-inline-flex p-1 bg-white rounded-pill shadow-sm border">
            <input type="radio" class="btn-check" name="quote_mode" id="mode_simple" checked>
            <label class="btn btn-sm btn-outline-primary rounded-pill px-4 py-2" for="mode_simple">
                <i class="bi bi-lightning-charge me-1"></i> Gyors ajánlat
            </label>
            <input type="radio" class="btn-check" name="quote_mode" id="mode_detailed">
            <label class="btn btn-sm btn-outline-primary rounded-pill px-4 py-2" for="mode_detailed">
                <i class="bi bi-sliders me-1"></i> Részletes specifikáció
            </label>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-9 col-xl-8" data-aos="fade-up" data-aos-delay="140" data-aos-duration="600">
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white">

                <form id="ex3d-quote-form" novalidate>
                    <?php wp_nonce_field( 'quote_request_nonce', 'security' ); ?>
                    <input type="hidden" name="form_type" id="quote_form_type" value="simple">

                    <div class="ex3d-wizard-progress mb-4" aria-label="Ajanlatkeres lepesei">
                        <div class="ex3d-wizard-step" data-step-item="1" role="button" tabindex="0"><span>1</span><small>Kapcsolat</small></div>
                        <div class="ex3d-wizard-step" data-step-item="2" role="button" tabindex="0"><span>2</span><small>Modellek</small></div>
                        <div class="ex3d-wizard-step" data-step-item="3" role="button" tabindex="0"><span>3</span><small>Specifikacio</small></div>
                        <div class="ex3d-wizard-step" data-step-item="4" role="button" tabindex="0"><span>4</span><small>Megjegyzes</small></div>
                    </div>

                    <!-- 1. KAPCSOLATI ADATOK -->
                    <div class="ex3d-form-step" data-step="1">
                        <h2 class="h5 fw-bold mb-4 d-flex align-items-center gap-2">
                            <span class="ex3d-step-circle">1</span> Kapcsolat
                        </h2>
                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small" for="q_name">Teljes név <span class="text-danger">*</span></label>
                                <input type="text" id="q_name" name="name" class="form-control ex3d-input" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small" for="q_email">E-mail cím <span class="text-danger">*</span></label>
                                <input type="email" id="q_email" name="email" class="form-control ex3d-input" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small" for="q_phone">Telefonszám</label>
                                <input type="tel" id="q_phone" name="phone" class="form-control ex3d-input">
                            </div>
                        </div>
                    </div>

                    <!-- <hr class="my-4"> -->

                    <!-- 2. MODELL FORRÁSA - LINKEK -->
                    <div class="ex3d-form-step" data-step="2">
                        <h2 class="h5 fw-bold mb-3 d-flex align-items-center gap-2">
                            <span class="ex3d-step-circle">2</span> Modellek
                        </h2>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Modell linkek</label>
                            <div class="ex3d-tag-input-wrap" id="link-tag-wrap">
                                <div class="ex3d-tags" id="link-tags"></div>
                                <div class="d-flex gap-2 align-items-center mt-2">
                                    <input type="url" id="link-tag-input" class="form-control ex3d-input flex-grow-1">
                                    <button type="button" class="btn btn-outline-primary rounded-pill px-3 btn-sm flex-shrink-0" id="link-add-btn">
                                        <i class="bi bi-plus-lg me-1"></i> Hozzáad
                                    </button>
                                </div>
                                <div class="form-text text-muted mt-1">Több linket is megadhatsz.</div>
                            </div>
                            <input type="hidden" name="model_links_json" id="model_links_json" value="[]">
                        </div>

                        <!-- FAJLOK -->
                        <div class="mb-4">
                            <label class="form-label fw-semibold small">Fájlok feltöltése <span class="text-muted">(max. 10 fájl, összesen max. 200 MB)</span></label>
                            <div id="ex3d-dropzone" class="ex3d-dropzone rounded-4 border border-2 text-center p-4 position-relative" role="button" tabindex="0">
                                <input type="file" id="file-input" name="files[]" multiple accept=".stl,.obj,.3mf,.step,.stp,.iges,.igs,.zip,.rar,.7z" class="ex3d-file-native-input">
                                <div id="dropzone-inner">
                                    <i class="bi bi-cloud-arrow-up-fill ex3d-upload-icon mb-2"></i>
                                    <p class="mb-1 fw-semibold">Húzd ide a fájlokat, vagy kattints a tallózáshoz</p>
                                </div>
                            </div>
                            <div id="ex3d-file-list" class="mt-3 d-flex flex-column gap-2"></div>
                            <div id="ex3d-file-error" class="text-danger small mt-1 d-none"></div>
                        </div>
                    </div>

                    <!-- <hr class="my-4"> -->

                    <!-- 3. RESZLETES SPECIFIKACIO (rejtett) -->
                    <div id="detailed-fields" class="ex3d-form-step d-none" data-step="3">
                        <h2 class="h5 fw-bold mb-4 d-flex align-items-center gap-2">
                            <span class="ex3d-step-circle">3</span> Nyomtatási specifikáció
                        </h2>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small" for="q_technology">Nyomtatási technológia</label>
                                <select id="q_technology" name="technology" class="form-select ex3d-input">
                                    <option value="">Nem tudom / Bármilyen megfelelő</option>
                                    <option value="fdm">FDM - filamentes nyomtatas (PLA, PETG)</option>
                                    <option value="resin">Resin - gyantas nyomtatas (ABS-like, atlatszo)</option>
                                </select>
                                <div class="form-text">Ha nem vagy biztos benne, segitunk kivalasztani.</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small" for="q_material">Anyagtípus</label>
                                <select id="q_material" name="material" class="form-select ex3d-input">
                                    <option value="">Nem tudom / Javaslatot kérek</option>
                                    <optgroup label="FDM anyagok">
                                        <option value="pla">PLA</option>
                                        <option value="petg">PETG</option>
                                    </optgroup>
                                    <optgroup label="Resin anyagok">
                                        <option value="abs_like_resin">ABS-like resin</option>
                                        <option value="transparent_resin">Atlatszo resin</option>
                                    </optgroup>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small" for="q_color">Szín</label>
                                <select id="q_color" name="color" class="form-select ex3d-input">
                                    <option value="">Nem tudom / Javaslatot kérek</option>
                                    <option value="white">Feher</option>
                                    <option value="black">Fekete</option>
                                    <option value="gray">Szurke</option>
                                    <option value="blue">Kek</option>
                                    <option value="red">Piros</option>
                                    <option value="green">Zold</option>
                                    <option value="orange">Narancs</option>
                                    <option value="yellow">Sarga</option>
                                    <option value="transparent">Atlatszo</option>
                                    <option value="custom">Egyedi szin (megjegyzesben)</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small" for="q_quality">Minőség / Rétegvastagság</label>
                                <select id="q_quality" name="quality" class="form-select ex3d-input">
                                    <option value="">Nem tudom / Javaslatot kérek</option>
                                    <option value="draft">Gyors - 0.28 / 0.30 mm</option>
                                    <option value="standard">Standard - 0.16 / 0.20 mm</option>
                                    <option value="fine">Reszletgazdag - 0.08 / 0.12 mm</option>
                                </select>
                            </div>
                            <div class="col-md-4" id="q_infill_wrap">
                                <label class="form-label fw-semibold small" for="q_infill">Kitöltöttség</label>
                                <select id="q_infill" name="infill" class="form-select ex3d-input">
                                    <option value="">Alapértelmezett</option>
                                    <option value="10">10% - Konnyu dekoracio</option>
                                    <option value="20">20% - Altalanos</option>
                                    <option value="35">35% - Strapabirobb</option>
                                    <option value="60">60% - Funkcionalis terheleshez</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small" for="q_quantity">Darabszám</label>
                                <input type="number" id="q_quantity" name="quantity" class="form-control ex3d-input" min="1" max="999" value="1">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small" for="q_finish">Utókezelés / Felületkezelés</label>
                                <select id="q_finish" name="finish" class="form-select ex3d-input">
                                    <option value="raw">Nyers - nyomtatas utan</option>
                                    <option value="support_removed">Support eltavolitva</option>
                                    <option value="sanded">Csiszolt felulet</option>
                                    <option value="paint_ready">Festesre elo-keszitve</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small" for="q_deadline">Hatarido</label>
                                <select id="q_deadline" name="deadline" class="form-select ex3d-input">
                                    <option value="normal">Normal - amint sorra kerul</option>
                                    <option value="priority">Surgos - prioritas keressel</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold small" for="q_purpose">Felhasználás célja</label>
                                <select id="q_purpose" name="purpose" class="form-select ex3d-input">
                                    <option value="">Nem kívánok megadni</option>
                                    <option value="decorative">Dekoracio / figura</option>
                                    <option value="functional">Funkcionalis alkatresz</option>
                                    <option value="prototype">Prototipus</option>
                                    <option value="gift">Ajandek / egyedi meglepetes</option>
                                </select>
                            </div>
                        </div>
                        <!-- <hr class="my-4"> -->
                    </div>

                    <div class="ex3d-form-step" data-step="4">
                        <!-- EGYEDI IGENYEK -->
                        <h2 class="h5 fw-bold mb-3 d-flex align-items-center gap-2">
                            <span class="ex3d-step-circle">4</span> Egyedi igenyek es jogi nyilatkozat
                        </h2>
                        <div class="mb-4">
                            <textarea id="q_message" name="message" class="form-control ex3d-input" rows="5"
                                placeholder="Írj bármit, ami segít nekünk: méretezés, szín, határidő, speciális igény..."
                            ></textarea>
                        </div>

                        <!-- SZERZOI JOG NYILATKOZAT -->
                        <div class="ex3d-copyright-notice d-flex gap-3 align-items-start p-4 rounded-3 mb-4">
                            <i class="bi bi-shield-exclamation fs-4 flex-shrink-0 mt-1" style="color:#f59e0b;"></i>
                            <div>
                                <p class="fw-semibold mb-1" style="color:#92400e;">Szerzői jogi tájékoztató</p>
                                <p class="mb-0 small" style="color:#78350f;">Szerzői joggal védett, licencelt vagy más szellemi tulajdonjog alá eső modellek, dizájnok nyomtatását sajnos nem áll módunkban vállalni. Kizárólag olyan fájlok nyomtatásához nyújtunk segítséget, amelyek felett a megrendelő rendelkezik a szükséges jogosultságokkal, vagy amelyek szabadon felhasználhatók.</p>
                            </div>
                        </div>
                        <div class="mb-4">
                            <p class="ex3d-copyright-check-row">
                                <label class="ex3d-form__label-for-checkbox">
                                    <input type="checkbox" id="copyright_confirm" name="copyright_confirm">
                                    <span id="copyright-confirm-text">Kijelentem, hogy az általam megadott modellek nem esnek szerzői jogi vagy egyéb szellemi tulajdonjogi korlátozás alá, és jogosult vagyok azok nyomtatásával kapcsolatban ajánlatot kérni.</span>&nbsp;<abbr class="required" title="kötelező">*</abbr>
                                </label>
                            </p>
                            <div id="copyright-warning" class="alert alert-danger rounded-3 mt-2" style="display:none;">
                                <i class="bi bi-exclamation-triangle-fill me-2"></i>Kérjük, erősítsd meg, hogy a modellek nem esnek szerzői jogi korlátozás alá!
                            </div>
                        </div>

                        <div class="text-center mt-2">
                            <button type="submit" id="quote-submit-btn" class="btn btn-primary btn-lg px-5 py-3 rounded-pill fw-bold shadow">
                                Ajánlatkérés beküldése <i class="bi bi-send-fill ms-2"></i>
                            </button>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center gap-3 mt-3">
                        <button type="button" id="quote-prev-btn" class="btn ex3d-wizard-btn ex3d-wizard-btn-secondary rounded-pill px-4 d-none">
                            <i class="bi bi-arrow-left me-1"></i> Vissza
                        </button>
                        <button type="button" id="quote-next-btn" class="btn ex3d-wizard-btn ex3d-wizard-btn-primary rounded-pill px-4 ms-auto">
                            Tovabb <i class="bi bi-arrow-right ms-1"></i>
                        </button>
                    </div>

                    <div id="quote-form-result" class="mt-4 text-center"></div>

                </form>

            </div>
        </div>
    </div>
</div>


<style>
/* Alap inputs */
.ex3d-input {
    background-color: #f8f9fa !important;
    border: 1.5px solid #e9ecef !important;
    border-radius: 10px !important;
    padding: 0.65rem 0.9rem;
    transition: border-color 0.2s, box-shadow 0.2s;
}
.ex3d-input:focus {
    border-color: var(--primary-color) !important;
    box-shadow: 0 0 0 3px rgba(255, 122, 0, 0.12) !important;
    background-color: #fff !important;
}

/* Lépcső körök */
.ex3d-step-circle {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 28px;
    height: 28px;
    border-radius: 50%;
    background-color: var(--primary-color);
    color: #fff;
    font-size: 0.78rem;
    font-weight: 700;
    flex-shrink: 0;
}

/* Link tag input */
.ex3d-tag-input-wrap {
    background: #f8f9fa;
    border: 1.5px solid #e9ecef;
    border-radius: 12px;
    padding: 10px 12px 8px;
    transition: border-color 0.2s, box-shadow 0.2s;
}
.ex3d-tag-input-wrap:focus-within {
    border-color: var(--primary-color);
    box-shadow: 0 0 0 3px rgba(255, 122, 0, 0.1);
}
.ex3d-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
}
.ex3d-tags:not(:empty) { margin-bottom: 4px; }
.ex3d-tag {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    background: #fff;
    border: 1.5px solid #e2e8f0;
    border-radius: 999px;
    padding: 4px 8px 4px 12px;
    font-size: 0.82rem;
    font-weight: 500;
    color: #334155;
    max-width: 400px;
    transition: border-color 0.15s;
}
.ex3d-tag:hover { border-color: var(--primary-color); }
.ex3d-tag-link {
    max-width: 300px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    color: var(--primary-color);
    text-decoration: none;
    font-size: 0.82rem;
}
.ex3d-tag-link:hover { text-decoration: underline; }
.ex3d-tag-remove {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 18px;
    height: 18px;
    border: none;
    background: #e9ecef;
    border-radius: 50%;
    color: #6c757d;
    cursor: pointer;
    font-size: 0.7rem;
    flex-shrink: 0;
    padding: 0;
    transition: background 0.15s, color 0.15s;
}
.ex3d-tag-remove:hover { background: #fee2e2; color: #dc2626; }

/* Copyright notice */
.ex3d-copyright-notice {
    background: #fffbeb;
    border: 1.5px solid #fcd34d;
}
.ex3d-copyright-check-row {
    margin-top: 10px;
}
.ex3d-form__label-for-checkbox {
    display: flex !important;
    align-items: flex-start;
    gap: 10px;
    line-height: 1.5;
    color: var(--dark-color);
    font-weight: 500;
    cursor: pointer;
}
#copyright_confirm {
    appearance: none;
    -webkit-appearance: none;
    width: 22px;
    height: 22px;
    min-width: 22px;
    border: 2px solid #adb5bd;
    border-radius: 6px;
    background: #fff;
    margin-top: 2px;
    cursor: pointer;
    transition: all 0.2s ease;
    position: relative;
    flex-shrink: 0;
}
#copyright_confirm:hover {
    border-color: var(--primary-color);
}
#copyright_confirm:focus-visible {
    outline: 0;
    box-shadow: 0 0 0 4px rgba(255, 122, 0, 0.15);
}
#copyright_confirm:checked {
    background: var(--primary-color);
    border-color: var(--primary-color);
}
#copyright_confirm:checked::after {
    content: '';
    position: absolute;
    left: 6px;
    top: 2px;
    width: 6px;
    height: 12px;
    border: solid #fff;
    border-width: 0 2px 2px 0;
    transform: rotate(45deg);
}
#copyright_confirm.is-invalid {
    border-color: #dc3545;
    box-shadow: 0 0 0 4px rgba(220, 53, 69, 0.15);
}

/* Dropzone */
.ex3d-dropzone {
    border-color: #d1d5db !important;
    background: #f8f9fa;
    cursor: pointer;
    transition: border-color 0.2s, background 0.2s;
    min-height: 120px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.ex3d-dropzone:hover,
.ex3d-dropzone.dragover {
    border-color: var(--primary-color) !important;
    background: #fff8f2;
}
.ex3d-file-native-input {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    opacity: 0;
    cursor: pointer;
    z-index: 2;
}
.ex3d-upload-icon {
    font-size: 2.2rem;
    color: var(--primary-color);
    display: block;
}

/* Fájllista */
.ex3d-file-item {
    display: flex;
    align-items: center;
    gap: 10px;
    background: #fff;
    border: 1.5px solid #e9ecef;
    border-radius: 10px;
    padding: 8px 12px;
    font-size: 0.85rem;
}
.ex3d-file-item-icon { font-size: 1.3rem; color: var(--primary-color); flex-shrink: 0; }
.ex3d-file-item-name { flex: 1; font-weight: 500; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: #334155; }
.ex3d-file-item-size { font-size: 0.78rem; color: #94a3b8; flex-shrink: 0; }
.ex3d-file-item-remove {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 22px;
    height: 22px;
    border: none;
    background: #f1f5f9;
    border-radius: 50%;
    color: #64748b;
    cursor: pointer;
    font-size: 0.75rem;
    flex-shrink: 0;
    padding: 0;
    transition: background 0.15s, color 0.15s;
}
.ex3d-file-item-remove:hover { background: #fee2e2; color: #dc2626; }

/* Mode toggle */
.btn-check:checked + .btn-outline-primary {
    background-color: var(--primary-color);
    border-color: var(--primary-color);
    color: #fff;
}

/* Multi-step wizard */
.ex3d-form-step {
    display: none;
}

.ex3d-form-step.is-active {
    display: block;
}

.ex3d-wizard-progress {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 10px;
}

.ex3d-wizard-step {
    display: flex;
    align-items: center;
    gap: 8px;
    border: 1px solid #e5e7eb;
    border-radius: 999px;
    padding: 6px 10px;
    background: #f8fafc;
    transition: border-color 0.2s ease, background-color 0.2s ease, transform 0.2s ease;
}

.ex3d-wizard-step span {
    width: 24px;
    height: 24px;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 0.78rem;
    font-weight: 700;
    background: #e5e7eb;
    color: #475569;
}

.ex3d-wizard-step small {
    color: #64748b;
    font-weight: 600;
    font-size: 0.76rem;
    white-space: nowrap;
}

.ex3d-wizard-step.is-active,
.ex3d-wizard-step.is-done {
    border-color: rgba(255, 122, 0, 0.35);
    background: rgba(255, 122, 0, 0.08);
}

.ex3d-wizard-step.is-active,
.ex3d-wizard-step.is-done {
    cursor: pointer;
}

.ex3d-wizard-step.is-active:hover,
.ex3d-wizard-step.is-done:hover {
    transform: translateY(-1px);
    border-color: rgba(255, 122, 0, 0.5);
    background: rgba(255, 122, 0, 0.13);
}

.ex3d-wizard-step:focus-visible {
    outline: none;
    box-shadow: 0 0 0 3px rgba(255, 122, 0, 0.2);
}

.ex3d-wizard-btn {
    min-height: 44px;
    border: 1px solid transparent;
    font-weight: 700;
    letter-spacing: 0.01em;
    transition: all 0.2s ease;
}

.ex3d-wizard-btn-secondary {
    color: #334155;
    background: #f8fafc;
    border-color: #e2e8f0;
}

.ex3d-wizard-btn-secondary:hover {
    color: #1f2937;
    background: #f1f5f9;
    border-color: #cbd5e1;
}

.ex3d-wizard-btn-primary {
    color: #fff;
    background: linear-gradient(180deg, #ff9a2f 0%, var(--primary-color) 100%);
    border-color: rgba(255, 122, 0, 0.88);
    box-shadow: 0 8px 18px rgba(255, 122, 0, 0.2);
}

.ex3d-wizard-btn-primary:hover {
    color: #fff;
    background: linear-gradient(180deg, var(--primary-color) 0%, #e96f00 100%);
    box-shadow: 0 10px 22px rgba(255, 122, 0, 0.24);
    transform: translateY(-1px);
}

.ex3d-wizard-btn:focus-visible {
    outline: none;
    box-shadow: 0 0 0 4px rgba(255, 122, 0, 0.2);
}

.ex3d-wizard-step.is-active span,
.ex3d-wizard-step.is-done span {
    background: var(--primary-color);
    color: #fff;
}

.ex3d-wizard-step.is-active small,
.ex3d-wizard-step.is-done small {
    color: #9a4a00;
}

@media (max-width: 767px) {
    .ex3d-wizard-progress {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
</style>

<script>
(function($) {
    'use strict';

    /* ── LINK TAGEK ── */
    var linkList = [];

    function escHtml(str) {
        return $('<div>').text(str).html();
    }

    function renderTags() {
        var $wrap = $('#link-tags');
        $wrap.empty();
        linkList.forEach(function(url, idx) {
            var display = url.length > 55 ? url.substring(0, 52) + '…' : url;
            $wrap.append(
                '<span class="ex3d-tag">' +
                    '<a class="ex3d-tag-link" href="' + escHtml(url) + '" target="_blank" rel="noopener noreferrer" title="' + escHtml(url) + '">' + escHtml(display) + '</a>' +
                    '<button type="button" class="ex3d-tag-remove" data-idx="' + idx + '" aria-label="Elt\u00e1vol\u00edt\u00e1s"><i class="bi bi-x"></i></button>' +
                '</span>'
            );
        });
        $('#model_links_json').val(JSON.stringify(linkList));
    }

    function addLink() {
        var val = $.trim($('#link-tag-input').val());
        if (!val) return;
        if (!/^https?:\/\/.+\..+/.test(val)) {
            $('#link-tag-input').addClass('is-invalid');
            setTimeout(function() { $('#link-tag-input').removeClass('is-invalid'); }, 1500);
            return;
        }
        if (linkList.indexOf(val) === -1) { linkList.push(val); }
        renderTags();
        $('#link-tag-input').val('').focus();
    }

    $('#link-add-btn').on('click', addLink);
    $('#link-tag-input').on('keydown', function(e) {
        if (e.key === 'Enter') { e.preventDefault(); addLink(); }
    });
    $(document).on('click', '.ex3d-tag-remove', function() {
        linkList.splice(parseInt($(this).data('idx'), 10), 1);
        renderTags();
    });

    /* ── FÁJL FELTÖLTÉS ── */
    var MAX_FILES    = 10;
    var MAX_TOTAL_MB = 200 * 1024 * 1024;
    var selectedFiles = [];

    $('#copyright_confirm').on('change', function() {
        if ($(this).is(':checked')) {
            $('#copyright-warning').slideUp(150);
            $(this).removeClass('is-invalid');
            $('#copyright-confirm-text').removeClass('text-danger');
        }
    });

    function fmtBytes(b) {
        if (b < 1024)     return b + ' B';
        if (b < 1048576)  return (b / 1024).toFixed(1) + ' KB';
        return (b / 1048576).toFixed(1) + ' MB';
    }

    function fileIcon(name) {
        var ext = (name.split('.').pop() || '').toLowerCase();
        var m = { stl:'bi-box', obj:'bi-box', '3mf':'bi-box', step:'bi-gear', stp:'bi-gear', iges:'bi-gear', igs:'bi-gear', zip:'bi-file-zip', rar:'bi-file-zip', '7z':'bi-file-zip' };
        return m[ext] || 'bi-file-earmark';
    }

    function renderFileList() {
        var $list = $('#ex3d-file-list');
        $list.empty();
        selectedFiles.forEach(function(f, idx) {
            $list.append(
                '<div class="ex3d-file-item">' +
                    '<i class="bi ' + fileIcon(f.name) + ' ex3d-file-item-icon"></i>' +
                    '<span class="ex3d-file-item-name" title="' + escHtml(f.name) + '">' + escHtml(f.name) + '</span>' +
                    '<span class="ex3d-file-item-size">' + fmtBytes(f.size) + '</span>' +
                    '<button type="button" class="ex3d-file-item-remove" data-idx="' + idx + '" aria-label="Elt\u00e1vol\u00edt\u00e1s"><i class="bi bi-x"></i></button>' +
                '</div>'
            );
        });
    }

    function addFiles(newFiles) {
        var $err = $('#ex3d-file-error').addClass('d-none').text('');
        var arr = Array.from(newFiles);
        var combined = selectedFiles.concat(arr);

        var errMsgs = [];
        if (combined.length > MAX_FILES) {
            errMsgs.push('Maximum ' + MAX_FILES + ' fájlt tölthetsz fel – az utóbbi(ak) figyelmen kívül lett hagyva.');
            combined = combined.slice(0, MAX_FILES);
        }
        var total = combined.reduce(function(s, f) { return s + f.size; }, 0);
        if (total > MAX_TOTAL_MB) {
            errMsgs.push('A fájlok összesített mérete meghaladja a 200 MB-os limitet – az utóbbi(ak) figyelmen kívül lett hagyva.');
            while (combined.length && combined.reduce(function(s,f){return s+f.size;},0) > MAX_TOTAL_MB) { combined.pop(); }
        }

        selectedFiles = combined;
        renderFileList();
        if (errMsgs.length) { $err.removeClass('d-none').text(errMsgs.join(' ')); }
    }

    $(document).on('click', '.ex3d-file-item-remove', function() {
        selectedFiles.splice(parseInt($(this).data('idx'), 10), 1);
        renderFileList();
    });

    var $dz = $('#ex3d-dropzone');
    $dz.on('dragover dragenter', function(e) { e.preventDefault(); e.stopPropagation(); $dz.addClass('dragover'); });
    $dz.on('dragleave drop',     function(e) { e.preventDefault(); e.stopPropagation(); $dz.removeClass('dragover'); });
    $dz.on('drop', function(e) {
        var dt = e.originalEvent.dataTransfer;
        if (dt && dt.files && dt.files.length) { addFiles(dt.files); }
    });
    $('#file-input').on('change', function() {
        if (this.files && this.files.length) { addFiles(this.files); this.value = ''; }
    });

    /* ── TOBB LEPES WIZARD + UZEMMOD VALTO ── */
    var currentStep = 1;

    function getStepFlow() {
        return $('#mode_detailed').is(':checked') ? [1, 2, 3, 4] : [1, 2, 4];
    }

    function stepIndex(stepNumber) {
        return getStepFlow().indexOf(stepNumber);
    }

    function updateWizardProgress() {
        var flow = getStepFlow();
        var activeIdx = stepIndex(currentStep);

        $('[data-step-item]').each(function() {
            var step = parseInt($(this).attr('data-step-item'), 10);
            var idx = flow.indexOf(step);

            $(this).removeClass('is-active is-done d-none');

            if (idx === -1) {
                $(this).addClass('d-none');
                return;
            }

            if (idx < activeIdx) {
                $(this).addClass('is-done');
            } else if (idx === activeIdx) {
                $(this).addClass('is-active');
            }
        });
    }

    function renderCurrentStep() {
        $('.ex3d-form-step').removeClass('is-active');
        $('.ex3d-form-step[data-step="' + currentStep + '"]').addClass('is-active');

        var isFirst = stepIndex(currentStep) === 0;
        var isLast = stepIndex(currentStep) === (getStepFlow().length - 1);

        $('#quote-prev-btn').toggleClass('d-none', isFirst);
        $('#quote-next-btn').toggleClass('d-none', isLast);
        $('#quote-submit-btn').toggleClass('d-none', !isLast);

        updateWizardProgress();
    }

    function validateCurrentStep() {
        var $result = $('#quote-form-result');

        if (currentStep === 1) {
            var name = $.trim($('#q_name').val());
            var email = $.trim($('#q_email').val());
            if (!name || !email) {
                $result.html('<div class="alert alert-warning rounded-3">Kérlek, add meg a neved és az e-mail címed!</div>');
                return false;
            }
        }

        $result.html('');
        return true;
    }

    function goToStep(stepNumber) {
        currentStep = stepNumber;
        renderCurrentStep();
        var $cardTop = $('.card.border-0.shadow-sm.rounded-4').first();
        if ($cardTop.length) {
            $('html, body').animate({ scrollTop: $cardTop.offset().top - 20 }, 200);
        }
    }

    function tryGoToReachedStep(stepNumber) {
        var flow = getStepFlow();
        var targetIdx = flow.indexOf(stepNumber);
        var activeIdx = stepIndex(currentStep);

        if (targetIdx === -1) {
            return;
        }

        if (targetIdx <= activeIdx) {
            goToStep(stepNumber);
        }
    }

    $(document).on('click', '.ex3d-wizard-step', function() {
        var stepNumber = parseInt($(this).attr('data-step-item'), 10);
        if (!isNaN(stepNumber)) {
            tryGoToReachedStep(stepNumber);
        }
    });

    $(document).on('keydown', '.ex3d-wizard-step', function(event) {
        if (event.key !== 'Enter' && event.key !== ' ') {
            return;
        }

        event.preventDefault();
        var stepNumber = parseInt($(this).attr('data-step-item'), 10);
        if (!isNaN(stepNumber)) {
            tryGoToReachedStep(stepNumber);
        }
    });

    $('#quote-next-btn').on('click', function() {
        if (!validateCurrentStep()) {
            return;
        }

        var flow = getStepFlow();
        var idx = stepIndex(currentStep);
        if (idx < flow.length - 1) {
            goToStep(flow[idx + 1]);
        }
    });

    $('#quote-prev-btn').on('click', function() {
        var flow = getStepFlow();
        var idx = stepIndex(currentStep);
        if (idx > 0) {
            goToStep(flow[idx - 1]);
        }
    });

    function updateDetailedVisibilityByTechnology() {
        var tech = ($('#q_technology').val() || '').toLowerCase();
        var $infillWrap = $('#q_infill_wrap');
        var $infill = $('#q_infill');
        var $color = $('#q_color');

        if (tech === 'resin') {
            $infillWrap.addClass('d-none');
            $infill.val('');

            var allowedResinColors = ['', 'white', 'black', 'gray', 'transparent', 'custom'];
            $color.find('option').each(function() {
                var value = $(this).val();
                $(this).prop('disabled', allowedResinColors.indexOf(value) === -1);
            });

            if (allowedResinColors.indexOf($color.val()) === -1) {
                $color.val('');
            }
            return;
        }

        $infillWrap.removeClass('d-none');
        $color.find('option').prop('disabled', false);

        if (tech === 'fdm' && $color.val() === 'transparent') {
            $color.val('');
        }
    }

    $('input[name="quote_mode"]').on('change', function() {
        if ($('#mode_detailed').is(':checked')) {
            $('#detailed-fields').removeClass('d-none');
            $('#quote_form_type').val('detailed');
            updateDetailedVisibilityByTechnology();

            if (currentStep === 4) {
                renderCurrentStep();
            }
        } else {
            $('#detailed-fields').addClass('d-none');
            $('#quote_form_type').val('simple');

            if (currentStep === 3) {
                currentStep = 4;
            }

            renderCurrentStep();
        }

        updateWizardProgress();
    });

    $('#q_technology').on('change', updateDetailedVisibilityByTechnology);
    updateDetailedVisibilityByTechnology();
    renderCurrentStep();

    /* ── BEKÜLDÉS ── */
    $('#ex3d-quote-form').on('submit', function(e) {
        e.preventDefault();
        var $btn    = $('#quote-submit-btn');
        var $result = $('#quote-form-result');

        // Ha maradt beirt link a mezoben (de nem nyomott Entert), mentsuk be bekuldes elott.
        if ($.trim($('#link-tag-input').val())) {
            addLink();
        }

        var name  = $.trim($('#q_name').val());
        var email = $.trim($('#q_email').val());
        if (!name || !email) {
            $result.html('<div class="alert alert-warning rounded-3">Kérlek, add meg a neved és az e-mail címed!</div>');
            goToStep(1);
            return;
        }

        if (!$('#copyright_confirm').is(':checked')) {
            $('#copyright-warning').slideDown(200);
            $('#copyright_confirm').addClass('is-invalid');
            $('#copyright-confirm-text').addClass('text-danger');
            document.getElementById('copyright_confirm').scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }
        $('#copyright-warning').hide();
        $('#copyright_confirm').removeClass('is-invalid');
        $('#copyright-confirm-text').removeClass('text-danger');

        var fd = new FormData();
        fd.append('action',           'submit_custom_quote');
        fd.append('security',         $('input[name="security"]').val());
        fd.append('form_type',        $('#quote_form_type').val());
        fd.append('name',             name);
        fd.append('email',            email);
        fd.append('phone',            $.trim($('#q_phone').val()));
        fd.append('model_links_json', $('#model_links_json').val());
        fd.append('message',          $.trim($('#q_message').val()));

        if ($('#mode_detailed').is(':checked')) {
            ['technology','material','quality','infill','quantity','color','finish','purpose','deadline'].forEach(function(k) {
                fd.append(k, $('[name="' + k + '"]').val() || '');
            });
        }
        selectedFiles.forEach(function(f) { fd.append('files[]', f, f.name); });

        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Küldés folyamatban...');
        $result.html('');

        $.ajax({
            url: '<?php echo esc_js( admin_url( 'admin-ajax.php' ) ); ?>',
            type: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            success: function(res) {
                if (res.success) {
                    $result.html('<div class="alert alert-success rounded-3"><i class="bi bi-check-circle-fill me-2"></i>' + res.data.message + '</div>');
                    document.getElementById('ex3d-quote-form').reset();
                    linkList = []; selectedFiles = [];
                    renderTags(); renderFileList();
                    $('#mode_simple').prop('checked', true).trigger('change');
                    goToStep(1);
                } else {
                    $result.html('<div class="alert alert-danger rounded-3"><i class="bi bi-exclamation-triangle-fill me-2"></i>' + res.data.message + '</div>');
                }
            },
            error: function() {
                $result.html('<div class="alert alert-danger rounded-3">Hálózati hiba történt, kérlek próbáld újra.</div>');
            },
            complete: function() {
                $btn.prop('disabled', false).html('Ajánlatkérés beküldése <i class="bi bi-send-fill ms-2"></i>');
            }
        });
    });

})(jQuery);
</script>

<?php get_footer(); ?>
