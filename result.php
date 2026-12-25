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
 * Shows the result of a Bank Mellat payment to the user who made it.
 *
 * @package    paygw_mellat
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use core_payment\helper;
use paygw_mellat\processor;

require_once(__DIR__ . '/../../../config.php');

$id = required_param('id', PARAM_INT);

$PAGE->set_url(new moodle_url('/payment/gateway/mellat/result.php', ['id' => $id]));
$PAGE->set_context(context_system::instance());
require_login(null, false);
if (isguestuser()) {
    throw new moodle_exception('noguest');
}

$tx = $DB->get_record('paygw_mellat_tx', ['id' => $id], '*', MUST_EXIST);
$own = ((int) $tx->userid === (int) $USER->id);
if (!$own) {
    require_capability('paygw/mellat:viewtransactions', context_system::instance());
}

try {
    $continueurl = helper::get_success_url($tx->component, $tx->paymentarea, (int) $tx->itemid);
} catch (\Throwable $e) {
    $continueurl = new moodle_url('/');
}

$paid = in_array($tx->status, [processor::STATUS_VERIFIED, processor::STATUS_COMPLETED], true);
if ($paid && $own) {
    redirect(
        $continueurl,
        get_string('paymentsuccessful', 'paygw_mellat', s($tx->salereferenceid)),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('paymentresult', 'paygw_mellat'));
$PAGE->set_heading(get_string('gatewayname', 'paygw_mellat'));

switch ($tx->status) {
    case processor::STATUS_VERIFIED:
    case processor::STATUS_COMPLETED:
        $message = get_string('paymentsuccessful', 'paygw_mellat', s($tx->salereferenceid));
        $type = \core\output\notification::NOTIFY_SUCCESS;
        break;
    case processor::STATUS_REVERSED:
        $message = get_string('result_reversed', 'paygw_mellat');
        $type = \core\output\notification::NOTIFY_WARNING;
        break;
    case processor::STATUS_UNKNOWN:
        $message = get_string('result_unknown', 'paygw_mellat');
        $type = \core\output\notification::NOTIFY_WARNING;
        break;
    default:
        $message = get_string('result_failed', 'paygw_mellat', processor::get_rescode_text($tx->rescode));
        $type = \core\output\notification::NOTIFY_ERROR;
}

echo $OUTPUT->header();
echo $OUTPUT->notification($message, $type, false);
echo $OUTPUT->render_from_template('paygw_mellat/result', [
    'amount' => helper::get_cost_as_string((float) $tx->amount, $tx->currency),
    'orderid' => $tx->orderid,
    'salereferenceid' => $tx->salereferenceid,
    'time' => userdate($tx->timecreated),
]);
echo $OUTPUT->continue_button($continueurl);
echo $OUTPUT->footer();
