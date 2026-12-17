{% if removedLines %}
<section class="catalog-add-panel" aria-labelledby="removed-items-title">
    <h2 id="removed-items-title">Articles retirés du panier</h2>
    <p>Conservés pendant cette session. Ces articles n’ont pas été commandés.</p>
    <div class="catalog-list">
        {% for line in removedLines %}
        <article class="catalog-list__item">
            <div>
                <h3>{{ line.name }} × {{ line.quantity }}</h3>
                <p>{{ line.shop_name }}</p>
                {% for option in line.options %}<p>{{ option.name }}</p>{% endfor %}
                {% if line.error %}<p>{{ line.error }}</p>{% endif %}
            </div>
            {% if not line.error %}
            <form method="post" action="{{ base }}/panier" data-async-form="all">
                <input type="hidden" name="csrf_token" value="{{ csrfToken }}">
                <input type="hidden" name="key" value="{{ line.key }}">
                <button class="btn btn-outline" type="submit" name="action" value="restore">Remettre au panier</button>
            </form>
            {% endif %}
        </article>
        {% endfor %}
    </div>
</section>
{% endif %}
