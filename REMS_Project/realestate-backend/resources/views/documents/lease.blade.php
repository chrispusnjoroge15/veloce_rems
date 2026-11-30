<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: sans-serif; font-size: 14px; color: #333; }
        .header { text-align: center; margin-bottom: 30px; }
        .details { margin-bottom: 20px; }
        .table { width: 100%; border-collapse: collapse; }
        .table th, .table td { border: 1px solid #ddd; padding: 8px; text-align: left; }
    </style>
</head>
<body>
    <div class="header">
        <h1>RESIDENTIAL LEASE AGREEMENT</h1>
        <p>Generated on: {{ $date }}</p>
    </div>

    <div class="details">
        <p><strong>Tenant Name:</strong> {{ $tenant->name }}</p>
        <p><strong>Property:</strong> {{ $property->name }} (Unit: {{ $unit->unit_number }})</p>
        <p><strong>Address:</strong> {{ $property->address }}, {{ $property->city }}</p>
    </div>

    <h3>Terms of Agreement</h3>
    <p>This lease agreement is valid from <strong>{{ $lease->start_date }}</strong> to <strong>{{ $lease->end_date }}</strong>.</p>

    <table class="table">
        <tr>
            <th>Monthly Rent</th>
            <td>KES {{ number_format($lease->rent_amount, 2) }}</td>
        </tr>
    </table>

    <br><br>
    <p>__________________________<br>Landlord / Agent Signature</p>
    <p>__________________________<br>Tenant Signature</p>
</body>
</html>