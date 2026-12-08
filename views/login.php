{{ include('layouts/header.php', { title: 'Se Connecter' }) }}


{% include 'pages/login.php' %}
<script type="module" src="{{ asset }}/js/password-validation.js"></script>
{{ include('layouts/footer.php') }}