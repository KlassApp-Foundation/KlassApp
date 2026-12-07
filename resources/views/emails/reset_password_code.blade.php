<x-mail::message :preheader="'It expires in '.\App\Services\Auth\PasswordResetCodeIssuer::MINUTES.' minutes.'">
# Reset your password

Hi {{ $name }},

Enter this 6-digit code on the reset page to choose a new password:

<x-mail::code>{{ $code }}</x-mail::code>

It expires in {{ \App\Services\Auth\PasswordResetCodeIssuer::MINUTES }} minutes.

<span class="muted">Didn't ask to reset your password? Ignore this email. Your password stays the same.</span>
</x-mail::message>
