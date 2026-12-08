{# Affiche le code HTTP, le message d'erreur et le lien de retour à l'accueil. #}
<section class="error-page" aria-labelledby="error-title">
    <h1 id="error-title" class="error-page-code">{{ errorCode }}</h1>

    <img
        class="error-page-image"
        src="{{ asset }}/assets/images/illustrations/Gestion_Erreur/Error_Gestion.png"
        alt="">

    <h2>{{ error.heading }}</h2>
    <p>{{ error.description }}</p>

    <a href="{{ base }}/" class="btn btn-primary error-page-link">
        ← Retour aux crèmeries
    </a>
</section>