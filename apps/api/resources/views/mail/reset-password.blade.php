<x-mail::message>
# Bonjour {{ $firstName }},

Vous avez demandé à changer le mot de passe de votre compte Tabib Pro.

<x-mail::button :url="$url" color="success">
Choisir un nouveau mot de passe
</x-mail::button>

Ce lien est valable 60 minutes et ne sert qu’une fois. Si vous n’êtes pas à l’origine de cette demande, ignorez ce message : votre mot de passe reste inchangé.

L’équipe Tabib Pro
</x-mail::message>
