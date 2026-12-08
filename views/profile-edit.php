{{ include('layouts/header.php', { title: 'Modifier mon profil' }) }}
<script type="module" src="{{ asset }}/js/password-visual-validation.js"></script>
{% include 'pages/profile-edit.php' %}

{{ include('layouts/footer.php') }}