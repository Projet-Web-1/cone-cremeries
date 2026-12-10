<section class="account-orders__items" aria-labelledby="order-items-title">
    <h2 id="order-items-title">Articles commandés</h2>

    {% if items is not empty %}
    <div class="account-orders__table-wrap">
        <table class="account-orders__table account-orders__items-table"
            aria-labelledby="order-items-title">
            <thead>
                <tr>
                    <th scope="col">Article</th>
                    <th scope="col">Qté</th>
                    <th scope="col">Montant</th>
                </tr>
            </thead>
            <tbody>
                {% for item in items %}
                <tr>
                    <th scope="row">
                        {{ item.product_name }}
                        <small class="account-orders__unit-price">
                            {{ item.unit_price|number_format(2, ',', ' ') }} $ / unité
                        </small>
                        {% if item.options is not empty %}
                        <ul class="account-orders__options">
                            {% for option in item.options %}
                            <li>
                                {{ option.option_name }}
                                (+{{ option.price_delta|number_format(2, ',', ' ') }} $ / unité)
                            </li>
                            {% endfor %}
                        </ul>
                        {% endif %}
                    </th>
                    <td>{{ item.quantity }}</td>
                    <td class="account-orders__amount">
                        {{ item.subtotal|number_format(2, ',', ' ') }} $
                    </td>
                </tr>
                {% endfor %}
            </tbody>
        </table>
    </div>
    {% else %}
    <p>Aucun article enregistré.</p>
    {% endif %}
</section>