<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; color: #333; }
        .header { border-bottom: 2px solid #1E3A8A; padding-bottom: 10px; margin-bottom: 20px; }
        .header td { vertical-align: top; }
        .company-name { font-size: 22px; font-weight: bold; color: #1E3A8A; }
        .statement-title { font-size: 20px; font-weight: bold; text-align: right; color: #333; text-transform: uppercase; }
        .ledger-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .ledger-table th { background-color: #1E3A8A; color: white; padding: 8px; text-align: left; }
        .ledger-table td { padding: 8px; border-bottom: 1px solid #ddd; }
        .text-right { text-align: right; }
        .summary-box { border: 1px solid #1E3A8A; padding: 15px; margin-top: 20px; background: #F3F4F6; width: 50%; float: right; }
        .footer { margin-top: 50px; font-size: 10px; color: #777; text-align: center; border-top: 1px dashed #ccc; padding-top: 10px; clear: both; }
    </style>
</head>
<body>
    <table class="header" width="100%">
        <tr>
            <td>
                <div class="company-name">ACME AGENCY LTD</div>
                <div>KRA PIN: P051234567X</div>
                <div>123 Waiyaki Way, Nairobi</div>
            </td>
            <td class="text-right">
                <div class="statement-title">Statement of Account</div>
                <div><strong>Date:</strong> {{ now()->format('d/m/Y') }}</div>
            </td>
        </tr>
    </table>

    <table width="100%">
        <tr>
            <td width="50%">
                <strong>Billed To:</strong><br>
                {{ $invoice->lease->tenant->name ?? 'Tenant' }}<br>
                {{ $invoice->lease->unit->property->name ?? 'Property' }} - Unit {{ $invoice->lease->unit->unit_number ?? '' }}
            </td>
            <td width="50%" class="text-right">
                <strong>Invoice No:</strong> {{ $invoice->invoice_number }}<br>
                <strong>Due Date:</strong> {{ \Carbon\Carbon::parse($invoice->due_date)->format('d/m/Y') }}<br>
                <strong>Status:</strong> {{ strtoupper($invoice->status) }}
            </td>
        </tr>
    </table>

    <table class="ledger-table">
        <thead>
            <tr>
                <th>Date</th>
                <th>Reference / Description</th>
                <th class="text-right">Debit (Billed)</th>
                <th class="text-right">Credit (Paid)</th>
                <th class="text-right">Balance</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ $invoice->created_at->format('d/m/Y') }}</td>
                <td>Invoice generated for Rent/Services</td>
                <td class="text-right">{{ number_format($invoice->amount_due, 2) }}</td>
                <td class="text-right">-</td>
                <td class="text-right">{{ number_format($invoice->amount_due, 2) }}</td>
            </tr>
            @foreach($invoice->payments as $payment)
            <tr>
                <td>{{ $payment->created_at->format('d/m/Y') }}</td>
                <td>Receipt: {{ $payment->transaction_reference }} ({{ $payment->payment_method }})</td>
                <td class="text-right">-</td>
                <td class="text-right">{{ number_format($payment->amount, 2) }}</td>
                <td class="text-right">{{ number_format($invoice->amount_due - $invoice->amount_paid, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="summary-box">
        <table width="100%">
            <tr>
                <td><strong>Total Invoiced:</strong></td>
                <td class="text-right">KES {{ number_format($invoice->amount_due, 2) }}</td>
            </tr>
            <tr>
                <td><strong>Total Paid:</strong></td>
                <td class="text-right">KES {{ number_format($invoice->amount_paid, 2) }}</td>
            </tr>
            <tr>
                <td><strong>Balance Due:</strong></td>
                <td class="text-right" style="color: {{ $balance > 0 ? 'red' : 'green' }}; font-weight: bold;">
                    KES {{ number_format($balance, 2) }}
                </td>
            </tr>
        </table>
    </div>

    <div class="footer">
        This is an official system-generated Statement of Account.<br>
        Audit Hash: {{ $ledgerHash }}
    </div>
</body>
</html>
