{# Affiche et envoie le formulaire des informations personnelles. #}
<form method="post"
    action="{{ base }}/mon-profil/modifier"
    id="profile-personal-form" class="profile-edit-form" data-profile-form data-cities-url="{{ base }}/api/cities"
    aria-labelledby="profile-edit-form-title">
    <h2 id="profile-edit-form-title">Informations personnelles</h2>
    <input type="hidden" name="csrf_token" value="{{ csrfToken }}">

    <div class="profile-edit-form__fields">
        <div class="profile-edit-form__field">
            <label for="profile-first-name">Prénom</label>
            <input type="text" id="profile-first-name" name="first_name"
                value="{{ profile.first_name }}" autocomplete="given-name"
                maxlength="100" required>
        </div>

        <div class="profile-edit-form__field">
            <label for="profile-last-name">Nom</label>
            <input type="text" id="profile-last-name" name="last_name"
                value="{{ profile.last_name }}" autocomplete="family-name"
                maxlength="100" required>
        </div>

        <div class="profile-edit-form__field">
            <label for="profile-email">Courriel</label>
            <input type="email" id="profile-email" name="email"
                value="{{ profile.email }}" autocomplete="email"
                maxlength="255" required>
        </div>
        <div class="profile-edit-form__field">
            <label for="profile-phone">Téléphone</label>
            <input type="tel" id="profile-phone" name="phone"
                value="{{ profile.phone|default('') }}" autocomplete="tel"
                inputmode="numeric" placeholder="(514) 771-0000" pattern="\([0-9]{3}\) [0-9]{3}-[0-9]{4}|[0-9]{10}" data-format="phone">
        </div>

        <div class="profile-edit-form__field">
            <label for="profile-address">Adresse</label>
            <input type="text" id="profile-address" name="address"
                value="{{ profile.address|default('') }}"
                autocomplete="street-address" maxlength="255">
        </div>

        <div class="profile-edit-form__field">
            <label for="profile-province">Province</label>
            <select id="profile-province" name="province_id" autocomplete="address-level1">
                <option value="">Choisir une province</option>
                {% for province in provinces %}
                <option value="{{ province.id }}"
                    {% if profile.province_id == province.id %}selected{% endif %}>
                    {{ province.name }}
                </option>
                {% endfor %}
            </select>
        </div>

        <div class="profile-edit-form__field">
            <label for="profile-city">Ville</label>
            <select id="profile-city" name="city_id" autocomplete="address-level2">
                <option value="">Choisir une ville</option>
                {% for province in provinces %}
                {% if citiesByProvince[province.id] is not empty %}
                <optgroup label="{{ province.name }}" data-province-id="{{ province.id }}">
                    {% for city in citiesByProvince[province.id] %}
                    <option value="{{ city.id }}" {% if profile.city_id == city.id %}selected{% endif %}>{{ city.name }}</option>
                    {% endfor %}
                </optgroup>
                {% endif %}
                {% endfor %}
            </select>
            <p class="profile-city-status" role="status" data-city-status hidden></p>
            <button type="button" class="btn btn-outline" data-city-retry hidden>Réessayer</button>
        </div>

        <div class="profile-edit-form__field">
            <label for="profile-postal-code">Code postal</label>
            <input type="text" id="profile-postal-code" name="postal_code"
                value="{{ profile.postal_code|default('') }}"
                autocomplete="postal-code" autocapitalize="characters" spellcheck="false"
                placeholder="H2A 2V7" pattern="[ABCEGHJKLMNPRSTVWXYZabceghjklmnprstvwxyz][0-9][ABCEGHJKLMNPRSTVWXYZabceghjklmnprstvwxyz] ?[0-9][ABCEGHJKLMNPRSTVWXYZabceghjklmnprstvwxyz][0-9]" data-format="postal">
        </div>
    </div>

    {% if profileError is defined %}
    <p role="alert">{{ profileError }}</p>
    {% endif %}
</form>