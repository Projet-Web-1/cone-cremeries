{{ include('layouts/header.php', { title: 'Modifier mon profil' }) }}
<script type="module" src="{{ asset }}/js/password-visual-validation.js"></script>
{% include 'pages/profile-edit.php' %}
<script type="module" src="{{ asset }}/js/password-validation.js"></script>
<script type="module" src="{{ asset }}/js/profile-controls.js"></script>

{{ include('layouts/footer.php') }}