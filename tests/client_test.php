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

/**
 * Tests for the bank web service client.
 *
 * @package    paygw_mellat
 * @category   test
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \paygw_mellat\client
 */
final class client_test extends \advanced_testcase {
    /**
     * A SOAP answer as the bank sends it.
     *
     * @param string $method Operation name
     * @param string $value Return value
     * @return string
     */
    protected function answer(string $method, string $value): string {
        return '<soap:Envelope xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/"><soap:Body>' .
            '<ns2:' . $method . 'Response xmlns:ns2="http://interfaces.core.sw.bps.com/"><return>' . $value .
            '</return></ns2:' . $method . 'Response></soap:Body></soap:Envelope>';
    }

    public function test_build_envelope(): void {
        $xml = client::build_envelope('bpVerifyRequest', ['terminalId' => 12, 'userName' => 'a&b<c>']);

        $dom = new \DOMDocument();
        $this->assertTrue($dom->loadXML($xml));
        $operation = $dom->getElementsByTagNameNS('http://interfaces.core.sw.bps.com/', 'bpVerifyRequest');
        $this->assertSame(1, $operation->length);
        // Parameters are unqualified elements, as the WSDL requires.
        $username = $dom->getElementsByTagName('userName')->item(0);
        $this->assertNull($username->namespaceURI);
        $this->assertSame('a&b<c>', $username->textContent);
    }

    public function test_parse_response(): void {
        $this->assertSame(
            '0,AF82041a2Bf6989c7fF9',
            client::parse_response('bpPayRequest', $this->answer('bpPayRequest', '0,AF82041a2Bf6989c7fF9'))
        );
        $this->assertSame('21', client::parse_response('bpInquiryRequest', $this->answer('bpInquiryRequest', '21')));
    }

    /**
     * Answers that cannot be used.
     *
     * @return array
     */
    public static function bad_response_provider(): array {
        $fault = '<soap:Envelope xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/"><soap:Body><soap:Fault>' .
            '<faultcode>soap:Client</faultcode><faultstring>Unmarshalling Error</faultstring></soap:Fault>' .
            '</soap:Body></soap:Envelope>';
        $other = '<soap:Envelope xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/"><soap:Body>' .
            '<ns2:bpSettleRequestResponse xmlns:ns2="http://interfaces.core.sw.bps.com/"><return>0</return>' .
            '</ns2:bpSettleRequestResponse></soap:Body></soap:Envelope>';
        return [
            'empty' => [''],
            'html' => ['<html><body>Bad gateway</body></html'],
            'fault' => [$fault],
            'other operation' => [$other],
        ];
    }

    /**
     * Test unusable answers.
     *
     * @dataProvider bad_response_provider
     * @param string $response Raw answer
     */
    public function test_parse_bad_response(string $response): void {
        $this->expectException(bank_exception::class);
        client::parse_response('bpVerifyRequest', $response);
    }

    public function test_pay_request_over_http(): void {
        $this->resetAfterTest();
        $client = new client(1234, 'merchant', 'secret', 'https://bank.invalid/pgw');

        \curl::mock_response($this->answer('bpPayRequest', '0,AF82041a2Bf6989c7fF9'));
        $this->assertSame(
            ['0', 'AF82041a2Bf6989c7fF9'],
            $client->pay_request(176668000000001, 250000, 'https://moodle.invalid/callback.php')
        );

        \curl::mock_response($this->answer('bpPayRequest', '421'));
        $this->assertSame(['421', ''], $client->pay_request(176668000000002, 250000, 'https://moodle.invalid/callback.php'));

        \curl::mock_response($this->answer('bpVerifyRequest', '43'));
        $this->assertSame('43', $client->verify(176668000000001, 987654321012));
    }

    public function test_pay_request_without_refid(): void {
        $this->resetAfterTest();
        $client = new client(1234, 'merchant', 'secret', 'https://bank.invalid/pgw');
        \curl::mock_response($this->answer('bpPayRequest', '0'));

        $this->expectException(bank_exception::class);
        $client->pay_request(176668000000003, 250000, 'https://moodle.invalid/callback.php');
    }

    public function test_https_setting(): void {
        global $CFG;
        require_once($CFG->libdir . '/adminlib.php');
        $setting = new local\admin_setting_httpsurl('paygw_mellat/serviceurl', 'x', '', client::DEFAULT_SERVICE_URL);
        $this->assertTrue($setting->validate(''));
        $this->assertTrue($setting->validate('https://bank.example.com/pgw'));
        $this->assertIsString($setting->validate('http://bank.example.com/pgw'));
        $this->assertIsString($setting->validate('javascript:alert(1)'));
    }

    public function test_payment_url(): void {
        $this->resetAfterTest();
        $this->assertSame(client::DEFAULT_PAYMENT_URL, client::get_payment_url('fa'));
        $this->assertSame(client::DEFAULT_PAYMENT_URL_EN, client::get_payment_url('en'));
        $this->assertSame(client::DEFAULT_PAYMENT_URL_EN, client::get_payment_url('auto'));
        set_config('paymenturl', 'https://bank.invalid/startpay', 'paygw_mellat');
        $this->assertSame('https://bank.invalid/startpay', client::get_payment_url('fa'));
    }
}
