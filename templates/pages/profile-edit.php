{# Assemble l'avatar, le lien de retour et les trois sections de modification du profil. #}
<section class="profile-edit-page" aria-labelledby="profile-edit-title">
    <h1 id="profile-edit-title">Modifier mon profil</h1>


    <div class="profile-edit-page__avatar profile-card__avatar" aria-hidden="true">
        {% if profile.avatar_url %}
        <img src="{{ profile.avatar_url }}" alt="">
        {% else %}
        {{ (profile.first_name|slice(0, 1) ~ profile.last_name|slice(0, 1))|upper }}
        {% endif %}
    </div>
    {% include 'components/profile-avatar-form.php' %}
    <a href="{{ base }}/mon-profil" class="btn btn-outline">Retour à mon profil</a>

    {% include 'components/profile-edit-form.php' %}

    <div class="profile-settings">
        {% include 'components/profile-password-form.php' %}
        {% include 'components/profile-delete-form.php' %}
    </div>
</section>