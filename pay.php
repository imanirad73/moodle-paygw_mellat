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
 * Starts a payment and sends the user to the Bank Mellat payment page.
 *
 * @package    paygw_mellat
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use core_payment\helper;
use paygw_mellat\client;
use paygw_mellat\processor;

require_once(__DIR__ . '/../../../config.php');

$component = required_param('component', PARAM_COMPONENT);
$paymentarea = required_param('paymentarea', PARAM_AREA);
$itemid = required_param('itemid', PARAM_INT);

$url = new moodle_url('/payment/gateway/mellat/pay.php', [
    'component' => $component,
    'paymentarea' => $paymentarea,
    'itemid' => $itemid,
]);
$PAGE->set_url($url);
$PAGE->set_context(context_system::instance());
require_login(null, false);
if (isguestuser()) {
    throw new moodle_exception('noguest');
}
require_sesskey();

$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('gatewayname', 'paygw_mellat'));
$PAGE->set_heading(get_string('gatewayname', 'paygw_mellat'));

$processor = new processor();
$tx = $processor->start($component, $paymentarea, $itemid, (int) $USER->id);

if ($tx->status !== processor::STATUS_PENDING) {
    echo $OUTPUT->header();
    echo $OUTPUT->notification(get_string(
        'errorpayrequest',
        'paygw_mellat',
        processor::get_rescode_text($tx->rescode ?? null)
    ), \core\output\notification::NOTIFY_ERROR);
    echo $OUTPUT->continue_button(helper::get_success_url($component, $paymentarea, $itemid));
    echo $OUTPUT->footer();
    die();
}

$config = processor::get_account_config((int) $tx->accountid);
$data = [
    'action' => client::get_payment_url((string) ($config['language'] ?? 'auto')),
    'refid' => $tx->refid,
    'mobile' => $tx->mobile,
    'amount' => helper::get_cost_as_string((float) $tx->amount, $tx->currency),
];

$header = $OUTPUT->header();
// The bank refuses the request unless the browser sends the site's registered domain as Referer.
@header('Referrer-Policy: strict-origin-when-cross-origin');
echo $header;
echo $OUTPUT->render_from_template('paygw_mellat/redirect', $data);
echo $OUTPUT->footer();
