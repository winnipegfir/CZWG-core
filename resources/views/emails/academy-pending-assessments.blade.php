<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Academy assessments awaiting review</title>
</head>
<body style="margin:0;padding:0;background:#f3f5f7;color:#263746;font-family:Arial,Helvetica,sans-serif;">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background:#f3f5f7;padding:28px 12px;">
    <tr><td align="center">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:620px;background:#ffffff;border:1px solid #dde4ea;border-radius:10px;overflow:hidden;">
            <tr><td style="height:6px;background:#d4a72c;font-size:0;line-height:0;">&nbsp;</td></tr>
            <tr><td style="padding:30px 32px 14px;">
                <img src="https://winnipegfir.ca/storage/files/uploads/1667525192.png" alt="The Winnipeg FIR" style="display:block;max-width:260px;height:auto;margin:0 0 20px;">
                <div style="font-size:12px;font-weight:700;letter-spacing:1.2px;text-transform:uppercase;color:#527086;margin-bottom:10px;">Winnipeg FIR Academy</div>
                <h1 style="margin:0;color:#102f48;font-size:24px;line-height:1.3;">Assessments awaiting review</h1>
            </td></tr>
            <tr><td style="padding:8px 32px 30px;font-size:15px;line-height:1.5;color:#425563;">
                <p style="margin:0 0 18px;">Hello {{ $instructor->fullName('F') }},</p>
                <p style="margin:0 0 20px;">These Academy self-assessments are still waiting for instructor review. Open an item directly from the list and claim it before grading.</p>
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border-collapse:collapse;font-size:14px;">
                    @foreach($submissions as $submission)
                        <tr>
                            <td style="padding:12px 0;border-top:1px solid #e8edf1;vertical-align:top;">
                                <strong>{{ $submission->user ? $submission->user->fullName('FL') : 'Deleted user' }}</strong><br>
                                <span style="color:#6b7b86;">{{ $submission->quiz->module->course->title }} · {{ $submission->quiz->title }}</span><br>
                                <span style="color:#83909a;font-size:12px;">Submitted {{ optional($submission->submitted_at)->diffForHumans() }}@if($submission->claimant) · Claimed by {{ $submission->claimant->fullName('FL') }}@endif</span>
                            </td>
                            <td align="right" style="padding:12px 0 12px 12px;border-top:1px solid #e8edf1;vertical-align:middle;white-space:nowrap;">
                                <a href="{{ route('academy.grading.show', $submission) }}" style="color:#123f60;font-weight:700;">Open submission</a>
                            </td>
                        </tr>
                    @endforeach
                </table>
                <table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin:24px 0 0;"><tr><td style="border-radius:6px;background:#123f60;">
                    <a href="{{ route('academy.grading.index') }}" style="display:inline-block;padding:12px 21px;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;">Open grading queue</a>
                </td></tr></table>
            </td></tr>
            <tr><td style="padding:18px 32px;background:#f8fafb;border-top:1px solid #e8edf1;color:#83909a;font-size:11px;line-height:1.5;">
                This monthly reminder was sent automatically by the Winnipeg FIR Academy. Please do not reply to this email.<br>
                <span style="font-size:9px;color:#a5afb6;">For Flight Simulation Use Only.</span>
            </td></tr>
        </table>
    </td></tr>
</table>
</body>
</html>
