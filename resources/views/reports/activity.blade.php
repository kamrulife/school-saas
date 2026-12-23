<!DOCTYPE html>
<html lang="{{ $lang }}">
<head>
    <meta charset="UTF-8">
    <title>{{ $say($report['title_key']) }}</title>
    <style>
        @if($fontFile)
        @font-face {
            font-family: "ReportBn";
            src: url("file:///{{ $fontFile }}") format("truetype");
        }
        @endif
        * { box-sizing: border-box; }
        body {
            margin: 0;
            color: #10231c;
            font-family: "ReportBn", DejaVu Sans, sans-serif;
            font-size: 11px;
        }
        h1, h2, p { margin: 0 0 4px; }
        h1 { font-size: 18px; text-align: center; }
        h2 { font-size: 13px; margin-top: 12px; }
        .center { text-align: center; color: #33443c; }
        .boxes { width: 100%; margin: 8px 0 4px; border-collapse: separate; }
        .boxes td { width: 25%; border: 1px solid #c5d5cc; padding: 6px; vertical-align: top; }
        .label { color: #52645c; font-size: 10px; }
        .money { font-size: 13px; font-weight: 700; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 4px; }
        table.data th, table.data td { border: 1px solid #d7e3db; padding: 3px 5px; text-align: left; }
        table.data th { background: #eef5f1; }
        .right { text-align: right; }
        .profit { color: #006A4E; }
        .loss { color: #F42A41; }
    </style>
</head>
<body>
    @php
        $money = fn ($value) => number_format((float) $value, 2);
        $summary = $report['summary'];
        $attendance = $report['attendance'];
        $dayCount = fn ($row, $key) => (int) ($row[$key] ?? 0);
        $who = function ($row) use ($lang) {
            if ($lang === 'bn' && ($row['name_bn'] ?? '') !== '') {
                return $row['name_bn'];
            }
            return ($row['name'] ?? '') !== '' ? $row['name'] : '—';
        };
        $meta = function ($row) use ($say) {
            $parts = [];
            if (($row['roll'] ?? '') !== '') {
                $parts[] = $say('Roll').' '.$row['roll'];
            }
            if (($row['class_name'] ?? '') !== '') {
                $parts[] = $row['class_name'];
            }
            if ($parts) {
                return implode(' · ', $parts);
            }
            return ($row['extra'] ?? '') !== '' ? $row['extra'] : '—';
        };
    @endphp

    <h1>{{ $report['school']['name'] }}</h1>
    @if($report['school']['address'] !== '')
        <p class="center">{{ $report['school']['address'] }}</p>
    @endif
    @if($report['school']['phone'] !== '')
        <p class="center">{{ $report['school']['phone'] }}</p>
    @endif
    <h2 class="center">{{ $say($report['title_key']) }}</h2>
    <p class="center">{{ $report['range_label'] }}</p>

    <table class="boxes">
        <tr>
            <td>
                <div class="label">{{ $say('Total income') }}</div>
                <div class="money profit">{{ $money($summary['income']) }}</div>
                <div class="label">{{ $say('Fee') }} {{ $money($summary['fee_income']) }} · {{ $say('Other income') }} {{ $money($summary['other_income']) }}</div>
            </td>
            <td>
                <div class="label">{{ $say('Total expense') }}</div>
                <div class="money loss">{{ $money($summary['expense']) }}</div>
            </td>
            <td>
                <div class="label">{{ $summary['profit'] >= 0 ? $say('Profit') : $say('Loss') }}</div>
                <div class="money {{ $summary['profit'] >= 0 ? 'profit' : 'loss' }}">{{ $money(abs($summary['profit'])) }}</div>
            </td>
            <td>
                <div class="label">{{ $say('Outstanding fees') }} {{ $money($summary['outstanding_fees']) }}</div>
                <div class="label">{{ $say('Purchase due') }} {{ $money($summary['purchase_due']) }}</div>
                <div class="label">{{ $say('Stock value') }} {{ $money($summary['stock_value']) }}</div>
                <div class="label">{{ $say('Fund balance') }} {{ $money($summary['fund_balance']) }}</div>
            </td>
        </tr>
    </table>

    <h2>{{ $say('Student attendance') }} — {{ $say('Attendance rate') }} {{ $attendance['students']['rate'] }}%</h2>
    <p>{{ $say('Present') }} {{ $attendance['students']['present'] }} · {{ $say('Absent') }} {{ $attendance['students']['absent'] }} · {{ $say('Late') }} {{ $attendance['students']['late'] }} · {{ $say('Leave') }} {{ $attendance['students']['leave'] }}</p>
    <table class="data">
        @if($attendance['mode'] === 'day')
            <thead><tr><th>{{ $say('Name') }}</th><th>{{ $say('Roll / class') }}</th><th>{{ $say('Status') }}</th></tr></thead>
            <tbody>
                @forelse($attendance['student_rows'] as $row)
                    <tr>
                        <td>{{ $who($row) }}</td>
                        <td>{{ $meta($row) }}</td>
                        <td>{{ $say(ucfirst($row['status'])) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3">{{ $say('Everyone is present, or attendance was not taken.') }}</td></tr>
                @endforelse
            </tbody>
        @else
            <thead><tr><th>{{ $say('Name') }}</th><th>{{ $say('Roll / class') }}</th><th class="right">{{ $say('Present') }}</th><th class="right">{{ $say('Absent') }}</th><th class="right">{{ $say('Late') }}</th></tr></thead>
            <tbody>
                @forelse($attendance['student_rows'] as $row)
                    <tr>
                        <td>{{ $who($row) }}</td>
                        <td>{{ $meta($row) }}</td>
                        <td class="right">{{ $row['present'] }}</td>
                        <td class="right">{{ $row['absent'] }}</td>
                        <td class="right">{{ $row['late'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">{{ $say('No absence or late.') }}</td></tr>
                @endforelse
            </tbody>
        @endif
    </table>

    <h2>{{ $say('Staff attendance') }} — {{ $say('Attendance rate') }} {{ $attendance['staff']['rate'] }}%</h2>
    <p>{{ $say('Present') }} {{ $attendance['staff']['present'] }} · {{ $say('Absent') }} {{ $attendance['staff']['absent'] }} · {{ $say('Late') }} {{ $attendance['staff']['late'] }} · {{ $say('Leave') }} {{ $attendance['staff']['leave'] }}</p>
    <table class="data">
        @if($attendance['mode'] === 'day')
            <thead><tr><th>{{ $say('Name') }}</th><th>{{ $say('Designation') }}</th><th>{{ $say('Status') }}</th></tr></thead>
            <tbody>
                @forelse($attendance['staff_rows'] as $row)
                    <tr>
                        <td>{{ $who($row) }}</td>
                        <td>{{ $meta($row) }}</td>
                        <td>{{ $say(ucfirst($row['status'])) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3">{{ $say('Everyone is present, or attendance was not taken.') }}</td></tr>
                @endforelse
            </tbody>
        @else
            <thead><tr><th>{{ $say('Name') }}</th><th>{{ $say('Designation') }}</th><th class="right">{{ $say('Present') }}</th><th class="right">{{ $say('Absent') }}</th><th class="right">{{ $say('Late') }}</th></tr></thead>
            <tbody>
                @forelse($attendance['staff_rows'] as $row)
                    <tr>
                        <td>{{ $who($row) }}</td>
                        <td>{{ $meta($row) }}</td>
                        <td class="right">{{ $row['present'] }}</td>
                        <td class="right">{{ $row['absent'] }}</td>
                        <td class="right">{{ $row['late'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">{{ $say('No absence or late.') }}</td></tr>
                @endforelse
            </tbody>
        @endif
    </table>

    @if(count($attendance['days']))
        <h2>{{ $say('Daily attendance') }}</h2>
        <table class="data">
            <thead>
                <tr>
                    <th>{{ $say('Date') }}</th>
                    <th class="right">{{ $say('Students present') }}</th>
                    <th class="right">{{ $say('Students absent') }}</th>
                    <th class="right">{{ $say('Staff present') }}</th>
                    <th class="right">{{ $say('Staff absent') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($attendance['days'] as $row)
                    <tr>
                        <td>{{ $row['date'] }}</td>
                        <td class="right">{{ $dayCount($row, 'student_present') + $dayCount($row, 'student_late') }}</td>
                        <td class="right">{{ $dayCount($row, 'student_absent') }}</td>
                        <td class="right">{{ $dayCount($row, 'staff_present') + $dayCount($row, 'staff_late') }}</td>
                        <td class="right">{{ $dayCount($row, 'staff_absent') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>{{ $say('Income') }}</h2>
    <table class="data">
        @forelse($report['income_lines'] as $line)
            <tr>
                <td>{{ $say($line['label']) }}</td>
                <td class="right">{{ $money($line['amount']) }}</td>
            </tr>
        @empty
            <tr><td>{{ $say('No income in this period.') }}</td></tr>
        @endforelse
    </table>

    <h2>{{ $say('Expense') }}</h2>
    <table class="data">
        @forelse($report['expense_lines'] as $line)
            <tr>
                <td>{{ $say($line['label']) }}</td>
                <td class="right">{{ $money($line['amount']) }}</td>
            </tr>
        @empty
            <tr><td>{{ $say('No expense in this period.') }}</td></tr>
        @endforelse
    </table>

    <h2>{{ $say('Ledger') }}</h2>
    <table class="data">
        <thead>
            <tr><th>{{ $say('Date') }}</th><th>{{ $say('Type') }}</th><th>{{ $say('Head') }}</th><th>{{ $say('Details') }}</th><th class="right">{{ $say('Amount') }}</th></tr>
        </thead>
        <tbody>
            @forelse($report['transactions'] as $row)
                <tr>
                    <td>{{ $row['date'] }}</td>
                    <td>{{ $say($row['type'] === 'income' ? 'Income' : 'Expense') }}</td>
                    <td>{{ $say($row['category']) }}</td>
                    <td>{{ $row['note'] !== '' ? $row['note'] : '—' }}</td>
                    <td class="right">{{ $money($row['amount']) }}</td>
                </tr>
            @empty
                <tr><td colspan="5">{{ $say('No transaction in this period.') }}</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>{{ $say('Inventory purchases') }} — {{ $report['purchase_totals']['count'] }}{{ $lang === 'bn' ? $say('records') : '' }}, {{ $say('Total') }} {{ $money($report['purchase_totals']['total']) }}</h2>
    <table class="data">
        <thead>
            <tr><th>{{ $say('Date') }}</th><th>{{ $say('Bill') }}</th><th>{{ $say('Supplier') }}</th><th class="right">{{ $say('Total') }}</th><th class="right">{{ $say('Paid') }}</th><th class="right">{{ $say('Due') }}</th></tr>
        </thead>
        <tbody>
            @forelse($report['purchases'] as $row)
                <tr>
                    <td>{{ $row['date'] }}</td>
                    <td>{{ $row['bill_no'] }}</td>
                    <td>{{ $row['supplier'] !== '' ? $row['supplier'] : '—' }}</td>
                    <td class="right">{{ $money($row['total']) }}</td>
                    <td class="right">{{ $money($row['paid']) }}</td>
                    <td class="right">{{ $money($row['due']) }}</td>
                </tr>
            @empty
                <tr><td colspan="6">{{ $say('No purchase in this period.') }}</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>{{ $say('Inventory expenses') }} — {{ $money($report['inventory_expense_total']) }}</h2>
    <table class="data">
        <thead>
            <tr><th>{{ $say('Date') }}</th><th>{{ $say('Number') }}</th><th>{{ $say('Details') }}</th><th>{{ $say('Head') }}</th><th class="right">{{ $say('Amount') }}</th></tr>
        </thead>
        <tbody>
            @forelse($report['inventory_expenses'] as $row)
                <tr>
                    <td>{{ $row['date'] }}</td>
                    <td>{{ $row['no'] }}</td>
                    <td>{{ $row['title'] }}</td>
                    <td>{{ $say($row['category']) }}</td>
                    <td class="right">{{ $money($row['amount']) }}</td>
                </tr>
            @empty
                <tr><td colspan="5">{{ $say('No inventory expense in this period.') }}</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>{{ $say('Distribution') }}</h2>
    <table class="data">
        <thead>
            <tr><th>{{ $say('Date') }}</th><th>{{ $say('Issue') }}</th><th>{{ $say('Warehouse') }}</th><th>{{ $say('Recipient') }}</th><th>{{ $say('Item') }}</th></tr>
        </thead>
        <tbody>
            @forelse($report['distributions'] as $row)
                <tr>
                    <td>{{ $row['date'] }}</td>
                    <td>{{ $row['issue_no'] }}</td>
                    <td>{{ $row['warehouse'] !== '' ? $row['warehouse'] : '—' }}</td>
                    <td>{{ $row['recipient'] }}</td>
                    <td>{{ $row['items'] !== '' ? $row['items'] : '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="5">{{ $say('No distribution in this period.') }}</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>{{ $say('Current stock') }} — {{ $money($summary['stock_value']) }}</h2>
    <table class="data">
        <thead>
            <tr><th>{{ $say('Item') }}</th><th>{{ $say('Warehouse') }}</th><th class="right">{{ $say('Quantity') }}</th><th class="right">{{ $say('Value') }}</th></tr>
        </thead>
        <tbody>
            @forelse($report['stocks'] as $row)
                <tr>
                    <td>{{ $row['item'] }}</td>
                    <td>{{ $row['warehouse'] }}</td>
                    <td class="right">{{ $row['qty'] }} {{ $row['unit'] }}</td>
                    <td class="right">{{ $money($row['value']) }}</td>
                </tr>
            @empty
                <tr><td colspan="4">{{ $say('No stock.') }}</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>{{ $say('Funds') }} — {{ $money($summary['fund_balance']) }}</h2>
    <table class="data">
        @forelse($report['funds'] as $fund)
            <tr>
                <td>{{ $fund['name'] }}{{ $fund['active'] ? '' : ' ('.$say('Closed').')' }}</td>
                <td class="right">{{ $money($fund['balance']) }}</td>
            </tr>
        @empty
            <tr><td>{{ $say('No fund.') }}</td></tr>
        @endforelse
    </table>

    <h2>{{ $say('Activity log') }}</h2>
    <table class="data">
        <thead>
            <tr><th>{{ $say('Time') }}</th><th>{{ $say('By') }}</th><th>{{ $say('Type') }}</th><th>{{ $say('Details') }}</th><th class="right">{{ $say('Amount') }}</th></tr>
        </thead>
        <tbody>
            @forelse($report['activities'] as $row)
                <tr>
                    <td>{{ $row['at'] }}</td>
                    <td>{{ $row['user'] !== '' ? $row['user'] : '—' }}</td>
                    <td>{{ $say($row['type']) }}</td>
                    <td>{{ $row['description'] }}</td>
                    <td class="right">{{ $row['amount'] === null ? '—' : $money($row['amount']) }}</td>
                </tr>
            @empty
                <tr><td colspan="5">{{ $say('No activity in this period.') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
