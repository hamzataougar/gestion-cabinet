<x-mail::message>
# Bonjour,

{{ $inviterName }} vous invite à rejoindre **{{ $cabinetName }}** sur Tabib Pro, en tant que **{{ $roleLabel }}**.

<x-mail::button :url="$url" color="success">
Accepter l’invitation
</x-mail::button>

Ce lien est personnel et valable 7 jours. Si vous n’attendiez pas cette invitation, ignorez simplement ce message.

L’équipe Tabib Pro
</x-mail::message>
