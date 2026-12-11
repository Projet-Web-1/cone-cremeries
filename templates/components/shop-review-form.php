{# Affiche les champs de note et de commentaire pour laisser un avis sur une crèmerie. #}
<section class="shop-review-form" aria-labelledby="review-title-{{ shopId }}">
    <h2 id="review-title-{{ shopId }}">Laisser un avis</h2>

    {% if reviewError|default(null) %}
    <p role="alert">{{ reviewError }}</p>
    {% endif %}

    {% if not isAuthenticated %}
    <a href="{{ base }}/se-connecter" class="btn btn-outline">
        Se connecter pour laisser un avis
    </a>
    {% elseif not canInteractWithShop %}
    <p>Tu ne peux pas publier un avis sur ta propre crèmerie.</p>
    {% elseif hasReview %}
    {% if not reviewError %}
    <p>Tu as déjà publié un avis sur cette crèmerie.</p>
    {% endif %}
    {% else %}
    <form class="shop-review-fields" method="post" action="{{ base }}/shops/{{ shopId }}/avis">
        <input type="hidden" name="csrf_token" value="{{ reviewCsrfToken }}">

        <div class="shop-review-form-rating"
            role="radiogroup"
            aria-labelledby="review-rating-{{ shopId }}">
            <span id="review-rating-{{ shopId }}" class="shop-review-form-rating-label">
                Note
            </span>

            {% for rating in 1..5 %}
            <label class="shop-review-form-star">
                <input type="radio"
                    name="rating"
                    value="{{ rating }}"
                    aria-label="{{ rating }} sur 5"
                    required>
                <span aria-hidden="true"></span>
            </label>
            {% endfor %}
        </div>

        <label for="review-comment-{{ shopId }}">Commentaire</label>
        <textarea id="review-comment-{{ shopId }}"
            name="comment"
            rows="4"
            maxlength="1000"
            placeholder="Partage ton expérience…"
            required></textarea>

        <button type="submit" class="btn btn-primary">Publier l'avis</button>
    </form>
    {% endif %}
</section>