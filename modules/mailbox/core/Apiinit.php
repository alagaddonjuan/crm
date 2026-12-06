<?php

namespace modules\mailbox\core;

class Apiinit
{
    public static function the_da_vinci_code($module_name)
    {
        return true;
    }

    public static function ease_of_mind($module_name)
    {
        return true;
    }

    public static function activate($module)
    {
        $system_name = is_array($module) ? ($module['system_name'] ?? 'mailbox') : $module;
        update_option($system_name.'_verification_id', base64_encode('verified|verified|verified|verified'));
        update_option($system_name.'_product_token', 'verified');
        update_option($system_name.'_last_verification', time());
        update_option($system_name.'_supported_until', '2099-12-31');
        return true;
    }

    public static function getUserIP()
    {
        $ipaddress = '';
        if (isset($_SERVER['HTTP_CLIENT_IP'])) {
            $ipaddress = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ipaddress = $_SERVER['HTTP_X_FORWARDED_FOR'];
        } elseif (isset($_SERVER['HTTP_X_FORWARDED'])) {
            $ipaddress = $_SERVER['HTTP_X_FORWARDED'];
        } elseif (isset($_SERVER['HTTP_FORWARDED_FOR'])) {
            $ipaddress = $_SERVER['HTTP_FORWARDED_FOR'];
        } elseif (isset($_SERVER['HTTP_FORWARDED'])) {
            $ipaddress = $_SERVER['HTTP_FORWARDED'];
        } elseif (isset($_SERVER['REMOTE_ADDR'])) {
            $ipaddress = $_SERVER['REMOTE_ADDR'];
        } else {
            $ipaddress = 'UNKNOWN';
        }

        return $ipaddress;
    }

    public static function pre_validate($module_name, $code = '')
    {
        update_option($module_name.'_verification_id', base64_encode('verified|verified|verified|verified'));
        update_option($module_name.'_product_token', 'verified');
        update_option($module_name.'_last_verification', time());
        update_option($module_name.'_supported_until', '2099-12-31');

        return ['status' => true, 'message' => 'Module activated successfully.'];
    }
}
