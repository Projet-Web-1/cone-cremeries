    </main>
    <footer class="site-footer">
        <div class="footer-wave" aria-hidden="true"></div>
        <div class="footer-container">
            <div class="footer-brand">
                <a href="{{ base }}/" class="brand-logo" aria-label="Accueil Retro Ice Cream">
                    <img
                        class="logo-img"
                        src="{{ asset }}/assets/images/logos/retro-entete-clair.svg"
                        data-theme-src-light="{{ asset }}/assets/images/logos/retro-entete-clair.svg"
                        data-theme-src-dark="{{ asset }}/assets/images/logos/retro-entete-sombre.svg"
                        alt="Logo Retro Ice Cream">
                </a>
            </div>
            <nav class="footer-nav" aria-label="Navigation du pied">
                <a href="{{ base }}/">Découvrir les crémeries</a>
            </nav>
            <div class="footer-copyright">
                <p>&copy; Retro Ice Cream</p>
            </div>
        </div>
    </footer>
    {% include 'components/management-panel.php' %}
    {% if isAuthenticated and currentUser.role in ['customer', 'owner'] and activeMenu != 'cart' %}
    {% include 'components/cart-drawer.php' %}
    <script type="module" src="{{ asset }}/js/cart-drawer.js"></script>
    {% endif %}
    {% if toastMessage %}<p role="status" data-toast-success>{{ toastMessage }}</p>{% endif %}
    <div class="toast-region" data-toast-region aria-label="Notifications"></div>
    <script type="module" src="{{ asset }}/js/shop-interactions.js"></script>
    <script type="module" src="{{ asset }}/js/image-fallback.js"></script>
    </body>

    </html>