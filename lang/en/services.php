<?php

// Service request form: repair, setup, maintenance (older texts are in ui_translations, group "service").
return [
    'title' => 'Service request',
    'sub' => 'Need a printer repaired, installed or maintained? Send a request and a service center in your region will call you.',
    'meta' => 'Repair, installation, setup and maintenance of Xprinter printers across Uzbekistan. Send a request online.',
    'service' => 'Service',
    'kind' => 'What service do you need?',
    'need' => 'What needs to be done?',
    'kinds' => [
        'repair' => 'Repair and warranty',
        'setup' => 'Installation and setup',
        'maintenance' => 'Cleaning and maintenance',
    ],
    'kind_hints' => [
        'repair' => 'The printer broke or shows an error',
        'setup' => 'Driver, POS software, network, label size',
        'maintenance' => 'Print head, cutter, roller',
    ],
    'placeholders' => [
        'setup' => 'E.g. connect 2 printers to the till, Windows 11, over Wi-Fi',
        'maintenance' => 'E.g. white lines on receipts, the print head needs cleaning',
    ],
    'privacy' => 'Only the service center that accepts the request and the platform administrator see your number.',
    'more' => 'Have the serial number or receipt?',
    'more_link' => 'Full form',
    'home_tag' => '// Service',
    'home_title' => 'Does your printer need service?',
    'home_sub' => 'Repair, installation or maintenance: your request goes to verified service centers in your region.',
    'point1' => 'Sending a request is free',
    'point2' => 'The first center to accept will call you',
    'point3' => 'Every request has its own number',
];
