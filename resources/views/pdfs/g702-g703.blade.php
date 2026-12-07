<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>AIA Document G702 & G703</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            color: #000;
            background: #fff;
            line-height: 1.25;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        @page {
            size: letter landscape;
            margin: 0in !important;
        }

        .document-page {
            page-break-after: always;
            width: 100%;
            position: relative;
        }

        .document-page:last-child {
            page-break-after: avoid !important;
        }

        .master-print-container {
            width: 100%;
            border-collapse: collapse;
            border: none;
        }

        .master-print-cell {
            padding: 12px 35px;
            vertical-align: top;
        }

        .framework-table {
            width: 100%;
            border-collapse: collapse;
            border: none;
            table-layout: fixed;
        }

        .framework-cell {
            vertical-align: top;
            padding: 0;
        }

        .g702-banner-title {
            font-size: 16px;
            font-weight: bold;
            text-transform: uppercase;
            color: #001867;
            border-bottom: 4px solid #001867;
            padding-bottom: 4px;
            margin-bottom: 12px;
            letter-spacing: 0.5px;
        }

        .meta-data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            table-layout: fixed;
        }

        .meta-data-table td {
            border: 1px solid #001867;
            padding: 6px 10px;
            vertical-align: top;
            font-size: 11px;
            background: #ffffff;
        }

        .data-label-bold {
            font-weight: bold;
            font-size: 9px;
            text-transform: uppercase;
            color: #001867;
            display: block;
            margin-bottom: 2px;
        }

        .data-value-text {
            font-size: 11.5px;
            line-height: 1.35;
            color: #000;
        }

        .nested-split-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .nested-split-table td {
            border: none !important;
            padding: 2px 4px !important;
        }

        .checkbox-container-box {
            display: inline-block;
            width: 11px;
            height: 11px;
            border: 1px solid #001867;
            text-align: center;
            line-height: 9px;
            font-size: 8px;
            margin-right: 5px;
            font-weight: bold;
            background: #fff;
            color: #001867;
        }

        .strip-header {
            background: #001867;
            color: #fff;
            font-weight: bold;
            font-size: 11px;
            padding: 5px 8px;
            text-transform: uppercase;
            margin-bottom: 5px;
            letter-spacing: 0.3px;
        }

        .strip-caption-desc {
            font-size: 9.5px;
            margin-bottom: 10px;
            color: #333;
            line-height: 1.35;
        }

        .accounting-ledger-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .accounting-ledger-table td {
            border: none;
            padding: 4.5px 0;
            font-size: 10.5px;
            vertical-align: middle;
            white-space: nowrap;
        }

        .numeric-box-output {
            width: 135px;
            border: 1px solid #001867;
            padding: 3px 6px;
            text-align: right;
            font-weight: bold;
            font-size: 11px;
            background: #fff;
        }

        .numeric-box-output.highlight {
            background-color: #F3D015;
            color: #000;
            border: 1.5px solid #001867;
        }

        .legal-attestation-card {
            border: 1px solid #001867;
            padding: 8px 10px;
            font-size: 9.5px;
            text-align: justify;
            line-height: 1.4;
            margin-bottom: 6px;
            background: #ffffff;
        }

        .underline-signature-blank {
            margin-top: 12px;
            border-bottom: 1px solid #001867;
            height: 18px;
        }

        .notary-jurat-frame {
            border: 1px dashed #001867;
            padding: 5px 8px;
            background: #fdfdfd;
            font-size: 9px;
            margin-top: 4px;
            margin-bottom: 6px;
            line-height: 1.4;
        }

        .change-summary-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 3px;
            table-layout: fixed;
        }

        .change-summary-table th,
        .change-summary-table td {
            border: 1px solid #001867;
            padding: 5px 8px;
            font-size: 10.5px;
        }

        .change-summary-table th {
            background: #f4f6fa;
            color: #001867;
            font-weight: bold;
        }

        .g703-meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            table-layout: fixed;
        }

        .g703-meta-table td {
            border: 1px solid #001867;
            padding: 6px 10px;
            font-size: 11px;
            vertical-align: top;
            background: #f4f6fa;
            color: #001867;
        }

        .g703-matrix-data-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .g703-matrix-data-table th {
            border: 1px solid #001867;
            background: #f4f6fa;
            color: #001867;
            padding: 6px 3px;
            font-size: 9.5px;
            font-weight: bold;
            text-align: center;
            vertical-align: middle;
            line-height: 1.25;
        }

        .g703-matrix-data-table td {
            border: 1px solid #001867;
            padding: 5px 6px;
            font-size: 9.5px;
            vertical-align: middle;
            overflow: hidden;
        }

        .m-col-idx {
            width: 6%;
            text-align: center;
            font-weight: bold;
        }

        .m-col-desc {
            width: 25%;
            text-align: left;
        }

        .m-col-num {
            width: 9.3%;
            text-align: right;
        }

        .m-col-pct {
            width: 5.5%;
            text-align: center;
        }

        .row-bg-totals {
            background: #fafafa;
            font-weight: bold;
            font-size: 10.5px;
            color: #001867;
        }

        .row-bg-grand-totals {
            background: #f4f6fa;
            font-weight: bold;
            font-size: 11px;
            color: #001867;
            border-top: 1.5px solid #001867;
            border-bottom: 4px double #001867;
        }

        .document-bottom-notice {
            font-size: 8.5px;
            color: #444;
            border-top: 1px solid #001867;
            padding-top: 4px;
            margin-top: 10px;
        }
    </style>
