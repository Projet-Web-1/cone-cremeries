{# Assemble le titre, la carte du compte et les actions du profil. #}
<section class="profile-page" aria-labelledby="profile-title">
    <h1 id="profile-title">Mon profil</h1>

    {% include 'components/profile-card.php' %}

    <div class="profile-page__actions">
        <a href="{{ base }}/mon-profil/modifier" class="btn btn-primary">
            Modifier mon profil
        </a>


        {% if currentUser.role == 'customer' %}
        <a href="{{ base }}/account/orders" class="btn btn-outline">
            Mes commandes
        </a>
        {% endif %}
    </div>
</section>