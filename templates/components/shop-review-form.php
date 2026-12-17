{# Affiche les champs de note et de commentaire pour laisser un avis sur une crèmerie. #}
<section class="shop-review-form" aria-labelledby="review-title-{{ shopId }}">
    <h2 id="review-title-{{ shopId }}">{{ hasReview ? 'Mon avis' : 'Laisser un avis' }}</h2>

    {% if reviewError|default(null) %}
    <p role="alert">{{ reviewError }}</p>
    {% endif %}

    {% if not isAuthenticated %}
    <a href="{{ base }}/se-connecter" class="btn btn-outline">
        Se connecter pour laisser un avis
    </a>
    {% elseif not canInteractWithShop %}
    <p>Tu ne peux pas publier un avis sur ta propre crèmerie.</p>
    {% else %}
    <form class="shop-review-fields" data-review-action="{{ hasReview ? 'update' : 'publish' }}" method="post" action="{{ base }}/shops/{{ shopId }}/avis{{ hasReview ? '/modifier' : '' }}">
        <input type="hidden" name="csrf_token" value="{{ reviewCsrfToken }}">

        <div class="shop-review-form-rating"
            role="radiogroup"
            aria-labelledby="review-rating-{{ shopId }}">
            <span id="review-rating-{{ shopId }}" class="shop-review-form-rating-label">
                Note
            </span>

            <div class="shop-review-form-stars">
                {% for star in 1..5 %}
                <div class="shop-review-form-star">
                    {% if star > 1 %}
                    {% set half = star - 0.5 %}
                    <label class="shop-review-star-choice shop-review-star-choice--half">
                        <input type="radio" name="rating" value="{{ half }}"
                            aria-label="{{ half|number_format(1, ',', '') }} sur 5"
                            {% if hasReview and ownReview.rating == half %}checked{% endif %} required>
                    </label>
                    {% endif %}
                    <label class="shop-review-star-choice {{ star == 1 ? 'shop-review-star-choice--first' : 'shop-review-star-choice--full' }}">
                        <input type="radio" name="rating" value="{{ star }}"
                            aria-label="{{ star }} sur 5"
                            {% if hasReview and ownReview.rating == star %}checked{% endif %} required>
                    </label>
                </div>
                {% endfor %}
            </div>
            <output class="shop-review-form-score" data-review-score aria-live="polite" aria-atomic="true">{{ hasReview ? (ownReview.rating|number_format(1, ',', '')|replace({',0': ''})) ~ '/5' : '—/5' }}</output>
        </div>

        <label for="review-comment-{{ shopId }}">Commentaire</label>
        <textarea id="review-comment-{{ shopId }}"
            name="comment"
            rows="4"
            maxlength="1000"
            placeholder="Partage ton expérience…"
            required>{{ ownReview.comment|default('') }}</textarea>

        <button type="submit" class="btn btn-primary">{{ hasReview ? 'Enregistrer les modifications' : "Publier l’avis" }}</button>
    </form>
    {% endif %}
    {% if hasReview %}
    <form method="post" data-review-action="delete" action="{{ base }}/shops/{{ shopId }}/avis/supprimer">
        <input type="hidden" name="csrf_token" value="{{ reviewCsrfToken }}">
        <button type="submit" class="btn btn-danger">Supprimer mon avis</button>
    </form>
    {% endif %}
</section>