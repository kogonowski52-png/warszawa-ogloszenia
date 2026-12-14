<?php

namespace App\Modules\Finance;

use App\Modules\Finance\Providers\ProviderFailure;
use DOMDocument;
use Illuminate\Support\Facades\DB;
use stdClass;
use XMLWriter;

final class InvoiceXml
{
    private const NS = 'http://crd.gov.pl/wzor/2025/06/25/13775/';

    public const RATES = ['23' => 2300, '22' => 2200, '8' => 800, '7' => 700, '5' => 500, '0 KR' => 0, 'zw' => 0];

    public function generate(stdClass $document): string
    {
        $data = Finance::unseal($document->snapshot_cipher);
        $xml = new XMLWriter;
        $xml->openMemory();
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElementNS(null, 'Faktura', self::NS);
        $xml->startElement('Naglowek');
        $xml->startElement('KodFormularza');
        $xml->writeAttribute('kodSystemowy', 'FA (3)');
        $xml->writeAttribute('wersjaSchemy', '1-0E');
        $xml->text('FA');
        $xml->endElement();
        $this->fields($xml, ['WariantFormularza' => '3', 'DataWytworzeniaFa' => $document->issued_on.'T00:00:00Z',
            'SystemInfo' => config('app.name')]);
        $xml->endElement();
        $this->party($xml, 'Podmiot1', $data['seller']);
        $this->party($xml, 'Podmiot2', $data['buyer']);

        $xml->startElement('Fa');
        $this->fields($xml, ['KodWaluty' => 'PLN', 'P_1' => $document->issued_on, 'P_2' => $document->number, 'P_6' => $document->sold_on]);
        $groups = [];
        $exemption = null;
        foreach ($data['lines'] as $line) {
            $code = $line['tax_code'];
            $group = match ($code) {
                '23', '22' => 1,
                '8', '7' => 2,
                '5' => 3,
                '0 KR' => '6_1',
                'zw' => 7,
                default => throw new ProviderFailure('fa3_rate_not_supported', false),
            };
            $groups[$group]['net'] = ($groups[$group]['net'] ?? 0) + $line['net'];
            $groups[$group]['tax'] = ($groups[$group]['tax'] ?? 0) + $line['tax'];
            if ($code === 'zw') {
                $basis = $line['tax_exemption'] ?? '';
                if ($basis === '' || ($exemption !== null && $basis !== $exemption)) {
                    throw new ProviderFailure('fa3_exemption_basis', false);
                }
                $exemption = $basis;
            }
        }
        foreach ([1, 2, 3, '6_1', 7] as $group) {
            if (isset($groups[$group])) {
                $xml->writeElement('P_13_'.$group, Finance::decimal($groups[$group]['net']));
                if (in_array($group, [1, 2, 3], true)) {
                    $xml->writeElement('P_14_'.$group, Finance::decimal($groups[$group]['tax']));
                }
            }
        }
        $xml->writeElement('P_15', Finance::decimal($document->gross));
        $xml->startElement('Adnotacje');
        $this->fields($xml, ['P_16' => '2', 'P_17' => '2', 'P_18' => '2', 'P_18A' => '2']);
        $xml->startElement('Zwolnienie');
        $this->fields($xml, $exemption === null ? ['P_19N' => '1'] : ['P_19' => '1', 'P_19A' => $exemption]);
        $xml->endElement();
        $xml->startElement('NoweSrodkiTransportu');
        $xml->writeElement('P_22N', '1');
        $xml->endElement();
        $xml->writeElement('P_23', '2');
        $xml->startElement('PMarzy');
        $xml->writeElement('P_PMarzyN', '1');
        $xml->endElement();
        $xml->endElement();

        $correction = $document->kind === 'correction';
        $xml->writeElement('RodzajFaktury', $correction ? 'KOR' : 'VAT');
        if ($correction) {
            $original = DB::table('finance_documents')->where('id', $document->original_id)->firstOrFail();
            $number = DB::table('finance_ksef_jobs')->where('document_id', $original->id)->value('ksef_number');
            if ($original->ksef_required && ! $number) {
                throw new ProviderFailure('original_ksef_pending');
            }
            $xml->writeElement('PrzyczynaKorekty', $data['refund_reason']);
            $xml->startElement('DaneFaKorygowanej');
            $this->fields($xml, ['DataWystFaKorygowanej' => $original->issued_on, 'NrFaKorygowanej' => $original->number]
                + ($number ? ['NrKSeF' => '1', 'NrKSeFFaKorygowanej' => $number] : ['NrKSeFN' => '1']));
            $xml->endElement();
        }
        foreach ($data['lines'] as $index => $line) {
            $xml->startElement('FaWiersz');
            $this->fields($xml, ['NrWierszaFa' => $index + 1, 'P_7' => $line['name'], 'P_8A' => 'szt.', 'P_8B' => $line['quantity'],
                'P_11' => Finance::decimal($line['net']), 'P_12' => $line['tax_code']]);
            $xml->endElement();
        }
        $xml->endElement();
        $xml->endElement();
        $xml->endDocument();
        $output = $xml->outputMemory();
        $this->validate($output);

        return $output;
    }

    private function party(XMLWriter $xml, string $element, array $data): void
    {
        $xml->startElement($element);
        $xml->startElement('DaneIdentyfikacyjne');
        $this->fields($xml, isset($data['nip']) ? ['NIP' => $data['nip'], 'Nazwa' => $data['name']]
            : ['BrakID' => '1', 'Nazwa' => $data['name']]);
        $xml->endElement();
        $xml->startElement('Adres');
        $this->fields($xml, ['KodKraju' => 'PL', 'AdresL1' => $data['line'], 'AdresL2' => $data['postal'].' '.$data['city']]);
        $xml->endElement();
        if ($element === 'Podmiot2') {
            $this->fields($xml, ['JST' => '2', 'GV' => '2']);
        }
        $xml->endElement();
    }

    private function fields(XMLWriter $xml, array $fields): void
    {
        foreach ($fields as $tag => $value) {
            if ($value !== null) {
                $xml->writeElement($tag, (string) $value);
            }
        }
    }

    public function validate(string $xml): void
    {
        $dom = new DOMDocument;
        $internal = libxml_use_internal_errors(true);
        try {
            if (strlen($xml) > 262144 || ! $dom->loadXML($xml, LIBXML_NONET) || $dom->doctype
                || ! $dom->schemaValidate(resource_path('ksef/fa3.xsd'))) {
                throw new ProviderFailure('fa3_schema', false);
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($internal);
        }
    }
}
