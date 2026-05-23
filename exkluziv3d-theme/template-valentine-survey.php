<?php
/**
 * Template Name: Valentin-napi Kérdőív
 */

get_header(); ?>

<div class="valentine-page py-5" style="background: linear-gradient(135deg, #fff5f5 0%, #fed7d7 100%); min-height: 90vh;">
    <div class="container">
        
        <div class="row justify-content-center text-center mb-5" data-aos="zoom-in">
            <div class="col-lg-7">
                <div class="display-1 text-danger mb-3"><i class="bi bi-heart-fill shadow-sm"></i></div>
                <h1 class="fw-bold display-4">Valentin-napi Nagy Ajándék-kutatás</h1>
                <p class="lead">Segíts nekünk jobban megismerni az igényeidet, és nyerj egy egyedi, 3D nyomtatott örök-szívet!</p>
            </div>
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-8 col-xl-6">
                
                <div id="valentine-survey-card" class="card border-0 shadow-lg rounded-4 overflow-hidden bg-white">
                    <div class="progress rounded-0" style="height: 8px;">
                        <div id="survey-progress" class="progress-bar bg-danger" style="width: 20%;"></div>
                    </div>

                    <div class="card-body p-4 p-md-5">
                        
                        <div id="survey-steps">
                            <!-- STEP 1: Gyakoriság -->
                            <div class="survey-step active" data-step="1">
                                <h3 class="fw-bold mb-4">Milyen gyakran vásárolsz ajándékot a párodnak?</h3>
                                <div class="d-grid gap-3">
                                    <button class="btn btn-outline-danger py-3 text-start survey-option" data-q="Gyakoriság" data-a="Csak ünnepekkor">Csak a nagy ünnepekkor (szülinap, karácsony)</button>
                                    <button class="btn btn-outline-danger py-3 text-start survey-option" data-q="Gyakoriság" data-a="Havonta">Havonta legalább egyszer</button>
                                    <button class="btn btn-outline-danger py-3 text-start survey-option" data-q="Gyakoriság" data-a="Gyakran">Szeretem meglepni ok nélkül is</button>
                                </div>
                            </div>

                            <!-- STEP 2: Preferencia -->
                            <div class="survey-step d-none" data-step="2">
                                <h3 class="fw-bold mb-4">Mi a legfontosabb egy Valentin-napi ajándékban?</h3>
                                <div class="row g-3">
                                    <div class="col-6">
                                        <button class="btn btn-outline-danger w-100 py-4 survey-option" data-q="Preferencia" data-a="Személyre szabottság">Személyre szabott</button>
                                    </div>
                                    <div class="col-6">
                                        <button class="btn btn-outline-danger w-100 py-4 survey-option" data-q="Preferencia" data-a="Hasznosság">Hasznos tárgy</button>
                                    </div>
                                    <div class="col-6">
                                        <button class="btn btn-outline-danger w-100 py-4 survey-option" data-q="Preferencia" data-a="Romantika">Tisztán romantikus</button>
                                    </div>
                                    <div class="col-6">
                                        <button class="btn btn-outline-danger w-100 py-4 survey-option" data-q="Preferencia" data-a="Vicces">Vicces/Poénos</button>
                                    </div>
                                </div>
                            </div>

                            <!-- STEP 3: Nyereményjáték & GDPR -->
                            <div class="survey-step d-none" data-step="3">
                                <h3 class="fw-bold mb-3">Vegyél részt a nyereményjátékban!</h3>
                                <p class="text-muted small mb-4">Add meg az adataidat, ha szeretnél esélyt a fődíjra. (Opcionális)</p>
                                
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Teljes neved</label>
                                    <input type="text" id="user_name" class="form-control bg-light border-0 py-2" placeholder="Példa János">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">E-mail címed</label>
                                    <input type="email" id="user_email" class="form-control bg-light border-0 py-2" placeholder="janos@pelda.hu">
                                </div>

                                <div class="form-check mt-4">
                                    <input class="form-check-input" type="checkbox" id="gdpr_consent">
                                    <label class="form-check-label small text-muted" for="gdpr_consent">
                                        Elfogadom az <a href="/adatkezeles" target="_blank">adatkezelési szabályzatot</a> és hozzájárulok, hogy a nyereményjáték miatt tartsák velem a kapcsolatot. *
                                    </label>
                                </div>

                                <button id="final-submit" class="btn btn-danger btn-lg w-100 mt-4 rounded-pill fw-bold">
                                    Válaszok beküldése
                                </button>
                            </div>
                        </div>

                        <!-- SIKER ÜZENET -->
                        <div id="survey-success" class="d-none text-center py-4">
                            <i class="bi bi-check-circle-fill text-success display-3 mb-3"></i>
                            <h2 class="fw-bold">Szuper vagy!</h2>
                            <p class="lead" id="success-msg"></p>
                            <a href="<?php echo home_url(); ?>" class="btn btn-dark rounded-pill mt-3">Vissza a főoldalra</a>
                        </div>

                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    let surveyAnswers = {};
    let currentStep = 1;
    const totalSteps = 3;

    $('.survey-option').on('click', function() {
        const q = $(this).data('q');
        const a = $(this).data('a');
        surveyAnswers[q] = a;

        // Továbblépés
        $(`.survey-step[data-step="${currentStep}"]`).addClass('d-none');
        currentStep++;
        $(`.survey-step[data-step="${currentStep}"]`).removeClass('d-none');
        
        $('#survey-progress').css('width', (currentStep / totalSteps * 100) + '%');
    });

    $('#final-submit').on('click', function() {
        const btn = $(this);
        const data = {
            action: 'submit_valentine_survey',
            security: '<?php echo wp_create_nonce('valentine_survey_nonce'); ?>',
            survey: surveyAnswers,
            user: {
                name: $('#user_name').val(),
                email: $('#user_email').val()
            },
            gdpr: $('#gdpr_consent').is(':checked')
        };

        btn.prop('disabled', true).html('Küldés...');

        $.ajax({
            url: '<?php echo admin_url('admin-ajax.php'); ?>',
            type: 'POST',
            data: data,
            success: function(res) {
                if(res.success) {
                    $('#survey-steps').addClass('d-none');
                    $('#survey-success').removeClass('d-none');
                    $('#success-msg').text(res.data.message);
                } else {
                    alert(res.data.message);
                    btn.prop('disabled', false).html('Válaszok beküldése');
                }
            }
        });
    });
});
</script>

<?php get_footer(); ?>