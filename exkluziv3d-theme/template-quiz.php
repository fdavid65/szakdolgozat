<?php
/**
 * Template Name: Ajándék Ajánló Kvíz
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$quiz_structure = [
    [
        'id'      => 'goal',
        'title'   => '1. Mi az ajándékozás fő szándéka?',
        'type'    => 'radio',
        'options' => [
            [ 'value' => 'memory',  'label' => 'Emlékőrzés',          'icon' => 'bi-camera2' ],
            [ 'value' => 'decor',   'label' => 'Otthonszépítés',      'icon' => 'bi-house-heart' ],
            [ 'value' => 'utility', 'label' => 'Használati tárgy',    'icon' => 'bi-tools' ],
            [ 'value' => 'fun',     'label' => 'Ajándékozás öröme',   'icon' => 'bi-gift' ],
        ],
    ],
    [
        'id'      => 'recipient',
        'title'   => '2. Kinek keresel ajándékot?',
        'type'    => 'radio',
        'options' => [
            [ 'value' => 'partner',          'label' => 'Partner',              'icon' => 'bi-heart' ],
            [ 'value' => 'friend_colleague', 'label' => 'Barát / Kolléga',      'icon' => 'bi-people' ],
            [ 'value' => 'parent_grandparent','label' => 'Szülő / Nagyszülő',   'icon' => 'bi-person-hearts' ],
        ],
    ],
    [
        'id'      => 'style_priority',
        'title'   => '3. Mire fektessünk nagyobb hangsúlyt?',
        'type'    => 'radio',
        'options' => [
            [ 'value' => 'style',    'label' => 'Látvány és design',       'icon' => 'bi-gem' ],
            [ 'value' => 'function', 'label' => 'Praktikum és tartósság',  'icon' => 'bi-hammer' ],
        ],
    ],
    [
        'id'      => 'personalization',
        'title'   => '4. Fontos a személyre szabhatóság?',
        'type'    => 'radio',
        'options' => [
            [ 'value' => 'yes', 'label' => 'Igen, legyen személyre szabható' ],
            [ 'value' => 'no',  'label' => 'Nem szükséges személyre szabás' ],
        ],
    ],
    [
        'id'      => 'urgency',
        'title'   => '5. Milyen gyorsan legyen kész?',
        'type'    => 'radio',
        'options' => [
            [ 'value' => '24',  'label' => '24 órán belül' ],
            [ 'value' => '72',  'label' => '72 órán belül' ],
            [ 'value' => '168', 'label' => '1 héten belül' ],
        ],
    ],
];

get_header(); ?>

<section class="quiz-page-wrapper py-5 bg-light" style="min-height: 80vh;">
    <div class="container">
        
        <div class="row justify-content-center">
            <div class="col-lg-8 text-center mb-5" data-aos="fade-up">
                <h1 class="display-4 fw-bold mb-3"><?php the_title(); ?></h1>
                <p class="lead text-muted">Válaszolj pár kérdésre, és az algoritmusunk kiválasztja a legtökéletesebb 3D nyomtatott ajándékot!</p>
            </div>
        </div>

        <div class="row justify-content-center" data-aos="fade-up" data-aos-delay="200">
            <div class="col-lg-10 col-xl-8">
                
                <div id="gift-quiz-main" class="card border-0 shadow-lg rounded-4 overflow-hidden bg-white">
                    
                    <!-- Progress Bar -->
                    <div class="progress rounded-0" style="height: 6px;">
                        <div id="quiz-progress" class="progress-bar bg-primary" role="progressbar" style="width: 20%;"></div>
                    </div>

                    <div class="card-body p-4 p-md-5">
                        
                        <div id="quiz-steps-container"></div>

                        <!-- Eredmények (Alapból rejtve) -->
                        <div id="quiz-results" class="d-none animate__animated animate__fadeIn">
                            <h2 class="h3 fw-bold mb-5 text-center">Ajánlataink:</h2>
                            <div id="recommendations-container" class="row g-4 justify-content-center">
                                <!-- JS tölti fel -->
                            </div>
                            <div class="text-center mt-5">
                                <button class="btn btn-outline-secondary reset-quiz">Kezdjük elölről</button>
                            </div>
                        </div>

                        <!-- Navigációs gombok -->
                        <div id="quiz-nav" class="d-flex justify-content-between mt-5 border-top pt-4">
                            <button class="btn btn-link text-muted text-decoration-none d-none" id="prev-step-btn">
                                <i class="bi bi-arrow-left"></i> Vissza
                            </button>
                            <button class="btn btn-dark px-4 py-2 ms-auto" id="next-step-btn">
                                Következő kérdés <i class="bi bi-arrow-right"></i>
                            </button>
                        </div>

                    </div>
                </div>

            </div>
        </div>
    </div>
</section>

<script>
jQuery(document).ready(function($) {
    const quizSchema = <?php echo wp_json_encode( $quiz_structure ); ?>;
    const quizAnswers = {};
    let currentStep = 1;
    const totalSteps = quizSchema.length;

    function renderStep(stepData, stepNumber) {
        const isLastStep = stepNumber === totalSteps;
        const optionsMarkup = stepData.options.map(function(option, optionIdx) {
            const inputId = `quiz_${stepData.id}_${optionIdx}`;
            const iconMarkup = option.icon ? `<i class="bi ${option.icon} fs-2 text-primary"></i>` : '';
            const descriptionMarkup = option.description ? `<small class="text-muted d-block mt-1">${option.description}</small>` : '';

            return `
                <div class="col-12 col-md-6">
                    <input type="${stepData.type}" class="btn-check" name="${stepData.id}" id="${inputId}" value="${option.value}">
                    <label class="btn btn-outline-light border text-dark w-100 py-4 d-flex flex-column align-items-center gap-2 text-center" for="${inputId}">
                        ${iconMarkup}
                        <span class="fw-bold">${option.label}</span>
                        ${descriptionMarkup}
                    </label>
                </div>
            `;
        }).join('');

        return `
            <div class="quiz-step ${stepNumber === 1 ? '' : 'd-none'}" data-step="${stepNumber}">
                <h2 class="h3 fw-bold mb-4">${stepData.title}</h2>
                <div class="row g-3">${optionsMarkup}</div>
                ${isLastStep ? `
                    <div class="mt-5 text-center">
                        <button id="get-results-btn" class="btn btn-primary btn-lg px-5 py-3 rounded-pill fw-bold shadow">
                            Mutasd az ajánlatokat! <i class="bi bi-magic ms-2"></i>
                        </button>
                    </div>
                ` : ''}
            </div>
        `;
    }

    function renderQuiz() {
        const markup = quizSchema.map(function(stepData, index) {
            return renderStep(stepData, index + 1);
        }).join('');

        $('#quiz-steps-container').html(markup);
    }

    function updateUI() {
        let percent = (currentStep / totalSteps) * 100;
        $('#quiz-progress').css('width', percent + '%');

        $('#prev-step-btn').toggleClass('d-none', currentStep === 1);
        $('#next-step-btn').toggleClass('d-none', currentStep === totalSteps);
    }

    function stepHasAnswer(stepNumber) {
        const stepData = quizSchema[stepNumber - 1];
        return Boolean($(`input[name="${stepData.id}"]:checked`).val());
    }

    function showStep(stepNumber) {
        $('.quiz-step').addClass('d-none');
        $(`.quiz-step[data-step="${stepNumber}"]`).removeClass('d-none');
        currentStep = stepNumber;
        updateUI();
    }

    function collectAnswers() {
        quizSchema.forEach(function(stepData) {
            quizAnswers[stepData.id] = $(`input[name="${stepData.id}"]:checked`).val() || '';
        });
        return quizAnswers;
    }

    function buildResultCard(item) {
        let label = 'Jó egyezés';
        let badgeClass = 'bg-secondary';
        let icon = 'bi-hand-thumbs-up';

        if (item.match_percentage >= 80) {
            label = 'Kiemelt egyezés';
            badgeClass = 'bg-success';
            icon = 'bi-stars';
        } else if (item.match_percentage >= 60) {
            label = 'Erős ajánlat';
            badgeClass = 'bg-primary';
            icon = 'bi-check-circle';
        }

        return `
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm text-center p-3">
                    <div class="position-absolute top-0 start-0 m-2 d-flex gap-2">
                        <span class="badge ${badgeClass} text-white px-3 py-2 rounded-pill shadow-sm">
                            <i class="bi ${icon} me-1"></i> ${label}
                        </span>
                        <span class="badge bg-dark text-white px-3 py-2 rounded-pill shadow-sm">
                            ${item.match_percentage}% egyezés
                        </span>
                    </div>
                    <img src="${item.image}" class="card-img-top rounded-3" alt="${item.name}">
                    <div class="card-body d-flex flex-column">
                        <h5 class="h6 fw-bold mb-2 text-dark">${item.name}</h5>
                        <p class="text-muted small mb-2"><strong>${item.match_percentage}% egyezés</strong></p>
                        <p class="text-primary fw-bold mt-auto mb-3 fs-5">${item.price}</p>
                        <a href="${item.url}" class="btn btn-dark btn-sm rounded-pill py-2">Megnézem</a>
                    </div>
                </div>
            </div>
        `;
    }

    $('#next-step-btn').on('click', function() {
        if (!stepHasAnswer(currentStep)) {
            return;
        }
        showStep(currentStep + 1);
    });

    $('#prev-step-btn').on('click', function() {
        showStep(currentStep - 1);
    });

    $('#quiz-steps-container').on('click', '#get-results-btn', function() {
        if (!stepHasAnswer(currentStep)) {
            return;
        }

        const btn = $(this);
        const data = collectAnswers();

        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Elemzés...');

        $.ajax({
            url: '<?php echo admin_url('admin-ajax.php'); ?>',
            type: 'POST',
            data: {
                action: 'get_recommendations',
                security: '<?php echo wp_create_nonce('exkluziv3d_quiz_nonce'); ?>',
                user_survey: data
            },
            success: function(res) {
                if(res.success) {
                    $('#quiz-nav').addClass('d-none'); 
                    $('#prev-step-btn').addClass('d-none');
                    $('#quiz-steps-container, .progress').fadeOut(300, function() {
                        $('#quiz-results').removeClass('d-none');
                        const container = $('#recommendations-container');

                        container.empty(); 
                        
                        if (!res.data.length) {
                            container.append('<div class="col-12 text-center text-muted">Nem találtunk a feltételeknek megfelelő terméket.</div>');
                            return;
                        }

                        res.data.forEach(function(item) {
                            container.append(buildResultCard(item));
                        });
                    });
                }
            },
            error: function() {
                btn.prop('disabled', false).html('Mutasd az ajánlatokat! <i class="bi bi-magic ms-2"></i>');
            }
        });
    });

    renderQuiz();
    updateUI();

    $('.reset-quiz').on('click', function() { location.reload(); });
});
</script>

<style>
.cursor-pointer { cursor: pointer; }
.btn-check:checked + .btn-outline-light {
    border-color: var(--primary-color) !important;
    background-color: #fff4eb !important;
}
</style>

<?php get_footer(); ?>