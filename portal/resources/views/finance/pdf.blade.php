<!doctype html>
<html lang="pl">
<head><meta charset="utf-8"><title>{{ $document->number }}</title>
<style>
@page { margin: 36px 40px; }
body { color: #17263d; font-family: "DejaVu Sans"; font-size: 10px; line-height: 1.55; }
h1 { margin: 8px 0 2px; font-size: 24px; } h2 { font-size: 11px; margin: 0 0 5px; }
.brand { color: #043c99; font-size: 18px; font-weight: bold; } .brand img { vertical-align: middle; margin-right: 7px; } .flag { background: #ffe9cc; padding: 8px 10px; }
.meta { color: #425675; margin-bottom: 18px; } .parties { width: 100%; margin: 16px 0; background: #f1f5fb; }
.parties td { width: 50%; padding: 10px 12px; vertical-align: top; }
table.items { width: 100%; border-collapse: collapse; } .items th { background: #14365d; color: white; text-align: left; }
.items td, .items th { padding: 8px 6px; border-bottom: 1px solid #dfe7ef; }
.total { width: 260px; margin: 16px 0 16px auto; padding: 10px; background: #edf4ff; }
.total td + td { text-align: right; } .final td { font-weight: bold; font-size: 13px; }
footer { border-top: 1px solid #dfe7ef; margin-top: 28px; padding-top: 10px; color: #425675; }
</style></head>
<body>
<div class="brand">@if($logo)<img src="{{ $logo }}" alt="" width="42" height="42">@endif {{ $installation->name }}</div>
<h1>{{ \App\Modules\Finance\Documents::LABELS[$document->kind] }}</h1>
<div class="meta">{{ $document->number }}<br>Data wystawienia {{ $document->issued_on }}
@if($document->sold_on) · Data sprzedaży {{ $document->sold_on }}@endif</div>
@if($snapshot['mode'] !== 'LIVE')<p class="flag">Dokument testowy · wyłączony z rozliczeń produkcyjnych</p>@endif
@if($document->ksef_required && ! $ksef?->ksef_number)<p class="flag">Dokument oczekuje na przyjęcie przez KSeF.</p>@endif
@if(in_array($document->kind, ['order','receipt','proforma'], true))<p>Dokument informacyjny bez funkcji faktury podatkowej.</p>@endif
@if($snapshot['original_number'])<p>Faktura korygowana {{ $snapshot['original_number'] }} z {{ $snapshot['original_date'] }}<br>{{ $snapshot['refund_reason'] }}</p>@endif
<table class="parties"><tr>
@foreach(['seller' => 'Sprzedawca', 'buyer' => 'Nabywca'] as $key => $title)
<td><h2>{{ $title }}</h2><strong>{{ $snapshot[$key]['name'] }}</strong><br>
{{ $snapshot[$key]['line'] }}<br>{{ $snapshot[$key]['postal'] }} {{ $snapshot[$key]['city'] }}
@if(!empty($snapshot[$key]['nip']))<br>NIP {{ $snapshot[$key]['nip'] }}@endif
</td>
@endforeach
</tr></table>
<table class="items"><thead><tr><th>Usługa</th><th>Ilość</th><th>Netto</th><th>VAT</th><th>Brutto</th></tr></thead><tbody>
@foreach($snapshot['lines'] as $line)
<tr><td>{{ $line['name'] }}@if($line['tax_exemption'])<br><small>{{ $line['tax_exemption'] }}</small>@endif</td>
<td>{{ $line['quantity'] }} szt.</td><td>{{ \App\Modules\Finance\Finance::zl($line['net']) }}</td>
<td>{{ $line['tax_code'] }} · {{ \App\Modules\Finance\Finance::zl($line['tax']) }}</td>
<td>{{ \App\Modules\Finance\Finance::zl($line['gross']) }}</td></tr>
@endforeach
</tbody></table>
<table class="total">
<tr><td>Łącznie netto</td><td>{{ \App\Modules\Finance\Finance::zl($document->net) }}</td></tr>
<tr><td>Podatek</td><td>{{ \App\Modules\Finance\Finance::zl($document->tax) }}</td></tr>
<tr class="final"><td>Razem brutto</td><td>{{ \App\Modules\Finance\Finance::zl($document->gross) }}</td></tr>
</table>
<p>Zamówienie {{ $snapshot['order'] }} · PLN</p>
@if($document->payment_id)<p>Rozliczenie przez operatora płatności</p>@endif
@if($document->kind === 'proforma' && !empty($snapshot['seller']['bank']))<p>Rachunek sprzedawcy {{ $snapshot['seller']['bank'] }}</p>@endif
@if($qr && $ksef)<p><img src="{{ $qr }}" width="94" alt="Kod weryfikacyjny KSeF"><br>{{ $ksef->ksef_number }}</p>@endif
<footer>{{ $snapshot['seller']['contact'] ?? '' }}</footer>
</body></html>
