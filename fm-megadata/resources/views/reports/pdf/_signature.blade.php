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
        <tr><td colspan="2" style="text-align: center; color: #94a3b8; font-size: 9px; padding-top: 8px;">{{ $data['companyCity'] ? $data['companyCity'].', ' : '' }}{{ now()->translatedFormat('d F Y') }}</td></tr>
    </table>

    <p style="margin-top: 16px; font-size: 9px; color: #94a3b8;">
        Dicetak: {{ now()->format('d/m/Y H:i') }} &middot; Sumber: jurnal berstatus approved &middot; {{ $data['companyName'] }}
    </p>
