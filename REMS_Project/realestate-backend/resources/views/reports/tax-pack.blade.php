<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; font-size: 11px; }
        h2 { color: #1E3A8A; border-bottom: 1px solid #ccc; padding-bottom: 5px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th, td { border: 1px solid #999; padding: 6px; text-align: left; }
        .text-right { text-align: right; }
    </style>
</head>
<body>
    <h1 style="text-align: center;">KRA Tax Audit Pack - {{ date('Y') }}</h1>
    
    <h2>1. Statement of Profit or Loss</h2>
    <table>
        <tr><th>Description</th><th class="text-right">Amount (KES)</th></tr>
        <tr><td>Total Revenue</td><td class="text-right">{{ number_format($statements['profit_and_loss']['revenue'], 2) }}</td></tr>
        <tr><td>Total Expenses</td><td class="text-right">{{ number_format($statements['profit_and_loss']['expenses'], 2) }}</td></tr>
        <tr><th>Net Income (Taxable Profit)</th><th class="text-right">{{ number_format($statements['profit_and_loss']['net_income'], 2) }}</th></tr>
    </table>

    <h2>2. Accounts Receivable Aging</h2>
    <table>
        <tr><th>Current</th><th>30 Days</th><th>60 Days</th><th>90+ Days</th></tr>
        <tr>
            <td>{{ number_format($aging['current'], 2) }}</td>
            <td>{{ number_format($aging['30_days'], 2) }}</td>
            <td>{{ number_format($aging['60_days'], 2) }}</td>
            <td>{{ number_format($aging['90_plus'], 2) }}</td>
        </tr>
    </table>

    <h2>3. Balance Sheet Summary</h2>
    <table>
        <tr><td>Total Assets</td><td class="text-right">{{ number_format($statements['balance_sheet']['assets'], 2) }}</td></tr>
        <tr><td>Total Liabilities</td><td class="text-right">{{ number_format($statements['balance_sheet']['liabilities'], 2) }}</td></tr>
        <tr><td>Total Equity</td><td class="text-right">{{ number_format($statements['balance_sheet']['equity'], 2) }}</td></tr>
    </table>
</body>
</html>
