<h1>Password change verification</h1>
<p>Hello {{ $user->name }},</p>
<p>Use this one-time code to confirm your password change for {{ config('app.name') }}:</p>
<p style="font-size: 28px; font-weight: bold; letter-spacing: 6px;">{{ $otp }}</p>
<p>This code expires in 10 minutes. If you did not request this change, you can safely ignore this email.</p>
