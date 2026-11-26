@component('mail::message')
# Password Reset Code

Hello {{ $user->fname ?? 'User' }},

You requested to reset your password. Use the following code to proceed with resetting your password:

@component('mail::panel')
**{{ $code }}**
@endcomponent

This code will expire in **15 minutes**. If you didn't request this, please ignore this email.

Thanks,
{{ config('app.name') }}
@endcomponent
