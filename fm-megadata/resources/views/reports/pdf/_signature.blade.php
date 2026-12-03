@php($approver = $data['signatories']['approvers']->first())
@php($maker = $data['signatories']['makers']->first())
    <table class="sign">
        <tr>
            <td width="50%">
                Menyetujui,<br><br><br><br>
                <span class="name">{{ $approver?->name ?? '________________' }}</span><br>
                <span class="pos">{{ $approver?->position ?? '' }}</span>
            </td>
            <td width="50%">
                Dibuat oleh,<br><br><br><br>
                <span class="name">{{ $maker?->name ?? '________________' }}</span><br>
                <span class="pos">{{ $maker?->position ?? '' }}</span>
            </td>
        </tr>
        <tr><td colspan="2" style="text-align: center; font-size: 9px; padding-top: 8px;">{{ $data['companyCity'] ? $data['companyCity'].', ' : '' }}{{ \App\Support\IndoDate::format(now()) }}</td></tr>
    </table>
