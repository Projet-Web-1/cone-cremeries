{# Les formulaires de Fred restent indépendants. Sans JS, toutes les sections restent accessibles. #}
<section class="profile-edit-page profile-workspace" aria-labelledby="profile-edit-title"
    data-profile-workspace data-active-section="{% if passwordError is defined or passwordUpdated|default(false) %}security{% elseif deleteError is defined or profileError is defined %}personal{% elseif avatarError is defined or avatarUpdated|default(false) %}photo{% else %}personal{% endif %}">
    <h1 id="profile-edit-title">Modifier mon profil</h1>
    <div class="profile-workspace__layout">
        <aside class="profile-workspace__sidebar">
            <div class="profile-edit-page__avatar profile-card__avatar" aria-hidden="true">
                {% if profile.avatar_url %}<img src="{{ profile.avatar_url }}" alt="">
                {% else %}{{ (profile.first_name|slice(0, 1) ~ profile.last_name|slice(0, 1))|upper }}{% endif %}
            </div>
            <nav aria-label="Paramètres du compte" class="profile-workspace__nav">
                <a href="#personal" data-profile-nav="personal">Informations personnelles</a>
                <a href="#photo" data-profile-nav="photo">Photo de profil</a>
                <a href="#security" data-profile-nav="security">Mot de passe</a>
            </nav>
            <a href="{{ base }}/mon-profil" class="btn btn-outline">Retour à mon profil</a>
        </aside>
        <div class="profile-workspace__content">
            <section id="personal" data-profile-section class="profile-workspace__personal">
                {% include 'components/profile-edit-form.php' %}
                <div class="profile-workspace__actions">
                    {% include 'components/profile-delete-form.php' %}
                    <button type="submit" id="profile-save" form="profile-personal-form" class="btn btn-primary">Enregistrer le profil</button>
                </div>
            </section>
            <section id="photo" data-profile-section class="profile-workspace__photo">
                <h2>Photo de profil</h2>
                {% include 'components/profile-avatar-form.php' %}
            </section>
            <section id="security" data-profile-section>{% include 'components/profile-password-form.php' %}</section>
        </div>
    </div>
</section>
