<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice - {{ $receipt->receipt_id }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 12px;
            color: #333;
            background: #fff;
        }
        .invoice-container {
            width: 700px;
            margin: 0 auto;
            padding: 30px 40px;
        }
        /* Header */
        .invoice-header {
            display: table;
            width: 100%;
            margin-bottom: 15px;
            border-bottom: 3px solid #6a1b9a;
            padding-bottom: 15px;
        }
        .logo-section {
            display: table-cell;
            width: 150px;
            vertical-align: middle;
        }
        .logo-section img {
            max-width: 130px;
            max-height: 60px;
        }
        .company-info {
            display: table-cell;
            text-align: center;
            vertical-align: middle;
        }
        .company-info h1 {
            color: #6a1b9a;
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 4px;
        }
        .company-info p {
            font-size: 10px;
            color: #555;
            line-height: 1.5;
        }

        /* Invoice Meta */
        .invoice-meta {
            display: table;
            width: 100%;
            margin-bottom: 20px;
        }
        .meta-left {
            display: table-cell;
            width: 50%;
            vertical-align: top;
        }
        .meta-right {
            display: table-cell;
            width: 50%;
            text-align: right;
            vertical-align: top;
        }
        .meta-label {
            font-weight: bold;
            color: #444;
        }
        .meta-value {
            color: #333;
        }
        .meta-row {
            margin-bottom: 4px;
        }

        /* Title */
        .invoice-title {
            text-align: center;
            font-size: 22px;
            font-weight: bold;
            color: #6a1b9a;
            margin: 15px 0;
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        /* Table */
        .invoice-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
        }
        .invoice-table thead th {
            background: #6a1b9a;
            color: #fff;
            padding: 8px 10px;
            text-align: left;
            font-size: 10px;
            text-transform: uppercase;
        }
        .invoice-table tbody td {
            padding: 10px;
            border-bottom: 1px solid #ddd;
            font-size: 11px;
        }
        .invoice-table .text-right {
            text-align: right;
        }
        .invoice-table .text-center {
            text-align: center;
        }

        /* Summary */
        .summary-section {
            display: table;
            width: 100%;
            margin-top: 30px;
            margin-bottom: 20px;
        }
        .amount-words {
            display: table-cell;
            width: 55%;
            vertical-align: top;
        }
        .amount-words p {
            font-size: 11px;
            margin-bottom: 6px;
        }
        .amount-words .label {
            font-weight: bold;
        }
        .summary-box {
            display: table-cell;
            width: 45%;
            vertical-align: top;
        }
        .summary-table {
            width: 100%;
            border-collapse: collapse;
        }
        .summary-table td {
            padding: 6px 10px;
            font-size: 11px;
            border: 1px solid #ddd;
        }
        .summary-table .total-row td {
            background: #f5f0fa;
            font-weight: bold;
            color: #6a1b9a;
            font-size: 13px;
        }
        .text-right {
            text-align: right;
        }

        /* Bank Details */
        .bank-details {
            margin: 20px 0;
            font-size: 10px;
            line-height: 1.6;
        }
        .bank-details .title {
            font-weight: bold;
            color: #c62828;
            font-size: 11px;
            margin-bottom: 3px;
        }

        /* Description below table */
        .description-section {
            margin: 15px 0;
            padding: 10px;
            background: #f9f9f9;
            border-left: 3px solid #6a1b9a;
            font-size: 11px;
        }

        /* Footer */
        .invoice-footer {
            display: table;
            width: 100%;
            margin-top: 30px;
            padding-top: 10px;
        }
        .prepared-by {
            display: table-cell;
            width: 50%;
            vertical-align: bottom;
            font-size: 11px;
        }
        .signature {
            display: table-cell;
            width: 50%;
            text-align: right;
            vertical-align: bottom;
            font-size: 11px;
        }
        .thank-you {
            font-weight: bold;
            color: #6a1b9a;
            font-size: 12px;
            margin-top: 15px;
        }
        .page-number {
            text-align: center;
            font-size: 10px;
            color: #999;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="invoice-container">
        <!-- Header -->
        <div class="invoice-header">
            <div class="logo-section">
                <img src="{{ public_path('assets/images/logo/1.png') }}" alt="Texas Travel">
            </div>
            <div class="company-info">
                <h1>TEXAS TRAVEL AND TOURISM W.L.L</h1>
                <p>
                    CR 148457-1 | Office 120 | Road 342<br>
                    Block 308 | Qudaibiya | Kingdom of Bahrain<br>
                    Ph +973- 33418814 | 33418666<br>
                    info@texastravelbh.com | www.texastravelbh.com
                </p>
            </div>
        </div>

        <!-- Invoice Meta -->
        <div class="invoice-meta">
            <div class="meta-left">
                <div class="meta-row">
                    <span class="meta-label">Invoice to:</span><br>
                    <span class="meta-value" style="font-size: 13px; font-weight: bold;">{{ $receipt->head->name ?? 'N/A' }}</span>
                </div>
            </div>
            <div class="meta-right">
                <div class="meta-row">
                    <span class="meta-label">Invoice No :</span>
                    <span class="meta-value">{{ $receipt->receipt_id }}</span>
                </div>
                <div class="meta-row">
                    <span class="meta-label">Date :</span>
                    <span class="meta-value">{{ $receipt->created_at->format('d/m/Y') }}</span>
                </div>
                <div class="meta-row">
                    <span class="meta-label">Reference :</span>
                    <span class="meta-value">{{ strtoupper($serviceLabels[$receipt->service] ?? $receipt->service) }}</span>
                </div>
            </div>
        </div>

        <!-- Title -->
        <h2 class="invoice-title">Invoice</h2>

        <!-- Table -->
        <table class="invoice-table">
            <thead>
                <tr>
                    <th style="width: 40px;">S No.</th>
                    <th>Description</th>
                    <th class="text-center" style="width: 45px;">Qty</th>
                    <th class="text-right" style="width: 65px;">Rate</th>
                    <th class="text-right" style="width: 65px;">Price</th>
                    <th class="text-right" style="width: 65px;">N.Price</th>
                    <th class="text-center" style="width: 55px;">Tax %</th>
                    <th class="text-right" style="width: 60px;">Vat Amt</th>
                    <th class="text-right" style="width: 70px;">Total</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>1</td>
                    <td>
                        {{ strtoupper($serviceLabels[$receipt->service] ?? $receipt->service) }}
                        - {{ $receipt->head->name ?? '' }}
                    </td>
                    <td class="text-center">1.00</td>
                    <td class="text-right">{{ number_format($receipt->amount, 3) }}</td>
                    <td class="text-right">{{ number_format($receipt->amount, 3) }}</td>
                    <td class="text-right">{{ number_format($receipt->amount, 3) }}</td>
                    <td class="text-center">VAT 0%</td>
                    <td class="text-right">0.000</td>
                    <td class="text-right">{{ number_format($receipt->amount, 3) }}</td>
                </tr>
            </tbody>
        </table>

        <!-- Description -->
        <div class="description-section">
            {{ strtoupper($serviceLabels[$receipt->service] ?? $receipt->service) }} - {{ $receipt->head->name ?? '' }}
            @if($receipt->narration)
                <br>{{ strtoupper($receipt->narration) }}
            @endif
        </div>

        <!-- Summary -->
        <div class="summary-section">
            <div class="amount-words">
                <p><span class="label">Amount InWords :</span> {{ $amountInWords }} Only</p>
                <br>
                <p><strong style="color: #c62828;">Note:</strong> Make all payments to <strong>TEXAS TRAVEL & TOURISM W.L.L</strong></p>

                <div class="bank-details">
                    <div class="title">BANK ACCOUNT DETAILS:</div>
                    TEXAS TRAVEL & TOURISM W.L.L<br>
                    AHLI UNITED BANK &nbsp; ACCOUNT NO. 0016-475026-001<br>
                    IBAN: BH29AUBB00016475026001
                </div>
            </div>
            <div class="summary-box">
                <table class="summary-table">
                    <tr>
                        <td><strong>Grand Total</strong></td>
                        <td class="text-right">{{ number_format($receipt->amount, 3) }}</td>
                    </tr>
                    <tr>
                        <td>Taxable</td>
                        <td class="text-right">0.000</td>
                    </tr>
                    <tr>
                        <td>VAT</td>
                        <td class="text-right">0.000</td>
                    </tr>
                    <tr>
                        <td>Round</td>
                        <td class="text-right">0.000</td>
                    </tr>
                    <tr class="total-row">
                        <td>Net Total</td>
                        <td class="text-right">{{ number_format($receipt->amount, 3) }} د.ب</td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- Footer -->
        <div class="invoice-footer">
            <div class="prepared-by">
                <p>Prepared by: {{ $receipt->salesman->name ?? auth()->user()->name ?? 'N/A' }}</p>
                <p class="thank-you">Thank You For Your Business</p>
            </div>
            <div class="signature">
                Signature
            </div>
        </div>

        <div class="page-number">1 of 1</div>
    </div>
</body>
</html>
