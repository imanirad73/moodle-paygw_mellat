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

namespace paygw_mellat;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixtures/fake_client.php');

/**
 * Tests for the payment processor.
 *
 * @package    paygw_mellat
 * @category   test
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \paygw_mellat\processor
 */
final class processor_test extends \advanced_testcase {
    /** @var fake_client Scripted bank. */
    protected fake_client $bank;

    /** @var processor Processor using the scripted bank. */
    protected processor $processor;

    /** @var \stdClass Course with a fee enrolment. */
    protected \stdClass $course;

    /** @var int Fee enrolment instance id. */
    protected int $instanceid;

    /** @var \stdClass Paying user. */
    protected \stdClass $user;

    /**
     * Creates a course sold for 250,000 IRR through a payment account with Bank Mellat.
     */
    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->resetAfterTest();
        // Delivery runs in a delegated transaction that must really roll back when it fails.
        $this->preventResetByRollback();

        \core\plugininfo\paygw::enable_plugin('mellat', 1);
        set_config('enrol_plugins_enabled', 'manual,fee');

        /** @var \core_payment_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('core_payment');
        $account = $generator->create_payment_account(['gateways' => 'mellat']);
        $gateway = $account->get_gateways()['mellat'];
        $gateway->set('config', json_encode(['terminalid' => '1234', 'username' => 'merchant', 'password' => 'secret',
            'language' => 'auto', 'sendmobile' => 0]));
        $gateway->save();

        $this->course = $this->getDataGenerator()->create_course();
        $studentrole = $DB->get_field('role', 'id', ['shortname' => 'student']);
        $this->instanceid = enrol_get_plugin('fee')->add_instance($this->course, [
            'customint1' => $account->get('id'),
            'cost' => 250000,
            'currency' => 'IRR',
            'roleid' => $studentrole,
        ]);
        $this->user = $this->getDataGenerator()->create_user(['phone2' => '0912 345 6789']);

        $this->bank = new fake_client();
        $this->processor = new processor(fn() => $this->bank);
    }

    /**
     * Starts a payment that the bank accepts.
     *
     * @return \stdClass Transaction
     */
    protected function start_payment(): \stdClass {
        $this->bank->responses['bpPayRequest'] = ['0,AF82041a2Bf6989c7fF9'];
        return $this->processor->start('enrol_fee', 'fee', $this->instanceid, (int) $this->user->id);
    }

    /**
     * Callback data the bank posts for a transaction.
     *
     * @param \stdClass $tx Transaction
     * @param string $rescode Response code
     * @return array
     */
    protected function callback_data(\stdClass $tx, string $rescode = '0'): array {
        return [
            'RefId' => $tx->refid,
            'ResCode' => $rescode,
            'SaleOrderId' => (string) $tx->orderid,
            'SaleReferenceId' => '987654321012',
            'CardHolderPan' => '610433******5689',
            'FinalAmount' => '250000',
        ];
    }

    /**
     * Whether the user is enrolled in the course.
     *
     * @return bool
     */
    protected function is_enrolled(): bool {
        return is_enrolled(\context_course::instance($this->course->id), $this->user);
    }

