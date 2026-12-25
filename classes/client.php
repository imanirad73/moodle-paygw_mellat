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
 * Client for the Bank Mellat (Behpardakht) payment gateway web service.
 *
 * The bank publishes a SOAP 1.1 document/literal service. The envelope is built here and sent with
 * Moodle's curl class, so the PHP SOAP extension is not required and Moodle's proxy settings apply.
 *
 * @package    paygw_mellat
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class client {
    /** @var string Default address of the bank web service. */
    public const DEFAULT_SERVICE_URL = 'https://bpm.shaparak.ir/pgwchannel/services/pgw';

    /** @var string Default address of the Persian payment page. */
    public const DEFAULT_PAYMENT_URL = 'https://bpm.shaparak.ir/pgwchannel/startpay.mellat';

    /** @var string Default address of the English payment page. */
    public const DEFAULT_PAYMENT_URL_EN = 'https://bpm.shaparak.ir/pgwchannel/enstartpay.mellat';

    /** @var string XML namespace of the bank service operations. */
    protected const NS = 'http://interfaces.core.sw.bps.com/';

    /** @var int Merchant terminal id. */
    protected int $terminalid;

    /** @var string Merchant user name. */
    protected string $username;

    /** @var string Merchant password. */
    protected string $password;

    /** @var string Web service address. */
    protected string $serviceurl;

    /**
     * Constructor.
     *
     * @param int $terminalid Merchant terminal id
     * @param string $username Merchant user name
     * @param string $password Merchant password
     * @param string|null $serviceurl Web service address, null for the configured or default one
     */
    public function __construct(int $terminalid, string $username, string $password, ?string $serviceurl = null) {
        $this->terminalid = $terminalid;
        $this->username = $username;
        $this->password = $password;
        if ($serviceurl === null) {
            $serviceurl = (string) get_config('paygw_mellat', 'serviceurl');
        }
        $this->serviceurl = $serviceurl !== '' ? $serviceurl : self::DEFAULT_SERVICE_URL;
    }

    /**
     * Creates a client from a payment account's gateway configuration.
     *
     * @param array $config Gateway configuration (terminalid, username, password)
     * @return self
     */
    public static function from_config(array $config): self {
        return new static(
            (int) ($config['terminalid'] ?? 0),
            (string) ($config['username'] ?? ''),
            (string) ($config['password'] ?? '')
        );
    }

    /**
     * Address of the payment page the browser is sent to.
     *
     * @param string $language 'fa', 'en' or 'auto' (use the current Moodle language)
     * @return string
     */
    public static function get_payment_url(string $language = 'auto'): string {
        if ($language === 'auto') {
            $language = (strpos(current_language(), 'fa') === 0) ? 'fa' : 'en';
        }
        if ($language === 'en') {
            $url = (string) get_config('paygw_mellat', 'paymenturlen');
            return $url !== '' ? $url : self::DEFAULT_PAYMENT_URL_EN;
        }
        $url = (string) get_config('paygw_mellat', 'paymenturl');
        return $url !== '' ? $url : self::DEFAULT_PAYMENT_URL;
    }

    /**
     * Requests a payment token (bpPayRequest).
     *
     * @param int $orderid Unique order id
     * @param int $amount Amount in Rial
     * @param string $callbackurl Address the bank posts the result to
     * @param string $mobile Optional payer mobile number (98XXXXXXXXXX)
     * @param string $additionaldata Optional free text (max 1000 characters)
     * @param int|null $time Request time, null for now
     * @return array [string $rescode, string $refid]; $refid is empty unless $rescode is '0'
     * @throws bank_exception When the bank cannot be reached or the answer cannot be read
     */
    public function pay_request(
        int $orderid,
        int $amount,
        string $callbackurl,
        string $mobile = '',
        string $additionaldata = '',
        ?int $time = null
    ): array {
        $date = new \DateTime('@' . ($time ?? time()));
        $date->setTimezone(new \DateTimeZone('Asia/Tehran'));
        $params = [
            'terminalId' => $this->terminalid,
            'userName' => $this->username,
            'userPassword' => $this->password,
            'orderId' => $orderid,
            'amount' => $amount,
            'localDate' => $date->format('Ymd'),
            'localTime' => $date->format('His'),
            'additionalData' => \core_text::substr($additionaldata, 0, 1000),
            'callBackUrl' => $callbackurl,
            'payerId' => '0',
        ];
        if ($mobile !== '') {
            $params['mobileNo'] = $mobile;
        }
        $result = $this->call('bpPayRequest', $params);
        $parts = array_map('trim', explode(',', $result, 2));
        $rescode = $parts[0];
        $refid = ($rescode === '0' && isset($parts[1])) ? $parts[1] : '';
        if ($rescode === '0' && $refid === '') {
            throw new bank_exception('errorbankresponse', 'paygw_mellat', '', null, 'bpPayRequest: missing RefId');
        }
        return [$rescode, $refid];
    }

    /**
     * Verifies a sale (bpVerifyRequest).
     *
     * @param int $orderid Order id of the sale
     * @param int $salereferenceid Bank reference of the sale
     * @return string Response code
     * @throws bank_exception
     */
    public function verify(int $orderid, int $salereferenceid): string {
        return $this->call('bpVerifyRequest', $this->followup_params($orderid, $salereferenceid));
    }

    /**
     * Requests settlement of a verified sale (bpSettleRequest).
     *
     * @param int $orderid Order id of the sale
     * @param int $salereferenceid Bank reference of the sale
     * @return string Response code
     * @throws bank_exception
     */
    public function settle(int $orderid, int $salereferenceid): string {
        return $this->call('bpSettleRequest', $this->followup_params($orderid, $salereferenceid));
    }

    /**
     * Asks for the state of a sale (bpInquiryRequest).
     *
     * @param int $orderid Order id of the sale
     * @param int $salereferenceid Bank reference of the sale
     * @return string Response code
     * @throws bank_exception
     */
    public function inquiry(int $orderid, int $salereferenceid): string {
        return $this->call('bpInquiryRequest', $this->followup_params($orderid, $salereferenceid));
    }

    /**
     * Reverses a verified but not settled sale (bpReversalRequest).
     *
     * @param int $orderid Order id of the sale
     * @param int $salereferenceid Bank reference of the sale
     * @return string Response code
     * @throws bank_exception
     */
    public function reversal(int $orderid, int $salereferenceid): string {
        return $this->call('bpReversalRequest', $this->followup_params($orderid, $salereferenceid));
    }

    /**
     * Parameters shared by verify, settle, inquiry and reversal.
     *
     * @param int $orderid Order id of the sale (also used as the request order id, as the bank suggests)
     * @param int $salereferenceid Bank reference of the sale
     * @return array
     */
    protected function followup_params(int $orderid, int $salereferenceid): array {
        return [
            'terminalId' => $this->terminalid,
            'userName' => $this->username,
            'userPassword' => $this->password,
            'orderId' => $orderid,
            'saleOrderId' => $orderid,
            'saleReferenceId' => $salereferenceid,
        ];
    }

    /**
     * Builds the SOAP envelope for an operation.
     *
     * @param string $method Operation name
     * @param array $params Parameter name => scalar value, in the order of the WSDL
     * @return string
     */
    public static function build_envelope(string $method, array $params): string {
        $body = '';
        foreach ($params as $name => $value) {
            $body .= '<' . $name . '>' . htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</' . $name . '>';
        }
        return '<?xml version="1.0" encoding="UTF-8"?>' .
            '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ns1="' . self::NS . '">' .
            '<soapenv:Body><ns1:' . $method . '>' . $body . '</ns1:' . $method . '></soapenv:Body></soapenv:Envelope>';
    }

    /**
     * Extracts the return value from a SOAP response.
     *
     * @param string $method Operation name, for error messages
     * @param string $response Raw response body
     * @return string
     * @throws bank_exception When the response is not a valid answer
     */
    public static function parse_response(string $method, string $response): string {
        $previous = libxml_use_internal_errors(true);
        $dom = new \DOMDocument();
        $loaded = $response !== '' && $dom->loadXML($response, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if (!$loaded) {
            throw new bank_exception('errorbankresponse', 'paygw_mellat', '', null, $method . ': invalid XML');
        }
        $faults = $dom->getElementsByTagNameNS('http://schemas.xmlsoap.org/soap/envelope/', 'Fault');
        if ($faults->length > 0) {
            throw new bank_exception(
                'errorbankresponse',
                'paygw_mellat',
                '',
                null,
                $method . ': SOAP fault ' . trim($faults->item(0)->textContent)
            );
        }
        $responses = $dom->getElementsByTagNameNS(self::NS, $method . 'Response');
        if ($responses->length === 0) {
            throw new bank_exception('errorbankresponse', 'paygw_mellat', '', null, $method . ': unexpected answer');
        }
        foreach ($responses->item(0)->childNodes as $child) {
            if ($child instanceof \DOMElement && $child->localName === 'return') {
                return trim($child->textContent);
            }
        }
        throw new bank_exception('errorbankresponse', 'paygw_mellat', '', null, $method . ': no return value');
    }

    /**
     * Calls an operation of the bank web service.
     *
     * @param string $method Operation name
     * @param array $params Parameters
     * @return string The operation's return value
     * @throws bank_exception
     */
    protected function call(string $method, array $params): string {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');

        $curl = new \curl();
        $curl->setHeader([
            'Content-Type: text/xml; charset=utf-8',
            'SOAPAction: ""',
        ]);
        $response = $curl->post($this->serviceurl, self::build_envelope($method, $params), [
            'CURLOPT_CONNECTTIMEOUT' => 15,
            'CURLOPT_TIMEOUT' => 45,
        ]);
        $info = $curl->get_info();
        if ($curl->get_errno() || !is_string($response)) {
            throw new bank_exception(
                'errorbankconnection',
                'paygw_mellat',
                '',
                null,
                $method . ': ' . $curl->error
            );
        }
        $httpcode = (int) ($info['http_code'] ?? 0);
        if ($httpcode !== 200 && $httpcode !== 500) {
            // SOAP faults come with HTTP 500 and are reported by parse_response().
            throw new bank_exception('errorbankconnection', 'paygw_mellat', '', null, $method . ': HTTP ' . $httpcode);
        }
        return self::parse_response($method, $response);
    }
}
