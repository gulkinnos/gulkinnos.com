<?php

$cfg['PmaAbsoluteUri'] = 'https://gulkinnos.com/phpmyadmin/';
$cfg['AllowArbitraryServer'] = false;
$cfg['LoginCookieValidity'] = 900;
$cfg['TempDir'] = '/var/lib/phpmyadmin/gulkinnos-tmp';
$cfg['Servers'][1]['host'] = '127.0.0.1';
$cfg['Servers'][1]['port'] = '3306';
$cfg['Servers'][1]['auth_type'] = 'cookie';
$cfg['Servers'][1]['AllowNoPassword'] = false;
$cfg['Servers'][1]['AllowRoot'] = false;
