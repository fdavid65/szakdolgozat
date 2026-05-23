<?php

namespace App\Controllers;

class AdminBaseController extends BaseController
{
    public function initController($request, $response, $logger)
    {
        parent::initController($request, $response, $logger);

        $supportedLocales = ['en', 'hu'];
        $selectedLocale = $request->getGet('lang');

        if (is_string($selectedLocale) && in_array($selectedLocale, $supportedLocales, true)) {
            session()->set('site_lang', $selectedLocale);
        }

        $locale = session()->get('site_lang') ?: config('App')->defaultLocale;
        if (! in_array($locale, $supportedLocales, true)) {
            $locale = 'en';
        }

        $request->setLocale($locale);
        service('language')->setLocale($locale);

        if (! session()->get('logged_in')) {
            redirect()->to('/login')->send();
            exit;
        }
    }
}