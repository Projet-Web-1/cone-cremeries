{# Affiche les renseignements du compte et son avatar ou ses initiales. #}
<div class="profile-card">

    <div class="profile-card__avatar" aria-hidden="true">
        {% if profile.avatar_url %}
        <img src="{{ profile.avatar_url }}" alt="">
        {% else %}
        {{ (profile.first_name|slice(0, 1) ~ profile.last_name|slice(0, 1))|upper }}
        {% endif %}
    </div>

    <dl class="profile-card__details">
        <div>
            <dt>Prénom</dt>
            <dd>{{ profile.first_name }}</dd>
        </div>
        <div>
            <dt>Nom</dt>
            <dd>{{ profile.last_name }}</dd>
        </div>
        <div>
            <dt>Courriel</dt>
            <dd>{{ profile.email }}</dd>
        </div>
        <div>
            <dt>Téléphone</dt>
            <dd>{{ profile.phone|default('Non renseigné') }}</dd>
        </div>
        <div>
            <dt>Ville</dt>
            <dd>{{ profile.city_name|default('Non renseignée') }}</dd>
        </div>
    </dl>

</div>