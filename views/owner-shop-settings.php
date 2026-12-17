{{ include('layouts/header.php', {title: 'Horaires et coordonnées'}) }}
<section class="owner-shop-create catalog-management" data-async-root="shop-settings" aria-labelledby="settings-title">
    <div class="catalog-actions">
        <a class="btn btn-outline" href="{{ base }}/mes-cremeries/{{ shop.id }}/modifier">← Modifier la crèmerie</a>
        <a class="btn btn-outline" href="{{ base }}/shops/{{ shop.id }}">Voir la fiche</a>
    </div>
    <h1 id="settings-title">Horaires et coordonnées</h1>
    <p>{{ shop.name }}</p>
    {% if error %}<p role="alert" data-async-error>{{ error }}</p>{% endif %}
    <form method="post" action="{{ base }}/mes-cremeries/{{ shop.id }}/informations" class="owner-shop-form" data-async-form="all">
        <input type="hidden" name="csrf_token" value="{{ csrfToken }}">
        <fieldset>
            <legend>Coordonnées publiques</legend>
            <label for="settings-phone">Téléphone (facultatif)</label>
            <input id="settings-phone" name="phone" type="tel" maxlength="25" value="{{ shop.phone }}">
            <label for="settings-website">Site Web (facultatif)</label>
            <input id="settings-website" name="website_url" type="url" maxlength="2048" value="{{ shop.website_url }}">
            <p class="shop-category-help">La proximité utilise la position connue de la crèmerie ou, à défaut, le centre de sa ville. Aucune coordonnée GPS à saisir.</p>
        </fieldset>
        <fieldset class="shop-hours-settings">
            <legend>Horaires hebdomadaires</legend>
            <details class="shop-timezone"><summary>Fuseau horaire : {{ shop.timezone }}</summary>
            <label for="settings-timezone">Fuseau horaire de la crèmerie</label>
            <select id="settings-timezone" name="timezone" required>
                <option value="">Choisir un fuseau horaire</option>
                {% for zone in timezones %}
                <option value="{{ zone }}"{% if shop.timezone == zone %} selected{% endif %}>{{ zone }}</option>
                {% endfor %}
            </select>
            </details>
            <p class="shop-category-help">Laisse les deux heures vides pour fermer un créneau. Pour une fermeture à minuit, indique 24:00.</p>
            <button type="button" class="btn btn-outline" data-hours-copy>Appliquer les horaires du lundi à toute la semaine</button>
            <p class="shop-category-help" data-hours-status role="status"></p>
            {% for day in days %}
            <details class="shop-hours-day" data-hours-day="{{ day.id }}"{% if loop.first or error %} open{% endif %}>
                <summary><strong>{{ day.name }}</strong> <span data-hours-summary>{% set validPeriods = day.periods|filter(period => period.open and period.close) %}{% for period in validPeriods %}{{ period.open }}–{{ period.close }}{% if not loop.last %} · {% endif %}{% else %}Fermé / non renseigné{% endfor %}</span></summary>
                {% for period in day.periods %}
                <div class="shop-hours-period" data-hours-period {% if loop.index > 1 and not period.open and not period.close %}hidden{% endif %}>
                    <label>Ouverture <input aria-label="{{ day.name }} — ouverture {{ loop.index }}" name="hours[{{ day.id }}][{{ loop.index0 }}][open]" type="text" inputmode="numeric" placeholder="HH:MM" maxlength="5" pattern="([01][0-9]|2[0-3]):[0-5][0-9]" data-hours-time value="{{ period.open }}"></label>
                    <label>Fermeture <input aria-label="{{ day.name }} — fermeture {{ loop.index }}" name="hours[{{ day.id }}][{{ loop.index0 }}][close]" type="text" inputmode="numeric" placeholder="HH:MM" maxlength="5" pattern="([01][0-9]|2[0-3]):[0-5][0-9]|24:00" data-hours-time value="{{ period.close }}"></label>
                    {% if loop.index > 1 %}<button type="button" class="btn btn-outline" data-hours-remove aria-label="Retirer ce créneau">− Retirer</button>{% endif %}
                </div>
                {% endfor %}
                <button type="button" class="btn btn-outline" data-hours-add>+ Ajouter un créneau après une pause</button>
            </details>
            {% endfor %}
        </fieldset>
        <button class="btn btn-primary" type="submit">Enregistrer les informations</button>
    </form>
</section>
<script type="module" src="{{ asset }}/js/shop-hours.js"></script>
<script type="module" src="{{ asset }}/js/async-forms.js"></script>
{{ include('layouts/footer.php') }}
