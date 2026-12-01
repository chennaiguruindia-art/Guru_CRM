<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $pageTitle }} — PDF Report</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        @page {
            size: A4 landscape;
            margin: 0;
        }
        body {
            background: #f8fafc;
            font-family: 'Segoe UI', Arial, sans-serif;
            font-size: 12px;
            color: #1e293b;
        }
        .report-sheet {
            background: #ffffff;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.06);
        }
        .report-table th {
            background-color: #0f5132 !important;
            color: #ffffff !important;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            white-space: nowrap;
        }
        .report-table td {
            font-size: 11px;
            vertical-align: middle;
        }
        @media print {
            body { background: #ffffff; margin: 0; padding: 10mm; }
            .container-fluid { padding: 0 !important; }
            .report-sheet { box-shadow: none; padding: 0; border-radius: 0; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center mb-3 no-print">
        <a href="javascript:window.close()" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Close Tab
        </a>
        <button onclick="window.print()" class="btn btn-danger btn-sm shadow-sm fw-semibold px-3">
            <i class="bi bi-file-earmark-pdf-fill me-1"></i>Save as PDF / Print
        </button>
    </div>

    <div class="report-sheet">
        <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-3">
            <div class="d-flex align-items-center gap-3">
                <img src="{{ asset('logo/guru.png') }}" alt="Guru Living Assets" style="height: 44px; width: auto;">
                <div>
                    <h5 class="fw-bold mb-0 text-success">{{ $pageTitle }}</h5>
                    <div class="small text-muted">
                        Branch: <strong>{{ $branchLabel }}</strong> &bull;
                        Generated: <strong>{{ now('Asia/Kolkata')->format('d M Y, h:i A') }}</strong> &bull;
                        Total Records: <strong>{{ $leads->count() }}</strong>
                    </div>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-sm report-table mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        @if($channel === 'promotion_email')
                            <th>Lead ID</th>
                            <th>Mode</th>
                            <th>Company Name</th>
                            <th>Contact Person</th>
                            <th>Email & Phone</th>
                            <th>Location</th>
                            <th>Employee</th>
                            <th>Follow-up</th>
                        @elseif($channel === 'existing_client')
                            <th>Visit ID</th>
                            <th>Site Name</th>
                            <th>Contact Person</th>
                            <th>Employee</th>
                            <th>Purpose</th>
                            <th>Area & Location</th>
                            <th>Remarks</th>
                            <th>Follow-up</th>
                        @else
                            <th>Visit ID</th>
                            <th>Site / Company</th>
                            <th>Phone</th>
                            <th>Source</th>
                            <th>Service Interest</th>
                            <th>Status</th>
                            <th>Employee</th>
                            <th>Follow-up</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($leads as $idx => $lead)
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            @if($channel === 'promotion_email')
                                <td class="fw-semibold">{{ $lead->lead_code }}</td>
                                <td>{{ $lead->mode_of_approach ?: 'Email' }}</td>
                                <td>{{ $lead->company_name ?: $lead->name }}</td>
                                <td>
                                    {{ $lead->contact_person ?: '—' }}
                                    @if($lead->designation) <div class="text-muted" style="font-size:10px;">{{ $lead->designation }}</div> @endif
                                </td>
                                <td>
                                    @if($lead->email) <div>{{ $lead->email }}</div> @endif
                                    <div>{{ $lead->phone }}</div>
                                </td>
                                <td>{{ $lead->city ?: ($lead->state ?: '—') }}</td>
                                <td>{{ $lead->employee_name ?: ($lead->assignedTo?->name ?? '—') }}</td>
                                <td>{{ $lead->follow_up_date ? $lead->follow_up_date->format('d M Y') : '—' }}</td>
                            @elseif($channel === 'existing_client')
                                <td class="fw-semibold">{{ $lead->lead_code }}</td>
                                <td>
                                    <div class="fw-semibold">{{ $lead->name }}</div>
                                    @if($lead->company_name)<div class="text-muted" style="font-size:10px;">{{ $lead->company_name }}</div>@endif
                                </td>
                                <td>
                                    {{ $lead->contact_person ?: '—' }}
                                    @if($lead->designation) ({{ $lead->designation }}) @endif
                                    @if($lead->phone && $lead->phone !== '—') <div>{{ $lead->phone }}</div> @endif
                                </td>
                                <td>{{ $lead->employee_name ?: ($lead->assignedTo?->name ?? '—') }}</td>
                                <td>{{ $lead->purpose_of_visit ?: 'Routine Inspection' }}</td>
                                <td>{{ $lead->area ?: ($lead->city ?: '—') }}</td>
                                <td>{{ $lead->remarks ?: '—' }}</td>
                                <td>{{ $lead->follow_up_date ? $lead->follow_up_date->format('d M Y') : '—' }}</td>
                            @else
                                <td class="fw-semibold">{{ $lead->lead_code }}</td>
                                <td>
                                    <div class="fw-semibold">{{ $lead->name }}</div>
                                    @if($lead->company_name)<div class="text-muted" style="font-size:10px;">{{ $lead->company_name }}</div>@endif
                                </td>
                                <td>{{ $lead->phone }}</td>
                                <td>{{ $lead->source }}</td>
                                <td>{{ $lead->interested_service ?: '—' }}</td>
                                <td>{{ $lead->status }}</td>
                                <td>{{ $lead->employee_name ?: ($lead->assignedTo?->name ?? '—') }}</td>
                                <td>{{ $lead->follow_up_date ? $lead->follow_up_date->format('d M Y') : '—' }}</td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-4 text-muted">No records found for this filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
<script>
    window.addEventListener('load', function () {
        setTimeout(() => window.print(), 300);
    });
</script>
</body>
</html>
