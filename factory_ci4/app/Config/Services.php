<?php

namespace Config;

use CodeIgniter\Config\BaseService;

/**
 * Services Configuration file.
 *
 * Services are simply other classes/libraries that the system uses
 * to do its job. This is used by CodeIgniter to allow the core of the
 * framework to be swapped out easily without affecting the usage within
 * the rest of your application.
 *
 * This file holds any application-specific services, or service overrides
 * that you might need. An example has been included with the general
 * method format you should use for your service methods. For more examples,
 * see the core Services file at system/Config/Services.php.
 */
class Services extends BaseService
{
    public static function jobAssignmentEvaluator(bool $getShared = true): \App\Services\JobAssignmentEvaluator
    {
        if ($getShared) {
            return static::getSharedInstance('jobAssignmentEvaluator');
        }

        return new \App\Services\JobAssignmentEvaluator();
    }

    public static function jobAssigner(bool $getShared = true): \App\Services\Production\JobAssigner
    {
        if ($getShared) {
            return static::getSharedInstance('jobAssigner');
        }

        return new \App\Services\Production\JobAssigner();
    }

    public static function threeMfParser(bool $getShared = true): \App\Services\ThreeMfParserService
    {
        if ($getShared) {
            return static::getSharedInstance('threeMfParser');
        }

        return new \App\Services\ThreeMfParserService();
    }
}
