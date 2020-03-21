<!DOCTYPE html>
<html>
  <head>
    <meta charset="utf-8">
    <title>{{ client.name }} | {{ result }}</title>


    <link href="https://fonts.googleapis.com/css?family=Comfortaa:300,400" rel="stylesheet">
    <!-- <link rel="stylesheet" href="https://kendo.cdn.telerik.com/2017.2.621/styles/kendo.material.min.css" /> -->
    <!-- <link rel="stylesheet" href="https://kendo.cdn.telerik.com/2017.2.621/styles/kendo.common-material.min.css" /> -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/4.1.2/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="/doc/css/invoice/bww.css">
    <script src="https://kendo.cdn.telerik.com/2017.1.118/js/jquery.min.js"></script>
    <script src="https://kendo.cdn.telerik.com/2017.1.118/js/kendo.all.min.js"></script>
    <script src="https://kendo.cdn.telerik.com/2019.2.514/js/pako_deflate.min.js"></script>
  </head>
  <body>
    <div class="container">
        <div class="card" id="myCanvas">
            <div class="card-header">
                <span class="float-right" id="company" data-id="BWW"><img src="/doc/img/bww-logo.png" alt="Company Logo" height="50px"></span>
                Invoice
                <strong data-id="{{ result }}" id="inv_num">#{{ result }}</strong>
                <br>
                For the month of <strong>{{ now | date("F Y") }}</strong>
            </div>
            <div class="card-body p-0">
                <div class="d-flex text-white p-3 accentColor">
                    <div class="col-sm-6">
                        <h6 class="mb-3">From:</h6>
                        <div>
                            <strong>Buffalo Web Work</strong>
                        </div>
                        <div>Email: buffalowebwork@gmail.com</div>
                        <div>Phone: (347) 308-7374</div>
                        <div>P.O. Box 721</div>
                        <div>Stone Mountain, GA 30086</div>
                    </div>

                    <div class="col-sm-6 text-right">
                        <h6 class="mb-3">To:</h6>
                        <div>
                            <strong id="clientId" data-id="{{ client.id }}">{{ client.name }}</strong>
                        </div>
                        {% set email = client.email|split('/') %}
                            {% set length = email|length %}
                            {% if length >= 2 %}
                                {% set length = length-1 %}
                                <div>{{ email[0] }}</div>
                                <div>{{ "and " ~ length ~ ' more email(s)'}}</div>
                            {% else %}
                                <div>{{ client.email|length > 30 ? client.email|slice(0, 30) ~ '...' : client.email }}</div>
                            {% endif %}
                        <div>Phone: {{ client.phone }}</div>
                        {% set address = client.address|split(',') %}
                        <div> {{ address[0] }} </div>
                        <div> {{ address[1:]|join(', ') }} </div>
                    </div>

                </div>

                <div class="table-responsive-sm">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th class="right">#</th>
                                <th>Order Name</th>
                                <th>Date</th>
                                <th class="right">Price</th>
                            </tr>
                        </thead>
                        <tbody>
                            {% if designs.0 is defined %}
                                {% for design in designs %}
                                <tr>
                                    <td class="right">{{ loop.index }}</td>
                                    <td class="left strong">{{ design.name }}</td>
                                    <td class="left">{{ design.date | date('dS F') }}</td>
                                    <td class="right">${{ design.price }}</td>
                                </tr>
                                {% endfor %}
                            {% else %}
                                <tr>
                                    <td class="right">1</td>
                                    <td class="left strong">{{ designs.name }}</td>
                                    <td class="left">{{ designs.date | date('dS F') }}</td>
                                    <td class="right">${{ designs.price }}</td>
                                </tr>
                            {% endif %}
                        </tbody>
                    </table>
                </div>
                <div class="row">
                    <div class="col-lg-4 col-sm-5">

                    </div>

                    <div class="col-lg-4 col-sm-5 ml-auto">
                        <table class="table table-clear">
                            <tbody>
                                <tr>
                                    <td class="left">
                                        <strong>Subtotal</strong>
                                    </td>
                                    <td class="right">${{ "%.2f" | format(amount) }}</td>
                                </tr>
                                {% if client.paym != 'Check' %}
                                <tr>
                                    <td class="left">
                                        <strong> {{ client.paym }} Charges </strong>
                                    </td>
                                    {% if client.paym == 'Transaction' %}
                                        {% set percent = 3.2 %}
                                    {% elseif client.paym == 'PayPal' %}
                                        {% set percent = 2.9 %}
                                    {% elseif client.paym == 'Credit Card' %}
                                        {% set percent = 2.39 %}
                                    {% endif %}
                                    <td class="right">{{ percent }}% is ${{ "%.2f"|format(charges) }}</td>
                                </tr>
                                {% endif %}
                                <tr>
                                    <td class="left">
                                        <strong>Total</strong>
                                    </td>
                                    <td class="right">
                                        <strong>${{ "%.2f" | format(amount + charges) }}</strong>
                                    </td>
                                </tr>
                            </tbody>
                        </table>

                    </div>

                </div>

            </div>
        </div>
    </div>
    <p id="isEmailingOn" data-id="{{ should_email }}"></p>
    <script src="/doc/js/pdf-gen.js"></script>

  </body>
</html>
