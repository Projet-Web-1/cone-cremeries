{{ include('layouts/header.php', { title: 'Créer un compte' }) }}

{% include 'pages/register.php' %}

<script type="module" src="{{ asset }}/js/password-visual-validation.js"></script>
<script type="module" src="{{ asset }}/js/password-validation.js"></script>
{{ include('layouts/footer.php') }}