    public function test_start_requests_token(): void {
        $tx = $this->start_payment();

        $this->assertSame(processor::STATUS_PENDING, $tx->status);
        $this->assertSame('AF82041a2Bf6989c7fF9', $tx->refid);
        $this->assertEquals(250000, $tx->amount);
        $this->assertSame('IRR', $tx->currency);
        $this->assertGreaterThan(time() * 100000 - 10000000, $tx->orderid);

        [$method, $params] = $this->bank->calls[0];
        $this->assertSame('bpPayRequest', $method);
        $this->assertSame(250000, $params['amount']);
        $this->assertSame($tx->orderid, $params['orderId']);
        $this->assertMatchesRegularExpression('/^\d{8}$/', $params['localDate']);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $params['localTime']);
        $this->assertStringEndsWith('/payment/gateway/mellat/callback.php', $params['callBackUrl']);
        $this->assertSame('0', $params['payerId']);
        $this->assertArrayNotHasKey('mobileNo', $params);
    }

    public function test_start_adds_surcharge_and_mobile(): void {
        global $DB;
        set_config('surcharge', 10, 'paygw_mellat');
        $gatewayrecord = $DB->get_record('payment_gateways', ['gateway' => 'mellat']);
        $config = json_decode($gatewayrecord->config, true);
        $config['sendmobile'] = 1;
        $DB->set_field('payment_gateways', 'config', json_encode($config), ['id' => $gatewayrecord->id]);

        $tx = $this->start_payment();

        $this->assertEquals(275000, $tx->amount);
        $this->assertSame('989123456789', $this->bank->calls[0][1]['mobileNo']);
    }

    public function test_start_refused_by_bank(): void {
        $this->bank->responses['bpPayRequest'] = ['24'];
        $tx = $this->processor->start('enrol_fee', 'fee', $this->instanceid, (int) $this->user->id);

        $this->assertSame(processor::STATUS_FAILED, $tx->status);
        $this->assertSame('24', $tx->rescode);
    }

    public function test_start_bank_unreachable(): void {
        $this->bank->responses['bpPayRequest'] = [new bank_exception('errorbankconnection', 'paygw_mellat')];
        $tx = $this->processor->start('enrol_fee', 'fee', $this->instanceid, (int) $this->user->id);

        $this->assertSame(processor::STATUS_FAILED, $tx->status);
    }

    public function test_start_rejects_other_currency(): void {
        global $DB;
        $DB->set_field('enrol', 'currency', 'EUR', ['id' => $this->instanceid]);

        $this->expectException(\moodle_exception::class);
        $this->processor->start('enrol_fee', 'fee', $this->instanceid, (int) $this->user->id);
    }

    public function test_callback_success_delivers_and_settles(): void {
        global $DB;
        $tx = $this->start_payment();
        $this->bank->responses['bpVerifyRequest'] = ['0'];
        $this->bank->responses['bpSettleRequest'] = ['0'];

        $result = $this->processor->handle_callback($this->callback_data($tx));

        $this->assertSame(processor::STATUS_COMPLETED, $result->status);
        $this->assertSame(['bpPayRequest', 'bpVerifyRequest', 'bpSettleRequest'], $this->bank->get_called_methods());
        $this->assertTrue($this->is_enrolled());
        $payment = $DB->get_record('payments', ['id' => $result->paymentid], '*', MUST_EXIST);
        $this->assertEquals(250000, $payment->amount);
        $this->assertSame('mellat', $payment->gateway);
        $this->assertEquals($this->user->id, $payment->userid);
        $stored = $DB->get_record('paygw_mellat_tx', ['id' => $tx->id]);
        $this->assertSame(processor::STATUS_COMPLETED, $stored->status);
        $this->assertEquals(987654321012, $stored->salereferenceid);
        $this->assertSame('610433******5689', $stored->cardpan);
        $this->assertEquals(250000, $stored->finalamount);
        [, $params] = $this->bank->calls[1];
        $this->assertSame($tx->orderid, $params['saleOrderId']);
        $this->assertSame(987654321012, $params['saleReferenceId']);
    }

    public function test_callback_is_idempotent(): void {
        global $DB;
        $tx = $this->start_payment();
        $this->bank->responses['bpVerifyRequest'] = ['0'];
        $this->bank->responses['bpSettleRequest'] = ['0'];
        $data = $this->callback_data($tx);

        $this->processor->handle_callback($data);
        $again = $this->processor->handle_callback($data);

        $this->assertSame(processor::STATUS_COMPLETED, $again->status);
        $this->assertCount(3, $this->bank->calls);
        $this->assertSame(1, $DB->count_records('payments'));
    }

    public function test_callback_with_wrong_refid_is_ignored(): void {
        global $DB;
        $tx = $this->start_payment();
        $data = $this->callback_data($tx);
        $data['RefId'] = 'AF82041a2Bf6989c7fF8';

        $this->assertNull($this->processor->handle_callback($data));
        $this->assertNull($this->processor->handle_callback(['RefId' => $tx->refid, 'SaleOrderId' => '1']));
        $this->assertNull($this->processor->handle_callback([]));
        $this->assertSame(['bpPayRequest'], $this->bank->get_called_methods());
        $this->assertSame(processor::STATUS_PENDING, $DB->get_field('paygw_mellat_tx', 'status', ['id' => $tx->id]));
    }

    public function test_callback_cancelled_by_user(): void {
        $tx = $this->start_payment();

        $result = $this->processor->handle_callback($this->callback_data($tx, '17'));

        $this->assertSame(processor::STATUS_FAILED, $result->status);
        $this->assertSame('17', $result->rescode);
        $this->assertSame(['bpPayRequest'], $this->bank->get_called_methods());
        $this->assertFalse($this->is_enrolled());
    }

    public function test_callback_verify_retried(): void {
        $tx = $this->start_payment();
        $timeout = new bank_exception('errorbankconnection', 'paygw_mellat');
        $this->bank->responses['bpVerifyRequest'] = [$timeout, '34', '0'];
        $this->bank->responses['bpSettleRequest'] = ['0'];

        $result = $this->processor->handle_callback($this->callback_data($tx));

        $this->assertSame(processor::STATUS_COMPLETED, $result->status);
        $this->assertTrue($this->is_enrolled());
    }

    public function test_callback_already_verified_counts_as_success(): void {
        $tx = $this->start_payment();
        $this->bank->responses['bpVerifyRequest'] = ['43'];
        $this->bank->responses['bpSettleRequest'] = ['45'];

        $result = $this->processor->handle_callback($this->callback_data($tx));

        $this->assertSame(processor::STATUS_COMPLETED, $result->status);
    }

    public function test_callback_not_verified(): void {
        global $DB;
        $tx = $this->start_payment();
        $this->bank->responses['bpVerifyRequest'] = ['34', '34', '34'];
        $this->bank->responses['bpInquiryRequest'] = ['44', '44'];

        $result = $this->processor->handle_callback($this->callback_data($tx));
        $this->assertSame(processor::STATUS_UNKNOWN, $result->status);
        $this->assertFalse($this->is_enrolled());

        // The bank says the sale was never verified: kept for a day, then given up.
        $sink = $this->redirectMessages();
        $result = $this->processor->process($result, time() + HOURSECS);
        $this->assertSame(processor::STATUS_UNKNOWN, $result->status);
        $result = $this->processor->process($result, time() + processor::GIVE_UP_AFTER + 1);
        $this->assertSame(processor::STATUS_FAILED, $result->status);
        $this->assertSame(0, $sink->count());
        $this->assertSame(processor::STATUS_FAILED, $DB->get_field('paygw_mellat_tx', 'status', ['id' => $tx->id]));
    }

    public function test_interrupted_callback_is_reversed(): void {
        global $DB;
        $tx = $this->start_payment();
        // The request died after the bank reported the payment but before verification finished.
        $DB->update_record('paygw_mellat_tx', (object) ['id' => $tx->id, 'status' => processor::STATUS_UNKNOWN,
            'salereferenceid' => 987654321012, 'timecreated' => time() - 2 * processor::EXPIRE_AFTER]);
        $this->bank->responses['bpInquiryRequest'] = ['43'];
        $this->bank->responses['bpReversalRequest'] = ['0'];

        $task = new task\process_transactions();
        $task->set_processor($this->processor);
        $this->expectOutputRegex('/unknown -> reversed/');
        $task->execute();

        $this->assertSame(['bpPayRequest', 'bpInquiryRequest', 'bpReversalRequest'], $this->bank->get_called_methods());
    }

    public function test_verified_sale_is_never_given_up(): void {
        global $DB;
        $tx = $this->start_payment();
        $DB->delete_records('enrol', ['id' => $this->instanceid]);
        $timeout = new bank_exception('errorbankconnection', 'paygw_mellat');
        $this->bank->responses['bpVerifyRequest'] = ['0'];
        $this->bank->responses['bpReversalRequest'] = [$timeout, '34', '34'];

        $result = $this->processor->handle_callback($this->callback_data($tx));
        $this->assertDebuggingCalled();
        $this->assertSame(processor::STATUS_UNKNOWN, $result->status);
        $this->assertNotEmpty($result->timeverified);

        $sink = $this->redirectMessages();
        $result = $this->processor->process($result, time() + processor::GIVE_UP_AFTER + 1);
        $this->assertSame(processor::STATUS_UNKNOWN, $result->status);
        $messages = $sink->get_messages();
        $this->assertCount(1, $messages);
        $this->assertSame('transactionproblem', $messages[0]->eventtype);
        $this->assertStringContainsString((string) $tx->orderid, $messages[0]->fullmessage);

        // Managers are told once; reversal is still retried.
        $sink->clear();
        $result = $this->processor->process($result, time() + 2 * processor::GIVE_UP_AFTER);
        $this->assertSame(processor::STATUS_UNKNOWN, $result->status);
        $this->assertSame(0, $sink->count());
        $this->assertSame(
            ['bpPayRequest', 'bpVerifyRequest', 'bpReversalRequest', 'bpReversalRequest', 'bpReversalRequest'],
            $this->bank->get_called_methods()
        );
    }

    public function test_unsettled_payment_is_reported(): void {
        $tx = $this->start_payment();
        $this->bank->responses['bpVerifyRequest'] = ['0'];
        $this->bank->responses['bpSettleRequest'] = ['34', '34'];
        $result = $this->processor->handle_callback($this->callback_data($tx));
        $this->assertSame(processor::STATUS_VERIFIED, $result->status);

        $sink = $this->redirectMessages();
        $result = $this->processor->process($result, time() + processor::NOTIFY_UNSETTLED_AFTER + 1);
        $this->assertSame(processor::STATUS_VERIFIED, $result->status);
        $this->assertSame(1, $sink->count());
    }

    public function test_status_changes_are_logged(): void {
        $sink = $this->redirectEvents();
        $tx = $this->start_payment();
        $this->bank->responses['bpVerifyRequest'] = ['0'];
        $this->bank->responses['bpSettleRequest'] = ['0'];
        $this->processor->handle_callback($this->callback_data($tx));

        $changes = [];
        foreach ($sink->get_events() as $event) {
            if ($event instanceof event\transaction_status_changed) {
                $this->assertEquals($this->user->id, $event->relateduserid);
                $changes[] = $event->other['from'] . '>' . $event->other['to'];
            }
        }
        $this->assertSame(['new>pending', 'pending>unknown', 'unknown>verified', 'verified>completed'], $changes);
    }

    public function test_unknown_already_reversed(): void {
        global $DB;
        $tx = $this->start_payment();
        $DB->update_record('paygw_mellat_tx', (object) ['id' => $tx->id, 'status' => processor::STATUS_UNKNOWN,
            'salereferenceid' => 987654321012]);
        $this->bank->responses['bpInquiryRequest'] = ['48'];

        $result = $this->processor->process($tx);

        $this->assertSame(processor::STATUS_REVERSED, $result->status);
    }

    public function test_task_stops_settling_old_sales(): void {
        global $DB;
        $tx = $this->start_payment();
        $DB->update_record('paygw_mellat_tx', (object) ['id' => $tx->id, 'status' => processor::STATUS_VERIFIED,
            'salereferenceid' => 987654321012, 'timeverified' => time() - processor::STOP_SETTLING_AFTER - 1]);

        $task = new task\process_transactions();
        $task->set_processor($this->processor);
        $task->execute();

        $this->assertSame(['bpPayRequest'], $this->bank->get_called_methods());
    }

    public function test_start_is_rate_limited(): void {
        for ($i = 0; $i < processor::RATE_LIMIT; $i++) {
            $this->start_payment();
        }
        $this->expectException(\moodle_exception::class);
        $this->start_payment();
    }

    public function test_unknown_result_is_reversed_by_task(): void {
        $tx = $this->start_payment();
        $timeout = new bank_exception('errorbankconnection', 'paygw_mellat');
        $this->bank->responses['bpVerifyRequest'] = [$timeout, $timeout, $timeout];
        $this->bank->responses['bpInquiryRequest'] = ['0'];
        $this->bank->responses['bpReversalRequest'] = ['0'];

        $result = $this->processor->handle_callback($this->callback_data($tx));
        $this->assertSame(processor::STATUS_UNKNOWN, $result->status);
        $this->assertFalse($this->is_enrolled());

        $task = new task\process_transactions();
        $task->set_processor($this->processor);
        $this->expectOutputRegex('/unknown -> reversed/');
        $task->execute();

        global $DB;
        $this->assertSame(processor::STATUS_REVERSED, $DB->get_field('paygw_mellat_tx', 'status', ['id' => $tx->id]));
    }

    public function test_failed_settlement_is_retried_by_task(): void {
        global $DB;
        $tx = $this->start_payment();
        $this->bank->responses['bpVerifyRequest'] = ['0'];
        $this->bank->responses['bpSettleRequest'] = [new bank_exception('errorbankconnection', 'paygw_mellat'), '45'];

        $result = $this->processor->handle_callback($this->callback_data($tx));
        $this->assertSame(processor::STATUS_VERIFIED, $result->status);
        $this->assertTrue($this->is_enrolled());

        $task = new task\process_transactions();
        $task->set_processor($this->processor);
        $this->expectOutputRegex('/verified -> completed/');
        $task->execute();

        $this->assertSame(processor::STATUS_COMPLETED, $DB->get_field('paygw_mellat_tx', 'status', ['id' => $tx->id]));
    }

    public function test_delivery_failure_reverses_payment(): void {
        global $DB;
        $tx = $this->start_payment();
        // The enrolment method disappears while the user is at the bank.
        $DB->delete_records('enrol', ['id' => $this->instanceid]);
        $this->bank->responses['bpVerifyRequest'] = ['0'];
        $this->bank->responses['bpReversalRequest'] = ['0'];

        $result = $this->processor->handle_callback($this->callback_data($tx));
        $this->assertDebuggingCalled();

        $this->assertSame(processor::STATUS_REVERSED, $result->status);
        $this->assertSame(['bpPayRequest', 'bpVerifyRequest', 'bpReversalRequest'], $this->bank->get_called_methods());
        $this->assertSame(0, $DB->count_records('payments'));
        $this->assertNull($DB->get_field('paygw_mellat_tx', 'paymentid', ['id' => $tx->id]));
    }

    public function test_abandoned_payment_expires(): void {
        global $DB;
        $tx = $this->start_payment();
        $DB->set_field('paygw_mellat_tx', 'timecreated', time() - processor::EXPIRE_AFTER - 1, ['id' => $tx->id]);
        $fresh = $this->start_payment();

        $task = new task\process_transactions();
        $task->set_processor($this->processor);
        $this->expectOutputRegex('/pending -> expired/');
        $task->execute();

        $this->assertSame(processor::STATUS_EXPIRED, $DB->get_field('paygw_mellat_tx', 'status', ['id' => $tx->id]));
        $this->assertSame(processor::STATUS_PENDING, $DB->get_field('paygw_mellat_tx', 'status', ['id' => $fresh->id]));

        // A late answer from the bank for the expired payment is not processed.
        $result = $this->processor->handle_callback($this->callback_data($tx));
        $this->assertSame(processor::STATUS_EXPIRED, $result->status);
    }

    /**
     * Mobile numbers and their normalised form.
     *
     * @return array
     */
    public static function mobile_provider(): array {
        return [
            ['09123456789', '989123456789'],
            ['+98 912 345 6789', '989123456789'],
            ['00989123456789', '989123456789'],
            ['9123456789', '989123456789'],
            ['۰۹۱۲۳۴۵۶۷۸۹', '989123456789'],
            ['02112345678', ''],
            ['+1 202 555 0100', ''],
            ['', ''],
        ];
    }

    /**
     * Test mobile number normalisation.
     *
     * @dataProvider mobile_provider
     * @param string $phone Input
     * @param string $expected Normalised number
     */
    public function test_normalise_mobile(string $phone, string $expected): void {
        $this->assertSame($expected, processor::normalise_mobile($phone));
    }

    public function test_rescode_text(): void {
        $this->assertSame(get_string('rescode_17', 'paygw_mellat'), processor::get_rescode_text('17'));
        $this->assertSame(get_string('rescode_none', 'paygw_mellat'), processor::get_rescode_text(null));
        $this->assertSame(get_string('rescode_other', 'paygw_mellat', '7777'), processor::get_rescode_text('7777'));
    }

    public function test_clean_pan(): void {
        $this->assertSame('610433******5689', processor::clean_pan('610433******5689<script>'));
        $this->assertNull(processor::clean_pan(''));
    }
}
