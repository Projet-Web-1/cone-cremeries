{{ include('layouts/header.php', { title: error.title }) }}

{% set errorCode = status|default(404) %}

{% set errors = {
    403: {
        title: 'Accès refusé',
        heading: 'Cette page est réservée.',
        description: "Vous n'avez pas la permission d'accéder à cette page."
    },
    404: {
        title: 'Page introuvable',
        heading: 'Oups, cette page a fondu.',
        description: 'Cette page est introuvable. Mais nos glaces sont toujours là.'
    },
    500: {
        title: 'Erreur du serveur',
        heading: 'Oups, quelque chose a mal tourné.',
        description: 'Réessayez dans quelques instants.'
    },
    503: {
        title: 'Service temporairement indisponible',
        heading: 'On prépare la prochaine tournée.',
        description: 'Le site est temporairement indisponible. Revenez dans quelques instants.'
    }
} %}

{% set error = errors[errorCode]|default(errors[500]) %}

{% include 'components/erreur.php' with { errorCode: errorCode, error: error } %}
{{ include('layouts/footer.php') }}