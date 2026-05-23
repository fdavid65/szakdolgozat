<?php
/**
 * Kampány Oldal ACF mezőinek regisztrálása kódvól
 */

if ( function_exists('acf_add_local_field_group') ):

    $fields = array();

    $fields[] = array(
        'key' => 'field_camp_hero_bg',
        'label' => 'Hero Háttérkép',
        'name' => 'campaign_hero_bg',
        'type' => 'image',
        'return_format' => 'array',
        'preview_size' => 'medium',
    );

    $fields[] = array(
        'key' => 'field_camp_subtitle',
        'label' => 'Alcím / Kedvcsináló',
        'name' => 'campaign_subtitle',
        'type' => 'text',
    );

    for ($i = 1; $i <= 4; $i++) {
        $fields[] = array(
            'key' => "field_camp_item_{$i}_tab",
            'label' => "{$i}. Termék blokk",
            'type' => 'accordion',
        );

        $fields[] = array(
            'key' => "field_camp_item_{$i}_product",
            'label' => "{$i}. Kiválasztott termék",
            'name' => "item_{$i}_product",
            'type' => 'post_object',
            'post_type' => array('product'),
            'return_format' => 'object',
            'ui' => 1,
        );

        $fields[] = array(
            'key' => "field_camp_item_{$i}_text",
            'label' => "{$i}. Termék leírása (pár mondat)",
            'name' => "item_{$i}_text",
            'type' => 'textarea',
            'rows' => 3,
        );
    }

    $fields[] = array(
        'key' => 'field_camp_quiz_tab',
        'label' => 'Ajándékkereső CTA',
        'type' => 'accordion',
    );

    $fields[] = array(
        'key'           => 'field_camp_show_quiz_cta',
        'label'         => 'Kvíz CTA blokk megjelenítése',
        'name'          => 'show_campaign_quiz_cta',
        'type'          => 'true_false',
        'default_value' => 1,
        'ui'            => 1,
        'ui_on_text'    => 'Igen',
        'ui_off_text'   => 'Nem',
        'instructions'  => 'Ha kikapcsolod, a narancssárga Kvíz CTA blokk nem jelenik meg az oldalon.',
    );

    $fields[] = array(
        'key' => 'field_camp_quiz_title',
        'label' => 'CTA Cím',
        'name' => 'quiz_cta_title',
        'type' => 'text',
        'default_value' => 'Nem tudsz dönteni?',
    );

    $fields[] = array(
        'key' => 'field_camp_quiz_desc',
        'label' => 'CTA Szöveg',
        'name' => 'quiz_cta_desc',
        'type' => 'textarea',
        'rows' => 2,
        'default_value' => 'Használd intelligens algoritmusunkat a tökéletes választáshoz!',
    );

    $fields[] = array(
        'key' => 'field_camp_gallery_tab',
        'label' => 'Galéria (6 kép)',
        'type' => 'accordion',
    );

    for ($j = 1; $j <= 6; $j++) {
        $fields[] = array(
            'key' => "field_camp_gallery_{$j}",
            'label' => "{$j}. Galéria kép",
            'name' => "gallery_{$j}",
            'type' => 'image',
            'return_format' => 'array',
            'preview_size' => 'thumbnail',
            'wrapper' => array('width' => '33.33'),
        );
    }

    $fields[] = array(
        'key'   => 'field_camp_social_tab',
        'label' => 'Közösségi média linkek',
        'type'  => 'accordion',
    );

    $social_icon_choices = array(
        'bi-facebook'   => 'Facebook',
        'bi-instagram'  => 'Instagram',
        'bi-tiktok'     => 'TikTok',
        'bi-youtube'    => 'YouTube',
        'bi-pinterest'  => 'Pinterest',
        'bi-linkedin'   => 'LinkedIn',
        'bi-twitter-x'  => 'Twitter / X',
        'bi-whatsapp'   => 'WhatsApp',
        'bi-telegram'   => 'Telegram',
        'bi-snapchat'   => 'Snapchat',
    );

    for ($s = 1; $s <= 6; $s++) {
        $fields[] = array(
            'key'         => "field_camp_social_{$s}_url",
            'label'       => "{$s}. Link (URL)",
            'name'        => "social_{$s}_url",
            'type'        => 'url',
            'placeholder' => 'https://...',
            'wrapper'     => array('width' => '50'),
        );
        $fields[] = array(
            'key'         => "field_camp_social_{$s}_icon",
            'label'       => "{$s}. Ikon",
            'name'        => "social_{$s}_icon",
            'type'        => 'select',
            'choices'     => $social_icon_choices,
            'allow_null'  => 1,
            'ui'          => 1,
            'placeholder' => '— Válassz ikont —',
            'wrapper'     => array('width' => '25'),
        );
        $fields[] = array(
            'key'          => "field_camp_social_{$s}_tooltip",
            'label'        => "{$s}. Tooltip (alapért.: platform neve)",
            'name'         => "social_{$s}_tooltip",
            'type'         => 'text',
            'placeholder'  => 'pl. Kövess Facebookon!',
            'instructions' => 'Üresen hagyva automatikusan a platform neve lesz.',
            'wrapper'      => array('width' => '25'),
        );
    }

    acf_add_local_field_group(array(
        'key' => 'group_campaign_settings',
        'title' => 'Kampány Oldal Beállítások',
        'fields' => $fields,
        'location' => array(
            array(
                array(
                    'param' => 'page_template',
                    'operator' => '==',
                    'value' => 'template-campaign.php',
                ),
            ),
        ),
        'menu_order' => 0,
        'position' => 'normal',
        'style' => 'default',
        'label_placement' => 'top',
        'instruction_placement' => 'label',
        'hide_on_screen' => array('the_content'),
    ));

endif;