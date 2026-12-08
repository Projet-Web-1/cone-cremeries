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

    {% if avatarError is defined %}
    <p role="alert">{{ avatarError }}</p>
    {% endif %}
    <button type="submit" class="btn btn-outline">
        Enregistrer la photo
    </button>
</form>