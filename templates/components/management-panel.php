{% set managementRole = currentUser.role|default('') %}

{% if managementRole in ['admin', 'owner'] %}
<details class="management-panel">
    <summary class="management-panel__toggle">
        <span aria-hidden="true">⚙</span>
        <span class="management-panel__open-label">Gestion</span>
        <span class="management-panel__close-label">Fermer</span>
    </summary>

    <nav class="management-panel__nav" aria-label="Menu de gestion">
        <h2>Gestion</h2>

        {% if managementRole == 'admin' %}
        <a href="{{ base }}/admin/categories">Gérer les catégories</a>
        <a href="{{ base }}/admin/cremeries">Gérer les crèmeries</a>

        <a href="{{ base }}/admin/utilisateurs">Gérer les utilisateurs</a>
        {% else %}
        <a href="{{ base }}/mes-cremeries">Mes crèmeries</a>
        <a href="{{ base }}/mes-cremeries/ajouter">Ajouter une crèmerie</a>
        {% endif %}
    </nav>
</details>
{% endif %}