</head>

<body>

    <div class="document-page">
        <table class="master-print-container">
            <tr>
                <td class="master-print-cell">

                    <div class="g702-banner-title">AIA Document G702<sup>™</sup> – 1092</div>

                    <table class="meta-data-table">
                        <tr>
                            <td style="width: 35%;">
                                <span class="checkbox-container-box" style="float: right; margin-top: 2px;"></span>
                                <span class="data-label-bold">To (Owner):</span>
                                <div class="data-value-text">
                                    <strong>{{ $gc_name }}</strong><br>
                                    {{ $gc_address ?? '7400 Whitepine Road' }}<br>
                                    Richmond, VA 23227
                                </div>
                            </td>
                            <td style="width: 35%;">
                                <span class="checkbox-container-box" style="float: right; margin-top: 2px;"></span>
                                <span class="data-label-bold">From (Contractor):</span>
                                <div class="data-value-text">
                                    <strong>{{ $contractor_name }}</strong><br>
                                    {{ $contractor_address ?? '5007C Victory Blvd' }}<br>
                                    Yorktown, VA 23693
                                </div>
                            </td>
                            <td style="width: 30%; padding: 0;" rowspan="2">
                                <table class="nested-split-table">
                                    <tr>
                                        <td
                                            style="border-bottom: 1px solid #001867 !important; border-right: 1px solid #001867 !important; width: 50%;">
                                            <span class="data-label-bold">Application No:</span>
                                            <div class="data-value-text"><strong>{{ $application_number }}</strong>
                                            </div>
                                        </td>
                                        <td style="border-bottom: 1px solid #001867 !important;">
                                            <span class="data-label-bold">Distribution to:</span>
                                            <div class="data-value-text" style="font-size: 8.5px; line-height: 1.25;">
                                                <div><span class="checkbox-container-box"></span>OWNER</div>
                                                <div><span class="checkbox-container-box"></span>ARCHITECT</div>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td
                                            style="border-bottom: 1px solid #001867 !important; border-right: 1px solid #001867 !important;">
                                            <span class="data-label-bold">Period To:</span>
                                            <div class="data-value-text">{{ $period_to }}</div>
                                        </td>
                                        <td style="border-bottom: 1px solid #001867 !important;">
                                            <div class="data-value-text"
                                                style="font-size: 8.5px; line-height: 1.25; margin-top: 2px;">
                                                <div><span class="checkbox-container-box">✔</span>CONTRACTOR</div>
                                                <div><span class="checkbox-container-box"></span>OTHER</div>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="border-right: 1px solid #001867 !important;">
                                            <span class="data-label-bold">Project No:</span>
                                            <div class="data-value-text">{{ $project_number }}</div>
                                        </td>
                                        <td>
                                            <span class="data-label-bold">Contract Date:</span>
                                            <div class="data-value-text">{{ $contract_date }}</div>
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <span class="data-label-bold">Project:</span>
                                <div class="data-value-text">
                                    <strong>{{ $project_name }}</strong>
                                    @if ($project_address)
                                        <br><span style="font-size: 9.5px;">{{ $project_address }}</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <span class="data-label-bold">Via (Architect):</span>
                                <div class="data-value-text">________________________</div>
                            </td>
                        </tr>
                    </table>

                    <table class="meta-data-table"
                        style="background: #f4f6fa; margin-bottom: 10px; border-color: #001867;">
                        <tr>
                            <td style="padding: 5px 8px; color: #001867;"><strong>CONTRACT FOR:</strong>
                                {{ $project_name }}</td>
                        </tr>
                    </table>

                    <table class="framework-table">
                        <tr>
                            <td class="framework-cell" style="width: 54%; padding-right: 20px;">
                                <div class="strip-header">Contractor's Application For Payment</div>
                                <div class="strip-caption-desc">
                                    Application is made for payment, as shown below, in connection with the Contract.
                                    Continuation Sheet, AIA Document G703, is attached.
                                </div>

                                <table class="accounting-ledger-table">
                                    <tr>
                                        <td><strong>1. ORIGINAL CONTRACT SUM</strong></td>
                                        <td class="numeric-box-output">${{ $original_contract_sum }}</td>
                                    </tr>
                                    <tr>
                                        <td>2. Net change by Change Orders</td>
                                        <td class="numeric-box-output">${{ $net_change_orders }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>3. CONTRACT SUM TO DATE</strong> (Line 1 ± 2)</td>
                                        <td class="numeric-box-output">${{ $contract_sum_to_date }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>4. TOTAL COMPLETED & STORED TO DATE</strong> (Column G on G703)</td>
                                        <td class="numeric-box-output">${{ $total_completed_and_stored }}</td>
                                    </tr>
                                    <tr>
                                        <td style="font-weight: bold; padding-top: 4px; color: #001867;">5. RETAINAGE:
                                        </td>
                                        <td></td>
                                    </tr>
                                    <tr>
                                        <td style="padding-left: 15px;">a. {{ $retainage_rate }}% of Completed Work
                                            (Columns D + E on G703)</td>
                                        <td class="numeric-box-output">${{ $retainage_completed_work }}</td>
                                    </tr>
                                    <tr>
                                        <td style="padding-left: 15px;">b. {{ $retainage_rate }}% of Stored Material
                                            (Column F on G703)</td>
                                        <td class="numeric-box-output">${{ $retainage_stored_materials }}</td>
                                    </tr>
                                    <tr>
                                        <td style="padding-left: 15px;"><strong>TOTAL RETAINAGE</strong> (Lines 5a + 5b
                                            or Total in Column I)</td>
                                        <td class="numeric-box-output">${{ $total_retainage }}</td>
                                    </tr>
                                    <tr>
                                        <td style="padding-top: 5px;"><strong>6. TOTAL EARNED LESS RETAINAGE</strong>
                                            (Line 4 Less Line 5 Total)</td>
                                        <td class="numeric-box-output">${{ $earned_less_retainage }}</td>
                                    </tr>
                                    <tr>
                                        <td>7. LESS PREVIOUS CERTIFICATES FOR PAYMENT (Line 6 from prior Certificate)
                                        </td>
                                        <td class="numeric-box-output">${{ $less_previous_certificates }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>8. CURRENT PAYMENT DUE</strong></td>
                                        <td class="numeric-box-output highlight">${{ $current_payment_due }}</td>
                                    </tr>
                                    <tr>
                                        <td>9. BALANCE TO FINISH, INCLUDING RETAINAGE (Line 3 Less Line 6)</td>
                                        <td class="numeric-box-output">${{ $balance_to_finish }}</td>
                                    </tr>
                                </table>
                            </td>

                            <td class="framework-cell" style="width: 46%;">
                                <div class="strip-header">Contractor Certification Block</div>
                                <div class="legal-attestation-card">
                                    The undersigned Contractor certifies that to the best of the Contractor's knowledge,
                                    information and belief the Work covered by this Application for Payment has been
                                    completed in accordance with the Contract Documents, that all amounts have been paid
                                    by the Contractor for Work for which previous Certificates for Payment were issued
                                    and payments received from the Owner, and that current payment shown herein is now
                                    due.

                                    <table class="framework-table" style="margin-top: 6px;">
                                        <tr>
                                            <td class="framework-cell" style="width: 60%;">
                                                <div class="underline-signature-blank"></div>
                                                <strong style="color:#001867;">CONTRACTOR:
                                                    {{ $contractor_name }}</strong>
                                            </td>
                                            <td class="framework-cell" style="width: 35%; padding-left: 12px;">
                                                <div class="underline-signature-blank"
                                                    style="text-align: center; font-size: 10px; line-height: 22px;">
                                                    {{ $contractor_signed_date ?? $application_date }}</div>
                                                <strong>Date</strong>
                                            </td>
                                        </tr>
                                    </table>
                                    <div style="margin-top: 4px;">By: _______________________________ Title:
                                        _________________</div>
                                </div>

                                <div class="notary-jurat-frame">
                                    <strong>State of:</strong> Virginia &nbsp;&nbsp;|&nbsp;&nbsp; <strong>County/City
                                        of:</strong> Newport News<br>
                                    Subscribed and sworn before me this _____ day of November, 2025. <br>
                                    Notary Public: ________________________ &nbsp;&nbsp; My Commission expires:
                                    <u>12/31/29</u>
                                </div>

                                <div class="strip-header">Architect's Certificate For Payment</div>
                                <div class="legal-attestation-card" style="margin-bottom: 0;">
                                    In accordance with the Contract Documents, based on on-site observations and the
                                    data comprising this application, the Architect certifies to the Owner that to the
                                    best of the Architect's knowledge, information and belief the Work has progressed as
                                    indicated, the quality of the Work is in accordance with the Contract Documents, and
                                    the Contractor is entitled to payment of the <strong>AMOUNT CERTIFIED</strong>.

                                    <table class="framework-table" style="margin: 4px 0;">
                                        <tr>
                                            <td
                                                style="font-weight: bold; color:#001867; font-size: 11px; vertical-align: middle;">
                                                AMOUNT CERTIFIED:</td>
                                            <td class="numeric-box-output highlight"
                                                style="width: 125px; font-size: 11.5px;">${{ $current_payment_due }}
                                            </td>
                                        </tr>
                                    </table>

                                    By: _______________________________ Date: ___________________
                                    <div style="font-size: 7.5px; color: #555; margin-top: 2px;">
                                        This Certificate is not negotiable. The AMOUNT CERTIFIED is payable only to the
                                        Contractor named herein.
                                    </div>
                                </div>
                            </td>
                        </tr>
                    </table>

                    <div style="margin-top: 10px;">
                        <div class="strip-header" style="margin-bottom: 2px;">Change Order Summary</div>
                        <table class="change-summary-table">
                            <thead>
                                <tr>
                                    <th style="text-align: left;">CHANGE ORDER SUMMARY</th>
                                    <th style="width: 22%; text-align: right;">ADDITIONS</th>
                                    <th style="width: 22%; text-align: right;">DEDUCTIONS</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>Total changes approved in previous months by Owner</td>
                                    <td style="text-align: right; color:#001867;">
                                        ${{ $change_order_summary['additions'] ?? '0.00' }}</td>
                                    <td style="text-align: right;">$0.00</td>
                                </tr>
                                <tr>
                                    <td>Total approved this Month</td>
                                    <td style="text-align: right;">$0.00</td>
                                    <td style="text-align: right;">$0.00</td>
                                </tr>
                                <tr style="background: #f4f6fa; font-weight: bold; color: #001867;">
                                    <td>TOTALS</td>
                                    <td style="text-align: right;">${{ $change_order_summary['additions'] ?? '0.00' }}
                                    </td>
                                    <td style="text-align: right;">$0.00</td>
                                </tr>
                                <tr style="font-weight: bold; color: #001867;">
                                    <td>NET CHANGES by Change Order</td>
                                    <td colspan="2" style="text-align: right; padding-right: 25px;">
                                        ${{ $change_order_summary['net'] ?? '0.00' }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                </td>
            </tr>
        </table>
    </div>
    @foreach ($item_pages as $page)
        <div class="document-page">
            <table class="master-print-container">
                <tr>
                    <td class="master-print-cell">

                        <div class="g702-banner-title" style="font-size: 12px; margin-bottom: 5px;">AIA Document
                            G703<sup>™</sup> – 1092</div>

                        <table class="g703-meta-table">
                            <tr>
                                <td style="width: 45%;">
                                    <strong>CONTINUATION SHEET</strong><br>
                                    AIA Document G702, APPLICATION AND CERTIFICATE FOR PAYMENT, containing Contractor's
                                    signed Certification is attached.
                                </td>
                                <td style="width: 30%;">
                                    <strong>PROJECT:</strong> {{ $project_name }}
                                    @if ($project_address)
                                        <br><span style="font-size: 8.5px;">{{ $project_address }}</span>
                                    @endif
                                    <br>
                                    <strong>APPLICATION NO:</strong> {{ $application_number }}<br>
                                    <strong>APPLICATION DATE:</strong> {{ $application_date }}
                                </td>
                                <td style="width: 25%;">
                                    <strong>PERIOD TO:</strong> {{ $period_to }}<br>
                                    <strong>PROJECT NO:</strong> {{ $project_number }}<br>
                                    <strong>PAGE:</strong> {{ $page['page_number'] }} of {{ count($item_pages) }}
                                </td>
                            </tr>
                        </table>

                        <table class="g703-matrix-data-table">
                            <thead>
                                <tr style="height: 15px;">
                                    <th class="m-col-idx">A</th>
                                    <th class="m-col-desc">B</th>
                                    <th class="m-col-num">C</th>
                                    <th class="m-col-num">D</th>
                                    <th class="m-col-num">E</th>
                                    <th class="m-col-num">F</th>
                                    <th class="m-col-num">G</th>
                                    <th class="m-col-pct">H</th>
                                    <th class="m-col-num">I</th>
                                    <th class="m-col-num">J</th>
                                </tr>
                                <tr>
                                    <th>Item No.</th>
                                    <th>Description of Work</th>
                                    <th>Scheduled Value</th>
                                    <th>Work From Previous App (D + E)</th>
                                    <th>Work Completed This Period</th>
                                    <th>Materials Stored (Not in D or E)</th>
                                    <th>Total Completed & Stored (D+E+F)</th>
                                    <th>% (G/C)</th>
                                    <th>Balance to Finish (C-G)</th>
                                    <th>Retainage (Variable)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($page['items'] as $item)
                                    <tr>
                                        <td class="m-col-idx">{{ $item->line_number ?? $loop->iteration }}</td>
                                        <td class="m-col-desc"
                                            style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                            {{ $item->description }}</td>
                                        <td class="m-col-num">${{ number_format($item->scheduled_value, 2) }}</td>
                                        <td class="m-col-num">
                                            ${{ number_format($item->from_previous_applications, 2) }}</td>
                                        <td class="m-col-num">${{ number_format($item->this_period_work, 2) }}</td>
                                        <td class="m-col-num">
                                            ${{ number_format($item->materials_stored_and_used, 2) }}</td>
                                        <td class="m-col-num">
                                            ${{ number_format($item->total_completed_and_stored_to_date, 2) }}</td>
                                        <td class="m-col-pct">{{ number_format($item->percent_complete, 2) }}%</td>
                                        <td class="m-col-num">${{ number_format($item->balance_to_finish, 2) }}</td>
                                        <td class="m-col-num">${{ number_format($item->retainage_amount, 2) }}</td>
                                    </tr>
                                @endforeach

                                <tr class="row-bg-totals">
                                    <td colspan="2" style="text-align: right;"><strong>PAGE
                                            {{ $page['page_number'] }} TOTALS:</strong></td>
                                    <td class="m-col-num">
                                        ${{ number_format($page['items']->sum('scheduled_value'), 2) }}</td>
                                    <td class="m-col-num">
                                        ${{ number_format($page['items']->sum('from_previous_applications'), 2) }}</td>
                                    <td class="m-col-num">
                                        ${{ number_format($page['items']->sum('this_period_work'), 2) }}</td>
                                    <td class="m-col-num">
                                        ${{ number_format($page['items']->sum('materials_stored_and_used'), 2) }}</td>
                                    <td class="m-col-num">
                                        ${{ number_format($page['items']->sum('total_completed_and_stored_to_date'), 2) }}
                                    </td>
                                    <td class="m-col-pct">
                                        {{ $page['items']->count() > 0 ? number_format(($page['items']->sum('total_completed_and_stored_to_date') / $page['items']->sum('scheduled_value')) * 100, 2) : '0.00' }}%
                                    </td>
                                    <td class="m-col-num">
                                        ${{ number_format($page['items']->sum('balance_to_finish'), 2) }}</td>
                                    <td class="m-col-num">
                                        ${{ number_format($page['items']->sum('retainage_amount'), 2) }}</td>
                                </tr>

                                @if ($loop->last)
                                    <tr class="row-bg-grand-totals">
                                        <td colspan="2" style="text-align: right;"><strong>GRAND TOTALS:</strong>
                                        </td>
                                        <td class="m-col-num">
                                            ${{ number_format($application->items->sum('scheduled_value'), 2) }}</td>
                                        <td class="m-col-num">
                                            ${{ number_format($application->items->sum('from_previous_applications'), 2) }}
                                        </td>
                                        <td class="m-col-num">
                                            ${{ number_format($application->items->sum('this_period_work'), 2) }}</td>
                                        <td class="m-col-num">
                                            ${{ number_format($application->items->sum('materials_stored_and_used'), 2) }}
                                        </td>
                                        <td class="m-col-num">
                                            ${{ number_format($application->items->sum('total_completed_and_stored_to_date'), 2) }}
                                        </td>
                                        <td class="m-col-pct">
                                            {{ $application->items->count() > 0 ? number_format(($application->items->sum('total_completed_and_stored_to_date') / $application->items->sum('scheduled_value')) * 100, 2) : '0.00' }}%
                                        </td>
                                        <td class="m-col-num">
                                            ${{ number_format($application->items->sum('balance_to_finish'), 2) }}</td>
                                        <td class="m-col-num">
                                            ${{ number_format($application->items->sum('retainage_amount'), 2) }}</td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>

                        <div style="font-size: 7.5px; color: #333; margin-top: 5px; line-height: 1.2;">
                            A = Line Item Number; B = Brief Item Description; C = Total Value of Item; D = Total of D
                            and E From Previous Application(s); E = Total Work Completed For This Application; F =
                            Materials Purchased and Stored for Project; G = Total of All Work Completed and Materials
                            Stored for Project; H = Remaining Balance of Amount to Finish; I = Retainage Amount Withheld
                            from G.
                        </div>

                        <div class="document-bottom-notice">
                            AIA Document G703 ™ – Continuation Sheet for G702.

                        </div>

                    </td>
                </tr>
            </table>
        </div>
    @endforeach

</body>

</html>
