<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Payslip - {{ $employee->employee_code }} - {{ $payslip->month_name }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm 12mm;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11px;
            color: #000;
            margin: 0;
            padding: 0;
        }
        .payslip-box {
            border: 2px solid #000;
            width: 100%;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-table td {
            padding: 10px 12px;
            vertical-align: middle;
        }
        .company-name {
            font-size: 16px;
            font-weight: bold;
            margin: 0 0 4px 0;
            color: #111;
        }
        .company-address {
            font-size: 10px;
            line-height: 1.4;
            color: #222;
        }
        .tagline {
            font-size: 9px;
            font-weight: bold;
            color: #15803d;
            margin-top: 3px;
        }
        .month-bar {
            background-color: #0b3d7d;
            color: #fff;
            text-align: center;
            font-weight: bold;
            font-size: 13px;
            padding: 7px 10px;
            border-top: 2px solid #000;
            border-bottom: 2px solid #000;
        }
        .grid-table td,
        .salary-table th,
        .salary-table td {
            border: 1px solid #000;
            padding: 5px 8px;
        }
        .label-cell {
            background-color: #f8fafc;
            font-weight: bold;
        }
        .section-head {
            background-color: #cfe2ff;
            font-weight: bold;
            text-align: center;
            font-size: 11.5px;
        }
        .total-row td {
            background-color: #cfe2ff;
            font-weight: bold;
            font-size: 11.5px;
        }
        .net-pay-row td {
            background-color: #cfe2ff;
            font-weight: bold;
            font-size: 14px;
        }
        .text-center { text-align: center; }
        .text-end { text-align: right; }
        .text-danger { color: #dc2626; }
        .text-success { color: #198754; }
        .text-muted { color: #6c757d; }
        .fw-bold { font-weight: bold; }
    </style>
</head>
<body>
    @php
        $absentDays = max(0, (float) $payslip->total_working_days - (float) $payslip->paid_days);
        $absentDisplay = fmod($absentDays, 1) == 0 ? (int) $absentDays : $absentDays;
        $jpgLogoPath = public_path('logo/guru.jpg');
        $pngLogoPath = public_path('logo/guru.png');
        if (file_exists($jpgLogoPath)) {
            $logoSrc = 'data:image/jpeg;base64,' . base64_encode(file_get_contents($jpgLogoPath));
        } elseif (extension_loaded('gd') && file_exists($pngLogoPath)) {
            $logoSrc = 'data:image/png;base64,' . base64_encode(file_get_contents($pngLogoPath));
        } else {
            $logoSrc = null;
        }
    @endphp

    <div class="payslip-box">
        <table class="header-table">
            <tr>
                <td style="text-align: left;">
                    <div class="company-name">Guru Integrated Services India Pvt Ltd</div>
                    <div class="company-address">
                        1st Floor, F 200, First St, Block F, Annanagar East, Chennai,<br>
                        Tamil Nadu – 600102
                    </div>
                </td>
                <td style="text-align: right; width: 220px; white-space: nowrap;">
                    @if($logoSrc)
                        <img src="{{ $logoSrc }}" alt="GURU" style="max-height: 46px; width: auto;">
                    @else
                        <div style="font-size: 20px; font-weight: bold; color: #0b3d7d; letter-spacing: 1px;">GURU</div>
                    @endif
                    <div class="tagline">India's Green Transformation Partner</div>
                </td>
            </tr>
        </table>

        <div class="month-bar">
            Pay Slip ({{ $payslip->month_name }})
        </div>

        <table class="grid-table">
            <tr>
                <td class="label-cell" style="width: 15%;">Emp Name:</td>
                <td style="width: 28%; font-weight: bold;">{{ $employee->name }}</td>
                <td class="label-cell" style="width: 20%;">Total No of Days:</td>
                <td class="text-center fw-bold" style="width: 7%;">{{ $payslip->total_working_days }}</td>
                <td class="label-cell" style="width: 20%;">No of Days Absent:</td>
                <td class="text-center fw-bold text-danger" style="width: 10%;">{{ $absentDisplay }}</td>
            </tr>
            <tr>
                <td class="label-cell">Emp No:</td>
                <td class="fw-bold text-success">{{ $employee->employee_code }}</td>
                <td class="label-cell">ESI No:</td>
                <td colspan="3" class="text-center fw-bold">{{ $employee->pan_number ?: '—' }}</td>
            </tr>
            <tr>
                <td class="label-cell">Designation:</td>
                <td class="fw-bold">{{ $employee->designation ?? '—' }}</td>
                <td class="label-cell">UAN No:</td>
                <td colspan="3" class="text-center fw-bold">{{ $employee->uan_number ?: '—' }}</td>
            </tr>
        </table>

        <table class="salary-table">
            <thead>
                <tr>
                    <th class="section-head" style="width: 33%;">Earnings</th>
                    <th class="section-head" style="width: 17%;">Amount (₹)</th>
                    <th class="section-head" style="width: 33%;">Deductions</th>
                    <th class="section-head" style="width: 17%;">Amount (₹)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Basic</td>
                    <td class="text-end fw-bold">{{ number_format($payslip->basic_salary, 2) }}</td>
                    <td>PF</td>
                    <td class="text-end fw-bold text-danger">{{ $payslip->pf_deduction > 0 ? number_format($payslip->pf_deduction, 2) : '-' }}</td>
                </tr>
                <tr>
                    <td>DA</td>
                    <td class="text-end fw-bold">{{ ($payslip->da ?? 0) > 0 ? number_format($payslip->da, 2) : '-' }}</td>
                    <td>ESI</td>
                    <td class="text-end fw-bold text-danger">{{ $payslip->esi_deduction > 0 ? number_format($payslip->esi_deduction, 2) : '-' }}</td>
                </tr>
                <tr>
                    <td>Bonus</td>
                    <td class="text-end fw-bold">{{ ($payslip->bonus ?? 0) > 0 ? number_format($payslip->bonus, 2) : '-' }}</td>
                    <td>Prof. Tax</td>
                    <td class="text-end fw-bold text-danger">{{ $payslip->professional_tax > 0 ? number_format($payslip->professional_tax, 2) : '-' }}</td>
                </tr>
                <tr>
                    <td>Leave Encashment</td>
                    <td class="text-end fw-bold">{{ ($payslip->leave_encashment ?? 0) > 0 ? number_format($payslip->leave_encashment, 2) : '-' }}</td>
                    <td>LOP</td>
                    <td class="text-end fw-bold text-danger">{{ $payslip->lop_deduction > 0 ? number_format($payslip->lop_deduction, 2) : '-' }}</td>
                </tr>
                <tr>
                    <td>Other Allowance</td>
                    <td class="text-end fw-bold">{{ ($payslip->other_allowance ?? 0) > 0 ? number_format($payslip->other_allowance, 2) : '-' }}</td>
                    <td></td>
                    <td class="text-end text-muted">-</td>
                </tr>
                <tr class="total-row">
                    <td>Total</td>
                    <td class="text-end text-success">{{ number_format($payslip->gross_salary, 2) }}</td>
                    <td>Total</td>
                    <td class="text-end text-danger">{{ number_format($payslip->total_deductions, 2) }}</td>
                </tr>
                <tr class="net-pay-row">
                    <td colspan="2">Net Pay:</td>
                    <td colspan="2" class="text-end">₹{{ number_format($payslip->net_salary, 2) }}</td>
                </tr>
                <tr>
                    <td colspan="4" style="padding: 7px 8px;">
                        <span>Net Payable in Words:</span>
                        <span class="fw-bold" style="margin-left: 6px;">{{ $payslip->net_salary_in_words }}</span>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</body>
</html>
