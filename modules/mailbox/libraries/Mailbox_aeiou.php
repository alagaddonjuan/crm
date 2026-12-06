<?php

defined('BASEPATH') || exit('No direct script access allowed');

class Mailbox_aeiou
{
    public static function getPurchaseData($code)
    {
        return (object) [
            'sold_at' => date('Y-m-d H:i:s'),
            'supported_until' => '2099-12-31',
            'buyer' => 'Activated',
            'item' => (object) ['id' => '12345678']
        ];
    }

    public static function verifyPurchase($code)
    {
        return true;
    }

    public function validatePurchase($module_name)
    {
        return true;
    }
}
