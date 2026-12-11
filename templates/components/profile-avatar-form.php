{# Permet de choisir une nouvelle photo de profil. #}
<form action="{{ base }}/mon-profil/photo"
    method="post"
    enctype="multipart/form-data"
    class="profile-avatar-form">
    <input type="hidden" name="csrf_token" value="{{ csrfToken }}">

    <div class="profile-edit-form__field">
        <label for="profile-avatar-file">Changer ma photo</label>
        <input type="file"
            id="profile-avatar-file"
            name="avatar"
            accept="image/jpeg,image/png,image/webp"
            required>
    </div>

    <p>JPEG, PNG ou WebP · 2 Mo maximum · 2048 × 2048 pixels maximum.</p>
    {% if avatarUpdated|default(false) %}
    <p role="status" data-toast-success>Photo de profil enregistrée.</p>
    {% endif %}
    {% if avatarError is defined %}
    <p role="alert">{{ avatarError }}</p>
    {% endif %}
    <button type="submit" class="btn btn-primary">
        Enregistrer la photo
    </button>
</form>