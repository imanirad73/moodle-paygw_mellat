<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Site settings for paygw_mellat.
 *
 * @package    paygw_mellat
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $transactionsurl = new moodle_url('/payment/gateway/mellat/transactions.php');
    $settings->add(new admin_setting_heading(
        'paygw_mellat_settings',
        '',
        get_string('pluginname_desc', 'paygw_mellat', $transactionsurl->out())
    ));

    \core_payment\helper::add_common_gateway_settings($settings, 'paygw_mellat');

    $settings->add(new admin_setting_heading(
        'paygw_mellat_addresses',
        get_string('bankaddresses', 'paygw_mellat'),
        get_string('bankaddresses_desc', 'paygw_mellat')
    ));
    $settings->add(new admin_setting_configtext(
        'paygw_mellat/serviceurl',
        get_string('serviceurl', 'paygw_mellat'),
        '',
        \paygw_mellat\client::DEFAULT_SERVICE_URL,
        PARAM_URL,
        60
    ));
    $settings->add(new admin_setting_configtext(
        'paygw_mellat/paymenturl',
        get_string('paymenturl', 'paygw_mellat'),
        '',
        \paygw_mellat\client::DEFAULT_PAYMENT_URL,
        PARAM_URL,
        60
    ));
    $settings->add(new admin_setting_configtext(
        'paygw_mellat/paymenturlen',
        get_string('paymenturlen', 'paygw_mellat'),
        '',
        \paygw_mellat\client::DEFAULT_PAYMENT_URL_EN,
        PARAM_URL,
        60
    ));
}

$ADMIN->add('paymentgateways', new admin_externalpage(
    'paygw_mellat_transactions',
    new lang_string('transactions', 'paygw_mellat'),
    new moodle_url('/payment/gateway/mellat/transactions.php'),
    'paygw/mellat:viewtransactions'
));
