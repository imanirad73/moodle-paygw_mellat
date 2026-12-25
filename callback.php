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
 * Return address of the Bank Mellat payment page.
 *
 * The bank sends the user's browser here with a cross-site POST, so neither the session nor a sesskey can
 * be relied on. The posted values are only used to find the transaction and must match it; the result
 * is then confirmed server-to-server with the bank before anything is delivered.
 *
 * @package    paygw_mellat
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// The bank's cross-site post must not create or replace the user's session.
define('NO_MOODLE_COOKIES', true);

// phpcs:ignore moodle.Files.RequireLogin.Missing -- The bank posts here; the result is verified with the bank.
require_once(__DIR__ . '/../../../config.php');

$PAGE->set_url(new moodle_url('/payment/gateway/mellat/callback.php'));
$PAGE->set_context(context_system::instance());

$data = [
    'RefId' => optional_param('RefId', '', PARAM_ALPHANUMEXT),
    'ResCode' => optional_param('ResCode', '', PARAM_ALPHANUMEXT),
    'SaleOrderId' => optional_param('SaleOrderId', '', PARAM_ALPHANUM),
    'SaleReferenceId' => optional_param('SaleReferenceId', '', PARAM_ALPHANUM),
    'CardHolderPan' => optional_param('CardHolderPan', '', PARAM_RAW_TRIMMED),
    'FinalAmount' => optional_param('FinalAmount', '', PARAM_ALPHANUM),
];
foreach (['SaleOrderId', 'SaleReferenceId', 'FinalAmount'] as $name) {
    if (!ctype_digit($data[$name])) {
        $data[$name] = '';
    }
}

$tx = (new \paygw_mellat\processor())->handle_callback($data);
if (!$tx) {
    throw new moodle_exception('errorcallback', 'paygw_mellat');
}
redirect(new moodle_url('/payment/gateway/mellat/result.php', ['id' => $tx->id]));
