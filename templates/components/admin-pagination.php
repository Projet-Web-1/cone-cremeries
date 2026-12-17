<nav class="admin-pagination" aria-label="Pagination">
    <span>{{ pagination.total }} résultat(s) · Page {{ pagination.page }} / {{ pagination.pages }}</span>
    {% if pagination.page > 1 %}
    <a class="btn btn-outline" href="?{{ filters|merge({page: pagination.page - 1})|url_encode }}">Précédente</a>
    {% endif %}
    {% if pagination.page < pagination.pages %}
    <a class="btn btn-outline" href="?{{ filters|merge({page: pagination.page + 1})|url_encode }}">Suivante</a>
    {% endif %}
</nav>
