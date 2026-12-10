<details class="shop-archive-confirmation" data-shop-archive>
    <summary class="btn btn-outline">Archiver la crèmerie</summary>

    <form method="post" action="{{ base }}/mes-cremeries/{{ shop.id }}/archiver">
        <input type="hidden" name="csrf_token" value="{{ archiveCsrfToken }}">

        <h2 id="shop-archive-title-{{ shop.id }}">Archiver {{ shop.name }}?</h2>
        <p id="shop-archive-description-{{ shop.id }}">
            Après l'archivage, cette crèmerie ne sera plus visible dans le répertoire public.
        </p>

        <button type="submit" class="btn btn-primary">Confirmer l'archivage</button>
    </form>
</details>

<script type="module" src="{{ asset }}/js/shop-archive-dialog.js"></script>