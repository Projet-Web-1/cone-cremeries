<article class="cremerie-card card-container">
    <a href="{{ base }}/{{shops.id}}" aria-label="{{shops.name}} vitrine">

        <img
            class="cremerie-img"
            src="{{ asset }}/assets/images/photo/cremerie/active-Cremerie/{{shop.imageName}}"
            alt="{{shops.name}} image de magasin" "></a>
            
            <div class=" cremerie-card_content">
        <h3 class=" cremerie-card_title">{{ shop.name }}</h3>
        <!-- <p>{{is-open}}</p> -->
        <p class="cremerie-card_location">{{shop.address}}<br> {{shop.city}} {{shop.prov}} {{shop.zip}}</p>
        <p class="cremerie-card_review_status">{{shop.review_status}}</p>
        <p class=" cremerie-card_description">{{shop.description}}</p>

        <a href="{{ base }}/{{shops.id}}" aria-label="{{shops.name}} vitrine" class="btn btn-outline cremerie-card_link">Voir la fiche</a>
        </div>
</article>