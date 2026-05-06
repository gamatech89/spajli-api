<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            color: #1a1a2e;
            line-height: 1.5;
        }

        .invoice {
            padding: 40px;
        }

        /* Header */
        .header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 40px;
        }

        .header-left {}

        .header-right {
            text-align: right;
        }

        .company-name {
            font-size: 22px;
            font-weight: 700;
            color: #2563EB;
            margin-bottom: 4px;
        }

        .company-detail {
            font-size: 10px;
            color: #6b7280;
        }

        .invoice-title {
            font-size: 28px;
            font-weight: 700;
            color: #2563EB;
            letter-spacing: 2px;
        }

        .invoice-number {
            font-size: 14px;
            color: #6b7280;
            margin-top: 4px;
        }

        .invoice-date {
            font-size: 11px;
            color: #6b7280;
            margin-top: 2px;
        }

        /* Table layout for header (DomPDF doesn't support flexbox) */
        .header-table {
            width: 100%;
            margin-bottom: 30px;
        }

        .header-table td {
            vertical-align: top;
        }

        /* Billing */
        .billing {
            margin-bottom: 30px;
        }

        .billing-table {
            width: 100%;
        }

        .billing-label {
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #6b7280;
            font-weight: 600;
            margin-bottom: 6px;
        }

        .billing-name {
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 2px;
        }

        .billing-detail {
            font-size: 11px;
            color: #4b5563;
        }

        /* Items table */
        .items {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }

        .items th {
            background: #f0f4ff;
            padding: 10px 14px;
            text-align: left;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #6b7280;
            font-weight: 600;
            border-bottom: 2px solid #2563EB;
        }

        .items td {
            padding: 12px 14px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 12px;
        }

        .items .text-right {
            text-align: right;
        }

        /* Totals */
        .totals {
            width: 300px;
            margin-left: auto;
            margin-bottom: 30px;
        }

        .totals td {
            padding: 6px 14px;
            font-size: 12px;
        }

        .totals .total-row td {
            font-size: 16px;
            font-weight: 700;
            color: #2563EB;
            border-top: 2px solid #2563EB;
            padding-top: 10px;
        }

        /* Footer */
        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #e5e7eb;
        }

        .footer-note {
            font-size: 10px;
            color: #6b7280;
            margin-bottom: 6px;
        }

        .bank-info {
            background: #f0f4ff;
            padding: 12px 16px;
            border-radius: 6px;
            margin-top: 12px;
        }

        .bank-label {
            font-size: 9px;
            text-transform: uppercase;
            color: #6b7280;
            font-weight: 600;
        }

        .bank-value {
            font-size: 12px;
            font-weight: 500;
        }

        /* Status badge */
        .status-badge {
            display: inline-block;
            padding: 3px 12px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-generated {
            background: #f3f4f6;
            color: #6b7280;
        }

        .status-sent {
            background: #dbeafe;
            color: #2563EB;
        }

        .status-paid {
            background: #d1fae5;
            color: #059669;
        }

        .status-overdue {
            background: #fee2e2;
            color: #dc2626;
        }
    </style>
</head>

<body>
    <div class="invoice">
        <!-- Header -->
        <table class="header-table">
            <tr>
                <td style="width: 60%;">
                    <div class="company-name">{{ $config['company_name'] ?: 'Spajli' }}</div>
                    @if($config['company_address'])
                    <div class="company-detail">{{ $config['company_address'] }}</div>
                    @endif
                    @if($config['company_city'])
                    <div class="company-detail">{{ $config['company_postal'] }} {{ $config['company_city'] }}, {{
                        $config['company_country'] ?: 'Srbija' }}</div>
                    @endif
                    @if($config['company_pib'])
                    <div class="company-detail">PIB: {{ $config['company_pib'] }}</div>
                    @endif
                    @if($config['company_maticni'])
                    <div class="company-detail">MB: {{ $config['company_maticni'] }}</div>
                    @endif
                    @if($config['company_email'])
                    <div class="company-detail">{{ $config['company_email'] }} {{ $config['company_phone'] ? '| ' .
                        $config['company_phone'] : '' }}</div>
                    @endif
                </td>
                <td style="text-align: right;">
                    <div class="invoice-title">FAKTURA</div>
                    <div class="invoice-number">{{ $invoice->invoice_number }}</div>
                    <div class="invoice-date">Datum: {{ $invoice->created_at->format('d.m.Y') }}</div>
                    <div class="invoice-date">Rok: {{ $invoice->due_date->format('d.m.Y') }}</div>
                    <div style="margin-top: 8px;">
                        <span class="status-badge status-{{ $invoice->status }}">{{ strtoupper($invoice->status)
                            }}</span>
                    </div>
                </td>
            </tr>
        </table>

        <!-- Billing -->
        <table class="billing-table">
            <tr>
                <td style="width: 50%; padding-right: 20px;">
                    <div class="billing-label">Izdavalac</div>
                    <div class="billing-name">{{ $config['company_name'] ?: 'Spajli' }}</div>
                    @if($config['company_address'])
                    <div class="billing-detail">{{ $config['company_address'] }}</div>
                    <div class="billing-detail">{{ $config['company_postal'] }} {{ $config['company_city'] }}</div>
                    @endif
                    @if($config['company_pib'])
                    <div class="billing-detail">PIB: {{ $config['company_pib'] }}</div>
                    @endif
                </td>
                <td style="width: 50%; padding-left: 20px;">
                    <div class="billing-label">Primalac</div>
                    <div class="billing-name">{{ $employer->company_name }}</div>
                    <div class="billing-detail">{{ $employer->contact_person }}</div>
                    <div class="billing-detail">{{ $employer->city }}</div>
                    @if($employer->pib)
                    <div class="billing-detail">PIB: {{ $employer->pib }}</div>
                    @endif
                    <div class="billing-detail">{{ $employer->user->email }}</div>
                </td>
            </tr>
        </table>

        <!-- Items -->
        <table class="items">
            <thead>
                <tr>
                    <th style="width: 10%;">#</th>
                    <th style="width: 55%;">Opis</th>
                    <th class="text-right" style="width: 15%;">Kol.</th>
                    <th class="text-right" style="width: 20%;">Iznos</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $priorityFee  = (float) ($invoice->priority_fee ?? 0);
                    $baseAmount   = round($invoice->amount - $priorityFee, 2);
                @endphp
                <tr>
                    <td>1</td>
                    <td>
                        Posredovanje u zapošljavanju<br>
                        <span style="font-size: 10px; color: #6b7280;">
                            Pozicija: {{ $jobRequest->position }} ({{ $jobRequest->city }})
                            @if($assignmentCount > 0)
                            <br>Selektovanih kandidata: {{ $assignmentCount }}
                            @endif
                        </span>
                    </td>
                    <td class="text-right">1</td>
                    <td class="text-right">{{ number_format($baseAmount, 2, ',', '.') }} {{ $invoice->currency }}</td>
                </tr>
                @if($priorityFee > 0)
                <tr>
                    <td>2</td>
                    <td>
                        Naknada za prioritetnu obradu<br>
                        <span style="font-size: 10px; color: #6b7280;">Ubrzana obrada oglasa</span>
                    </td>
                    <td class="text-right">1</td>
                    <td class="text-right">{{ number_format($priorityFee, 2, ',', '.') }} {{ $invoice->currency }}</td>
                </tr>
                @endif
            </tbody>
        </table>

        <!-- Totals -->
        <table class="totals">
            <tr>
                <td>Osnovica:</td>
                <td class="text-right">{{ number_format($invoice->amount, 2, ',', '.') }} {{ $invoice->currency }}</td>
            </tr>
            <tr>
                <td>PDV (0%):</td>
                <td class="text-right">0,00 {{ $invoice->currency }}</td>
            </tr>
            <tr class="total-row">
                <td>UKUPNO:</td>
                <td class="text-right">{{ number_format($invoice->amount, 2, ',', '.') }} {{ $invoice->currency }}</td>
            </tr>
        </table>

        <!-- Bank info -->
        @if($config['company_bank_name'] || $config['company_bank_account'])
        <div class="bank-info">
            <table style="width: 100%;">
                <tr>
                    @if($config['company_bank_name'])
                    <td style="width: 50%;">
                        <div class="bank-label">Banka</div>
                        <div class="bank-value">{{ $config['company_bank_name'] }}</div>
                    </td>
                    @endif
                    @if($config['company_bank_account'])
                    <td style="width: 50%;">
                        <div class="bank-label">Tekući račun</div>
                        <div class="bank-value">{{ $config['company_bank_account'] }}</div>
                    </td>
                    @endif
                </tr>
            </table>
        </div>
        @endif

        <!-- Footer -->
        <div class="footer">
            @if($config['invoice_payment_terms'])
            <div class="footer-note"><strong>Uslovi plaćanja:</strong> {{ $config['invoice_payment_terms'] }}</div>
            @endif
            @if($config['invoice_footer_note'])
            <div class="footer-note">{{ $config['invoice_footer_note'] }}</div>
            @endif
            @if($config['company_website'])
            <div class="footer-note">{{ $config['company_website'] }}</div>
            @endif
        </div>
    </div>
</body>

</html>