{# Affiche les champs de note et de commentaire pour laisser un avis sur une crèmerie. #}
<section class="shop-review-form" aria-labelledby="review-title-{{ shopId }}">
    <h2 id="review-title-{{ shopId }}">Laisser un avis</h2>

    <div
        class="shop-review-form-rating"
        role="radiogroup"
        aria-labelledby="review-rating-{{ shopId }}">
        <span id="review-rating-{{ shopId }}" class="shop-review-form-rating-label">
            Note
        </span>

        {% for half in 1..10 %}
        {% set rating = half / 2 %}

        <label class="shop-review-form-star">
            <input
                type="radio"
                name="rating-{{ shopId }}"
                value="{{ rating }}"
                aria-label="{{ rating|number_format(1, ',', ' ') }} sur 5">
            <span aria-hidden="true"></span>
        </label>
        {% endfor %}
    </div>


    <label for="review-comment-{{ shopId }}">Commentaire</label>
    <textarea
        id="review-comment-{{ shopId }}"
        name="comment"
        rows="4"
        maxlength="1000"
        placeholder="Partagez votre expérience…"></textarea>

    <button type="button" class="btn btn-primary" disabled>
        Publier l'avis
    </button>
</section>