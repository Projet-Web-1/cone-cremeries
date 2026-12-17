{% set managementRole = currentUser.role|default('') %}

{% if managementRole in ['admin', 'owner'] %}
<details class="management-panel" data-management-panel>
    <summary class="management-panel__toggle" aria-label="Menu de gestion" title="Gestion — maintenir et déplacer pour changer de position">
        <svg aria-hidden="true" width="25" height="25" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
            <path d="M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8Z"/><path d="M10 2h4l.6 2.5 2 .9 2.2-1.3 2.8 2.8-1.3 2.2.9 2L24 12l-2.8 1-.9 2 1.3 2.2-2.8 2.8-2.2-1.3-2 .9L14 22h-4l-.6-2.4-2-.9-2.2 1.3-2.8-2.8 1.3-2.2-.9-2L0 12l2.8-.9.9-2-1.3-2.2 2.8-2.8 2.2 1.3 2-.9L10 2Z"/>
        </svg>
        <span class="management-panel__open-label">Gestion</span>
        <span class="management-panel__close-label">Fermer</span>
    </summary>

    <nav class="management-panel__nav" aria-label="Menu de gestion">
        <h2>Gestion</h2>

        {% if managementRole == 'admin' %}
        <a href="{{ base }}/admin/categories"{% if activeMenu == 'admin-categories' %} aria-current="page"{% endif %}>Catégories des crèmeries</a>
        <a href="{{ base }}/admin/cremeries"{% if activeMenu == 'admin-shops' %} aria-current="page"{% endif %}>Gérer les crèmeries</a>
        <a href="{{ base }}/admin/utilisateurs"{% if activeMenu == 'admin-users' %} aria-current="page"{% endif %}>Gérer les utilisateurs</a>
        {% else %}
        <a href="{{ base }}/mes-cremeries"{% if activeMenu == 'shops' %} aria-current="location"{% endif %}>Mes crèmeries</a>
        <a href="{{ base }}/mes-cremeries/ajouter"{% if activeMenu == 'shop-create' %} aria-current="page"{% endif %}>Ajouter une crèmerie</a>
        {% endif %}
    </nav>
</details>
<script type="module" src="{{ asset }}/js/management-panel.js"></script>
{% endif %}