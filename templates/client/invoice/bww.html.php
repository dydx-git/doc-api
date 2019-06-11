<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>BWW Invoice</title>
    <link href="https://fonts.googleapis.com/css?family=Comfortaa:300,400" rel="stylesheet">
    <link rel='stylesheet prefetch' href='https://cdnjs.cloudflare.com/ajax/libs/foundation/6.3.1/css/foundation-flex.min.css'>
    <link rel='stylesheet prefetch' href='https://code.ionicframework.com/ionicons/2.0.1/css/ionicons.min.css'>
    <link rel="stylesheet" href="/../doc/css/invoice/bww.css">

    <style type="text/css" media="print">
        @page 
        {
            size: auto;   /* auto is the initial value */
            margin: 0mm;  /* this affects the margin in the printer settings */
        }

        body 
        {
            background-color:#FFFFFF; 
            border: solid 1px black ;
            margin: 0px;  /* this affects the margin on the content before sending to printer */
       }
    </style>
</head>

<body style="max-width: none; width: 800px; margin-left: -20px">
    <section class="row">
        <div class="callout large invoice-container">
            <table class="invoice">
                <tr class="header">
                    <td class="">
                        <img src="https://www.buffalowebwork.org/img/logo.png" alt="Buffalo Web Work" />
                    </td>
                    <td class="align-right">
                        <h2>Invoice #{{ result }}</h2>
                    </td>
                </tr>
                <tr class="intro">
                    <td class="">
                        Hello {{ client.name }},
                        <br> Thank you for your business.
                    </td>
                    <td class="text-right">
                        <span class="num">Invoice for the month of</span>
                        <br> {{ now | date("F Y") }}
                    </td>
                </tr>
                <tr class="details">
                    <td colspan="2">
                        <table>
                            <thead>
                                <tr>
                                    <th class="id">Serial No.</th>
                                    <th>Order Name</th>
                                    <th>Date</th>
                                    <th>Price</th>
                                </tr>
                            </thead>
                            <tbody>
                                {% if designs.0 is defined %}
                                    {% for design in designs %}
                                    <tr class="item">
                                        <td class="id num">{{ loop.index }}</td>
                                        <td class="desc">{{ design.name }}</td>
                                        <td>{{ design.date | date('dS F') }}</td>
                                        <td class="amt">${{ design.price }}</td>
                                    </tr>
                                    {% endfor %}
                                {% else %}
                                    <tr class="item">
                                        <td class="id num">1</td>
                                        <td class="desc">{{ designs.name }}</td>
                                        <td>{{ designs.date | date('dS F') }}</td>
                                        <td class="amt">${{ designs.price }}</td>
                                    </tr>
                                {% endif %}
                                
                            </tbody>
                        </table>
                    </td>
                </tr>
                <tr class="totals">
                    <td></td>
                    <td>
                        <table>
                            <tr class="subtotal">
                                <td class="num">Subtotal</td>
                                <td class="num">$
                                    {{ "%.2f" | format(amount) }}
                                </td>
                            </tr>
                            {% if client.paym != 'Check' %}
                            <tr class="fees">
                                <td class="num">{{ client.paym }} Charges</td>
                                {% if client.paym == 'Transaction' %}
                                    {% set percent = 3.2 %}
                                {% elseif client.paym == 'PayPal' %}
                                    {% set percent = 2.9 %}
                                {% elseif client.paym == 'Credit Card' %}
                                    {% set percent = 2.39 %}
                                {% endif %}
                                <td class="num">{{ percent }}% is ${{ "%.2f"|format(charges) }}</td>
                            </tr>
                            {% endif %}
                            <tr class="total">
                                <td>Balance Due</td>
                                <td>$
                                    {{ "%.2f" | format(amount + charges) }}
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>

            <section class="additional-info">
                <div class="row">
                    <div class="columns">
                        <h5>Billing Information</h5>
                        <p>
                            {% set email = client.email|split('/') %}
                            {% set length = email|length %}
                            {% if length >= 2 %}
                                {% set length = length-1 %}
                                {{ email[0] }}
                                <br>
                                {{ "and " ~ length ~ ' more email(s)'}}
                            {% else %}
                                {{ client.email|length > 25 ? client.email|slice(0, 20) ~ '...' : client.email }}
                            {% endif %}
                            <br>
                            Phone: {{ client.phone }}
                                    <br>
                                    {% set address = client.address|split(',') %}
                                    {{ address[0] }}
                                    <br>
                                    {{ address[1:]|join(', ') }}
                        </p>
                    </div>
                    <div class="columns">
                        <h5>Payment Method</h5>
                        <p>
                            {{ client.paym }}
                        </p>
                    </div>
                </div>
                <div class="row" style="margin-top: -100px">
                    <div class="columns"></div>
                    <div class="columns">
                        <br>
                        <h5>Our Address</h5> P.O. Box 721
                        <br> Stone Mountain, GA 30086
                        <br> Phone: (347) 308-7374
                        <br>
                    </div>
                </div>
            </section>
        </div>
    </section>
    <script src='https://cdnjs.cloudflare.com/ajax/libs/jquery/3.1.1/jquery.min.js'></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/1.3.5/jspdf.min.js"></script>
    <script type="text/javascript" src="/doc/js/pdf-gen.js"></script>
</body>

</html>